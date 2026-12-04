<?php

namespace Tests\Feature;

use App\Exports\FinalAssyExport;
use App\Models\Defect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Tests\TestCase;

class FinalAssyExportNameplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_final_assy_export_includes_raw_no_nameplate_as_text_and_handles_empty_and_zero_defect(): void
    {
        $withLeadingZeros = Defect::create([
            'waktu'            => now()->subMinutes(4),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'conveyor'         => 'C1',
            'jenis_defect'     => 'INSER CIRCUIT',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
            'nameplate_lama'   => '0008',
        ]);

        $withDoubleSpace = Defect::create([
            'waktu'            => now()->subMinutes(3),
            'user_name'        => 'OP2',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'conveyor'         => 'C1',
            'jenis_defect'     => 'INSER CIRCUIT',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
            'nameplate_lama'   => '82111VU020  A2607060008',
        ]);

        $withEmpty = Defect::create([
            'waktu'            => now()->subMinutes(2),
            'user_name'        => 'OP3',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'conveyor'         => 'C1',
            'jenis_defect'     => 'INSER CIRCUIT',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
            'nameplate_lama'   => '   ',
        ]);

        $zeroDefect = Defect::create([
            'waktu'            => now()->subMinute(),
            'user_name'        => 'OP4',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'conveyor'         => 'C1',
            'jenis_defect'     => 'Zero Defect',
            'jenis_sub_defect' => '-',
            'quantity'         => 0,
            'nameplate_lama'   => '0009',
        ]);

        $export = new FinalAssyExport(new Request());
        $headings = $export->headings();

        $this->assertSame('No Nameplate', end($headings));
        $this->assertSame('No Nameplate', $headings[17]);

        $this->assertSame('0008', $export->map($withLeadingZeros)[17]);
        $this->assertSame('82111VU020  A2607060008', $export->map($withDoubleSpace)[17]);
        $this->assertSame('-', $export->map($withEmpty)[17]);
        $this->assertSame('-', $export->map($zeroDefect)[17]);

        // Verify actual XLSX cell type, format, and preserved string value
        $raw = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fa_np_' . Str::uuid() . '.xlsx';
        file_put_contents($tmp, $raw);

        $spreadsheet = IOFactory::load($tmp);
        @unlink($tmp);

        $sheet = $spreadsheet->getActiveSheet();
        // Ordered by waktu desc: row 2 = zeroDefect, row 3 = withEmpty, row 4 = withDoubleSpace, row 5 = withLeadingZeros
        $this->assertSame('-', $sheet->getCell('R2')->getValue());
        $this->assertSame('-', $sheet->getCell('R3')->getValue());
        $this->assertSame('82111VU020  A2607060008', $sheet->getCell('R4')->getValue());
        $this->assertSame('0008', $sheet->getCell('R5')->getValue());

        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('R5')->getDataType());
        $this->assertSame(NumberFormat::FORMAT_TEXT, $sheet->getCell('R5')->getStyle()->getNumberFormat()->getFormatCode());
    }
}
