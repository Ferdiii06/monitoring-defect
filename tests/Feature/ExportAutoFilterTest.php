<?php

namespace Tests\Feature;

use App\Exports\FinalAssyExport;
use App\Exports\LogSystemExport;
use App\Exports\NameplateSettingsExport;
use App\Exports\PreAssyExport;
use App\Exports\RecentDefectsExport;
use App\Exports\ReworkHistoryExport;
use App\Models\ActivityLog;
use App\Models\Defect;
use App\Models\NameplateSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ExportAutoFilterTest extends TestCase
{
    use RefreshDatabase;

    private function assertExportHasAutoFilter(object $export, int $expectedRows, int $headerRow = 1): void
    {
        $raw = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'autofilter_' . Str::uuid() . '.xlsx';
        file_put_contents($tmp, $raw);

        $spreadsheet = IOFactory::load($tmp);
        @unlink($tmp);

        $sheet = $spreadsheet->getActiveSheet();
        $headings = $export->headings();
        $colCount = (isset($headings[0]) && is_array($headings[0])) ? count(end($headings)) : count($headings);
        $lastCol = Coordinate::stringFromColumnIndex($colCount);
        $expectedRange = "A{$headerRow}:{$lastCol}{$expectedRows}";

        $this->assertSame($expectedRange, $sheet->getAutoFilter()->getRange());
    }

    public function test_all_admin_data_exports_have_autofilter_on_header_to_last_row(): void
    {
        Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'conveyor'         => 'C1',
            'jenis_defect'     => 'INSER CIRCUIT',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
        ]);

        Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP2',
            'shift'            => '1A',
            'jenis_assy'       => 'Pre Assy',
            'jenis_defect'     => 'CORE',
            'jenis_sub_defect' => 'A.1 - FRAYING',
            'quantity'         => 1,
            'area_ditemukan'   => 'Cutting',
        ]);

        Defect::create([
            'waktu'            => now(),
            'waktu_in'         => now()->subMinutes(10),
            'waktu_out'        => now(),
            'durasi_rework_menit' => 10,
            'status_rework'    => 'CLOSE',
            'rework_group_id'  => Str::uuid()->toString(),
            'user_name'        => 'RW1',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'conveyor'         => 'C1',
            'jenis_defect'     => 'INSER CIRCUIT',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
        ]);

        ActivityLog::create([
            'waktu'        => now(),
            'user_name'    => 'ADMIN',
            'jenis_aksi'   => 'Test',
            'aktivitas'    => 'Test log',
            'ip_address'   => '127.0.0.1',
        ]);

        NameplateSetting::create([
            'name'    => 'Test NP',
            'set'     => 'SET-1',
            'carline' => 'C1',
        ]);

        $req = new Request();

        $this->assertExportHasAutoFilter(new FinalAssyExport($req), 2);
        $this->assertExportHasAutoFilter(new PreAssyExport($req), 2);
        $this->assertExportHasAutoFilter(new ReworkHistoryExport($req), 6, 5);
        $this->assertExportHasAutoFilter(new RecentDefectsExport($req), 3);
        $this->assertExportHasAutoFilter(new LogSystemExport($req), 2);
        $this->assertExportHasAutoFilter(new NameplateSettingsExport(), 3, 2);
    }
}
