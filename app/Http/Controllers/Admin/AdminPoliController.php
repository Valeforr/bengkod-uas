<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\TextByteLimit;
use Illuminate\Http\Request;
use App\Models\Poli;

class AdminPoliController extends Controller
{
    public function index()
    {
        $polis = Poli::all();
        return view('admin.polis.index', compact('polis'));
    }

    public function create()
    {
        return view('admin.polis.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_poli' => 'required|string|max:25',
            'keterangan' => ['nullable', 'string', new TextByteLimit],
        ]);

        Poli::create($validated);
        return redirect()->route('polis.index')->with('success', 'Poli berhasil di tambahkan')->with('type', 'success');
    }

    public function edit(string $id)
    {
        $poli = Poli::findOrFail($id);
        return view('admin.polis.edit', compact('poli'));
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_poli' => 'required|string|max:25',
            'keterangan' => ['nullable', 'string', new TextByteLimit],
        ]);

        $poli = Poli::findOrFail($id);
        $poli->update($validated);
        return redirect()->route('polis.index')->with('success', 'Polis berhasil di update');
    }

    public function destroy(string $id)
    {
        $poli = Poli::findOrFail($id);
        if ($poli->dokters()->exists()) {
            return back()->with('error', 'Data masih digunakan dan tidak dapat dihapus.');
        }

        $poli->delete();
        return redirect()->route('polis.index')->with('success', 'Polis Berhasil di hapus !');
    }
}
