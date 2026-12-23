<?php

namespace Tests\Feature;

use App\Models\JadwalPeriksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PendaftaranPoliTest extends TestCase
{
    private User $pasien;
    private User $dokter;
    private JadwalPeriksa $jadwal;
    private JadwalPeriksa $jadwalLain;
    private array $data;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate')->assertExitCode(0);

        $this->pasien = $this->buatUser('pasien', 'Pasien');
        $this->dokter = $this->buatUser('dokter', 'Ani', Poli::create(['nama_poli' => 'Umum']));
        $lain = $this->buatUser('dokter', 'Budi', Poli::create(['nama_poli' => 'Gigi']));
        Poli::create(['nama_poli' => 'Mata']);
        $this->jadwal = $this->buatJadwal($this->dokter);
        $this->jadwalLain = $this->buatJadwal($lain);
        $this->data = [
            'id_poli' => $this->dokter->id_poli,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Demam',
        ];
        $this->actingAs($this->pasien);
    }

    private function buatUser(string $role, string $nama, ?Poli $poli = null): User
    {
        return User::create([
            'nama' => $nama,
            'email' => $nama.'@example.test',
            'password' => 'testing',
            'role' => $role,
            'id_poli' => $poli?->id,
        ]);
    }

    private function buatJadwal(User $user): JadwalPeriksa
    {
        return $user->jadwalPeriksas()->create([
            'hari' => 'Senin',
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
        ]);
    }

    public function test_form_hanya_memuat_jadwal_dokter_dengan_poli(): void
    {
        $this->buatJadwal($this->buatUser('dokter', 'Cici'));
        $this->buatJadwal($this->buatUser('pasien', 'Dedi', $this->dokter->poli));

        $this->withoutVite()->get('/pasien/daftar')->assertOk()
            ->assertSee('id="jadwalSelect" required disabled', false)
            ->assertSee('Dr. Ani')->assertSee('Dr. Budi')
            ->assertDontSee('Dr. Cici')->assertDontSee('Dr. Dedi')
            ->assertDontSee('name="id_pasien"', false);
    }

    public function test_pendaftaran_memakai_pasien_login_dan_antrean_per_jadwal(): void
    {
        $lain = $this->buatUser('pasien', 'Lain');
        $this->actingAs($lain)->post('/pasien/daftar', $this->data)->assertSessionHasNoErrors();
        $this->flushSession()->actingAs($this->pasien)->post('/pasien/daftar', $this->data + ['id_pasien' => $lain->id])
            ->assertSessionHas('type', 'success');
        $this->assertDatabaseHas('daftar_poli', [
            'id_pasien' => $this->pasien->id,
            'id_jadwal' => $this->jadwal->id,
            'keluhan' => 'Demam',
            'no_antrian' => 2,
        ]);
        $this->post('/pasien/daftar', [
            'id_poli' => $this->jadwalLain->dokter->id_poli,
            'id_jadwal' => $this->jadwalLain->id,
            'keluhan' => 'Sakit gigi',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('daftar_poli', ['id_jadwal' => $this->jadwalLain->id, 'no_antrian' => 1]);
        $this->assertDatabaseCount('daftar_poli', 3);
    }

    public function test_jadwal_lintas_poli_dan_pemilik_bukan_dokter_ditolak(): void
    {
        $invalid = $this->buatJadwal($this->buatUser('pasien', 'Lain', $this->dokter->poli));
        foreach ([$this->jadwalLain, $invalid] as $jadwal) {
            $this->post('/pasien/daftar', ['id_jadwal' => $jadwal->id] + $this->data)
                ->assertSessionHasErrors('id_jadwal');
        }
        $this->assertDatabaseCount('daftar_poli', 0);
    }

    public function test_input_kosong_atau_id_tidak_valid_ditolak(): void
    {
        $this->post('/pasien/daftar', [])->assertSessionHasErrors(array_keys($this->data));
        foreach (['id_poli', 'id_jadwal'] as $field) {
            foreach ([999, [1]] as $value) {
                $this->post('/pasien/daftar', [$field => $value] + $this->data)->assertSessionHasErrors($field);
            }
        }
        $this->post('/pasien/daftar', ['keluhan' => ' '] + $this->data)->assertSessionHasErrors('keluhan');
        $this->assertDatabaseCount('daftar_poli', 0);
    }

    public function test_dokter_tidak_bisa_mendaftar(): void
    {
        $this->actingAs($this->dokter)->get('/pasien/daftar')->assertForbidden();
        $this->post('/pasien/daftar', $this->data)->assertForbidden();
        $this->assertDatabaseCount('daftar_poli', 0);
    }

    public function test_booking_is_unique_per_patient_schedule_and_date(): void
    {
        $this->post('/pasien/daftar', $this->data)->assertSessionHasNoErrors();
        $this->post('/pasien/daftar', $this->data)->assertSessionHasErrors('id_jadwal');
        $this->assertDatabaseCount('daftar_poli', 1);
        $this->travel(7)->days();
        $this->post('/pasien/daftar', $this->data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('daftar_poli', 2);
        $this->assertDatabaseHas('daftar_poli', ['no_antrian' => 2]);
    }

    public function test_booking_migration_preserves_unknown_dates_and_stops_on_duplicates(): void
    {
        $migration = require database_path('migrations/2026_12_23_000004_add_unique_booking_to_daftar_poli_table.php');
        $migration->down();
        foreach ([null, null, '2026-12-28', '2026-12-28'] as $i => $date) {
            $this->jadwal->daftarPolis()->create([
                'id_pasien' => $this->pasien->id, 'tanggal_jadwal' => $date,
                'no_antrian' => $i + 1, 'keluhan' => 'Uji',
            ]);
            if ($i === 1) {
                $migration->up();
                $migration->down();
            }
        }
        $before = DB::table('daftar_poli')->orderBy('id')->get();
        try {
            $migration->up();
            $this->fail('Expected duplicate detection.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Pendaftaran poli duplikat', $e->getMessage());
            $this->assertEquals($before, DB::table('daftar_poli')->orderBy('id')->get());
        }
    }

    public function test_keluhan_limit_counts_utf8_bytes(): void
    {
        $text = str_repeat('é', 32767);
        $this->post('/pasien/daftar', ['keluhan' => $text.'é'] + $this->data)->assertSessionHasErrors('keluhan');
        $this->assertDatabaseCount('daftar_poli', 0);
        $this->post('/pasien/daftar', ['keluhan' => $text.'a'] + $this->data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('daftar_poli', 1);
    }
}
