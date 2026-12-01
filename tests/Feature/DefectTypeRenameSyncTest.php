<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\SubDefectType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class DefectTypeRenameSyncTest extends TestCase
{
    use RefreshDatabase;

    private function adminSession(): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'Administrator',
            'user_name'     => 'ADMIN_SYNC',
            'current_shift' => '1A',
        ];
    }

    public function test_rename_pre_assy_defect_type_syncs_only_pre_assy_and_logs_activity(): void
    {
        $dtPre = DefectType::create(['name' => 'SEAL SUMBER', 'type' => 'Pre Assy']);
        $dtFinal = DefectType::create(['name' => 'SEAL SUMBER', 'type' => 'Final Assy']);

        $preDefect = Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => 'Pre Assy',
            'jenis_defect'     => 'SEAL SUMBER',
            'jenis_sub_defect' => 'F.1 - TERPOTONG',
            'quantity'         => 2,
        ]);

        $finalDefect = Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP2',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'SEAL SUMBER',
            'jenis_sub_defect' => 'F.1 - TERPOTONG',
            'quantity'         => 3,
        ]);

        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.update', $dtPre->id), [
                'name' => 'SEAL RUBER',
                'type' => 'Pre Assy',
            ])
            ->assertRedirect();

        $this->assertSame('SEAL RUBER', $preDefect->fresh()->jenis_defect);
        $this->assertSame('SEAL SUMBER', $finalDefect->fresh()->jenis_defect);

        $log = ActivityLog::where('jenis_aksi', 'Update Master Defect')->first();
        $this->assertNotNull($log);
        $this->assertStringContainsString('Pre Assy', $log->aktivitas);
        $this->assertStringContainsString('1 data defect', $log->aktivitas);
    }

    public function test_rename_sub_defect_syncs_only_under_parent_defect_type(): void
    {
        $dt1 = DefectType::create(['name' => 'WRONG PART', 'type' => 'Final Assy']);
        $dt2 = DefectType::create(['name' => 'HALF LOCK', 'type' => 'Final Assy']);
        $sub = SubDefectType::create(['defect_type_id' => $dt1->id, 'name' => '6.B - MISALIGN', 'code' => '6.B']);

        $dUnderParent = Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'WRONG PART',
            'jenis_sub_defect' => '6.B - MISALIGN',
            'quantity'         => 1,
        ]);

        $dOtherParent = Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP2',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'HALF LOCK',
            'jenis_sub_defect' => '6.B - MISALIGN',
            'quantity'         => 1,
        ]);

        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.sub.update', $sub->id), [
                'name' => '6.B - MISALIGN BARU',
            ])
            ->assertRedirect();

        $this->assertSame('6.B - MISALIGN BARU', $dUnderParent->fresh()->jenis_sub_defect);
        $this->assertSame('6.B - MISALIGN', $dOtherParent->fresh()->jenis_sub_defect);
    }

    public function test_rework_lain_lain_rows_are_untouched_and_rollback_works_on_failure(): void
    {
        $dt = DefectType::create(['name' => 'Lain-lain', 'type' => 'Final Assy']);

        $reworkRow = Defect::create([
            'waktu'            => now(),
            'user_name'        => 'RW1',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'rework_group_id'  => Str::uuid()->toString(),
            'status_rework'    => 'OPEN',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => null,
            'rework_lain_lain' => 'Custom rework',
            'quantity'         => 1,
        ]);

        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.update', $dt->id), [
                'name' => 'LAIN-LAIN BARU',
                'type' => 'Final Assy',
            ])
            ->assertRedirect();

        $this->assertSame('Lain-lain', $reworkRow->fresh()->jenis_defect);

        // Rollback test on transaction failure
        $dtRollback = DefectType::create(['name' => 'OLD_ROLLBACK', 'type' => 'Pre Assy']);
        $dRollback = Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP_RB',
            'shift'            => '1A',
            'jenis_assy'       => 'Pre Assy',
            'jenis_defect'     => 'OLD_ROLLBACK',
            'jenis_sub_defect' => 'SUB_1',
            'quantity'         => 1,
        ]);

        try {
            DB::transaction(function () use ($dtRollback) {
                $dtRollback->update(['name' => 'NEW_ROLLBACK']);
                Defect::where('jenis_assy', 'Pre Assy')
                    ->where('jenis_defect', 'OLD_ROLLBACK')
                    ->update(['jenis_defect' => 'NEW_ROLLBACK']);
                throw new \RuntimeException('Simulated mid-transaction failure');
            });
        } catch (\RuntimeException $e) {
            // Expected
        }

        $this->assertSame('OLD_ROLLBACK', $dtRollback->fresh()->name);
        $this->assertSame('OLD_ROLLBACK', $dRollback->fresh()->jenis_defect);
    }

    public function test_dashboard_pareto_merges_renamed_defect_into_single_bar(): void
    {
        $dt = DefectType::create(['name' => 'SEAL SUMBER', 'type' => 'Pre Assy']);

        Defect::create([
            'waktu'            => now()->subHour(),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => 'Pre Assy',
            'jenis_defect'     => 'SEAL SUMBER',
            'jenis_sub_defect' => 'F.1 - TERPOTONG',
            'quantity'         => 4,
        ]);

        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.update', $dt->id), [
                'name' => 'SEAL RUBER',
                'type' => 'Pre Assy',
            ])
            ->assertRedirect();

        Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => 'Pre Assy',
            'jenis_defect'     => 'SEAL RUBER',
            'jenis_sub_defect' => 'F.1 - TERPOTONG',
            'quantity'         => 6,
        ]);

        $res = $this->withSession($this->adminSession())
            ->getJson(route('admin.dashboard.analytics', ['pareto_by' => 'defect']))
            ->assertOk();

        $paretoPre = $res->json('pareto_defect_pre');
        $this->assertCount(1, $paretoPre);
        $this->assertSame('SEAL RUBER', $paretoPre[0]['name']);
        $this->assertSame(10, $paretoPre[0]['total']);
    }
}
