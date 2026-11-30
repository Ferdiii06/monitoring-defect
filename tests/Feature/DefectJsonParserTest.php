<?php

namespace Tests\Feature;

use App\Models\CarType;
use App\Models\Carline;
use App\Models\Defect;
use App\Models\FinalAssyInspectType;
use App\Models\PreAssyMachine;
use App\Models\User;
use App\Services\DefectJsonParserService;
use App\Services\OfflineMasterDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DefectJsonParserTest extends TestCase
{
    use RefreshDatabase;

    private function writeTempJson(array|string $content): string
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'defect_json_' . Str::uuid() . '.json';
        file_put_contents($path, is_string($content) ? $content : json_encode($content));

        return $path;
    }

    public function test_produces_stable_snapshot_and_version_hash_that_changes_when_master_data_changes(): void
    {
        $service = app(OfflineMasterDataService::class);

        $v1 = $service->version();
        $v2 = $service->version();
        $this->assertSame($v1, $v2);

        $snap = $service->snapshot();
        $this->assertArrayHasKey('conveyorMap', $snap);
        $this->assertArrayHasKey('preAssyCarlines', $snap);
        $this->assertArrayHasKey('inspectProcessTypesList', $snap);
        $this->assertArrayHasKey('finalAssyInspectTypesList', $snap);
        $this->assertArrayHasKey('areaDitemukanFinal', $snap);
        $this->assertArrayHasKey('areaDitemukanPre', $snap);
        $this->assertArrayHasKey('finalAssyDefects', $snap);
        $this->assertArrayHasKey('preAssyDefects', $snap);

        CarType::create(['name' => 'NEW_CAR_TYPE']);
        $v3 = $service->version();
        $this->assertNotSame($v1, $v3);
    }

    public function test_parses_valid_final_assy_and_pre_assy_json_entries(): void
    {
        $user = User::factory()->create(['name' => 'GL_TEST']);
        $carType = CarType::create(['name' => 'TOYOTA']);
        $carlineFinal = Carline::create(['name' => '123A', 'car_type_id' => $carType->id, 'jenis_assy' => 'Final Assy']);
        $carlinePre = Carline::create(['name' => 'PRE-01', 'jenis_assy' => 'Pre Assy']);
        PreAssyMachine::create(['carline_id' => $carlinePre->id, 'name' => 'MC-01', 'is_active' => true]);

        $master = app(OfflineMasterDataService::class);
        $parser = app(DefectJsonParserService::class);

        $path = $this->writeTempJson([
            'meta' => [
                'schema_version'      => 1,
                'generated_at'        => '2026-11-30T09:00:00+07:00',
                'master_data_version' => $master->version(),
                'gl_user_name'        => $user->name,
                'shift'               => '1A',
            ],
            'entries' => [
                [
                    'client_uuid'    => Str::uuid()->toString(),
                    'type'           => 'Final Assy',
                    'tanggal'        => '2026-11-30',
                    'jam'            => '08:30',
                    'jenis_mobil'    => 'TOYOTA',
                    'conveyor'       => $carlineFinal->name,
                    'area_ditemukan' => 'CK',
                    'jenis_defect'   => 'INSER CIRCUIT',
                    'sub_defect'     => '1.A - CROSS CIRCUIT',
                    'jumlah'         => 2,
                    'end_number'     => 'E-01',
                ],
                [
                    'client_uuid'    => Str::uuid()->toString(),
                    'type'           => 'Pre Assy',
                    'tanggal'        => '2026-11-30',
                    'jam'            => '08:45',
                    'carline_id'     => $carlinePre->id,
                    'area_ditemukan' => 'Cutting',
                    'jenis_defect'   => 'CORE',
                    'sub_defect'     => 'A.1 - FRAYING',
                    'jumlah'         => 1,
                    'no_mesin'       => 'MC-01',
                    'ditemukan_oleh' => 'Inspektor',
                ],
            ],
        ]);

        $result = $parser->parse($path);
        @unlink($path);

        $this->assertEmpty($result['errors']);
        $this->assertEmpty($result['warnings']);
        $this->assertCount(2, $result['rows']);
        $this->assertSame(1, $result['summary']['Final Assy']['valid']);
        $this->assertSame(1, $result['summary']['Pre Assy']['valid']);
    }

    public function test_enforces_conditional_form_parity_rules(): void
    {
        $user = User::factory()->create(['name' => 'GL_PARITY']);
        FinalAssyInspectType::create(['name' => 'Visual']);
        $carlinePre = Carline::create(['name' => 'PRE-02', 'jenis_assy' => 'Pre Assy']);
        PreAssyMachine::create(['carline_id' => $carlinePre->id, 'name' => 'MC-02', 'is_active' => true]);

        $master = app(OfflineMasterDataService::class);
        $parser = app(DefectJsonParserService::class);

        $path = $this->writeTempJson([
            'meta' => [
                'schema_version'      => 1,
                'generated_at'        => '2026-11-30T09:00:00+07:00',
                'master_data_version' => $master->version(),
                'gl_user_name'        => $user->name,
                'shift'               => '1A',
            ],
            'entries' => [
                // Final Assy Zero Defect: area_ditemukan & end_number nullable
                [
                    'client_uuid'  => Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '09:00',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'CONV-1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
                // MAZDA missing final_inspect_type_id -> error
                [
                    'client_uuid'    => Str::uuid()->toString(),
                    'type'           => 'Final Assy',
                    'tanggal'        => '2026-11-30',
                    'jam'            => '09:05',
                    'jenis_mobil'    => 'MAZDA',
                    'conveyor'       => 'CONV-M',
                    'area_ditemukan' => 'CK',
                    'jenis_defect'   => 'INSER CIRCUIT',
                    'jumlah'         => 1,
                    'end_number'     => 'E-02',
                ],
                // Pre Assy with active machine missing no_mesin & ditemukan_oleh -> error
                [
                    'client_uuid'    => Str::uuid()->toString(),
                    'type'           => 'Pre Assy',
                    'tanggal'        => '2026-11-30',
                    'jam'            => '09:10',
                    'carline_id'     => $carlinePre->id,
                    'area_ditemukan' => 'Cutting',
                    'jenis_defect'   => 'CORE',
                    'jumlah'         => 1,
                ],
            ],
        ]);

        $result = $parser->parse($path);
        @unlink($path);

        $this->assertCount(1, $result['rows']);
        $this->assertSame(1, $result['summary']['Final Assy']['valid']);
        $this->assertSame(1, $result['summary']['Final Assy']['errors']);
        $this->assertSame(1, $result['summary']['Pre Assy']['errors']);
    }

    public function test_skips_duplicate_client_uuid_in_db_and_within_same_file_with_warning(): void
    {
        $user = User::factory()->create(['name' => 'GL_DUP']);
        $existingUuid = Str::uuid()->toString();
        Defect::create([
            'waktu'            => now(),
            'user_name'        => $user->name,
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Zero Defect',
            'jenis_sub_defect' => '-',
            'quantity'         => 0,
            'client_uuid'      => $existingUuid,
        ]);

        $dupInFileUuid = Str::uuid()->toString();
        $master = app(OfflineMasterDataService::class);
        $parser = app(DefectJsonParserService::class);

        $path = $this->writeTempJson([
            'meta' => [
                'schema_version'      => 1,
                'generated_at'        => '2026-11-30T09:00:00+07:00',
                'master_data_version' => $master->version(),
                'gl_user_name'        => $user->name,
                'shift'               => '1A',
            ],
            'entries' => [
                [
                    'client_uuid'  => $existingUuid,
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '09:00',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
                [
                    'client_uuid'  => $dupInFileUuid,
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '09:05',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
                [
                    'client_uuid'  => $dupInFileUuid,
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '09:10',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
            ],
        ]);

        $result = $parser->parse($path);
        @unlink($path);

        $this->assertEmpty($result['errors']);
        $this->assertCount(1, $result['rows']);
        $this->assertSame(2, $result['summary']['skipped']);
        $this->assertCount(2, $result['warnings']);
    }

    public function test_warns_on_master_data_version_mismatch_and_handles_forced_user_name(): void
    {
        $parser = app(DefectJsonParserService::class);

        $path = $this->writeTempJson([
            'meta' => [
                'schema_version'      => 1,
                'generated_at'        => '2026-11-30T09:00:00+07:00',
                'master_data_version' => 'outdated-hash',
                'gl_user_name'        => 'UNKNOWN_USER',
                'shift'               => '1A',
            ],
            'entries' => [
                [
                    'client_uuid'  => Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '09:00',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
            ],
        ]);

        $resUnknown = $parser->parse($path);
        $this->assertNotEmpty($resUnknown['errors']);

        $resForced = $parser->parse($path, 'FORCED_GL');
        @unlink($path);

        $this->assertEmpty($resForced['errors']);
        $this->assertCount(1, $resForced['warnings']);
        $this->assertSame('FORCED_GL', $resForced['rows'][0]['user_name']);
    }

    public function test_rejects_corrupted_json_wrong_schema_max_entries_invalid_jam_and_negative_jumlah(): void
    {
        $user = User::factory()->create(['name' => 'GL_ERR']);
        $master = app(OfflineMasterDataService::class);
        $parser = app(DefectJsonParserService::class);

        $p1 = $this->writeTempJson('{bad-json');
        $this->assertNotEmpty($parser->parse($p1)['errors']);
        @unlink($p1);

        $p2 = $this->writeTempJson(['meta' => ['schema_version' => 2], 'entries' => []]);
        $this->assertNotEmpty($parser->parse($p2)['errors']);
        @unlink($p2);

        $p3 = $this->writeTempJson([
            'meta'    => ['schema_version' => 1, 'gl_user_name' => $user->name],
            'entries' => array_fill(0, DefectJsonParserService::MAX_ENTRIES + 1, []),
        ]);
        $this->assertNotEmpty($parser->parse($p3)['errors']);
        @unlink($p3);

        $p4 = $this->writeTempJson([
            'meta' => [
                'schema_version'      => 1,
                'master_data_version' => $master->version(),
                'gl_user_name'        => $user->name,
                'shift'               => '1A',
            ],
            'entries' => [
                [
                    'client_uuid'  => Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '25:99',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => -5,
                ],
            ],
        ]);
        $res4 = $parser->parse($p4);
        @unlink($p4);
        $this->assertCount(2, $res4['errors']);
    }

    public function test_per_entry_shift_fallback_and_validation(): void
    {
        $user = User::factory()->create(['name' => 'GL_SHIFT']);
        $master = app(OfflineMasterDataService::class);
        $parser = app(DefectJsonParserService::class);

        $path = $this->writeTempJson([
            'meta' => [
                'schema_version'      => 1,
                'master_data_version' => $master->version(),
                'gl_user_name'        => $user->name,
                'shift'               => '1A',
            ],
            'entries' => [
                [
                    'client_uuid'  => Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '08:00',
                    'shift'        => '2B',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
                [
                    'client_uuid'  => Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '08:05',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
                [
                    'client_uuid'  => Str::uuid()->toString(),
                    'type'         => 'Final Assy',
                    'tanggal'      => '2026-11-30',
                    'jam'          => '08:10',
                    'shift'        => '3A',
                    'jenis_mobil'  => 'TOYOTA',
                    'conveyor'     => 'C1',
                    'jenis_defect' => 'Zero Defect',
                    'jumlah'       => 0,
                ],
            ],
        ]);

        $res = $parser->parse($path);
        @unlink($path);

        $this->assertCount(2, $res['rows']);
        $this->assertSame('2B', $res['rows'][0]['shift']);
        $this->assertSame('1A', $res['rows'][1]['shift']);
        $this->assertCount(1, $res['errors']);
        $this->assertStringContainsString('3A', $res['errors'][0]['reason']);
    }

    public function test_sample_error_and_warning_messages_contain_no_technical_jargon(): void
    {
        $parser = app(DefectJsonParserService::class);
        $forbidden = ['meta.', 'schema_version', 'client_uuid', 'master_data_version', 'file_hash', 'JSON', 'null', 'payload', 'exception'];

        $errPath = base_path('docs/json-samples/sample_error.json');
        $warnPath = base_path('docs/json-samples/sample_warning.json');

        $errRes = $parser->parse($errPath, 'GL_SAMPLE');
        $warnRes = $parser->parse($warnPath, 'GL_SAMPLE');

        $this->assertCount(3, $errRes['errors']);
        $this->assertNotEmpty($warnRes['warnings']);

        foreach (array_merge($errRes['errors'], $errRes['warnings'], $warnRes['errors'], $warnRes['warnings']) as $msg) {
            $reason = $msg['reason'] ?? '';
            foreach ($forbidden as $term) {
                $this->assertStringNotContainsString($term, $reason, "Found forbidden technical term '{$term}' in message: {$reason}");
            }
        }
    }
}
