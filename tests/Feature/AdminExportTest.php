<?php

namespace Tests\Feature;

use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AdminExportTest extends TestCase
{
    private User $admin;

    private const HEADINGS = [
        'dokter' => ['Nama Dokter', 'Poli'],
        'pasien' => ['Nomor Rekam Medis', 'Nama Pasien'],
        'obat' => ['Nama Obat', 'Kemasan', 'Harga', 'Stok'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate')->assertExitCode(0);
        $this->withoutVite();
        $this->admin = $this->user('admin', 'Admin Uji');
    }

    private function user(string $role, string $nama, array $attributes = []): User
    {
        return User::forceCreate($attributes + [
            'nama' => $nama, 'role' => $role, 'email' => $role.'@example.test',
            'password' => 'uji-sintetis', 'remember_token' => 'TOKEN-RAHASIA',
            'no_ktp' => 'KTP-RAHASIA', 'alamat' => 'ALAMAT-RAHASIA', 'no_hp' => 'HP-RAHASIA',
        ]);
    }

    private function seedExports(): void
    {
        $poli = Poli::create(['nama_poli' => '+Poli Umum']);
        $this->user('dokter', '=1+2', ['id_poli' => $poli->id]);
        $this->user('pasien', '@Pasien Uji', ['no_rm' => '000123']);
        Obat::create(['nama_obat' => '-Obat Uji', 'kemasan' => '=2+3', 'harga' => 12500, 'stok' => 0]);
    }

    private function readXlsx(string $jenis): array
    {
        $response = $this->get(route('admin.export', [$jenis, 'xlsx']))
            ->assertOk()->assertDownload("data-{$jenis}.xlsx");
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $book = null;
        $path = $response->baseResponse->getFile()->getPathname();
        try {
            $book = (new Xlsx)->load($path);
            $sheet = $book->getActiveSheet();
            foreach ($sheet->getCoordinates() as $coordinate) {
                $cell = $sheet->getCell($coordinate);
                $this->assertNotSame(DataType::TYPE_FORMULA, $cell->getDataType());
                if (is_string($cell->getValue())) {
                    $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
                }
            }

            return $sheet->toArray(null, false, false);
        } finally {
            $book?->disconnectWorksheets();
            unlink($path);
        }
    }

    private function readPdf(string $jenis): string
    {
        $response = $this->get(route('admin.export', [$jenis, 'pdf']))
            ->assertOk()->assertDownload("data-{$jenis}.pdf")
            ->assertHeader('content-type', 'application/pdf');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $pdf = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $process = new Process(['pdftotext', '-layout', '-', '-']);
        $process->setInput($pdf)->mustRun();

        return preg_replace('/\s+/u', ' ', $process->getOutput());
    }

    public function test_xlsx_berisi_kolom_terpilih_teks_literal_dan_angka(): void
    {
        $this->seedExports();
        $this->actingAs($this->admin);
        $this->assertSame([self::HEADINGS['dokter'], ['=1+2', '+Poli Umum']], $this->readXlsx('dokter'));
        $this->assertSame([self::HEADINGS['pasien'], ['000123', '@Pasien Uji']], $this->readXlsx('pasien'));
        $this->assertSame([self::HEADINGS['obat'], ['-Obat Uji', '=2+3', 12500, 0]], $this->readXlsx('obat'));
    }

    public function test_pdf_memuat_data_sesuai_jenis_dan_harga_rupiah(): void
    {
        $this->seedExports();
        $this->actingAs($this->admin);
        $expected = [
            'dokter' => '=1+2 +Poli Umum',
            'pasien' => '000123 @Pasien Uji',
            'obat' => '-Obat Uji =2+3 Rp 12.500 0',
        ];
        foreach ($expected as $jenis => $row) {
            $text = $this->readPdf($jenis);
            $this->assertStringContainsString(implode(' ', self::HEADINGS[$jenis]), $text);
            $this->assertStringContainsString($row, $text);
            foreach (array_diff($expected, [$row]) as $other) {
                $this->assertStringNotContainsString($other, $text);
            }
            $this->assertDoesNotMatchRegularExpression('/RAHASIA|Admin Uji|example\.test|password|token|\$2y\$/i', $text);
        }
    }

    public function test_data_kosong_tetap_menghasilkan_berkas_dengan_judul_kolom(): void
    {
        $this->actingAs($this->admin);
        foreach (self::HEADINGS as $jenis => $headings) {
            $this->assertSame([$headings], $this->readXlsx($jenis));
            $text = $this->readPdf($jenis);
            $this->assertStringContainsString(implode(' ', $headings), $text);
            $this->assertStringContainsString('Belum ada data.', $text);
        }
    }

    public function test_seluruh_unduhan_menolak_tamu_dokter_dan_pasien(): void
    {
        foreach ([null, $this->user('dokter', 'D'), $this->user('pasien', 'P')] as $user) {
            if ($user) {
                $this->flushSession()->actingAs($user);
            }
            foreach (array_keys(self::HEADINGS) as $jenis) {
                foreach (['xlsx', 'pdf'] as $format) {
                    $response = $this->get(route('admin.export', [$jenis, $format]));
                    $user ? $response->assertForbidden() : $response->assertRedirect(route('login'));
                }
            }
        }
    }

    public function test_tombol_ekspor_dan_pembatasan_jenis_berkas(): void
    {
        $this->seedExports();
        $this->actingAs($this->admin);
        foreach (array_keys(self::HEADINGS) as $jenis) {
            $this->get(route($jenis.'.index'))->assertOk()
                ->assertSee(route('admin.export', [$jenis, 'xlsx']))
                ->assertSee(route('admin.export', [$jenis, 'pdf']));
        }
        $this->get('/admin/admin/export/pdf')->assertNotFound();
        $this->get('/admin/obat/export/csv')->assertNotFound();
    }
}
