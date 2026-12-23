<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:255', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'login:'.hash('sha256', Str::lower($credentials['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
            ])->status(429);
        }

        if (Auth::attempt($credentials)) {
            RateLimiter::clear($key);
            // SessionGuard regenerates the session on successful authentication.
            $user = Auth::user();
            $request->session()->put(
                'password_hash_'.Auth::getDefaultDriver(),
                Auth::guard()->hashPasswordForCookie($user->getAuthPassword())
            );

            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } else if ($user->role === 'dokter') {
                return redirect()->route('dokter.dashboard');
            } else {
                return redirect()->route('pasien.dashboard');
            }
        }

        RateLimiter::hit($key, 60);

        return back()->withErrors(['email' => 'Email atau password salah']);
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'no_ktp' => 'required|digits_between:1,16|unique:users,no_ktp',
            'no_hp' => 'required|digits_between:1,15',
            'email' => 'required|string|max:255|email|unique:users,email',
            'password' => [...User::passwordRules(), 'confirmed'],
        ]);

        $patient = new User($request->only('nama', 'alamat', 'no_ktp', 'no_hp', 'email', 'password'));
        $patient->role = 'pasien';

        DB::transaction(function () use ($patient) {
            throw_unless($patient->save(), RuntimeException::class, 'Pendaftaran pasien gagal.');

            // Gunakan ID yang dialokasikan database untuk akun ini.
            $patient->no_rm = now()->format('Ym').'-'.str_pad((string) $patient->id, 3, '0', STR_PAD_LEFT);
            try {
                throw_unless($patient->save(), RuntimeException::class, 'Pendaftaran pasien gagal.');
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages([
                    'no_rm' => 'Nomor rekam medis tidak tersedia. Hubungi petugas pendaftaran.',
                ]);
            }
        });

        return redirect()->route('login')->with('success', 'Registrasi berhasil! Silakan login.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
