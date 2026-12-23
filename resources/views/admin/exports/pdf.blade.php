<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $judul }}</title>
    <style>
        body { font: 10pt "DejaVu Sans", sans-serif; color: #1e293b; }
        h1 { font-size: 17pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #cbd5e1; padding: 7px; text-align: left; word-wrap: break-word; }
        th { background: #e2e8f0; }
        tr:nth-child(even) { background: #f8fafc; }
        .angka { text-align: right; }
    </style>
</head>
<body>
    <h1>{{ $judul }}</h1>
    <table>
        <thead>
            <tr>
                @foreach ($kolom as $nama)
                    <th>{{ $nama }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($baris as $data)
                <tr>
                    @foreach ($data as $i => $nilai)
                        <td @class(['angka' => is_int($nilai)])>
                            {{ $kolom[$i] === 'Harga' ? 'Rp '.number_format($nilai, 0, ',', '.') : ($nilai ?? '—') }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($kolom) }}">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
