<x-layouts.app title="Riwayat Pendaftaran">
    <h2 class="text-2xl font-bold text-slate-800 mb-6">Riwayat Pendaftaran</h2>

    <div class="card bg-base-100 shadow-md rounded-2xl border">
        <div class="overflow-x-auto">
            <table class="table table-zebra w-full">
                <thead class="bg-slate-100 text-slate-500 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-6 py-4">Poli</th>
                        <th class="px-6 py-4">Dokter</th>
                        <th class="px-6 py-4">Tanggal Jadwal</th>
                        <th class="px-6 py-4">No. Antrean</th>
                        <th class="px-6 py-4">Status</th>
                        <th class="px-6 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($riwayat as $daftar)
                        @php($dokter = $daftar->jadwalPeriksa->dokter)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-6 py-4 font-semibold text-slate-800">{{ $dokter->poli?->nama_poli ?? '—' }}</td>
                            <td class="px-6 py-4">{{ $dokter->nama }}</td>
                            <td class="px-6 py-4">{{ $daftar->tanggal_jadwal?->format('d/m/Y') ?? 'Tanggal tidak tercatat' }}</td>
                            <td class="px-6 py-4">{{ $daftar->no_antrian }}</td>
                            <td class="px-6 py-4">
                                @if ($daftar->periksas_exists)
                                    <span class="badge bg-green-100 text-green-700 border-green-200 whitespace-nowrap">Sudah Diperiksa</span>
                                @else
                                    <span class="badge bg-amber-100 text-amber-700 border-amber-200 whitespace-nowrap">Belum Diperiksa</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if ($daftar->periksas_exists)
                                    <a href="{{ route('pasien.riwayat.show', $daftar) }}"
                                       class="btn btn-sm bg-blue-500 hover:bg-blue-600 text-white border-none rounded-lg px-4">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-14 text-slate-400">Belum ada riwayat pendaftaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $riwayat->links() }}</div>
</x-layouts.app>
