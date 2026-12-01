<?php

namespace Tests\Feature;

use App\Models\DefectType;
use App\Models\SubDefectType;
use App\Services\OfflineMasterDataService;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDefectSingleSourceTest extends TestCase
{
    use RefreshDatabase;

    private function operatorSession(): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'User',
            'user_name'     => 'GL_MASTER',
            'current_shift' => '1A',
        ];
    }

    public function test_renaming_defect_type_in_db_updates_online_and_offline_forms_and_version(): void
    {
        $dt = DefectType::create(['name' => 'SEAL SUMBER', 'type' => 'Pre Assy']);
        SubDefectType::create(['defect_type_id' => $dt->id, 'name' => 'F.1 - TERPOTONG', 'code' => 'F.1']);

        $master = app(OfflineMasterDataService::class);
        $v1 = $master->version();

        $dt->update(['name' => 'SEAL RUBER']);

        $v2 = $master->version();
        $this->assertNotSame($v1, $v2);

        $snap = $master->snapshot();
        $this->assertArrayHasKey('SEAL RUBER', $snap['preAssyDefects']);
        $this->assertArrayNotHasKey('SEAL SUMBER', $snap['preAssyDefects']);

        $this->withSession($this->operatorSession())
            ->get(route('input_defect.create', ['type' => 'Pre Assy']))
            ->assertOk()
            ->assertSee('SEAL RUBER')
            ->assertDontSee('SEAL SUMBER');
    }

    public function test_new_defect_type_appears_before_zero_defect_and_sub_defects_sort_naturally(): void
    {
        $dt1 = DefectType::create(['name' => 'TERMINAL', 'type' => 'Pre Assy']);
        SubDefectType::create(['defect_type_id' => $dt1->id, 'name' => 'B.10 - LEPAS DARI CIRCUIT', 'code' => 'B.10']);
        SubDefectType::create(['defect_type_id' => $dt1->id, 'name' => 'B.2 - BENT UP', 'code' => 'B.2']);

        $dtNew = DefectType::create(['name' => 'AAA NEW DEFECT', 'type' => 'Pre Assy']);
        SubDefectType::create(['defect_type_id' => $dtNew->id, 'name' => 'Z.1 - TEST', 'code' => 'Z.1']);

        $map = app(OfflineMasterDataService::class)->snapshot()['preAssyDefects'];
        $keys = array_keys($map);

        $this->assertSame(['TERMINAL', 'AAA NEW DEFECT', 'Zero Defect'], $keys);
        $this->assertSame(['B.2 - BENT UP', 'B.10 - LEPAS DARI CIRCUIT'], $map['TERMINAL']);
    }

    public function test_seeder_order_and_raw_names_match_legacy_order_with_zero_defect_last(): void
    {
        $this->seed(MasterDataSeeder::class);

        $snap = app(OfflineMasterDataService::class)->snapshot();

        $expectedFinalKeys = [
            'INSER CIRCUIT',
            'DAMAGE/DEFORM/BROKEN PART',
            'MISSING PART',
            'DIMENSON DEFECT',
            'HALF LOCK / INCOMPLETE DOCKING',
            'WRONG PART',
            'TAPING DEFECT',
            'WRONG ORIENTATION PART',
            'CUTTING - CRIMPING PRE ASSY DEFECT',
            'INJECTION GROMMET / SISUI DEFECT',
            'LAIN-LAIN',
            'Zero Defect',
        ];
        $this->assertSame($expectedFinalKeys, array_keys($snap['finalAssyDefects']));

        $expectedPreKeys = [
            'CORE',
            'TERMINAL',
            'FRONT CRIMPING',
            'REAR CRIMPING',
            'INSULATION',
            'SEAL SUMBER',
            'CRIMPING',
            'LAIN-LAIN',
            'Zero Defect',
        ];
        $this->assertSame($expectedPreKeys, array_keys($snap['preAssyDefects']));

        // Trailing space preserved without trimming
        $this->assertContains('2.K - DAMAGE RELAY ', $snap['finalAssyDefects']['DAMAGE/DEFORM/BROKEN PART']);
    }
}
