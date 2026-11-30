<?php

namespace Tests\Feature;

use App\Models\Defect;
use App\Models\DefectImport;
use App\Models\User;
use App\Services\OfflineMasterDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class DefectJsonImportTest extends TestCase
{
    use RefreshDatabase;

    private function adminSession(string $name = 'ADMIN_TEST'): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'Administrator',
            'user_name'     => $name,
            'current_shift' => '1A',
        ];
    }

    private function glSession(string $name = 'GL_TEST'): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'User',
            'user_name'     => $name,
            'current_shift' => '1A',
        ];
    }

    private function makeJsonUpload(array|string $payload, string $filename = 'backup.json'): UploadedFile
    {
        $content = is_string($payload) ? $payload : json_encode($payload);

        return UploadedFile::fake()->createWithContent($filename, $content);
    }

    private function validPayload(string $glName, ?string $uuid = null, string $tanggal = '2026-11-30', string $jam = '08:15'): array
    {
        $master = app(OfflineMasterDataService::class);

        return [
            'meta' => [
                'schema_version'      => 1,
                'generated_at'        => '2026-11-30T08:30:00+07:00',
                'master_data_version' => $master->version(),
                'gl_user_name'        => $glName,
                'shift'               => '1A',
            ],
            'entries' => [
                [
                    'client_uuid'  => $uuid ?? Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => $tanggal,
                    'jam'          => $jam,
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'CONV-1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
            ],
        ];
    }

    public function test_guest_rejected_and_gl_cannot_access_admin_json_routes(): void
    {
        $this->get(route('admin.json_import.index'))->assertRedirect(route('login'));
        $this->get(route('operator.json_import.index'))->assertRedirect(route('login'));

        $this->withSession($this->glSession())
            ->get(route('operator.json_import.index'))
            ->assertOk();

        $this->withSession($this->glSession())
            ->get(route('admin.json_import.index'))
            ->assertRedirect();

        $this->withSession($this->glSession())
            ->post(route('admin.json_import.preview'))
            ->assertRedirect();

        $this->withSession($this->adminSession())
            ->get(route('admin.json_import.index'))
            ->assertOk();
    }

    public function test_admin_sidebar_has_import_dropdown_with_json_and_excel_links(): void
    {
        $response = $this->withSession($this->adminSession())
            ->get(route('admin.json_import.index'));

        $response->assertOk()
            ->assertSee('Upload Form Offline')
            ->assertSee('Import Excel')
            ->assertSee(route('admin.json_import.index'), false)
            ->assertSee(route('admin.defect_import.index'), false);

        $this->withSession($this->glSession())
            ->get(route('operator.home'))
            ->assertOk()
            ->assertSee('Upload Form Offline')
            ->assertDontSee('Import JSON Offline');
    }

    public function test_preview_valid_and_error_json_and_rejects_duplicate_file_hash(): void
    {
        $gl = User::factory()->create(['name' => 'GL_A']);
        $payload = $this->validPayload($gl->name);

        // Valid preview
        $this->withSession($this->adminSession())
            ->post(route('admin.json_import.preview'), ['file' => $this->makeJsonUpload($payload)])
            ->assertOk()
            ->assertSee('Simpan 1 Baris ke Database');

        // Error preview (bad json)
        $this->withSession($this->adminSession())
            ->post(route('admin.json_import.preview'), ['file' => $this->makeJsonUpload('{bad')])
            ->assertOk()
            ->assertSee('Daftar Error')
            ->assertDontSee('Simpan 0 Baris ke Database');

        // Duplicate file_hash rejected
        $file = $this->makeJsonUpload($payload, 'dup.json');
        DefectImport::create([
            'file_name'       => 'dup.json',
            'file_hash'       => hash('sha256', json_encode($payload)),
            'source'          => 'json',
            'imported_by'     => 'ADMIN_TEST',
            'final_assy_rows' => 1,
            'pre_assy_rows'   => 0,
            'created_at'      => now(),
        ]);

        $this->withSession($this->adminSession())
            ->post(route('admin.json_import.preview'), ['file' => $file])
            ->assertRedirect(route('admin.json_import.index'))
            ->assertSessionHas('error');
    }

    public function test_duplicate_client_uuid_in_db_is_skipped_with_warning_and_file_still_processed(): void
    {
        $gl = User::factory()->create(['name' => 'GL_DUP']);
        $existingUuid = Str::uuid()->toString();
        Defect::create([
            'waktu'            => now(),
            'user_name'        => $gl->name,
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Zero Defect',
            'jenis_sub_defect' => '-',
            'quantity'         => 0,
            'client_uuid'      => $existingUuid,
        ]);

        $payload = $this->validPayload($gl->name, $existingUuid);
        $payload['entries'][] = [
            'client_uuid'  => Str::uuid()->toString(),
            'type'         => 'Final Assy',
            'tanggal'      => '2026-11-30',
            'jam'          => '09:00',
            'jenis_mobil'  => 'TOYOTA',
            'conveyor'     => 'CONV-1',
            'jenis_defect' => 'Zero Defect',
            'jumlah'       => 0,
        ];

        $this->withSession($this->adminSession())
            ->post(route('admin.json_import.preview'), ['file' => $this->makeJsonUpload($payload)])
            ->assertOk()
            ->assertSee('Dilewati (Duplikat): 1')
            ->assertSee('Simpan 1 Baris ke Database');
    }

    public function test_gl_upload_forces_user_name_from_session_and_stores_correctly_via_server_reparse(): void
    {
        $uuid = Str::uuid()->toString();
        $payload = $this->validPayload('OTHER_GL_IN_JSON', $uuid, '2026-11-30', '08:15');

        $previewRes = $this->withSession($this->glSession('GL_SESSION_REAL'))
            ->post(route('operator.json_import.preview'), ['file' => $this->makeJsonUpload($payload)]);

        $previewRes->assertOk()
            ->assertSee('GL_SESSION_REAL')
            ->assertDontSee('OTHER_GL_IN_JSON');

        $token = $previewRes->viewData('token');

        // Even if extra/tampered fields are sent in store request, server re-parses temp file
        $storeRes = $this->withSession($this->glSession('GL_SESSION_REAL'))
            ->post(route('operator.json_import.store'), [
                'token'     => $token,
                'user_name' => 'HACKED_USER',
            ]);

        $storeRes->assertRedirect(route('operator.json_import.index'))
            ->assertSessionHas('success');

        $batch = DefectImport::where('source', 'json')->first();
        $this->assertNotNull($batch);
        $this->assertSame('GL_SESSION_REAL', $batch->imported_by);
        $this->assertSame(1, $batch->final_assy_rows);

        $defect = Defect::where('client_uuid', $uuid)->first();
        $this->assertNotNull($defect);
        $this->assertSame($batch->id, $defect->import_batch_id);
        $this->assertSame('GL_SESSION_REAL', $defect->user_name);
        $this->assertSame('2026-11-30 08:15:00', $defect->waktu->format('Y-m-d H:i:s'));
    }

    public function test_store_saves_per_entry_shift_and_preview_displays_shift_column(): void
    {
        $payload = $this->validPayload('GL_SHIFT_TEST', Str::uuid()->toString(), '2026-11-30', '08:00');
        $payload['entries'][0]['shift'] = '1A';
        $payload['entries'][] = [
            'client_uuid'  => Str::uuid()->toString(),
            'type'         => 'Final Assy',
            'tanggal'      => '2026-11-30',
            'jam'          => '16:00',
            'shift'        => '2B',
            'jenis_mobil'  => 'TOYOTA',
            'conveyor'     => 'CONV-1',
            'jenis_defect' => 'Zero Defect',
            'jumlah'       => 0,
        ];

        $previewRes = $this->withSession($this->glSession('GL_SHIFT_TEST'))
            ->post(route('operator.json_import.preview'), ['file' => $this->makeJsonUpload($payload)]);

        $previewRes->assertOk()
            ->assertSee('Shift')
            ->assertSee('1A')
            ->assertSee('2B');

        $token = $previewRes->viewData('token');

        $this->withSession($this->glSession('GL_SHIFT_TEST'))
            ->post(route('operator.json_import.store'), ['token' => $token])
            ->assertRedirect(route('operator.json_import.index'));

        $this->assertDatabaseHas('defects', ['client_uuid' => $payload['entries'][0]['client_uuid'], 'shift' => '1A']);
        $this->assertDatabaseHas('defects', ['client_uuid' => $payload['entries'][1]['client_uuid'], 'shift' => '2B']);
    }
}
