<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\DaftarPoli;
use App\Models\Obat;
use App\Rules\TextByteLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriksaPasienController extends Controller
{
    private const BIAYA_DASAR = 150000;

    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'periksas'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function create($id)
    {
        $pendaftaran = DaftarPoli::findOrFail($id);
        $this->pastikanDokterPemilik($pendaftaran);

        if ($pendaftaran->periksas()->exists()) {
            return redirect()->route('periksa-pasien.index')
                ->with('type', 'error')
                ->with('message', 'Pasien sudah diperiksa untuk pendaftaran ini.');
        }

        $obats = Obat::where('stok', '>', 0)->get();

        return view('dokter.periksa-pasien.create', [
            'obats' => $obats,
            'id' => $pendaftaran->id,
            'biayaDasar' => self::BIAYA_DASAR,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_daftar_poli' => ['required', 'integer', 'min:1', 'exists:daftar_poli,id'],
            'obat_json' => ['nullable', 'string', 'json'],
            'catatan' => ['nullable', 'string', new TextByteLimit],
        ], [
            'id_daftar_poli.*' => 'Pendaftaran pasien tidak valid.',
            'obat_json.*' => 'Format resep tidak valid.',
            'catatan.string' => 'Catatan harus berupa teks.',
        ]);

        $obatIds = $this->validasiResep($data['obat_json'] ?? '[]');

        DB::transaction(function () use ($data, $obatIds) {
            // Kunci pendaftaran sebelum mengecek pemeriksaan yang sudah tersimpan.
            $pendaftaran = DaftarPoli::lockForUpdate()->findOrFail($data['id_daftar_poli']);
            $this->pastikanDokterPemilik($pendaftaran);

            if ($pendaftaran->periksas()->exists()) {
                throw ValidationException::withMessages([
                    'id_daftar_poli' => 'Pasien sudah diperiksa untuk pendaftaran ini.',
                ]);
            }

            $obats = Obat::whereKey($obatIds)->orderBy('id')->lockForUpdate()->get();
            if ($obats->count() !== count($obatIds)) {
                throw ValidationException::withMessages(['obat_json' => 'Obat tidak ditemukan.']);
            }

            foreach ($obats as $obat) {
                if ($obat->stok < 1) {
                    throw ValidationException::withMessages([
                        'obat_json' => "Stok {$obat->nama_obat} tidak mencukupi.",
                    ]);
                }
            }

            $total = self::BIAYA_DASAR + $obats->sum('harga');
            if ($obats->contains(fn ($obat) => $obat->harga < 0) || $total > 2147483647) {
                throw ValidationException::withMessages(['obat_json' => 'Harga obat atau total biaya tidak valid.']);
            }

            $periksa = $pendaftaran->periksas()->create([
                'tgl_periksa' => now(),
                'catatan' => $data['catatan'] ?? null,
                'biaya_periksa' => $total,
            ]);

            foreach ($obats as $obat) {
                $periksa->detailPeriksas()->create(['id_obat' => $obat->id]);
                $obat->decrement('stok');
            }
        });

        return redirect()->route('periksa-pasien.index')
            ->with('message', 'Data periksa berhasil disimpan.');
    }

    private function pastikanDokterPemilik(DaftarPoli $pendaftaran): void
    {
        $jadwal = $pendaftaran->jadwalPeriksa()->sharedLock()->firstOrFail();
        abort_unless($jadwal->id_dokter === Auth::id(), 403);
    }

    private function validasiResep(string $json): array
    {
        $resep = json_decode($json);
        if (! is_array($resep)) {
            throw ValidationException::withMessages(['obat_json' => 'Resep harus berupa daftar ID obat.']);
        }

        $ids = [];
        foreach ($resep as $id) {
            // Nilai dari elemen select berupa string angka.
            if ((! is_int($id) && ! is_string($id)) || ! ctype_digit((string) $id)
                || ! filter_var($id, FILTER_VALIDATE_INT)) {
                throw ValidationException::withMessages(['obat_json' => 'ID obat tidak valid.']);
            }

            if (isset($ids[$id])) {
                throw ValidationException::withMessages(['obat_json' => 'Obat tidak boleh dipilih dua kali.']);
            }

            $ids[$id] = (int) $id;
        }

        return array_values($ids);
    }
}
