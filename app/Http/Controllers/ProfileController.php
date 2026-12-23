<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password'],
            'password' => [...User::passwordRules(), 'different:current_password'],
            'password_confirmation' => ['bail', 'required', 'string', 'same:password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini.',
            'current_password.string' => 'Kata sandi saat ini tidak valid.',
            'current_password.current_password' => 'Kata sandi saat ini salah.',
            'password.required' => 'Masukkan kata sandi baru.',
            'password.string' => 'Kata sandi baru tidak valid.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.regex' => 'Gunakan huruf besar, huruf kecil, dan angka.',
            'password_confirmation.required' => 'Ulangi kata sandi baru.',
            'password_confirmation.string' => 'Konfirmasi kata sandi tidak valid.',
            'password_confirmation.same' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = $request->user();
        $user->password = Hash::make($data['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();
        $request->session()->regenerate(true);

        return redirect()->route('profile.show')->with('success', 'Kata sandi berhasil diubah.');
    }
}
