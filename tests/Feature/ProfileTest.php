<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    private string $current;
    private string $new;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate')->assertExitCode(0);
        $this->withoutVite();
        $this->current = 'Aa1'.Str::random(16);
        $this->new = 'Bb2'.Str::random(16);
    }

    private function user(string $role): User
    {
        return User::create([
            'nama' => 'Pengguna '.ucfirst($role),
            'email' => $role.'@example.test',
            'role' => $role,
            'password' => $this->current,
        ]);
    }

    private function fields(): array
    {
        return [
            'current_password' => $this->current,
            'password' => $this->new,
            'password_confirmation' => $this->new,
        ];
    }

    public static function roles(): array
    {
        return [
            'admin' => ['admin', 'obat.index'],
            'dokter' => ['dokter', 'periksa-pasien.index'],
            'pasien' => ['pasien', 'pasien.riwayat.index'],
        ];
    }

    #[DataProvider('roles')]
    public function test_profil_dan_login_setelah_mengganti_kata_sandi(string $role, string $menu): void
    {
        $user = $this->user($role);
        $this->actingAs($user)->get(route($role.'.dashboard'))->assertOk()->assertSee(route('profile.show'));
        $page = $this->get(route('profile.show'))->assertOk()->assertSee($user->nama)
            ->assertSee($user->email)->assertSee(route($menu))->assertSee(route('profile.password'));
        foreach (self::roles() as [$otherRole, $otherMenu]) {
            if ($otherRole !== $role) {
                $page->assertDontSee(route($otherMenu));
            }
        }
        foreach (array_keys($this->fields()) as $field) {
            $page->assertSee('name="'.$field.'" type="password"', false);
        }

        $this->put(route('profile.password'), $this->fields())
            ->assertRedirect(route('profile.show'))->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Kata sandi berhasil diubah.');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check($this->new, $user->refresh()->password));
        $this->withCookie(session()->getName(), session()->getId());
        $success = $this->get(route('profile.show'))->assertOk()->assertSee('Kata sandi berhasil diubah.');
        $this->assertFalse(str_contains($success->getContent(), $this->new));

        $this->post(route('logout'));
        $this->assertGuest();
        $this->from(route('login'))->post('/login', ['email' => $user->email, 'password' => $this->current])
            ->assertRedirect(route('login'))->assertSessionHasErrors();
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => $this->new])
            ->assertRedirect(route($role.'.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_manipulasi_identitas_tidak_mengubah_akun_lain(): void
    {
        $user = $this->user('pasien');
        $other = $this->user('admin');
        $before = $other->password;
        $this->actingAs($user)->put(route('profile.password'), $this->fields() + [
            'id' => $other->id, 'user_id' => $other->id, 'role' => 'admin', 'email' => $other->email,
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($this->new, $user->refresh()->password));
        $this->assertSame('pasien', $user->role);
        $this->assertSame('pasien@example.test', $user->email);
        $this->assertSame($before, $other->refresh()->password);
    }

    public function test_kesalahan_per_kolom_tanpa_menyimpan_atau_menampilkan_kata_sandi(): void
    {
        $user = $this->user('dokter');
        $before = $user->password;
        $fields = [
            'current_password' => Str::random(16),
            'password' => strtolower(Str::random(14)),
            'password_confirmation' => $this->new,
        ];
        $this->actingAs($user)->from(route('profile.show'))->put(route('profile.password'), $fields)
            ->assertRedirect(route('profile.show'))->assertSessionHasErrors(array_keys($fields));
        foreach (array_keys($fields) as $field) {
            $this->assertFalse(session()->hasOldInput($field));
        }
        $response = $this->withCookie(session()->getName(), session()->getId())
            ->get(route('profile.show'))->assertOk()->assertSee('Kata sandi saat ini salah.')
            ->assertSee('Gunakan huruf besar, huruf kecil, dan angka.')
            ->assertSee('Konfirmasi kata sandi tidak cocok.');
        foreach ($fields as $field => $value) {
            $response->assertSee('id="'.$field.'-error"', false);
            $this->assertFalse(str_contains($response->getContent(), $value));
        }
        $this->assertSame($before, $user->refresh()->password);
    }

    public function test_validasi_input_kosong_lemah_sama_dan_tidak_valid(): void
    {
        $user = $this->user('admin');
        $before = $user->password;
        $url = route('profile.password');
        $this->actingAs($user)->put($url, [])->assertSessionHasErrors(array_keys($this->fields()));
        foreach (['Aa1', 'abcdefgh1', 'ABCDEFGH1', 'Abcdefghi', $this->current, $this->new.str_repeat('é', 30), []] as $invalid) {
            $this->put($url, ['password' => $invalid, 'password_confirmation' => $invalid] + $this->fields())
                ->assertSessionHasErrors('password');
        }
        foreach (['current_password', 'password_confirmation'] as $field) {
            $this->put($url, [$field => Str::random(15)] + $this->fields())->assertSessionHasErrors($field);
            $this->put($url, [$field => []] + $this->fields())->assertSessionHasErrors($field);
        }
        $this->assertSame($before, $user->refresh()->password);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $user = $this->user('admin');
        $before = $user->password;
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->put(route('profile.password'), $this->fields() + ['id' => $user->id])
            ->assertRedirect(route('login'));
        $this->assertSame($before, $user->refresh()->password);
    }
}
