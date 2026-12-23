<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\Obat;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PeriksaPasienTest extends TestCase
{
    private DaftarPoli $pendaftaran;
    private Obat $obat;
    private Obat $lain;
    private string $url;
    private string $form;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate')->assertExitCode(0);
        $this->withoutVite();

        $dokter = $this->user('dokter', 'Ani');
        $pasien = $this->user('pasien', 'Budi');
        $jadwal = $dokter->jadwalPeriksas()->create([
            'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:00',
        ]);
        $this->pendaftaran = $jadwal->daftarPolis()->create([
            'id_pasien' => $pasien->id, 'keluhan' => 'Demam', 'no_antrian' => 1,
        ]);
        $this->obat = Obat::create(['nama_obat' => 'A', 'harga' => 5000, 'stok' => 2]);
        $this->lain = Obat::create(['nama_obat' => 'B', 'harga' => 7500, 'stok' => 1]);
        $this->url = route('periksa-pasien.store');
        $this->form = route('periksa-pasien.create', $this->pendaftaran);
        $this->actingAs($dokter);
    }

    private function user(string $role, string $nama): User
    {
        return User::create([
            'nama' => $nama, 'role' => $role, 'email' => $nama.'@example.test', 'password' => 'testing',
        ]);
    }

    private function data(): array
    {
        return [
            'id_daftar_poli' => $this->pendaftaran->id,
            'obat_json' => json_encode([(string) $this->obat->id, $this->lain->id]),
            'biaya_periksa' => 1,
            'catatan' => 'Istirahat',
        ];
    }

    private function assertBelumDiperiksa(int $stokLain = 1): void
    {
        $this->assertDatabaseCount('periksa', 0);
        $this->assertDatabaseCount('detail_periksa', 0);
        $this->assertSame(2, $this->obat->refresh()->stok);
        $this->assertSame($stokLain, $this->lain->refresh()->stok);
    }

    public function test_biaya_dari_database_dan_stok_berkurang_sekali(): void
    {
        $this->get($this->form)->assertOk()->assertSee('Opsional')->assertSee('Rp 150.000');
        $this->obat->update(['harga' => 6000]);
        $this->post($this->url, $this->data())->assertRedirect(route('periksa-pasien.index'));
        $periksa = $this->pendaftaran->periksas()->sole();
        $this->assertSame(163500, $periksa->biaya_periksa);
        $this->assertSame('Istirahat', $periksa->catatan);
        $this->assertEqualsCanonicalizing(
            [$this->obat->id, $this->lain->id],
            $periksa->detailPeriksas()->pluck('id_obat')->all()
        );
        $this->assertSame(1, $this->obat->refresh()->stok);
        $this->assertSame(0, $this->lain->refresh()->stok);
    }

    public function test_tanpa_resep_hanya_dikenai_biaya_dasar(): void
    {
        $this->post($this->url, ['id_daftar_poli' => $this->pendaftaran->id])->assertSessionHasNoErrors();
        $this->assertSame(150000, $this->pendaftaran->periksas()->sole()->biaya_periksa);
        $this->assertDatabaseCount('detail_periksa', 0);
        $this->assertSame(2, $this->obat->refresh()->stok);
    }

    public function test_array_kosong_diterima_dan_pemeriksaan_ulang_ditolak(): void
    {
        $this->post($this->url, ['obat_json' => '[]'] + $this->data())->assertSessionHasNoErrors();
        $this->get($this->form)->assertRedirect(route('periksa-pasien.index'))->assertSessionHas('message');
        $this->post($this->url, $this->data())->assertSessionHasErrors('id_daftar_poli');
        $this->assertSame(150000, $this->pendaftaran->periksas()->sole()->biaya_periksa);
        $this->assertDatabaseCount('detail_periksa', 0);
        $this->assertSame(2, $this->obat->refresh()->stok);
    }

    public function test_dokter_lain_dan_pasien_tidak_dapat_membuka_atau_menyimpan(): void
    {
        foreach ([$this->user('dokter', 'Cici'), $this->pendaftaran->pasien] as $user) {
            $this->flushSession()->actingAs($user)->get($this->form)->assertForbidden();
            $this->post($this->url, $this->data())->assertForbidden();
        }
        $this->assertBelumDiperiksa();
    }

    public function test_pendaftaran_dan_catatan_divalidasi(): void
    {
        $this->post($this->url, [])->assertSessionHasErrors('id_daftar_poli');
        $this->post($this->url, ['id_daftar_poli' => 999, 'catatan' => []])
            ->assertSessionHasErrors(['id_daftar_poli', 'catatan']);
        $this->assertBelumDiperiksa();
    }

    public function test_format_id_obat_tidak_valid_dan_duplikat_ditolak(): void
    {
        foreach (['[', 'null', '1', '{}', '{"0":1}', [1], '[true]', '[null]', '[[1]]', '[1.0]',
            '[0]', '[-1]', '["abc"]', '[1,999]', '[1,1]', '[1,"1"]'] as $json) {
            $this->post($this->url, ['obat_json' => $json] + $this->data())
                ->assertSessionHasErrors('obat_json');
        }
        $this->assertBelumDiperiksa();
    }

    public function test_total_melampaui_kapasitas_kolom_atau_harga_lama_negatif_ditolak(): void
    {
        foreach ([2147333647, -1] as $harga) {
            $this->obat->update(['harga' => $harga]);
            $this->post($this->url, $this->data())->assertSessionHasErrors('obat_json');
            $this->assertBelumDiperiksa();
        }
    }

    public function test_stok_habis_menampilkan_pesan_dan_tidak_menyimpan_apapun(): void
    {
        $this->lain->update(['stok' => 0]);
        $this->from($this->form)->post($this->url, $this->data())
            ->assertRedirect($this->form)->assertSessionHasErrors('obat_json');
        $this->withCookie(session()->getName(), session()->getId());
        $this->get($this->form)->assertOk()->assertSee('Stok B tidak mencukupi.')
            ->assertSee('Istirahat')->assertDontSee('data-nama="B"', false);
        $this->assertBelumDiperiksa(0);
    }

    public function test_gagal_menyimpan_detail_kedua_membatalkan_seluruh_transaksi(): void
    {
        DB::statement("CREATE TRIGGER gagal_detail BEFORE INSERT ON detail_periksa
            WHEN NEW.id_obat = {$this->lain->id}
            BEGIN SELECT RAISE(ABORT, 'gagal detail kedua'); END");

        $this->withoutExceptionHandling();
        try {
            $this->post($this->url, $this->data());
            $this->fail('Penyimpanan detail kedua seharusnya gagal.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('gagal detail kedua', $e->getMessage());
        }
        $this->assertBelumDiperiksa();
    }

    public function test_oversized_notes_do_not_write_an_exam_or_decrement_stock(): void
    {
        $this->post($this->url, ['catatan' => str_repeat('é', 32768)] + $this->data())
            ->assertSessionHasErrors('catatan');
        $this->assertBelumDiperiksa();
    }
}
