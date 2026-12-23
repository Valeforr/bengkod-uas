<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RiwayatPasienTest extends TestCase
{
    private User $pasien;
    private User $lain;
    private User $dokter;
    private JadwalPeriksa $jadwal;
    private string $index;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate')->assertExitCode(0);
        $this->withoutVite();

        $this->pasien = $this->user('Andi');
        $this->lain = $this->user('Budi');
        $this->dokter = $this->user('Dokter Citra', Poli::create(['nama_poli' => 'Poli Mata']));
        $this->jadwal = $this->dokter->jadwalPeriksas()->create([
            'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
        ]);
        $this->index = route('pasien.riwayat.index');
    }

    private function user(string $nama, ?Poli $poli = null): User
    {
        return User::create([
            'nama' => $nama, 'role' => $poli ? 'dokter' : 'pasien',
            'email' => str_replace(' ', '', $nama).'@example.test',
            'password' => 'testing', 'id_poli' => $poli?->id,
        ]);
    }

    private function daftar(User $pasien, int $nomor, ?string $tanggal = null): DaftarPoli
    {
        return $this->jadwal->daftarPolis()->create([
            'id_pasien' => $pasien->id, 'keluhan' => 'Mata merah',
            'no_antrian' => $nomor, 'tanggal_jadwal' => $tanggal,
        ]);
    }

    public function test_riwayat_sendiri_diurutkan_berdasarkan_waktu_daftar_dan_id(): void
    {
        $baru = $this->daftar($this->pasien, 501, '2026-12-28');
        $lama = $this->daftar($this->pasien, 502);
        $lama->created_at = now()->subDay();
        $lama->save();
        $terbaru = $this->daftar($this->pasien, 503, '2027-01-04');
        $terbaru->created_at = $baru->created_at;
        $terbaru->save();
        $lama->periksas()->create(['tgl_periksa' => '2026-12-15 09:00', 'biaya_periksa' => 150000]);
        $asing = $this->daftar($this->lain, 504, '2027-02-01');
        $asing->periksas()->create(['tgl_periksa' => now(), 'biaya_periksa' => 150000]);

        $this->actingAs($this->pasien)->get(route('pasien.dashboard'))->assertSee($this->index);
        $this->get($this->index.'?id_pasien='.$this->lain->id)->assertOk()
            ->assertSee('Poli Mata')->assertSee('Dokter Citra')
            ->assertSeeInOrder(['04/01/2027', '503', '28/12/2026', '501', 'Belum Diperiksa',
                'Tanggal tidak tercatat', '502', 'Sudah Diperiksa'])
            ->assertDontSee('15/12/2026')->assertDontSee('01/02/2027')
            ->assertSee(route('pasien.riwayat.show', $lama))
            ->assertDontSee(route('pasien.riwayat.show', $baru))
            ->assertDontSee(route('pasien.riwayat.show', $asing));
    }

    public function test_detail_memakai_biaya_tersimpan_dan_menampilkan_semua_obat(): void
    {
        $daftar = $this->daftar($this->pasien, 1);
        $periksa = $daftar->periksas()->create([
            'tgl_periksa' => now(), 'catatan' => 'Kontrol dua minggu lagi', 'biaya_periksa' => 182500,
        ]);
        foreach (['Tetes mata', 'Salep mata'] as $nama) {
            $obat = Obat::create(['nama_obat' => $nama, 'harga' => 1000]);
            $periksa->detailPeriksas()->create(['id_obat' => $obat->id]);
            $obat->update(['harga' => 99000]);
        }

        $this->actingAs($this->pasien)->get(route('pasien.riwayat.show', $daftar))
            ->assertOk()->assertSee('Kontrol dua minggu lagi')->assertSee('Tanggal tidak tercatat')
            ->assertSee('Tetes mata')->assertSee('Salep mata')->assertSee('Rp 182.500');
    }

    public function test_detail_tanpa_catatan_dan_resep(): void
    {
        $daftar = $this->daftar($this->pasien, 1, '2026-12-28');
        $daftar->periksas()->create(['tgl_periksa' => now(), 'biaya_periksa' => 150000]);
        $this->actingAs($this->pasien)->get(route('pasien.riwayat.show', $daftar))
            ->assertOk()->assertSee('28/12/2026')->assertSee('Tidak ada catatan.')
            ->assertSee('Tidak ada resep obat.')->assertSee('Rp 150.000');
    }

    public function test_akses_tamu_dokter_pasien_lain_dan_pendaftaran_belum_selesai(): void
    {
        $daftar = $this->daftar($this->pasien, 1);
        $url = route('pasien.riwayat.show', $daftar);
        $this->get($this->index)->assertRedirect(route('login'));
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->pasien)->get($url)->assertNotFound();
        $daftar->periksas()->create(['tgl_periksa' => now(), 'biaya_periksa' => 150000]);
        $this->flushSession()->actingAs($this->lain)->get($url)->assertNotFound();
        $this->get($this->index)->assertOk()->assertSee('Belum ada riwayat pendaftaran.');
        $this->flushSession()->actingAs($this->dokter)->get($this->index)->assertForbidden();
        $this->get($url)->assertForbidden();
    }

    public function test_tanggal_praktik_wib_disimpan_dan_tidak_berubah_saat_jadwal_diedit(): void
    {
        $this->travelTo(Carbon::parse('2026-12-28 00:30', 'Asia/Jakarta'));
        $data = [
            'id_poli' => $this->dokter->id_poli, 'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Mata gatal', 'tanggal_jadwal' => '2026-12-28',
        ];
        $this->actingAs($this->pasien)->get(route('pasien.daftar'))->assertSee('Senin, 28/12/2026');
        $this->post(route('pasien.daftar.submit'), $data)->assertSessionHasNoErrors();
        $this->travelTo(Carbon::parse('2026-12-28 10:00', 'Asia/Jakarta'));
        $this->post(route('pasien.daftar.submit'), $data)->assertSessionHasErrors('id_jadwal');
        $this->assertDatabaseCount('daftar_poli', 1);
        $this->get(route('pasien.daftar'))->assertSee('Senin, 04/01/2027');
        $this->jadwal->update(['hari' => 'Selasa']);
        $this->get($this->index)->assertSee('28/12/2026');
    }

    public function test_jumlah_kueri_riwayat_tetap_saat_pendaftaran_bertambah(): void
    {
        $this->actingAs($this->pasien);
        $this->daftar($this->pasien, 1);
        DB::enableQueryLog();
        $this->get($this->index)->assertOk();
        $jumlah = count(DB::getQueryLog());
        foreach (range(2, 17) as $nomor) {
            $this->daftar($this->pasien, $nomor);
        }
        DB::flushQueryLog();
        $this->get($this->index)->assertOk()->assertSee('page=2');
        $this->assertCount($jumlah, DB::getQueryLog());
    }
}
