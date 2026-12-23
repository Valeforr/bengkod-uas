<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    private const HOURS = ['hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:00'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('array', config('cache.default'));
        $this->artisan('migrate')->assertExitCode(0);
        $this->withoutVite();
    }

    public function test_schedule_access_is_scoped_to_owner(): void
    {
        $owner = User::factory()->create(['role' => 'dokter']);
        $doctor = User::factory()->create(['role' => 'dokter']);
        $schedule = $owner->jadwalPeriksas()->create(self::HOURS);
        $url = route('jadwal-periksa.update', $schedule);
        $this->actingAs($doctor)->get(route('jadwal-periksa.index'))->assertOk()
            ->assertViewHas('jadwalPeriksas', fn ($rows) => $rows->isEmpty());
        $this->get($url)->assertStatus(405);
        $this->get($url.'/edit')->assertNotFound();
        $this->put($url, ['hari' => 'Selasa'] + self::HOURS)->assertNotFound();
        $this->delete($url)->assertNotFound();
        $this->assertSame('Senin', $schedule->refresh()->hari);
        $this->post(route('jadwal-periksa.store'), self::HOURS + ['id_dokter' => $owner->id])
            ->assertSessionHasNoErrors();
        $own = $doctor->jadwalPeriksas()->sole();
        $this->get(route('jadwal-periksa.edit', $own))->assertOk();
        $this->put(route('jadwal-periksa.update', $own), ['hari' => 'Jumat', 'id_dokter' => $owner->id] + self::HOURS)
            ->assertSessionHasNoErrors();
        $this->assertSame('Jumat', $own->refresh()->hari);
        $this->assertSame($doctor->id, $own->id_dokter);
        $this->flushSession()->actingAs(User::factory()->create())->get($url.'/edit')->assertForbidden();
        $this->delete($url)->assertForbidden();
    }

    public function test_schedule_days_and_times_are_validated_on_create_and_update(): void
    {
        $doctor = User::factory()->create(['role' => 'dokter']);
        $schedule = $doctor->jadwalPeriksas()->create(self::HOURS);
        $this->actingAs($doctor);
        foreach ([['hari', 'invalid'], ['jam_mulai', '25:00'], ['jam_selesai', '08:00'], ['jam_selesai', '07:00']] as [$field, $value]) {
            $data = [$field => $value] + self::HOURS;
            $this->post(route('jadwal-periksa.store'), $data)->assertSessionHasErrors($field);
            $this->put(route('jadwal-periksa.update', $schedule), $data)->assertSessionHasErrors($field);
        }
        $this->assertDatabaseCount('jadwal_periksa', 1);
    }

    public function test_history_and_prescriptions_are_protected_at_both_layers(): void
    {
        $poli = Poli::create(['nama_poli' => 'Poli Uji']);
        $doctor = User::factory()->create(['role' => 'dokter', 'id_poli' => $poli->id]);
        $patient = User::factory()->create();
        $schedule = $doctor->jadwalPeriksas()->create(self::HOURS);
        $registration = $schedule->daftarPolis()->create([
            'id_pasien' => $patient->id, 'keluhan' => 'Uji', 'no_antrian' => 1,
        ]);
        $exam = $registration->periksas()->create(['tgl_periksa' => now(), 'biaya_periksa' => 151000]);
        $medicine = Obat::create(['nama_obat' => 'Obat', 'harga' => 1000, 'stok' => 1]);
        $exam->detailPeriksas()->create(['id_obat' => $medicine->id]);

        $this->actingAs($doctor)->delete(route('jadwal-periksa.destroy', $schedule))->assertSessionHas('error');
        $this->flushSession()->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['dokter' => $doctor, 'pasien' => $patient, 'polis' => $poli, 'obat' => $medicine] as $name => $resource) {
            $this->delete(route($name.'.destroy', $resource))->assertSessionHas('error');
        }

        foreach ([$poli, $doctor, $patient, $schedule, $registration, $exam, $medicine] as $resource) {
            try {
                DB::table($resource->getTable())->where('id', $resource->id)->delete();
                $this->fail('Expected database protection for '.$resource->getTable());
            } catch (QueryException $exception) {
                $this->assertStringContainsString('Clinical record in use', $exception->getMessage());
            }
            $this->assertModelExists($resource);
        }
        $this->assertDatabaseCount('detail_periksa', 1);
    }

    public function test_admin_routes_enforce_target_role_and_ignore_role_input(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        foreach (['dokter', 'pasien'] as $name) {
            $url = route($name.'.update', $admin);
            $this->get($url.'/edit')->assertNotFound();
            $this->put($url, [])->assertNotFound();
            $this->delete($url)->assertNotFound();
        }
        $patient = User::factory()->create();
        $this->put(route('pasien.update', $patient), [
            'nama' => 'Pasien', 'email' => $patient->email, 'alamat' => 'Uji',
            'no_ktp' => '1234567890123456', 'no_hp' => '08123', 'role' => 'admin',
        ])->assertSessionHasNoErrors();
        $this->assertSame('pasien', $patient->refresh()->role);
        $this->assertSame('Pasien', $patient->nama);
    }

    public function test_seeders_do_not_provision_accounts_and_registration_cannot_grant_privileges(): void
    {
        $this->seed();
        $this->assertDatabaseCount('users', 0);
        $password = 'Aa1'.Str::random(20);
        $fields = ['nama' => 'User', 'email' => 'user@example.test', 'alamat' => 'Uji',
            'no_ktp' => '1234567890123456', 'no_hp' => '08123', 'role' => 'admin',
            'password' => $password, 'password_confirmation' => $password];
        $this->post('/register', ['password' => 'weak'] + $fields)->assertSessionHasErrors('password');
        $this->post('/register', ['password_confirmation' => 'invalid'] + $fields)->assertSessionHasErrors('password');
        $this->post('/register', $fields)->assertRedirect(route('login'));
        $this->assertSame('pasien', User::sole()->role);
    }

    public function test_account_creation_requires_strong_password_and_uses_route_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $poli = Poli::create(['nama_poli' => 'Umum']);
        foreach (['dokter', 'pasien'] as $i => $role) {
            $data = [
                'nama' => 'Uji', 'alamat' => 'Jalan', 'email' => $role.'@example.test',
                'no_ktp' => '123456789012345'.$i, 'no_hp' => '08123', 'role' => 'admin',
                'id_poli' => (string) $poli->id, 'password' => 'Aa1'.Str::random(22),
            ];
            $this->post(route($role.'.store'), ['password' => 'weak'] + $data)->assertSessionHasErrors('password');
            $this->post(route($role.'.store'), $data)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('users', ['email' => $data['email'], 'role' => $role]);
        }
    }

    public function test_login_throttle_expires_and_logout_invalidates_session(): void
    {
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password]);
        $this->post('/login', ['email' => [], 'password' => []])->assertSessionHasErrors(['email', 'password']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => Str::random(24)])
                ->assertSessionHasErrors('email');
        }
        $this->postJson('/login', ['email' => strtoupper($user->email), 'password' => $password])->assertStatus(429);
        $this->assertGuest();
        $this->travel(61)->seconds();
        $before = session()->getId();
        $this->withCookie(session()->getName(), $before)->post('/login', ['email' => $user->email, 'password' => $password])
            ->assertRedirect(route('pasien.dashboard'));
        $this->assertAuthenticatedAs($user);
        $active = session()->getId();
        $this->assertNotSame($before, $active);
        $token = session()->token();
        $this->withCookie(session()->getName(), $active)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($active, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->assertFalse(session()->has('password_hash_web'));
    }

    public function test_stale_authenticated_session_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('profile.show'))->assertOk();
        $this->assertTrue(session()->has('password_hash_web'));
        $user->update(['password' => Str::random(25)]);
        $this->withCookie(session()->getName(), session()->getId())->get(route('profile.show'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_price_stock_and_stale_inventory_edits(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['nama_obat' => 'Obat Uji', 'kemasan' => 'Botol', 'harga' => 1000, 'stok' => 3];
        $medicine = Obat::create($data);
        $url = route('obat.update', $medicine);
        $this->get(route('obat.edit', $medicine))->assertOk()->assertSee('name="stok_awal"', false);
        foreach ([['harga', -1], ['harga', 2147483647], ['stok', -1], ['stok', 1.5]] as [$field, $value]) {
            $invalid = [$field => $value, 'stok_awal' => 3] + $data;
            $this->post(route('obat.store'), $invalid)->assertSessionHasErrors($field);
            $this->put($url, $invalid)->assertSessionHasErrors($field);
        }
        $medicine->decrement('stok');
        $this->put($url, ['stok_awal' => 3] + $data)->assertSessionHasErrors('stok');
        $this->assertSame(2, $medicine->refresh()->stok);
        $this->put($url, ['stok_awal' => 2] + $data)->assertSessionHasNoErrors();
        $this->assertSame(3, $medicine->refresh()->stok);
    }

    public function test_registration_redisplays_invalid_types_and_rejects_long_addresses(): void
    {
        $this->from('/register')->post('/register', ['nama' => ['test'], 'alamat' => str_repeat('a', 256)])
            ->assertSessionHasErrors(['nama', 'alamat']);
        $this->withCookie(session()->getName(), session()->getId());
        $this->get('/register')->assertOk()->assertSee('alert-error');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_clinic_and_medicine_validation_matches_storage_limits(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post('/admin/polis', ['nama_poli' => ['a'], 'keterangan' => ['b']])
            ->assertSessionHasErrors(['nama_poli', 'keterangan']);
        $this->post('/admin/polis', ['nama_poli' => str_repeat('a', 26), 'keterangan' => str_repeat('é', 32768)])
            ->assertSessionHasErrors(['nama_poli', 'keterangan']);
        $this->assertDatabaseCount('poli', 0);

        $medicine = Obat::create(['nama_obat' => 'Demo', 'harga' => 1, 'stok' => 1]);
        $data = ['nama_obat' => str_repeat('a', 256), 'kemasan' => str_repeat('a', 36),
            'harga' => 2, 'stok' => 2, 'stok_awal' => 1];
        $this->post('/admin/obat', $data)->assertSessionHasErrors(['nama_obat', 'kemasan']);
        $this->put(route('obat.update', $medicine), $data)->assertSessionHasErrors(['nama_obat', 'kemasan']);
        $this->assertDatabaseCount('obat', 1);
        $this->assertSame(1, $medicine->refresh()->stok);
    }

    public function test_resource_ids_reject_numeric_prefixes_before_lookup(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['/admin/polis', '/admin/obat', '/dokter/jadwal-periksa'] as $base) {
            if (str_starts_with($base, '/dokter')) {
                $this->actingAs(User::factory()->create(['role' => 'dokter']));
            }
            $this->get($base.'/1abc/edit')->assertNotFound();
            $this->put($base.'/1abc', [])->assertNotFound();
            $this->delete($base.'/1abc')->assertNotFound();
        }
    }
}
