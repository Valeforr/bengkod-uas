<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use Illuminate\Support\Facades\Auth;

class RiwayatController extends Controller
{
    public function index()
    {
        $riwayat = DaftarPoli::where('id_pasien', Auth::id())
            ->with('jadwalPeriksa.dokter.poli')
            ->withExists('periksas')
            ->latest()
            ->orderByDesc('id')
            ->paginate(15);

        return view('pasien.riwayat.index', compact('riwayat'));
    }

    public function show($id)
    {
        $pendaftaran = DaftarPoli::where('id_pasien', Auth::id())
            ->whereHas('periksas')
            ->with(['jadwalPeriksa.dokter.poli', 'periksas.detailPeriksas.obat'])
            ->findOrFail($id);

        return view('pasien.riwayat.show', compact('pendaftaran'));
    }
}
