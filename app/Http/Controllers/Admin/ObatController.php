<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Obat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ObatController extends Controller
{
    public function index()
    {
        $obats = Obat::all();
        return view('admin.obat.index', compact('obats'));
    }

    public function create()
    {
        return view('admin.obat.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama_obat' => 'required|string|max:255',
            'kemasan' => 'required|string|max:35',
            'harga' => 'required|integer|min:0|max:2147333647',
            'stok' => 'required|integer|min:0|max:4294967295',
        ]);

        Obat::create([
            'nama_obat' => $request->nama_obat,
            'kemasan' => $request->kemasan,
            'harga' => $request->harga,
            'stok' => $request->stok
        ]);

        return redirect()
            ->route('obat.index')
            ->with('message', 'Data Obat Berhasil dibuat')
            ->with('type', 'success');
    }

    public function edit(string $id)
    {
        $obat = Obat::findOrFail($id);
        return view('admin.obat.edit')->with([
            'obat' => $obat
        ]);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'nama_obat' => 'required|string|max:255',
            'kemasan' => 'nullable|string|max:35',
            'harga' => 'required|integer|min:0|max:2147333647',
            'stok_awal' => 'required|integer|min:0',
            'stok' => 'required|integer|min:0|max:4294967295',
        ]);

        DB::transaction(function () use ($id, $data) {
            $obat = Obat::lockForUpdate()->findOrFail($id);
            if ((int) $data['stok_awal'] !== (int) $obat->stok) {
                throw ValidationException::withMessages([
                    'stok' => 'Stok telah berubah. Muat ulang halaman sebelum menyimpan.',
                ]);
            }

            unset($data['stok_awal']);
            $obat->update($data);
        });

        return redirect()
            ->route('obat.index')
            ->with('message', 'Data Obat berhasil di edit')
            ->with('type', 'success');
    }

    public function destroy(string $id)
    {
        $obat = Obat::findOrFail($id);
        if ($obat->detailPeriksas()->exists()) {
            return back()->with('error', 'Data masih digunakan dan tidak dapat dihapus.');
        }

        $obat->delete();

        return redirect()
            ->route('obat.index')
            ->with('message', 'Data Obat berhasil di Hapus')
            ->with('type', 'success');
    }
}
