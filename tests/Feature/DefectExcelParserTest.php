<?php

namespace Tests\Feature;

use App\Exports\Sheets\FinalAssyTemplateSheet;
use App\Exports\Sheets\PreAssyTemplateSheet;
use App\Models\AreaDitemukan;
use App\Models\Carline;
use App\Models\CarType;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\FinalAssyInspectType;
use App\Models\PreAssyMachine;
use App\Models\SubDefectType;
use App\Services\DefectExcelParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DefectExcelParserTest extends TestCase
{
    use RefreshDatabase;

    protected function makeWorkbook(array $finalRows = [], array $preRows = [], ?array $finalHeaders = null, ?array $preHeaders = null): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Final Assy');
        $sheet1->fromArray($finalHeaders ?? FinalAssyTemplateSheet::HEADERS, null, 'A1');
        if (!empty($finalRows)) {
            $sheet1->fromArray($finalRows, null, 'A2');
            foreach ($finalRows as $idx => $r) {
                if (is_string($r[1] ?? null)) {
                    $sheet1->setCellValueExplicit('B' . ($idx + 2), $r[1], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Pre Assy');
        $sheet2->fromArray($preHeaders ?? PreAssyTemplateSheet::HEADERS, null, 'A1');
        if (!empty($preRows)) {
            $sheet2->fromArray($preRows, null, 'A2');
        }

        $path = tempnam(sys_get_temp_dir(), 'parser_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    protected function seedMaster(): array
    {
        $mazda = CarType::create(['name' => 'MAZDA']);
        $toyota = CarType::create(['name' => 'TOYOTA']);
        $ab6 = Carline::create(['name' => 'AB6', 'car_type_id' => $mazda->id, 'jenis_assy' => 'Final Assy']);
        $avanza = Carline::create(['name' => 'AVANZA', 'car_type_id' => $toyota->id, 'jenis_assy' => 'Final Assy']);
        $k15 = Carline::create(['name' => 'K15', 'car_type_id' => $toyota->id, 'jenis_assy' => 'Pre Assy']);

        $fit = FinalAssyInspectType::create(['name' => '67120 - AB6 EXTEND LHD']);

        $df = DefectType::create(['name' => 'Terdapat Cacat', 'type' => 'Final Assy']);
        $subF = SubDefectType::create(['defect_type_id' => $df->id, 'name' => 'Scratch']);

        $dp = DefectType::create(['name' => 'Crimping', 'type' => 'Pre Assy']);
        $subP = SubDefectType::create(['defect_type_id' => $dp->id, 'name' => 'Insulation']);

        AreaDitemukan::firstOrCreate(['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY], ['is_active' => true]);
        AreaDitemukan::firstOrCreate(['name' => 'INACTIVE_FA', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY], ['is_active' => false]);
        AreaDitemukan::firstOrCreate(['name' => 'Cutting', 'kategori' => AreaDitemukan::KATEGORI_PRE_ASSY], ['is_active' => true]);

        PreAssyMachine::create(['carline_id' => $k15->id, 'name' => 'MC-01', 'is_active' => true]);
        PreAssyMachine::create(['carline_id' => $k15->id, 'name' => 'MC-OFF', 'is_active' => false]);

        return compact('mazda', 'toyota', 'ab6', 'avanza', 'k15', 'fit', 'df', 'subF', 'dp', 'subP');
    }

    protected function assertParity(Defect $formRow, array $parsedAttr): void
    {
        $cols = [
            'user_name', 'shift', 'jenis_assy', 'jenis_mobil', 'conveyor', 'carline_id',
            'final_inspect_type_id', 'jenis_defect', 'jenis_sub_defect', 'defect_type_id',
            'sub_defect_type_id', 'quantity', 'inspect_quantity', 'end_number',
            'specification', 'actual', 'area_ditemukan', 'inspect_process_type_id',
            'ditemukan_oleh', 'no_mesin', 'job_station', 'keterangan', 'no_terminal',
            'nameplate_lama', 'no_defective_tag', 'no_sequence', 'rework_group_id',
        ];

        foreach ($cols as $col) {
            $this->assertSame($formRow->$col, $parsedAttr[$col], "Mismatch on column {$col}");
        }
        $this->assertSame($formRow->waktu->format('Y-m-d H:i'), $parsedAttr['waktu']->format('Y-m-d H:i'));
    }

    protected function parseSingleFinalRow(array $row): array
    {
        $path = $this->makeWorkbook(finalRows: [$row]);
        try {
            return (new DefectExcelParserService())->parse($path);
        } finally {
            @unlink($path);
        }
    }

    protected function parseSinglePreRow(array $row): array
    {
        $path = $this->makeWorkbook(preRows: [$row]);
        try {
            return (new DefectExcelParserService())->parse($path);
        } finally {
            @unlink($path);
        }
    }

    public function test_parity_a_final_assy_biasa(): void
    {
        $m = $this->seedMaster();
        $this->withSession(['logged_in' => true, 'user_role' => 'User', 'user_name' => 'Budi', 'current_shift' => '1A'])
            ->post(route('input_defect.store'), [
                'type' => 'Final Assy', 'tanggal' => '2026-11-29', 'jam' => '08:30',
                'jenis_mobil' => 'TOYOTA', 'conveyor' => 'AVANZA',
                'jenis_defect' => 'Terdapat Cacat', 'sub_defect' => 'Scratch',
                'defect_type_id' => $m['df']->id, 'sub_defect_type_id' => $m['subF']->id,
                'jumlah' => 2, 'inspect_quantity' => 50, 'nameplate_lama' => 'NP-1',
                'no_defective_tag' => 'TAG-1', 'end_number' => 'E1', 'specification' => '10',
                'actual' => '12', 'area_ditemukan' => 'CK', 'job_station' => 'JS-1', 'keterangan' => 'Ket A',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $formRow = Defect::latest('id')->firstOrFail();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Terdapat Cacat', 'Scratch', 2, 50, 'NP-1', 'TAG-1', 'E1', '10', '12', 'CK', 'JS-1', 'Ket A']);
        $this->assertEmpty($res['errors']);
        $this->assertParity($formRow, $res['rows'][0]['attributes']);
    }

    public function test_parity_b_final_assy_zero_defect(): void
    {
        $this->seedMaster();
        $this->withSession(['logged_in' => true, 'user_role' => 'User', 'user_name' => 'Budi', 'current_shift' => '1A'])
            ->post(route('input_defect.store'), [
                'type' => 'Final Assy', 'tanggal' => '2026-11-29', 'jam' => '08:35',
                'jenis_mobil' => 'TOYOTA', 'conveyor' => 'AVANZA',
                'jenis_defect' => 'Zero Defect', 'sub_defect' => '-',
                'jumlah' => 0, 'inspect_quantity' => 50, 'area_ditemukan' => 'CK',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $formRow = Defect::latest('id')->firstOrFail();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:35', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 50, '', '', '', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertParity($formRow, $res['rows'][0]['attributes']);
    }

    public function test_parity_c_final_assy_mazda_ab6_inspect_type(): void
    {
        $m = $this->seedMaster();
        $this->withSession(['logged_in' => true, 'user_role' => 'User', 'user_name' => 'Budi', 'current_shift' => '1A'])
            ->post(route('input_defect.store'), [
                'type' => 'Final Assy', 'tanggal' => '2026-11-29', 'jam' => '08:40',
                'jenis_mobil' => 'MAZDA', 'conveyor' => 'AB6',
                'final_inspect_type_id' => $m['fit']->id,
                'jenis_defect' => 'Terdapat Cacat', 'sub_defect' => 'Scratch',
                'defect_type_id' => $m['df']->id, 'sub_defect_type_id' => $m['subF']->id,
                'jumlah' => 1, 'inspect_quantity' => 30, 'end_number' => 'E2', 'area_ditemukan' => 'CK',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $formRow = Defect::latest('id')->firstOrFail();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:40', '1A', 'Budi', 'MAZDA', 'AB6', '67120 - AB6 EXTEND LHD', 'Terdapat Cacat', 'Scratch', 1, 30, '', '', 'E2', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertParity($formRow, $res['rows'][0]['attributes']);
    }

    public function test_parity_d_pre_assy_biasa_dengan_mesin_dan_ditemukan_oleh(): void
    {
        $m = $this->seedMaster();
        $this->withSession(['logged_in' => true, 'user_role' => 'User', 'user_name' => 'Budi', 'current_shift' => '1A'])
            ->post(route('input_defect.store'), [
                'type' => 'Pre Assy', 'tanggal' => '2026-11-29', 'jam' => '09:00',
                'carline_id' => $m['k15']->id, 'area_ditemukan' => 'Cutting',
                'jenis_defect' => 'Crimping', 'sub_defect' => 'Insulation',
                'defect_type_id' => $m['dp']->id, 'sub_defect_type_id' => $m['subP']->id,
                'jumlah' => 3, 'inspect_quantity' => 100, 'no_sequence' => 'SEQ-1',
                'no_defective_tag' => 'TAG-P1', 'ditemukan_oleh' => 'Inspektor',
                'no_terminal' => 'T-1', 'no_mesin' => 'MC-01', 'keterangan' => 'Ket D',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $formRow = Defect::latest('id')->firstOrFail();
        $res = $this->parseSinglePreRow(['2026-11-29', '09:00', '1A', 'Budi', 'K15', 'Cutting', 'Crimping', 'Insulation', 3, 100, 'SEQ-1', 'TAG-P1', 'Inspektor', 'T-1', 'MC-01', 'Ket D']);
        $this->assertEmpty($res['errors']);
        $this->assertParity($formRow, $res['rows'][0]['attributes']);
    }

    public function test_parity_e_pre_assy_zero_defect(): void
    {
        $m = $this->seedMaster();
        $this->withSession(['logged_in' => true, 'user_role' => 'User', 'user_name' => 'Budi', 'current_shift' => '1A'])
            ->post(route('input_defect.store'), [
                'type' => 'Pre Assy', 'tanggal' => '2026-11-29', 'jam' => '09:10',
                'carline_id' => $m['k15']->id, 'area_ditemukan' => 'Cutting',
                'jenis_defect' => 'Zero Defect', 'sub_defect' => '-',
                'jumlah' => 0, 'inspect_quantity' => 100,
                'ditemukan_oleh' => 'Inspektor', 'no_mesin' => 'MC-01',
            ])->assertSessionHasNoErrors()->assertRedirect();

        $formRow = Defect::latest('id')->firstOrFail();
        $res = $this->parseSinglePreRow(['2026-11-29', '09:10', '1A', 'Budi', 'K15', 'Cutting', 'Zero Defect', '-', 0, 100, '', '', 'Inspektor', '', 'MC-01', '']);
        $this->assertEmpty($res['errors']);
        $this->assertParity($formRow, $res['rows'][0]['attributes']);
    }

    public function test_serial_date_and_time_excel_accepted(): void
    {
        $this->seedMaster();
        $serialDate = ExcelDate::PHPToExcel(new \DateTime('2026-11-28'));
        $serialTime = ExcelDate::PHPToExcel(new \DateTime('1970-01-01 14:45:00')) - floor(ExcelDate::PHPToExcel(new \DateTime('1970-01-01 00:00:00')));
        $res = $this->parseSingleFinalRow([$serialDate, $serialTime, '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertSame('2026-11-28 14:45', $res['rows'][0]['attributes']['waktu']->format('Y-m-d H:i'));
    }

    public function test_text_date_dd_mm_yyyy_and_time_accepted(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['28/11/2026', '07:15', '1B', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertSame('2026-11-28 07:15', $res['rows'][0]['attributes']['waktu']->format('Y-m-d H:i'));
    }

    public function test_future_datetime_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2099-01-01', '08:00', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertCount(1, $res['errors']);
        $this->assertStringContainsString('masa depan', $res['errors'][0]['reason']);
    }

    public function test_empty_rows_skipped(): void
    {
        $this->seedMaster();
        $path = $this->makeWorkbook(finalRows: [
            ['', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''],
            ['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', ''],
        ]);
        try {
            $res = (new DefectExcelParserService())->parse($path);
            $this->assertEmpty($res['errors']);
            $this->assertCount(1, $res['rows']);
        } finally {
            @unlink($path);
        }
    }

    public function test_dash_cell_allowed(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '-', '-', '', '', '', 'CK', '', '-']);
        $this->assertEmpty($res['errors']);
        $this->assertSame('-', $res['rows'][0]['attributes']['nameplate_lama']);
    }

    public function test_formula_dash_abc_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '-abc', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('formula', $res['errors'][0]['reason']);
    }

    public function test_formula_equals_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '=1+1', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('formula', $res['errors'][0]['reason']);
    }

    public function test_formula_plus_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '+1+1', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('formula', $res['errors'][0]['reason']);
    }

    public function test_formula_at_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '@x', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('formula', $res['errors'][0]['reason']);
    }

    public function test_negative_quantity_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Terdapat Cacat', 'Scratch', -1, 10, '', '', 'E1', '', '', 'CK', '', '']);
        $this->assertStringContainsString('>= 0', $res['errors'][0]['reason']);
    }

    public function test_invalid_shift_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '3A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('Shift', $res['errors'][0]['reason']);
    }

    public function test_empty_operator_name_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', '', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('Nama Operator', $res['errors'][0]['reason']);
    }

    public function test_invalid_jenis_mobil_conveyor_pairing_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AB6', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('bukan carline Final Assy milik', $res['errors'][0]['reason']);
    }

    public function test_invalid_defect_sub_defect_pairing_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Terdapat Cacat', 'Insulation', 1, 10, '', '', 'E1', '', '', 'CK', '', '']);
        $this->assertStringContainsString('Sub-Defect', $res['errors'][0]['reason']);
    }

    public function test_invalid_carline_machine_pairing_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSinglePreRow(['2026-11-29', '09:00', '1A', 'Budi', 'K15', 'Cutting', 'Crimping', 'Insulation', 1, 10, '', '', 'Inspektor', '', 'MC-999', '']);
        $this->assertStringContainsString('MC-999', $res['errors'][0]['reason']);
    }

    public function test_inactive_machine_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSinglePreRow(['2026-11-29', '09:00', '1A', 'Budi', 'K15', 'Cutting', 'Crimping', 'Insulation', 1, 10, '', '', 'Inspektor', '', 'MC-OFF', '']);
        $this->assertStringContainsString('MC-OFF', $res['errors'][0]['reason']);
    }

    public function test_inactive_area_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Terdapat Cacat', 'Scratch', 1, 10, '', '', 'E1', '', '', 'INACTIVE_FA', '', '']);
        $this->assertStringContainsString('INACTIVE_FA', $res['errors'][0]['reason']);
    }

    public function test_mazda_ab6_without_inspect_type_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'MAZDA', 'AB6', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('Quantity Inspect Type wajib diisi', $res['errors'][0]['reason']);
    }

    public function test_zero_defect_overrides_sub_defect_and_quantity_from_excel(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', 'Scratch', 99, 50, '', '', 'E1', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertSame('-', $res['rows'][0]['attributes']['jenis_sub_defect']);
        $this->assertSame(0, $res['rows'][0]['attributes']['quantity']);
        $this->assertNull($res['rows'][0]['attributes']['end_number']);
    }

    public function test_missing_header_rejected(): void
    {
        $this->seedMaster();
        $path = $this->makeWorkbook(preHeaders: ['Tanggal', 'Jam']);
        try {
            $res = (new DefectExcelParserService())->parse($path);
            $this->assertStringContainsString('Header kolom tidak ditemukan', $res['errors'][0]['reason']);
        } finally {
            @unlink($path);
        }
    }

    public function test_more_than_1000_rows_rejected(): void
    {
        $this->seedMaster();
        $rows = array_fill(0, 1001, ['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $path = $this->makeWorkbook(finalRows: $rows);
        try {
            $res = (new DefectExcelParserService())->parse($path);
            $this->assertStringContainsString('1000', $res['errors'][0]['reason']);
        } finally {
            @unlink($path);
        }
    }

    public function test_duplicate_within_file_produces_warning_only(): void
    {
        $this->seedMaster();
        $row = ['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', ''];
        $path = $this->makeWorkbook(finalRows: [$row, $row]);
        try {
            $res = (new DefectExcelParserService())->parse($path);
            $this->assertEmpty($res['errors']);
            $this->assertCount(1, $res['warnings']);
            $this->assertStringContainsString('dalam file', $res['warnings'][0]['reason']);
        } finally {
            @unlink($path);
        }
    }

    public function test_duplicate_against_database_produces_warning_only(): void
    {
        $this->seedMaster();
        Defect::create([
            'waktu' => '2026-11-29 08:30:00', 'user_name' => 'Budi', 'shift' => '1A',
            'jenis_assy' => 'Final Assy', 'jenis_mobil' => 'TOYOTA', 'conveyor' => 'AVANZA',
            'jenis_defect' => 'Zero Defect', 'jenis_sub_defect' => '-', 'quantity' => 0, 'area_ditemukan' => null,
        ]);
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertCount(2, $res['warnings']); // 1 duplikat DB + 1 Area Ditemukan diabaikan pada Zero Defect
        $this->assertStringContainsString('database', $res['warnings'][0]['reason']);
    }

    public function test_non_mazda_with_inspect_type_ignored_with_warning(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '67120 - AB6 EXTEND LHD', 'Terdapat Cacat', 'Scratch', 1, 10, '', '', 'E1', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertNull($res['rows'][0]['attributes']['final_inspect_type_id']);
        $this->assertCount(1, $res['warnings']);
        $this->assertStringContainsString('diabaikan', $res['warnings'][0]['reason']);
    }

    public function test_zero_defect_with_conditional_fields_ignored_with_warning(): void
    {
        $this->seedMaster();
        $res = $this->parseSinglePreRow(['2026-11-29', '09:00', '1A', 'Siti', 'K15', 'Cutting', 'Zero Defect', 'Insulation', 5, 100, 'SEQ-1', 'TAG-1', 'Inspektor', '', 'MC-01', '']);
        $this->assertEmpty($res['errors']);
        $this->assertSame('-', $res['rows'][0]['attributes']['jenis_sub_defect']);
        $this->assertSame(0, $res['rows'][0]['attributes']['quantity']);
        $this->assertSame('MC-01', $res['rows'][0]['attributes']['no_mesin']);
        $this->assertSame('Inspektor', $res['rows'][0]['attributes']['ditemukan_oleh']);
        $this->assertNull($res['rows'][0]['attributes']['no_sequence']);
        $this->assertNull($res['rows'][0]['attributes']['no_defective_tag']);
        $this->assertNotEmpty($res['warnings']);
        $this->assertStringContainsString('diabaikan', $res['warnings'][0]['reason']);
    }

    public function test_mazda_non_ab6_ab9_with_inspect_type_ignored_with_warning(): void
    {
        $m = $this->seedMaster();
        Carline::create(['name' => 'CX5', 'car_type_id' => $m['mazda']->id, 'jenis_assy' => 'Final Assy']);
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'MAZDA', 'CX5', '67120 - AB6 EXTEND LHD', 'Terdapat Cacat', 'Scratch', 1, 10, '', '', 'E1', '', '', 'CK', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertNull($res['rows'][0]['attributes']['final_inspect_type_id']);
        $this->assertCount(1, $res['warnings']);
        $this->assertStringContainsString('diabaikan', $res['warnings'][0]['reason']);
    }

    public function test_pre_assy_non_zero_defect_without_ditemukan_oleh_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSinglePreRow(['2026-11-29', '09:00', '1A', 'Siti', 'K15', 'Cutting', 'Crimping', 'Insulation', 1, 10, '', '', '', '', 'MC-01', '']);
        $this->assertStringContainsString('Ditemukan Oleh wajib diisi', $res['errors'][0]['reason']);
    }

    public function test_final_assy_non_zero_defect_without_end_number_rejected(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Terdapat Cacat', 'Scratch', 1, 10, '', '', '', '', '', 'CK', '', '']);
        $this->assertStringContainsString('END (#) wajib diisi', $res['errors'][0]['reason']);
    }

    public function test_zero_defect_with_empty_inspect_quantity_allowed_matching_form(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, '', '', '', '', '', '', '', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertNull($res['rows'][0]['attributes']['inspect_quantity']);
    }

    public function test_legacy_template_without_conditional_formatting_still_parsed(): void
    {
        $this->seedMaster();
        $res = $this->parseSingleFinalRow(['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', '']);
        $this->assertEmpty($res['errors']);
        $this->assertCount(1, $res['rows']);
    }

    public function test_time_13_59_and_dot_separator_and_seconds_accepted(): void
    {
        $this->seedMaster();
        $res1 = $this->parseSingleFinalRow(['29-11-2026', ' 13:59 ', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', '']);
        $this->assertEmpty($res1['errors']);
        $this->assertSame('2026-11-29 13:59:00', $res1['rows'][0]['attributes']['waktu']->format('Y-m-d H:i:s'));

        $res2 = $this->parseSingleFinalRow(['5/11/2026', '9.05', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', '']);
        $this->assertEmpty($res2['errors']);
        $this->assertSame('2026-11-05 09:05:00', $res2['rows'][0]['attributes']['waktu']->format('Y-m-d H:i:s'));

        $res3 = $this->parseSingleFinalRow(['2026-11-29', '13:59:00', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', '']);
        $this->assertEmpty($res3['errors']);
        $this->assertSame('2026-11-29 13:59:00', $res3['rows'][0]['attributes']['waktu']->format('Y-m-d H:i:s'));
    }

    public function test_invalid_time_24_00_and_12_60_and_random_text_rejected(): void
    {
        $this->seedMaster();
        $res1 = $this->parseSingleFinalRow(['2026-11-29', '24:00', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', '']);
        $this->assertStringContainsString('Format Jam tidak valid', $res1['errors'][0]['reason']);

        $res2 = $this->parseSingleFinalRow(['2026-11-29', '12:60', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', '']);
        $this->assertStringContainsString('Format Jam tidak valid', $res2['errors'][0]['reason']);

        $res3 = $this->parseSingleFinalRow(['bukan-tanggal', 'bukan-jam', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 10, '', '', '', '', '', '', '', '']);
        $this->assertStringContainsString('Format Tanggal tidak valid', $res3['errors'][0]['reason']);
        $this->assertStringContainsString('Format Jam tidak valid', $res3['errors'][1]['reason']);
    }
}
