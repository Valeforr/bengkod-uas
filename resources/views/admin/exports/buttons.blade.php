<a href="{{ route('admin.export', [$jenis, 'xlsx']) }}"
   class="inline-flex items-center gap-2 px-4 py-2.5 bg-green-700 hover:bg-green-800 text-white rounded-xl text-sm font-semibold transition">
    <i class="fas fa-file-excel"></i> Excel
</a>
<a href="{{ route('admin.export', [$jenis, 'pdf']) }}"
   class="inline-flex items-center gap-2 px-4 py-2.5 bg-red-600 hover:bg-red-700 text-white rounded-xl text-sm font-semibold transition">
    <i class="fas fa-file-pdf"></i> PDF
</a>
