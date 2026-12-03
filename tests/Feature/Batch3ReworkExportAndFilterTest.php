<?php

namespace Tests\Feature;

use App\Exports\ReworkHistoryExport;
use App\Models\AreaDitemukan;
use App\Models\Carline;
use App\Models\CarType;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\SubDefectType;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Tests\TestCase;

class Batch3ReworkExportAndFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (class_exists(Once::class)) {
            Once::flush();
        }

        \Illuminate\Support\Facades\Http::fake([
            '*/users*' => \Illuminate\Support\Facades\Http::response(['data' => []], 200),
            '*' => \Illuminate\Support\Facades\Http::response([], 200),
        ]);
    }

    private function actingAsAdmin()
    {
        return $this->withSession([
            'logged_in' => true,
            'user_name' => 'Admin QA',
            'user_role' => 'Administrator',
        ]);
    }

    /**
     * 1. Header 26 kolom persis sesuai spesifikasi dan struktur 5 baris header (judul, subjudul, 2 kosong, tabel).
     */
    public function test_rework_export_has_exact_26_columns_and_custom_header_rows(): void
    {
        $export = new ReworkHistoryExport(new Request());
        $tableHeadings = $export->tableHeadings();
        $headings = $export->headings();

        $expectedHeadings = [
            'CONV',
            'DATE',
            'SHIFT',
            'ASSY NO',
            'CODE',
            'Status Rework',
            'Waktu In',
            'Waktu Out',
            'Waktu Rework (Menit)',
            'Operator Rework',
            'No Nameplate Lama',
            'No Nameplate Baru',
            'Jenis Mobil',
            'Jenis Defect',
            'Nama Sub Defect',
            'Quantity',
            'Area Ditemukan',
            'No Defective Tag',
            '4M Change Status',
            'Ujung (#End)',
            'Carton Box / No Box',
            'Posisi & Detail Rework',
            'F C/H',
            'F C/W',
            'R C/H',
            'R C/W',
        ];

        $this->assertCount(26, $tableHeadings);
        $this->assertSame($expectedHeadings, $tableHeadings);
        $this->assertSame(['CONV', 'DATE', 'SHIFT', 'ASSY NO', 'CODE'], array_slice($tableHeadings, 0, 5));

        // Kolom No dan 6 kolom yang disembunyikan tidak boleh muncul
        foreach (['No', 'No Rework', 'Input Susulan', 'No Urut Kanban', 'Status Kanban', 'Tipe Area', 'Group ID'] as $hiddenCol) {
            $this->assertNotContains($hiddenCol, $tableHeadings);
        }

        // Struktur 5 baris headings
        $this->assertCount(5, $headings);
        $this->assertSame(['PT. JATIM AUTOCOMP INDONESIA'], $headings[0]);
        $this->assertStringStartsWith('In-DATA Rework Area ', $headings[1][0]);
        $this->assertSame([''], $headings[2]);
        $this->assertSame([''], $headings[3]);
        $this->assertSame($expectedHeadings, $headings[4]);
    }

    /**
     * 2. 1 harness dengan 2 defect menghasilkan 2 baris dengan No Rework sama.
     */
    public function test_one_harness_with_two_defects_produces_two_rows_with_same_no_rework(): void
    {
        $groupId1 = (string) Str::uuid();
        $groupId2 = (string) Str::uuid();

        // Harness 1: 2 defect
        $d1 = Defect::create([
            'rework_group_id'  => $groupId1,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-11-24 08:00:00'),
            'waktu_in'         => Carbon::parse('2026-11-24 08:00:00'),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => 'KB-H1',
            'nameplate_lama'   => 'NP-H1',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT 1',
            'jenis_sub_defect' => 'SUB 1',
            'quantity'         => 1,
        ]);

        $d2 = Defect::create([
            'rework_group_id'  => $groupId1,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-11-24 08:00:00'),
            'waktu_in'         => Carbon::parse('2026-11-24 08:00:00'),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => 'KB-H1',
            'nameplate_lama'   => 'NP-H1',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT 2',
            'jenis_sub_defect' => 'SUB 2',
            'quantity'         => 1,
        ]);

        // Harness 2: 1 defect
        $d3 = Defect::create([
            'rework_group_id'  => $groupId2,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-11-24 09:00:00'),
            'waktu_in'         => Carbon::parse('2026-11-24 09:00:00'),
            'status_rework'    => 'CLOSE',
            'waktu_out'        => Carbon::parse('2026-11-24 09:30:00'),
            'kanban_assy'      => 'KB-H2',
            'nameplate_lama'   => 'NP-H2',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT 3',
            'jenis_sub_defect' => 'SUB 3',
            'quantity'         => 1,
        ]);

        $export = new ReworkHistoryExport(new Request());
        $rows = $export->query()->get();

        $this->assertCount(3, $rows);

        $mapped1 = $export->map($rows[0]);
        $mapped2 = $export->map($rows[1]);
        $mapped3 = $export->map($rows[2]);

        // Baris 1: Status = OPEN, Jenis Defect = DEFECT 1
        $this->assertEquals('OPEN', $mapped1[5]);
        $this->assertEquals('DEFECT 1', $mapped1[13]);

        // Baris 2: Status = OPEN, Jenis Defect = DEFECT 2 (1 harness dengan 2 defect tetap jadi 2 baris)
        $this->assertEquals('OPEN', $mapped2[5]);
        $this->assertEquals('DEFECT 2', $mapped2[13]);

        // Baris 3: Status = CLOSE, Jenis Defect = DEFECT 3 (harness kedua)
        $this->assertEquals('CLOSE', $mapped3[5]);
        $this->assertEquals('DEFECT 3', $mapped3[13]);
    }

    /**
     * 3. Waktu In dan Out tanggal Excel, Waktu Out "-" saat OPEN, Waktu Rework desimal 2 digit (45s -> 0.75, OPEN -> "-").
     */
    public function test_waktu_out_is_dash_when_status_is_open_and_formatted_when_close(): void
    {
        $groupOpen = (string) Str::uuid();
        $groupClose = (string) Str::uuid();
        $group45s = (string) Str::uuid();

        // Status OPEN dengan waktu_in
        $openDefect = Defect::create([
            'rework_group_id'  => $groupOpen,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-11-24 08:15:00'),
            'waktu_in'         => Carbon::parse('2026-11-24 08:15:00'),
            'waktu_out'        => null,
            'status_rework'    => 'OPEN',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT OPEN',
            'jenis_sub_defect' => 'SUB OPEN',
            'quantity'         => 1,
        ]);

        // Status CLOSE dengan durasi 35 menit
        $closeDefect = Defect::create([
            'rework_group_id'      => $groupClose,
            'user_name'            => 'Operator QA',
            'waktu'                => Carbon::parse('2026-11-24 09:10:00'),
            'waktu_in'             => Carbon::parse('2026-11-24 09:10:00'),
            'waktu_out'            => Carbon::parse('2026-11-24 09:45:00'),
            'status_rework'        => 'CLOSE',
            'durasi_rework_menit'  => 35,
            'jenis_assy'           => 'Final Assy',
            'jenis_defect'         => 'DEFECT CLOSE',
            'jenis_sub_defect'     => 'SUB CLOSE',
            'quantity'             => 1,
        ]);

        // Status CLOSE dengan durasi 45 detik (rework < 1 menit)
        $defect45s = Defect::create([
            'rework_group_id'      => $group45s,
            'user_name'            => 'Operator QA',
            'waktu'                => Carbon::parse('2026-11-24 10:00:00'),
            'waktu_in'             => Carbon::parse('2026-11-24 10:00:00'),
            'waktu_out'            => Carbon::parse('2026-11-24 10:00:45'),
            'status_rework'        => 'CLOSE',
            'durasi_rework_menit'  => 0,
            'jenis_assy'           => 'Final Assy',
            'jenis_defect'         => 'DEFECT 45S',
            'jenis_sub_defect'     => 'SUB 45S',
            'quantity'             => 1,
        ]);

        $export = new ReworkHistoryExport(new Request());

        // Open: DATE tanggal saja, Waktu In tanggal Excel, Waktu Out "-", Durasi "-"
        $mappedOpen = $export->map($openDefect);
        $this->assertEquals(Date::dateTimeToExcel(Carbon::parse('2026-11-24')->startOfDay()), $mappedOpen[1]);
        $this->assertEquals(Date::dateTimeToExcel(Carbon::parse('2026-11-24 08:15:00')), $mappedOpen[6]);
        $this->assertSame('-', $mappedOpen[7]); // Waktu Out "-" saat OPEN
        $this->assertSame('-', $mappedOpen[8]); // Waktu Rework "-" saat OPEN

        // Close 35 menit: Waktu In & Out tanggal Excel, Durasi 35.00
        $mappedClose = $export->map($closeDefect);
        $this->assertEquals(Date::dateTimeToExcel(Carbon::parse('2026-11-24')->startOfDay()), $mappedClose[1]);
        $this->assertEquals(Date::dateTimeToExcel(Carbon::parse('2026-11-24 09:10:00')), $mappedClose[6]);
        $this->assertEquals(Date::dateTimeToExcel(Carbon::parse('2026-11-24 09:45:00')), $mappedClose[7]);
        $this->assertEquals(35.0, $mappedClose[8]);

        // Close 45 detik: rework 45 detik menghasilkan 0.75
        $mapped45s = $export->map($defect45s);
        $this->assertEquals(Date::dateTimeToExcel(Carbon::parse('2026-11-24 10:00:00')), $mapped45s[6]);
        $this->assertEquals(Date::dateTimeToExcel(Carbon::parse('2026-11-24 10:00:45')), $mapped45s[7]);
        $this->assertSame(0.75, $mapped45s[8]);
    }

    /**
     * 3b. Autofilter, freeze pane, border tipis, header styling, dan number formats terpasang pada rentang yang benar.
     */
    public function test_autofilter_freeze_pane_border_and_styles_installed_on_correct_range(): void
    {
        $group = (string) Str::uuid();

        Defect::create([
            'rework_group_id'      => $group,
            'user_name'            => 'Operator QA',
            'waktu'                => Carbon::parse('2026-11-24 08:00:00'),
            'waktu_in'             => Carbon::parse('2026-11-24 08:00:00'),
            'waktu_out'            => Carbon::parse('2026-11-24 08:00:45'),
            'status_rework'        => 'CLOSE',
            'durasi_rework_menit'  => 0,
            'kanban_assy'          => 'KB-TEST-STYLE',
            'nameplate_lama'       => 'NP-TEST-STYLE',
            'jenis_assy'           => 'Final Assy',
            'jenis_defect'         => 'DEFECT STYLE',
            'jenis_sub_defect'     => 'SUB STYLE',
            'quantity'             => 1,
        ]);

        $export = new ReworkHistoryExport(new Request());
        $tempFile = 'test_rework_export_' . Str::random(8) . '.xlsx';

        Storage::delete($tempFile);
        Excel::store($export, $tempFile);

        $path = Storage::path($tempFile);
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $tableHeadings = $export->tableHeadings();
        $this->assertCount(26, $tableHeadings);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($tableHeadings));
        $this->assertSame('Z', $lastCol);

        $highestRow = $sheet->getHighestRow();
        $this->assertGreaterThanOrEqual(6, $highestRow);

        // 0. Judul baris 1-2 (rata kiri, tanpa fill), baris 3-4 kosong, header tabel di baris 5
        $this->assertSame('PT. JATIM AUTOCOMP INDONESIA', $sheet->getCell('A1')->getValue());
        $this->assertStringStartsWith('In-DATA Rework Area ', (string) $sheet->getCell('A2')->getValue());
        $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
        $this->assertSame(13.0, (float) $sheet->getStyle('A1')->getFont()->getSize());
        $this->assertSame('left', $sheet->getStyle('A1')->getAlignment()->getHorizontal());
        $this->assertSame('none', $sheet->getStyle('A1')->getFill()->getFillType());
        $this->assertTrue($sheet->getStyle('A2')->getFont()->getBold());
        $this->assertSame(11.0, (float) $sheet->getStyle('A2')->getFont()->getSize());
        $this->assertSame('left', $sheet->getStyle('A2')->getAlignment()->getHorizontal());
        $this->assertSame('none', $sheet->getStyle('A2')->getFill()->getFillType());
        $this->assertSame('', (string) $sheet->getCell('A3')->getValue());
        $this->assertSame('', (string) $sheet->getCell('A4')->getValue());
        $this->assertSame('CONV', $sheet->getCell('A5')->getValue());
        $this->assertSame('DATE', $sheet->getCell('B5')->getValue());
        $this->assertSame('SHIFT', $sheet->getCell('C5')->getValue());
        $this->assertSame('ASSY NO', $sheet->getCell('D5')->getValue());
        $this->assertSame('CODE', $sheet->getCell('E5')->getValue());

        // 1. Autofilter di baris header 5 sampai baris data terakhir
        $this->assertSame("A5:{$lastCol}{$highestRow}", $sheet->getAutoFilter()->getRange());

        // 2. Freeze pane di bawah header baris 5
        $this->assertSame('A6', $sheet->getFreezePane());

        // 3. Border tipis di semua sel dari header baris 5 sampai baris data terakhir
        $this->assertSame('thin', $sheet->getStyle('A5')->getBorders()->getTop()->getBorderStyle());
        $this->assertSame('thin', $sheet->getStyle("{$lastCol}{$highestRow}")->getBorders()->getBottom()->getBorderStyle());
        $this->assertSame('thin', $sheet->getStyle('A6')->getBorders()->getTop()->getBorderStyle());
        $this->assertSame('thin', $sheet->getStyle('A6')->getBorders()->getRight()->getBorderStyle());

        // 4. Header baris 5: bold putih, latar gelap kebiruan (#1F2433), rata tengah H+V, wrap text, tinggi lebih besar
        $this->assertTrue($sheet->getStyle('A5')->getFont()->getBold());
        $this->assertSame('FFFFFF', $sheet->getStyle('A5')->getFont()->getColor()->getRGB());
        $this->assertSame('1F2433', $sheet->getStyle('A5')->getFill()->getStartColor()->getRGB());
        $this->assertSame('center', $sheet->getStyle('A5')->getAlignment()->getHorizontal());
        $this->assertSame('center', $sheet->getStyle('A5')->getAlignment()->getVertical());
        $this->assertTrue($sheet->getStyle('A5')->getAlignment()->getWrapText());
        $this->assertGreaterThan(20, $sheet->getRowDimension(5)->getRowHeight());

        // 4b. Alignment data baris 6: rata tengah, kecuali Nama Sub Defect (O) & Posisi & Detail Rework (V) rata kiri
        $this->assertSame('center', $sheet->getStyle('A6')->getAlignment()->getHorizontal());
        $this->assertSame('left', $sheet->getStyle('O6')->getAlignment()->getHorizontal());
        $this->assertSame('left', $sheet->getStyle('V6')->getAlignment()->getHorizontal());

        // 5. Number format DATE (B), Waktu In (G), Waktu Out (H), dan Waktu Rework Menit (I) di baris 6
        $this->assertSame('[$-409]dd-mmm-yyyy', $sheet->getStyle('B6')->getNumberFormat()->getFormatCode());
        $this->assertSame('dd/mm/yyyy hh:mm:ss', $sheet->getStyle('G6')->getNumberFormat()->getFormatCode());
        $this->assertSame('dd/mm/yyyy hh:mm:ss', $sheet->getStyle('H6')->getNumberFormat()->getFormatCode());
        $this->assertSame('0', $sheet->getStyle('I6')->getNumberFormat()->getFormatCode());

        // Nilai terformat di Excel
        $this->assertSame('24-Nov-2026', $sheet->getCell('B6')->getFormattedValue());
        $this->assertSame('24/11/2026 08:00:00', $sheet->getCell('G6')->getFormattedValue());
        $this->assertSame('24/11/2026 08:00:45', $sheet->getCell('H6')->getFormattedValue());
        $this->assertSame('1', $sheet->getCell('I6')->getFormattedValue());

        Storage::delete($tempFile);
    }

    /**
     * 4. Filter shift, area, status, dan tanggal mempengaruhi export.
     */
    public function test_filters_shift_area_status_and_date_affect_export(): void
    {
        $areaA = AreaDitemukan::create(['name' => 'AREA-EXPORT-A', 'tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT]);
        $areaB = AreaDitemukan::create(['name' => 'AREA-EXPORT-B', 'tipe' => AreaDitemukan::TIPE_ASSEMBLY_DEFECT]);

        // Defect A: Shift 1A, Area A, OPEN, 2026-11-20
        $defectA = Defect::create([
            'rework_group_id'  => (string) Str::uuid(),
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-11-20 08:00:00'),
            'waktu_in'         => Carbon::parse('2026-11-20 08:00:00'),
            'status_rework'    => 'OPEN',
            'shift'            => '1A',
            'area_ditemukan'   => $areaA->name,
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT A',
            'jenis_sub_defect' => 'SUB A',
            'quantity'         => 1,
        ]);

        // Defect B: Shift 1B, Area B, CLOSE, 2026-11-24
        $defectB = Defect::create([
            'rework_group_id'     => (string) Str::uuid(),
            'user_name'           => 'Operator QA',
            'waktu'               => Carbon::parse('2026-11-24 14:00:00'),
            'waktu_in'            => Carbon::parse('2026-11-24 14:00:00'),
            'waktu_out'           => Carbon::parse('2026-11-24 14:30:00'),
            'status_rework'       => 'CLOSE',
            'durasi_rework_menit' => 30,
            'shift'               => '1B',
            'area_ditemukan'      => $areaB->name,
            'jenis_assy'          => 'Final Assy',
            'jenis_defect'        => 'DEFECT B',
            'jenis_sub_defect'    => 'SUB B',
            'quantity'            => 1,
        ]);

        // a. Filter Shift
        $exportShift1A = new ReworkHistoryExport(new Request(['shift' => '1A']));
        $rowsShift1A = $exportShift1A->query()->get();
        $this->assertTrue($rowsShift1A->contains('id', $defectA->id));
        $this->assertFalse($rowsShift1A->contains('id', $defectB->id));

        $exportShift1B = new ReworkHistoryExport(new Request(['shift' => '1B']));
        $rowsShift1B = $exportShift1B->query()->get();
        $this->assertFalse($rowsShift1B->contains('id', $defectA->id));
        $this->assertTrue($rowsShift1B->contains('id', $defectB->id));

        // b. Filter Area
        $exportAreaA = new ReworkHistoryExport(new Request(['area' => $areaA->name]));
        $rowsAreaA = $exportAreaA->query()->get();
        $this->assertTrue($rowsAreaA->contains('id', $defectA->id));
        $this->assertFalse($rowsAreaA->contains('id', $defectB->id));

        $exportAreaB = new ReworkHistoryExport(new Request(['area' => $areaB->name]));
        $rowsAreaB = $exportAreaB->query()->get();
        $this->assertFalse($rowsAreaB->contains('id', $defectA->id));
        $this->assertTrue($rowsAreaB->contains('id', $defectB->id));

        // c. Filter Status
        $exportOpen = new ReworkHistoryExport(new Request(['status' => 'OPEN']));
        $rowsOpen = $exportOpen->query()->get();
        $this->assertTrue($rowsOpen->contains('id', $defectA->id));
        $this->assertFalse($rowsOpen->contains('id', $defectB->id));

        $exportClose = new ReworkHistoryExport(new Request(['status' => 'CLOSE']));
        $rowsClose = $exportClose->query()->get();
        $this->assertFalse($rowsClose->contains('id', $defectA->id));
        $this->assertTrue($rowsClose->contains('id', $defectB->id));

        // d. Filter Tanggal
        $exportDateA = new ReworkHistoryExport(new Request(['date_range' => '2026-11-20 to 2026-11-21']));
        $rowsDateA = $exportDateA->query()->get();
        $this->assertTrue($rowsDateA->contains('id', $defectA->id));
        $this->assertFalse($rowsDateA->contains('id', $defectB->id));

        $exportDateB = new ReworkHistoryExport(new Request(['date_range' => '2026-11-24 to 2026-11-24']));
        $rowsDateB = $exportDateB->query()->get();
        $this->assertFalse($rowsDateB->contains('id', $defectA->id));
        $this->assertTrue($rowsDateB->contains('id', $defectB->id));
    }

    /**
     * 5. Filter shift dan area pada halaman Riwayat Rework bekerja dan view merender dropdown filter.
     */
    public function test_page_filters_shift_and_area_work(): void
    {
        $areaAlpha = AreaDitemukan::create(['name' => 'AREA-ALPHA', 'tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT]);
        $areaBeta  = AreaDitemukan::create(['name' => 'AREA-BETA', 'tipe' => AreaDitemukan::TIPE_ASSEMBLY_DEFECT]);

        $groupAlpha = (string) Str::uuid();
        $groupBeta  = (string) Str::uuid();

        // Group Alpha: Shift 2A, Area ALPHA
        Defect::create([
            'rework_group_id'  => $groupAlpha,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::now(),
            'waktu_in'         => Carbon::now(),
            'status_rework'    => 'OPEN',
            'shift'            => '2A',
            'area_ditemukan'   => $areaAlpha->name,
            'kanban_assy'      => 'KB-ALPHA-99',
            'nameplate_lama'   => 'NP-ALPHA-99',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT ALPHA',
            'jenis_sub_defect' => 'SUB ALPHA',
            'quantity'         => 1,
        ]);

        // Group Beta: Shift 2B, Area BETA
        Defect::create([
            'rework_group_id'  => $groupBeta,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::now(),
            'waktu_in'         => Carbon::now(),
            'status_rework'    => 'OPEN',
            'shift'            => '2B',
            'area_ditemukan'   => $areaBeta->name,
            'kanban_assy'      => 'KB-BETA-88',
            'nameplate_lama'   => 'NP-BETA-88',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT BETA',
            'jenis_sub_defect' => 'SUB BETA',
            'quantity'         => 1,
        ]);

        // 1. Cek Dropdown Filter di HTML
        $resAll = $this->actingAsAdmin()->get(route('admin.rework_history.index'));
        $resAll->assertOk();
        $resAll->assertSee('name="shift"', false);
        $resAll->assertSee('name="area"', false);
        $resAll->assertSee('Semua Shift');
        $resAll->assertSee('Semua Area');
        $resAll->assertSee('Shift 1A');
        $resAll->assertSee('Shift 1B');
        $resAll->assertSee('Shift 2A');
        $resAll->assertSee('Shift 2B');
        $resAll->assertSee($areaAlpha->name);
        $resAll->assertSee($areaBeta->name);
        $resAll->assertSee('KB-ALPHA-99');
        $resAll->assertSee('KB-BETA-88');

        // 2. Filter Shift = 2A
        $resShift2A = $this->actingAsAdmin()->get(route('admin.rework_history.index', ['shift' => '2A']));
        $resShift2A->assertOk();
        $resShift2A->assertSee('KB-ALPHA-99');
        $resShift2A->assertDontSee('KB-BETA-88');

        // 3. Filter Shift = 2B
        $resShift2B = $this->actingAsAdmin()->get(route('admin.rework_history.index', ['shift' => '2B']));
        $resShift2B->assertOk();
        $resShift2B->assertDontSee('KB-ALPHA-99');
        $resShift2B->assertSee('KB-BETA-88');

        // 4. Filter Area = AREA-ALPHA
        $resAreaAlpha = $this->actingAsAdmin()->get(route('admin.rework_history.index', ['area' => $areaAlpha->name]));
        $resAreaAlpha->assertOk();
        $resAreaAlpha->assertSee('KB-ALPHA-99');
        $resAreaAlpha->assertDontSee('KB-BETA-88');

        // 5. Filter Area = AREA-BETA
        $resAreaBeta = $this->actingAsAdmin()->get(route('admin.rework_history.index', ['area' => $areaBeta->name]));
        $resAreaBeta->assertOk();
        $resAreaBeta->assertDontSee('KB-ALPHA-99');
        $resAreaBeta->assertSee('KB-BETA-88');
    }

    /**
     * 6. ASSY NO hasil parse & Nameplate 4 digit di ReworkHistoryExport (DB tidak berubah, Status Kanban tersembunyi).
     */
    public function test_assy_no_parsed_and_nameplate_4_digit_in_export(): void
    {
        $group = (string) Str::uuid();

        $defectA = Defect::create([
            'rework_group_id'  => $group,
            'user_name'        => 'Operator QA',
            'waktu'            => now(),
            'waktu_in'         => now(),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => 'MANUAL-ASAL-ASALAN',
            'kanban_status'    => null,
            'nameplate_lama'   => '82111-VU020.261124.0001',
            'nameplate_baru'   => '24012-7YA1E.261125.0042',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT A',
            'jenis_sub_defect' => 'SUB A',
            'quantity'         => 1,
        ]);

        $defectB = Defect::create([
            'rework_group_id'  => $group,
            'user_name'        => 'Operator QA',
            'waktu'            => now(),
            'waktu_in'         => now(),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => '24012-7YA1E.CA1.010',
            'kanban_status'    => null,
            'nameplate_lama'   => 'NP-02',
            'nameplate_baru'   => null,
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT B',
            'jenis_sub_defect' => 'SUB B',
            'quantity'         => 1,
        ]);

        $defectC = Defect::create([
            'rework_group_id'  => $group,
            'user_name'        => 'Operator QA',
            'waktu'            => now(),
            'waktu_in'         => now(),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => null,
            'kanban_status'    => null,
            'nameplate_lama'   => null,
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'DEFECT C',
            'jenis_sub_defect' => 'SUB C',
            'quantity'         => 1,
        ]);

        $export = new ReworkHistoryExport(new Request());
        $headings = $export->tableHeadings();

        $this->assertFalse(array_search('Status Kanban', $headings, true));
        $assyIdx = array_search('ASSY NO', $headings, true);
        $npLamaIdx = array_search('No Nameplate Lama', $headings, true);
        $npBaruIdx = array_search('No Nameplate Baru', $headings, true);

        $this->assertSame(3, $assyIdx);
        $this->assertSame(10, $npLamaIdx);
        $this->assertSame(11, $npBaruIdx);

        $mappedA = $export->map($defectA);
        $mappedB = $export->map($defectB);
        $mappedC = $export->map($defectC);

        // ASSY NO: fallback raw jika bukan format kanban, hasil parse jika format kanban, '-' jika null
        $this->assertSame('MANUAL-ASAL-ASALAN', $mappedA[$assyIdx]);
        $this->assertSame('24012-7YA1E', $mappedB[$assyIdx]);
        $this->assertSame('-', $mappedC[$assyIdx]);

        // Nameplate: 4 digit terakhir untuk format nameplate, fallback raw/dash
        $this->assertSame('0001', $mappedA[$npLamaIdx]);
        $this->assertSame('0042', $mappedA[$npBaruIdx]);
        $this->assertSame('NP-02', $mappedB[$npLamaIdx]);
        $this->assertSame('-', $mappedB[$npBaruIdx]);
        $this->assertSame('-', $mappedC[$npLamaIdx]);

        // Nilai DB tidak berubah
        $defectA->refresh();
        $this->assertSame('82111-VU020.261124.0001', $defectA->nameplate_lama);
        $this->assertSame('24012-7YA1E.261125.0042', $defectA->nameplate_baru);
        $this->assertNull($defectA->kanban_status);
    }

    /**
     * 7. Baris 2 subtitle: variasi carline (filter, satu carline, campur) dan periode (dengan dan tanpa filter).
     */
    public function test_subtitle_carline_and_periode_variations(): void
    {
        Defect::create([
            'rework_group_id'  => (string) Str::uuid(),
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-12-01 08:00:00'),
            'waktu_in'         => Carbon::parse('2026-12-01 08:00:00'),
            'status_rework'    => 'OPEN',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'NISSAN',
            'jenis_defect'     => 'DEFECT 1',
            'jenis_sub_defect' => 'SUB 1',
            'quantity'         => 1,
        ]);

        // 1. Tanpa filter, 1 carline -> pakai carline data & min-max tanggal data
        $exportSingle = new ReworkHistoryExport(new Request());
        $this->assertSame(
            'In-DATA Rework Area NISSAN Periode 01-Dec-2026 sd 01-Dec-2026',
            $exportSingle->headings()[1][0]
        );

        // 2. Dengan filter carline & date_range -> pakai nilai filter
        $exportFiltered = new ReworkHistoryExport(new Request([
            'carline'    => 'nissan',
            'date_range' => '2026-12-01 to 2026-12-02',
        ]));
        $this->assertSame(
            'In-DATA Rework Area NISSAN Periode 01-Dec-2026 sd 02-Dec-2026',
            $exportFiltered->headings()[1][0]
        );

        // 3. Tambah data carline berbeda -> tanpa filter carline menjadi ALL, periode min-max (01-Dec sd 03-Dec)
        Defect::create([
            'rework_group_id'  => (string) Str::uuid(),
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-12-03 10:00:00'),
            'waktu_in'         => Carbon::parse('2026-12-03 10:00:00'),
            'status_rework'    => 'OPEN',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'jenis_defect'     => 'DEFECT 2',
            'jenis_sub_defect' => 'SUB 2',
            'quantity'         => 1,
        ]);

        $exportMixed = new ReworkHistoryExport(new Request());
        $this->assertSame(
            'In-DATA Rework Area ALL Periode 01-Dec-2026 sd 03-Dec-2026',
            $exportMixed->headings()[1][0]
        );

        // 4. Locale aplikasi / Carbon diset 'id' -> bulan Desember di judul tetap 'Dec', bukan 'Des'
        $prevAppLocale = app()->getLocale();
        $prevCarbonLocale = Carbon::getLocale();
        app()->setLocale('id');
        Carbon::setLocale('id');
        try {
            $exportLocaleId = new ReworkHistoryExport(new Request([
                'date_range' => '2026-12-01 to 2026-12-31',
            ]));
            $this->assertSame(
                'In-DATA Rework Area ALL Periode 01-Dec-2026 sd 31-Dec-2026',
                $exportLocaleId->headings()[1][0]
            );
        } finally {
            app()->setLocale($prevAppLocale);
            Carbon::setLocale($prevCarbonLocale);
        }
    }

    /**
     * 8. Lain-lain di export: prioritas rework_lain_lain, lalu jenis_sub_defect, lalu '-'.
     */
    public function test_lain_lain_sub_defect_filled_vs_empty_in_export(): void
    {
        $groupId = (string) Str::uuid();

        $emptyAll = Defect::create([
            'rework_group_id'  => $groupId,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-12-01 08:00:00'),
            'waktu_in'         => Carbon::parse('2026-12-01 08:00:00'),
            'status_rework'    => 'OPEN',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => null,
            'rework_lain_lain' => null,
            'quantity'         => 1,
        ]);

        $filledSub = Defect::create([
            'rework_group_id'  => $groupId,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-12-01 08:05:00'),
            'waktu_in'         => Carbon::parse('2026-12-01 08:05:00'),
            'status_rework'    => 'OPEN',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => 'SUB DEFECT LAMA',
            'rework_lain_lain' => null,
            'quantity'         => 1,
        ]);

        $filledManual = Defect::create([
            'rework_group_id'  => $groupId,
            'user_name'        => 'Operator QA',
            'waktu'            => Carbon::parse('2026-12-01 08:10:00'),
            'waktu_in'         => Carbon::parse('2026-12-01 08:10:00'),
            'status_rework'    => 'OPEN',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => 'SUB DEFECT LAMA',
            'rework_lain_lain' => 'NAMA DEFECT MANUAL',
            'quantity'         => 1,
        ]);

        $export = new ReworkHistoryExport(new Request());
        $subIdx = array_search('Nama Sub Defect', $export->tableHeadings(), true);

        $this->assertSame('-', $export->map($emptyAll)[$subIdx]);
        $this->assertSame('SUB DEFECT LAMA', $export->map($filledSub)[$subIdx]);
        $this->assertSame('NAMA DEFECT MANUAL', $export->map($filledManual)[$subIdx]);
    }
}
