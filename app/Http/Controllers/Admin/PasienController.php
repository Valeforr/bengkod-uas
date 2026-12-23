<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasienController extends Controller
{
    public function index()
    {
        $pasiens = User::where('role', 'pasien')->with('poli')->get();
        return view('admin.pasien.index', compact('pasiens'));
    }

    public function create()
    {
        return view('admin.pasien.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'no_ktp' => 'required|string|max:16|unique:users,no_ktp',
            'no_hp' => 'required|string|max:15',
            'email' => 'required|string|max:255|email|unique:users,email',
            'password' => User::passwordRules(),
        ]);

        User::create([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'no_ktp' => $request->no_ktp,
            'no_hp' => $request->no_hp,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'pasien',
        ]);

        return redirect()->route('pasien.index')->with('message', 'Data Pasien berhasil di Tambah>')->with('type', 'success');
    }

    public function edit(User $pasien)
    {
        abort_unless($pasien->role === 'pasien', 404);

        return view('admin.pasien.edit', compact('pasien'));
    }

    public function update(Request $request, User $pasien)
    {
        abort_unless($pasien->role === 'pasien', 404);

        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'no_ktp' => 'required|string|max:16|unique:users,no_ktp,' . $pasien->id,
            'no_hp' => 'required|string|max:15',
            'email' => 'required|string|max:255|email|unique:users,email,' . $pasien->id,
            'password' => User::passwordRules(false),
        ]);

        $updateData = [
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'no_ktp' => $request->no_ktp,
            'no_hp' => $request->no_hp,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $pasien->password = Hash::make($request->password);
            $pasien->setRememberToken(Str::random(60));
        }

        $pasien->update($updateData);

        return redirect()
            ->route('pasien.index')
            ->with('message', 'Data Pasien berhasil di Ubah>')
            ->with('type', 'success');
    }

    public function destroy(User $pasien)
    {
        abort_unless($pasien->role === 'pasien', 404);

        if (\App\Models\DaftarPoli::where('id_pasien', $pasien->id)->exists()) {
            return back()->with('error', 'Data masih digunakan dan tidak dapat dihapus.');
        }

        $pasien->delete();
        return redirect()
            ->route('pasien.index')
            ->with('message', 'Data Pasien berhasil dihapus')
            ->with('type', 'success');
    }
}
