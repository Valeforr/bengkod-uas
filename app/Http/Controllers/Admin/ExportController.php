<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AdminDataExport;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function download(string $jenis, string $format): Response
    {
        $export = new AdminDataExport($jenis);
        $filename = "data-{$jenis}.{$format}";

        $response = $format === 'xlsx'
            ? Excel::download($export, $filename)
            : Pdf::loadView('admin.exports.pdf', [
                'judul' => 'Data '.ucfirst($jenis),
                'kolom' => $export->headings(),
                'baris' => $export->query()->lazy()->map($export->map(...)),
            ])->download($filename);

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
