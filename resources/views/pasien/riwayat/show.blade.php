<x-layouts.app title="Detail Pemeriksaan">
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('pasien.riwayat.index') }}" aria-label="Kembali ke riwayat"
           class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-slate-100 text-slate-500 hover:bg-slate-200 transition">
            <i class="fas fa-arrow-left text-sm"></i>
        </a>
        <h2 class="text-2xl font-bold text-slate-800">Detail Pemeriksaan</h2>
    </div>

    @php($dokter = $pendaftaran->jadwalPeriksa->dokter)
    <div class="card bg-base-100 shadow-sm rounded-2xl border border-slate-200">
        <div class="px-6 py-4 border-b border-slate-200">
            <h3 class="font-bold text-slate-800">{{ $dokter->poli?->nama_poli ?? '—' }} · {{ $dokter->nama }}</h3>
            <p class="text-sm text-slate-500 mt-1">
                Jadwal {{ $pendaftaran->tanggal_jadwal?->format('d/m/Y') ?? '— (Tanggal tidak tercatat)' }}
                · Antrean {{ $pendaftaran->no_antrian }}
            </p>
        </div>
        @foreach ($pendaftaran->periksas as $periksa)
            <div class="px-6 py-5 text-sm">
                <h3 class="font-semibold text-slate-800 mb-2">Catatan Dokter</h3>
                <p class="whitespace-pre-line break-words text-slate-700">{{ $periksa->catatan ?? 'Tidak ada catatan.' }}</p>
                <h3 class="font-semibold text-slate-800 mt-5 mb-2">Resep Obat</h3>
                <ul class="text-slate-700">
                    @forelse ($periksa->detailPeriksas as $detail)
                        <li class="py-1">{{ $detail->obat->nama_obat }}</li>
                    @empty
                        <li>Tidak ada resep obat.</li>
                    @endforelse
                </ul>
            </div>
            <div class="flex justify-between gap-3 px-6 py-4 border-t border-slate-200 font-bold text-slate-800">
                <span>Total Biaya Pemeriksaan</span>
                <span>Rp {{ number_format($periksa->biaya_periksa, 0, ',', '.') }}</span>
            </div>
        @endforeach
    </div>
</x-layouts.app>
