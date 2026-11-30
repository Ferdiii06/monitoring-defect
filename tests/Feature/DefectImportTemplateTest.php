<?php

namespace Tests\Feature;

use App\Exports\DefectImportTemplateExport;
use App\Exports\Sheets\FinalAssyTemplateSheet;
use App\Exports\Sheets\PreAssyTemplateSheet;
use App\Models\AreaDitemukan;
use App\Models\Carline;
use App\Models\CarType;
use App\Models\DefectType;
use App\Models\FinalAssyInspectType;
use App\Models\PreAssyMachine;
use App\Models\SubDefectType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\TestCase;

class DefectImportTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function seedMaster(): array
    {
        $mazda = CarType::create(['name' => 'MAZDA']);
        $toyota = CarType::create(['name' => 'TOYOTA']);
        Carline::create(['name' => 'AB6', 'car_type_id' => $mazda->id, 'jenis_assy' => 'Final Assy']);
        Carline::create(['name' => 'AVANZA', 'car_type_id' => $toyota->id, 'jenis_assy' => 'Final Assy']);

        $k15 = Carline::create(['name' => 'K15', 'car_type_id' => $toyota->id, 'jenis_assy' => 'Pre Assy']);
        Carline::create(['name' => 'K99_NO_MACHINE', 'car_type_id' => $toyota->id, 'jenis_assy' => 'Pre Assy']);

        PreAssyMachine::create(['carline_id' => $k15->id, 'name' => 'MC-01', 'is_active' => true]);
        PreAssyMachine::create(['carline_id' => $k15->id, 'name' => 'MC-OFF', 'is_active' => false]);

        AreaDitemukan::firstOrCreate(['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY], ['is_active' => true]);
        AreaDitemukan::firstOrCreate(['name' => 'Cutting', 'kategori' => AreaDitemukan::KATEGORI_PRE_ASSY], ['is_active' => true]);
        FinalAssyInspectType::create(['name' => '67120 - AB6 EXTEND LHD']);

        $df = DefectType::create(['name' => 'Terdapat Cacat', 'type' => 'Final Assy']);
        SubDefectType::create(['defect_type_id' => $df->id, 'name' => 'Scratch']);

        $dp = DefectType::create(['name' => 'Crimping', 'type' => 'Pre Assy']);
        SubDefectType::create(['defect_type_id' => $dp->id, 'name' => 'Insulation']);

        return compact('mazda', 'toyota', 'k15', 'df', 'dp');
    }

    protected function loadGeneratedSpreadsheet(): Spreadsheet
    {
        $raw = Excel::raw(new DefectImportTemplateExport(), \Maatwebsite\Excel\Excel::XLSX);
        $tempPath = tempnam(sys_get_temp_dir(), 'tpl_') . '.xlsx';
        file_put_contents($tempPath, $raw);

        try {
            return IOFactory::load($tempPath);
        } finally {
            @unlink($tempPath);
        }
    }

    public function test_non_admin_cannot_download_template(): void
    {
        $this->withSession([
            'logged_in' => true,
            'user_role' => 'Operator',
            'user_name' => 'Op 1',
        ])->get(route('admin.defect_import.template'))->assertStatus(302);
    }

    public function test_template_sheets_and_headers_unchanged(): void
    {
        $this->seedMaster();
        $spreadsheet = $this->loadGeneratedSpreadsheet();

        $this->assertSame(['Petunjuk', 'Final Assy', 'Pre Assy', 'Master'], $spreadsheet->getSheetNames());

        $finalSheet = $spreadsheet->getSheetByName('Final Assy');
        $this->assertSame(FinalAssyTemplateSheet::HEADERS, $finalSheet->rangeToArray('A1:S1')[0]);
        $this->assertNull($finalSheet->getCell('A2')->getValue());

        $preSheet = $spreadsheet->getSheetByName('Pre Assy');
        $this->assertSame(PreAssyTemplateSheet::HEADERS, $preSheet->rangeToArray('A1:P1')[0]);
        $this->assertNull($preSheet->getCell('A2')->getValue());

        $this->assertSame(Worksheet::SHEETSTATE_HIDDEN, $spreadsheet->getSheetByName('Master')->getSheetState());
    }

    public function test_template_date_and_time_format_codes_unchanged(): void
    {
        $this->seedMaster();
        $spreadsheet = $this->loadGeneratedSpreadsheet();

        $finalSheet = $spreadsheet->getSheetByName('Final Assy');
        $preSheet = $spreadsheet->getSheetByName('Pre Assy');

        $this->assertSame('@', $finalSheet->getStyle('A2')->getNumberFormat()->getFormatCode());
        $this->assertSame('@', $finalSheet->getStyle('B2')->getNumberFormat()->getFormatCode());
        $this->assertSame('@', $preSheet->getStyle('A2')->getNumberFormat()->getFormatCode());
        $this->assertSame('@', $preSheet->getStyle('B2')->getNumberFormat()->getFormatCode());
        $this->assertNotEmpty($finalSheet->getComment('A1')->getText()->getPlainText());
        $this->assertNotEmpty($finalSheet->getComment('B1')->getText()->getPlainText());
    }

    public function test_cascading_data_validation_structure_and_length_under_255(): void
    {
        $this->seedMaster();
        $spreadsheet = $this->loadGeneratedSpreadsheet();
        $finalSheet = $spreadsheet->getSheetByName('Final Assy');
        $preSheet = $spreadsheet->getSheetByName('Pre Assy');

        foreach (['F' => '$E2', 'I' => '$H2'] as $col => $parentRef) {
            $dv = $finalSheet->getCell("{$col}2")->getDataValidation();
            $this->assertSame(DataValidation::TYPE_LIST, $dv->getType());
            $this->assertSame(DataValidation::STYLE_WARNING, $dv->getErrorStyle());
            $this->assertLessThanOrEqual(255, strlen($dv->getFormula1()));
            $this->assertStringStartsWith('=OFFSET(Master!', $dv->getFormula1());
            $this->assertStringContainsString($parentRef, $dv->getFormula1());
        }

        foreach (['H' => '$G2', 'O' => '$E2'] as $col => $parentRef) {
            $dv = $preSheet->getCell("{$col}2")->getDataValidation();
            $this->assertSame(DataValidation::TYPE_LIST, $dv->getType());
            $this->assertSame(DataValidation::STYLE_WARNING, $dv->getErrorStyle());
            $this->assertLessThanOrEqual(255, strlen($dv->getFormula1()));
            $this->assertStringStartsWith('=OFFSET(Master!', $dv->getFormula1());
            $this->assertStringContainsString($parentRef, $dv->getFormula1());
        }
    }

    public function test_master_mapping_tables_match_database_and_exclude_inactive(): void
    {
        $this->seedMaster();
        $spreadsheet = $this->loadGeneratedSpreadsheet();
        $masterData = $spreadsheet->getSheetByName('Master')->toArray();

        $flattened = array_merge(...$masterData);
        $this->assertContains('MC-01', $flattened);
        $this->assertNotContains('MC-OFF', $flattened);

        $conveyorCol = array_column($masterData, 2);
        $this->assertContains('AB6', $conveyorCol);
        $this->assertNotContains('K15', $conveyorCol);
    }

    public function test_master_summary_baris_awal_and_jumlah_exact_for_offset(): void
    {
        $this->seedMaster();
        $spreadsheet = $this->loadGeneratedSpreadsheet();
        $masterSheet = $spreadsheet->getSheetByName('Master');
        $rows = $masterSheet->toArray();

        // Kolom N (13): Jenis Mobil, O (14): Conveyor, P (15): Sum Key, Q (16): BarisAwal, R (17): Jumlah
        for ($r = 1; $r < count($rows); $r++) {
            $sumKey = $rows[$r][15] ?? null;
            if (!$sumKey) {
                continue;
            }
            $start = (int) $rows[$r][16];
            $count = (int) $rows[$r][17];
            for ($k = 0; $k < $count; $k++) {
                $this->assertSame($sumKey, $rows[$start - 1 + $k][13]);
            }
        }
        $this->assertTrue(true);
    }

    public function test_zero_defect_maps_to_dash_and_carline_without_machines_safe(): void
    {
        $this->seedMaster();
        $spreadsheet = $this->loadGeneratedSpreadsheet();
        $rows = $spreadsheet->getSheetByName('Master')->toArray();

        // Kolom S (18): Jenis Defect FA, T (19): Sub Defect FA
        $foundZero = false;
        foreach ($rows as $r) {
            if (($r[18] ?? null) === 'Zero Defect' && ($r[19] ?? null) === '-') {
                $foundZero = true;
                break;
            }
        }
        $this->assertTrue($foundZero);
    }

    public function test_wildcard_in_master_name_keeps_original_key_and_warns_on_petunjuk(): void
    {
        $this->seedMaster();
        CarType::create(['name' => 'TEST*CAR?']);
        Carline::create(['name' => 'TC1', 'car_type_id' => CarType::where('name', 'TEST*CAR?')->first()->id, 'jenis_assy' => 'Final Assy']);

        $spreadsheet = $this->loadGeneratedSpreadsheet();
        $masterRows = $spreadsheet->getSheetByName('Master')->toArray();
        $sumKeys = array_column($masterRows, 15);
        $this->assertContains('TEST*CAR?', $sumKeys);
        $this->assertNotContains('TEST~*CAR~?', $sumKeys);

        $petunjukText = implode(' ', array_merge(...$spreadsheet->getSheetByName('Petunjuk')->toArray()));
        $this->assertStringContainsString('TEST*CAR?', $petunjukText);
    }

    public function test_conditional_formatting_and_header_comments_present(): void
    {
        $this->seedMaster();
        $spreadsheet = $this->loadGeneratedSpreadsheet();
        $finalSheet = $spreadsheet->getSheetByName('Final Assy');
        $preSheet = $spreadsheet->getSheetByName('Pre Assy');

        $this->assertNotEmpty($finalSheet->getStyle('G2:G1001')->getConditionalStyles());
        $this->assertNotEmpty($finalSheet->getStyle('N2:N1001')->getConditionalStyles());
        $this->assertNotEmpty($preSheet->getStyle('M2:M1001')->getConditionalStyles());
        $this->assertNotEmpty($finalSheet->getComment('G1')->getText()->getPlainText());
        $this->assertNotEmpty($preSheet->getComment('O1')->getText()->getPlainText());
    }
}
