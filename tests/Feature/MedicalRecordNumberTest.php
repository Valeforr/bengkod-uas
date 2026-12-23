<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class MedicalRecordNumberTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $this->artisan('migrate')->assertExitCode(0);
    }

    private function registration(): array
    {
        $password = 'Aa5'.Str::random(24);

        return [
            'nama' => 'Pasien Uji', 'alamat' => 'Uji', 'no_ktp' => '123456',
            'no_hp' => '00000000', 'email' => 'registration@example.invalid',
            'password' => $password, 'password_confirmation' => $password,
            'role' => 'admin', 'no_rm' => 'ignore',
        ];
    }

    public function test_registration_uses_its_own_id_and_preserves_existing_numbers(): void
    {
        $this->freezeTime();
        $existing = User::factory()->create(['no_rm' => '000123']);
        User::factory()->count(2)->create(['role' => 'dokter']);
        $data = $this->registration();
        $this->post('/register', $data)->assertRedirect(route('login'));
        $patient = User::whereEmail($data['email'])->sole();
        $this->assertSame('pasien', $patient->role);
        $this->assertSame(now()->format('Ym').'-004', $patient->no_rm);
        $this->assertTrue(Hash::check($data['password'], $patient->password));
        $this->assertSame('000123', $existing->refresh()->no_rm);
    }

    public function test_unique_index_rolls_back_registration_on_legacy_collision(): void
    {
        $this->freezeTime();
        $number = now()->format('Ym').'-002';
        $existing = User::factory()->create(['no_rm' => $number]);
        $this->post('/register', $this->registration())->assertSessionHasErrors('no_rm');
        $this->assertDatabaseCount('users', 1);
        $this->assertSame($number, $existing->refresh()->no_rm);
    }

    public function test_numbers_are_not_truncated_above_three_digits(): void
    {
        $this->freezeTime();
        User::factory()->create(['id' => 999, 'role' => 'admin']);
        $this->post('/register', $this->registration())->assertRedirect(route('login'));
        $this->assertSame(now()->format('Ym').'-1000', User::findOrFail(1000)->no_rm);
    }

    public function test_migration_refuses_duplicates_without_changing_records(): void
    {
        $migration = require database_path('migrations/2026_12_23_000003_add_unique_no_rm_to_users_table.php');
        $migration->down();
        User::factory()->count(2)->create(['no_rm' => '000123']);
        try {
            $migration->up();
            $this->fail('Expected duplicate detection.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Nomor rekam medis duplikat', $e->getMessage());
            $this->assertSame(2, DB::table('users')->where('no_rm', '000123')->count());
        }
    }
}
