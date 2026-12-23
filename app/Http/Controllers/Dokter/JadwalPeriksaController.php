<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JadwalPeriksaController extends Controller
{
    public function index(){
        $dokter = Auth::user();
        $jadwalPeriksas = $dokter->jadwalPeriksas()->orderBy('hari')->get();
        return view('dokter.jadwal-periksa.index', compact('jadwalPeriksas'));
    }

    public function create(){
        return view('dokter.jadwal-periksa.create');
    }

    public function store(Request $request){
        Auth::user()->jadwalPeriksas()->create($this->validatedSchedule($request));

        return redirect()->route('jadwal-periksa.index')
            ->with('message', 'Data Berhasil di Simpan')
            ->with('type', 'success');
    }

    public function edit($id){
        $jadwalPeriksa = Auth::user()->jadwalPeriksas()->findOrFail($id);
        return view('dokter.jadwal-periksa.edit', compact('jadwalPeriksa'));
    }

    public function update(Request $request, string $id){
        $jadwalPeriksa = Auth::user()->jadwalPeriksas()->findOrFail($id);
        $jadwalPeriksa->update($this->validatedSchedule($request));

        return redirect()->route('jadwal-periksa.index')
            ->with('message', 'Berhasil Melakukan Update Data')
            ->with('type', 'success');
    }

    public function destroy(string $id){
        $jadwalPeriksa = Auth::user()->jadwalPeriksas()->findOrFail($id);
        if ($jadwalPeriksa->daftarPolis()->exists()) {
            return back()->with('error', 'Data masih digunakan dan tidak dapat dihapus.');
        }

        $jadwalPeriksa->delete();

        return redirect()->route('jadwal-periksa.index')
            ->with('message', 'Berhasil Melakukan Hapus Data')
            ->with('type', 'success');
    }

    private function validatedSchedule(Request $request): array
    {
        return $request->validate([
            'hari' => ['required', 'string', Rule::in(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'])],
            'jam_mulai' => ['required', 'date_format:H:i,H:i:s'],
            'jam_selesai' => ['required', 'date_format:H:i,H:i:s', 'after:jam_mulai'],
        ]);
    }
}
