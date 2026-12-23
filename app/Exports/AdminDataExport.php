<?php

namespace App\Exports;

use App\Models\Obat;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class AdminDataExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithCustomValueBinder, WithStrictNullComparison, ShouldAutoSize
{
    public function __construct(private readonly string $jenis) {}

    public function query(): Builder
    {
        return match ($this->jenis) {
            'dokter' => User::select('nama', 'id_poli')->where('role', 'dokter')
                ->with('poli:id,nama_poli')->orderBy('nama')->orderBy('id'),
            'pasien' => User::select('no_rm', 'nama')->where('role', 'pasien')
                ->orderBy('nama')->orderBy('id'),
            'obat' => Obat::select('nama_obat', 'kemasan', 'harga', 'stok')
                ->orderBy('nama_obat')->orderBy('id'),
        };
    }

    public function headings(): array
    {
        return match ($this->jenis) {
            'dokter' => ['Nama Dokter', 'Poli'],
            'pasien' => ['Nomor Rekam Medis', 'Nama Pasien'],
            'obat' => ['Nama Obat', 'Kemasan', 'Harga', 'Stok'],
        };
    }

    public function map(mixed $row): array
    {
        return match ($this->jenis) {
            'dokter' => [$row->nama, $row->poli?->nama_poli],
            'pasien' => [$row->no_rm, $row->nama],
            'obat' => [$row->nama_obat, $row->kemasan, (int) $row->harga, (int) $row->stok],
        };
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        // Keep text literal, including formula prefixes and leading zeroes in medical record numbers.
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
