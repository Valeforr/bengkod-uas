<?php

namespace App\Http\Controllers\Pasien;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\JadwalPeriksa;
use App\Models\Poli;
use App\Rules\TextByteLimit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PoliController extends Controller
{
    public function get()
    {
        $user = Auth::user();
        $polis = Poli::all();
        $jadwal = JadwalPeriksa::withWhereHas('dokter', fn ($query) => $query
            ->where('role', 'dokter')
            ->whereNotNull('id_poli'))
            ->get();

        return view('pasien.daftar', [
            'user' => $user,
            'polis' => $polis,
            'jadwals' => $jadwal,
        ]);
    }

    public function submit(Request $request)
    {
        $data = $request->validate([
            'id_poli' => ['required', 'integer', 'exists:poli,id'],
            'id_jadwal' => ['required', 'integer'],
            'tanggal_jadwal' => ['sometimes', 'date_format:Y-m-d'],
            'keluhan' => ['required', 'string', new TextByteLimit],
        ]);

        DB::transaction(function () use ($request, $data) {
            $jadwal = JadwalPeriksa::whereKey($data['id_jadwal'])
                ->whereHas('dokter', fn ($query) => $query
                    ->where('role', 'dokter')
                    ->where('id_poli', $data['id_poli']))
                ->lockForUpdate()
                ->first();

            if (! $jadwal) {
                throw ValidationException::withMessages([
                    'id_jadwal' => 'Jadwal tidak tersedia untuk poli yang dipilih.',
                ]);
            }

            $tanggal = $jadwal->tanggalTerdekat()->toDateString();
            if (isset($data['tanggal_jadwal']) && $data['tanggal_jadwal'] !== $tanggal) {
                throw ValidationException::withMessages([
                    'id_jadwal' => 'Tanggal praktik sudah berubah. Silakan pilih ulang jadwal.',
                ]);
            }

            $booking = [
                'id_pasien' => $request->user()->id,
                'id_jadwal' => $jadwal->id,
                'tanggal_jadwal' => $tanggal,
            ];
            $duplicate = ['id_jadwal' => 'Anda sudah terdaftar untuk jadwal dan tanggal ini.'];

            // Periksa setelah jadwal terkunci, sebelum mengalokasikan nomor antrean.
            if (DaftarPoli::where($booking)->exists()) {
                throw ValidationException::withMessages($duplicate);
            }

            $nomorTerakhir = $jadwal->daftarPolis()->max('no_antrian');

            try {
                DaftarPoli::create($booking + [
                    'keluhan' => $data['keluhan'],
                    'no_antrian' => ($nomorTerakhir ?? 0) + 1,
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                if (! DaftarPoli::where($booking)->lockForUpdate()->first()) {
                    throw $exception;
                }

                throw ValidationException::withMessages($duplicate);
            }
        });

        return redirect()
            ->back()
            ->with('message', 'Berhasil Mendaftar ke Poli')
            ->with('type', 'success');
    }
}
