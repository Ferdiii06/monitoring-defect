<?php

namespace Tests\Feature;

use App\Exports\FinalAssyExport;
use App\Exports\PreAssyExport;
use App\Models\Defect;
use App\Services\DefectPhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use Tests\TestCase;

class DefectPhotoExportTest extends TestCase
{
    use RefreshDatabase;

    private function createDefect(string $assy, int $photoCount = 0, ?int $secondsAgo = 0): Defect
    {
        $defect = Defect::create([
            'waktu'            => now()->subSeconds($secondsAgo),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => $assy,
            'jenis_mobil'      => $assy === 'Final Assy' ? 'TOYOTA' : null,
            'conveyor'         => $assy === 'Final Assy' ? 'C1' : null,
            'jenis_defect'     => $assy === 'Final Assy' ? 'INSER CIRCUIT' : 'CORE',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => $assy === 'Final Assy' ? 'CK' : 'Cutting',
            'ditemukan_oleh'   => $assy === 'Pre Assy' ? 'Inspektor' : null,
        ]);

        if ($photoCount > 0) {
            $service = app(DefectPhotoService::class);
            for ($i = 0; $i < $photoCount; $i++) {
                $service->store(UploadedFile::fake()->image("p{$i}.jpg", 400, 300), $defect);
            }
        }

        return $defect;
    }

    private function loadExportSheet(object $export)
    {
        $raw = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'photo_exp_' . Str::uuid() . '.xlsx';
        file_put_contents($tmp, $raw);

        $spreadsheet = IOFactory::load($tmp);
        @unlink($tmp);

        return $spreadsheet->getActiveSheet();
    }

    public function test_export_with_zero_photos_has_zero_count_and_no_drawings(): void
    {
        Storage::fake('local');
        $this->createDefect('Final Assy', 0);

        $export = new FinalAssyExport(new Request());
        $headings = $export->headings();

        $this->assertSame('No Nameplate', $headings[17]);
        $this->assertSame(['Jumlah Foto', 'Foto 1', 'Foto 2', 'Foto 3'], array_slice($headings, 18));

        $sheet = $this->loadExportSheet($export);
        $this->assertSame(0, $sheet->getCell('S2')->getValue());
        $this->assertCount(0, $sheet->getDrawingCollection());
    }

    public function test_final_and_pre_assy_exports_embed_drawings_for_one_two_three_photos(): void
    {
        Storage::fake('local');

        $this->createDefect('Final Assy', 3, 30);
        $this->createDefect('Final Assy', 2, 20);
        $this->createDefect('Final Assy', 1, 10);
        $this->createDefect('Final Assy', 0, 5);

        $faExport = new FinalAssyExport(new Request());
        $faSheet = $this->loadExportSheet($faExport);
        // Ordered by waktu desc: row 2 = 0 photos, row 3 = 1 photo, row 4 = 2 photos, row 5 = 3 photos
        $this->assertSame(0, $faSheet->getCell('S2')->getValue());
        $this->assertSame(1, $faSheet->getCell('S3')->getValue());
        $this->assertSame(2, $faSheet->getCell('S4')->getValue());
        $this->assertSame(3, $faSheet->getCell('S5')->getValue());

        $drawings = $faSheet->getDrawingCollection();
        $this->assertCount(6, $drawings);
        foreach ($faExport->drawings() as $drawing) {
            $this->assertSame(BaseDrawing::EDIT_AS_TWOCELL, $drawing->getEditAs());
        }
        $this->assertSame(68.0, (float) $faSheet->getRowDimension(5)->getRowHeight());
        $this->assertNotEquals(68.0, (float) $faSheet->getRowDimension(2)->getRowHeight());

        // Pre Assy
        $this->createDefect('Pre Assy', 2, 10);
        $paExport = new PreAssyExport(new Request());
        $paHeadings = $paExport->headings();
        $this->assertSame(['Jumlah Foto', 'Foto 1', 'Foto 2', 'Foto 3'], array_slice($paHeadings, 14));

        $paSheet = $this->loadExportSheet($paExport);
        $this->assertSame(2, $paSheet->getCell('O2')->getValue());
        $this->assertCount(2, $paSheet->getDrawingCollection());
    }

    public function test_missing_thumbnail_on_disk_does_not_fail_export(): void
    {
        Storage::fake('local');
        $defect = $this->createDefect('Final Assy', 2);
        $firstThumb = $defect->photos()->first()->thumb_path;
        Storage::disk('local')->delete($firstThumb);

        $sheet = $this->loadExportSheet(new FinalAssyExport(new Request()));
        $this->assertSame(2, $sheet->getCell('S2')->getValue());
        $this->assertCount(1, $sheet->getDrawingCollection());
    }

    public function test_exceeding_max_photo_rows_skips_drawings_and_writes_note(): void
    {
        Storage::fake('local');

        $this->createDefect('Final Assy', 1, 30);
        $this->createDefect('Final Assy', 1, 20);
        $this->createDefect('Final Assy', 1, 10);

        $limitedExport = new class(new Request()) extends FinalAssyExport {
            public const EXPORT_MAX_PHOTO_ROWS = 2;
        };

        $sheet = $this->loadExportSheet($limitedExport);
        $this->assertCount(0, $sheet->getDrawingCollection());
        $this->assertSame(1, $sheet->getCell('S2')->getValue());
        $this->assertSame(1, $sheet->getCell('S3')->getValue());
        $this->assertSame(1, $sheet->getCell('S4')->getValue());
        $this->assertStringContainsString('Foto tidak disertakan', (string) $sheet->getCell('T2')->getValue());
        $this->assertStringContainsString('Persempit filter tanggal', (string) $sheet->getCell('T2')->getValue());
    }
}
