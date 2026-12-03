<?php

namespace Tests\Feature;

use App\Exports\Sheets\FinalAssyTemplateSheet;
use App\Exports\Sheets\PreAssyTemplateSheet;
use App\Models\ActivityLog;
use App\Models\AreaDitemukan;
use App\Models\Carline;
use App\Models\CarType;
use App\Models\Defect;
use App\Models\DefectImport;
use App\Models\DefectType;
use App\Models\SubDefectType;
use App\Services\DefectExcelParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DefectImportAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function makeExcelUpload(array $finalRows = [], array $preRows = [], string $name = 'import.xlsx'): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Final Assy');
        $sheet1->fromArray(FinalAssyTemplateSheet::HEADERS, null, 'A1');
        if (!empty($finalRows)) {
            $sheet1->fromArray($finalRows, null, 'A2');
        }

        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Pre Assy');
        $sheet2->fromArray(PreAssyTemplateSheet::HEADERS, null, 'A1');
        if (!empty($preRows)) {
            $sheet2->fromArray($preRows, null, 'A2');
        }

        $path = tempnam(sys_get_temp_dir(), 'adm_imp_') . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    protected function seedMaster(): void
    {
        $toyota = CarType::create(['name' => 'TOYOTA']);
        Carline::create(['name' => 'AVANZA', 'car_type_id' => $toyota->id, 'jenis_assy' => 'Final Assy']);
        Carline::create(['name' => 'K15', 'car_type_id' => $toyota->id, 'jenis_assy' => 'Pre Assy']);

        $df = DefectType::create(['name' => 'Terdapat Cacat', 'type' => 'Final Assy']);
        SubDefectType::create(['defect_type_id' => $df->id, 'name' => 'Scratch']);

        AreaDitemukan::firstOrCreate(['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY], ['is_active' => true]);
        AreaDitemukan::firstOrCreate(['name' => 'Cutting', 'kategori' => AreaDitemukan::KATEGORI_PRE_ASSY], ['is_active' => true]);
    }

    protected function adminSession(): array
    {
        return ['logged_in' => true, 'user_role' => 'Administrator', 'user_name' => 'Admin 1'];
    }

    public function test_guest_rejected_from_import_routes(): void
    {
        $this->get(route('admin.defect_import.index'))->assertStatus(302);
        $this->get(route('admin.defect_import.template'))->assertStatus(302);
        $this->postJson(route('admin.defect_import.preview'), [])->assertStatus(302);
        $this->postJson(route('admin.defect_import.store'), [])->assertStatus(302);
    }

    public function test_non_admin_get_redirects_302_and_post_returns_403(): void
    {
        $opSession = ['logged_in' => true, 'user_role' => 'Operator', 'user_name' => 'Op 1'];

        $this->withSession($opSession)->get(route('admin.defect_import.index'))->assertStatus(302);
        $this->withSession($opSession)->get(route('admin.defect_import.template'))->assertStatus(302);
        $this->withSession($opSession)->postJson(route('admin.defect_import.preview'), [])->assertStatus(403);
        $this->withSession($opSession)->postJson(route('admin.defect_import.store'), [])->assertStatus(403);
    }

    public function test_upload_rejects_invalid_mime_pdf_and_csv(): void
    {
        $pdf = UploadedFile::fake()->create('bad.pdf', 10, 'application/pdf');
        $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $pdf])
            ->assertSessionHasErrors('file');

        $csv = UploadedFile::fake()->create('bad.csv', 10, 'text/csv');
        $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $csv])
            ->assertSessionHasErrors('file');
    }

    public function test_upload_rejects_file_over_2mb(): void
    {
        $big = UploadedFile::fake()->create('big.xlsx', 3000, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $big])
            ->assertSessionHasErrors('file');
    }

    public function test_full_upload_preview_store_flow_saves_batch_activity_log_and_cleans_temp_file(): void
    {
        $this->seedMaster();

        $file = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Terdapat Cacat', 'Scratch', 2, 50, '', '', 'E1', '', '', 'CK', '', '']],
            preRows: [['2026-11-29', '09:00', '1A', 'Siti', 'K15', 'Cutting', 'Zero Defect', '-', 0, 100, '', '', 'Operator', '', '', '']]
        );

        $previewRes = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $previewRes->assertStatus(200);
        $token = $previewRes->viewData('token');

        $storeRes = $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => $token]);
        $storeRes->assertRedirect(route('admin.defect_import.index'));
        $storeRes->assertSessionHas('success');

        $batch = DefectImport::firstOrFail();
        $this->assertSame('import.xlsx', $batch->file_name);
        $this->assertSame(1, $batch->final_assy_rows);
        $this->assertSame(1, $batch->pre_assy_rows);
        $this->assertSame(2, Defect::where('import_batch_id', $batch->id)->count());
        $this->assertSame(1, ActivityLog::where('jenis_aksi', 'Import Excel')->count());
        $this->assertFileDoesNotExist(storage_path('app/private/defect-imports/' . $token . '.xlsx'));
    }

    public function test_store_rejects_and_saves_nothing_when_error_exists(): void
    {
        $this->seedMaster();

        $file = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '3A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 50, '', '', '', '', '', 'CK', '', '']]
        );

        $previewRes = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $token = $previewRes->viewData('token');

        $storeRes = $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => $token]);
        $storeRes->assertRedirect(route('admin.defect_import.index'));
        $storeRes->assertSessionHas('error');

        $this->assertSame(0, Defect::count());
        $this->assertSame(0, DefectImport::count());
    }

    public function test_rollback_on_mid_transaction_failure_saves_nothing(): void
    {
        $this->seedMaster();

        $file = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 50, '', '', '', '', '', 'CK', '', '']]
        );

        $previewRes = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $token = $previewRes->viewData('token');

        Defect::creating(function () {
            throw new \RuntimeException('Simulated DB failure');
        });

        $storeRes = $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => $token]);
        $storeRes->assertRedirect(route('admin.defect_import.index'));
        $storeRes->assertSessionHas('error');

        $this->assertSame(0, Defect::count());
        $this->assertSame(0, DefectImport::count());
    }

    public function test_duplicate_file_hash_blocked_with_previous_date_message(): void
    {
        $this->seedMaster();

        $file1 = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 50, '', '', '', '', '', 'CK', '', '']]
        );
        $copyPath = tempnam(sys_get_temp_dir(), 'adm_dup_') . '.xlsx';
        copy($file1->getRealPath(), $copyPath);
        $file2 = new UploadedFile($copyPath, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $p1 = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file1]);
        $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => $p1->viewData('token')]);

        $p2 = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file2]);
        $p2->assertRedirect(route('admin.defect_import.index'));
        $p2->assertSessionHas('error');
        $this->assertStringContainsString('sudah pernah di-import pada', session('error'));
    }

    public function test_invalid_path_traversal_and_other_session_tokens_rejected(): void
    {
        $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => '../.env'])
            ->assertRedirect(route('admin.defect_import.index'))
            ->assertSessionHas('error');

        $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => 'not-a-uuid'])
            ->assertRedirect(route('admin.defect_import.index'))
            ->assertSessionHas('error');

        $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => Str::uuid()->toString()])
            ->assertRedirect(route('admin.defect_import.index'))
            ->assertSessionHas('error');
    }

    public function test_imported_rows_appear_in_operator_scope_and_not_in_rework(): void
    {
        $this->seedMaster();

        $file = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Terdapat Cacat', 'Scratch', 2, 50, '', '', 'E1', '', '', 'CK', '', '']],
            preRows: [['2026-11-29', '09:00', '1A', 'Siti', 'K15', 'Cutting', 'Zero Defect', '-', 0, 100, '', '', 'Operator', '', '', '']]
        );
        $p = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => $p->viewData('token')]);

        $this->assertSame(2, Defect::operatorInput()->count());
        $this->assertSame(0, Defect::reworkRecord()->count());
        $this->withSession($this->adminSession())->get(route('admin.rework_history.index'))->assertStatus(200)->assertDontSee('Budi');
    }

    public function test_duplicate_warning_does_not_block_store(): void
    {
        $this->seedMaster();
        $row = ['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 50, '', '', '', '', '', '', '', ''];

        $file = $this->makeExcelUpload(finalRows: [$row, $row]);
        $p = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $p->assertStatus(200);
        $this->assertCount(1, $p->viewData('preview')['warnings']);

        $store = $this->withSession($this->adminSession())->post(route('admin.defect_import.store'), ['token' => $p->viewData('token')]);
        $store->assertRedirect(route('admin.defect_import.index'));
        $store->assertSessionHas('success');
        $this->assertSame(2, Defect::count());
    }

    public function test_preview_escapes_dangerous_xss_and_formula_strings(): void
    {
        $this->seedMaster();

        $file = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '1A', '<script>alert(1)</script>', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 50, '=1+1', '', '', '', '', 'CK', '', '']]
        );

        $res = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $res->assertStatus(200);
        $res->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_performance_1000_final_and_1000_pre_rows(): void
    {
        $this->seedMaster();

        $finalRows = array_fill(0, 1000, ['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '', 'Zero Defect', '-', 0, 50, '', '', '', '', '', 'CK', '', '']);
        $preRows = array_fill(0, 1000, ['2026-11-29', '09:00', '1A', 'Siti', 'K15', 'Cutting', 'Zero Defect', '-', 0, 100, '', '', 'Operator', '', '', '']);

        $file = $this->makeExcelUpload(finalRows: $finalRows, preRows: $preRows);
        $start = microtime(true);
        $parsed = (new DefectExcelParserService())->parse($file->getRealPath());
        $elapsed = microtime(true) - $start;

        $this->assertEmpty($parsed['errors']);
        $this->assertCount(2000, $parsed['rows']);
        $this->assertLessThan(15.0, $elapsed, "Parsing 2000 rows took {$elapsed}s");
    }

    public function test_preview_escapes_ignored_warning_and_html_in_cells(): void
    {
        $this->seedMaster();
        $file = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '1A', '<b>Budi</b>', 'TOYOTA', 'AVANZA', '67120 - AB6 EXTEND LHD', 'Zero Defect', '-', 0, 50, '', '', '', '', '', '', '', '']]
        );

        $res = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $res->assertStatus(200);
        $res->assertSee('diabaikan');
        $res->assertDontSee('<b>Budi</b>', false);
    }

    public function test_save_button_enabled_when_only_ignored_warnings_exist(): void
    {
        $this->seedMaster();
        $file = $this->makeExcelUpload(
            finalRows: [['2026-11-29', '08:30', '1A', 'Budi', 'TOYOTA', 'AVANZA', '67120 - AB6 EXTEND LHD', 'Zero Defect', '-', 0, 50, '', '', '', '', '', '', '', '']]
        );

        $res = $this->withSession($this->adminSession())->post(route('admin.defect_import.preview'), ['file' => $file]);
        $res->assertStatus(200);
        $res->assertSee('Simpan 1 Baris ke Database');
    }
}
