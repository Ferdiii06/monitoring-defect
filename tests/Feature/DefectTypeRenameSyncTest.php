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

    public function test_update_sub_defect_succeeds_including_keeping_same_name_with_different_case(): void
    {
        $dt = DefectType::create(['name' => 'TERMINAL', 'type' => 'Pre Assy']);
        $sub = SubDefectType::create(['defect_type_id' => $dt->id, 'name' => 'C.1 - TERPOTONG']);

        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.sub.update', $sub->id), [
                'name' => 'c.1 - terpotong',
            ])
            ->assertRedirect(route('admin.master.defect_types.index', ['type' => 'Pre Assy']))
            ->assertSessionHas('success');

        $this->assertSame('C.1 - TERPOTONG', $sub->fresh()->name);
    }

    public function test_update_sub_defect_validation_fails_when_name_is_empty_or_whitespace(): void
    {
        $dt = DefectType::create(['name' => 'TERMINAL', 'type' => 'Pre Assy']);
        $sub = SubDefectType::create(['defect_type_id' => $dt->id, 'name' => 'C.1 - TERPOTONG']);

        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.sub.update', $sub->id), [
                'name' => '',
            ])
            ->assertSessionHasErrors('name');

        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.sub.update', $sub->id), [
                'name' => '   ',
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame('C.1 - TERPOTONG', $sub->fresh()->name);
    }

    public function test_store_and_update_sub_defect_reject_case_insensitive_duplicate_within_same_defect_type(): void
    {
        $dt1 = DefectType::create(['name' => 'TERMINAL', 'type' => 'Pre Assy']);
        $dt2 = DefectType::create(['name' => 'SEAL', 'type' => 'Pre Assy']);

        $sub1 = SubDefectType::create(['defect_type_id' => $dt1->id, 'name' => 'BENT']);
        $sub2 = SubDefectType::create(['defect_type_id' => $dt1->id, 'name' => 'CUT']);

        // Store duplicate (case-insensitive & trimmed) in same defect_type_id -> fail
        $this->withSession($this->adminSession())
            ->post(route('admin.master.defect_types.sub.store', $dt1->id), [
                'name' => '  bent  ',
            ])
            ->assertSessionHasErrors('name');

        // Store same name in different defect_type_id -> allowed
        $this->withSession($this->adminSession())
            ->post(route('admin.master.defect_types.sub.store', $dt2->id), [
                'name' => 'BENT',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Update sub2 to collide with sub1 (case-insensitive) -> fail
        $this->withSession($this->adminSession())
            ->put(route('admin.master.defect_types.sub.update', $sub2->id), [
                'name' => 'bent',
            ])
            ->assertSessionHasErrors('name');

        $this->assertSame('CUT', $sub2->fresh()->name);
    }

    public function test_non_admin_cannot_update_sub_defect(): void
    {
        $dt = DefectType::create(['name' => 'TERMINAL', 'type' => 'Pre Assy']);
        $sub = SubDefectType::create(['defect_type_id' => $dt->id, 'name' => 'C.1 - TERPOTONG']);

        $this->withSession([
            'logged_in' => true,
            'user_role' => 'User',
            'user_name' => 'OP1',
        ])->put(route('admin.master.defect_types.sub.update', $sub->id), [
            'name' => 'DIUBAH',
        ])->assertRedirect(route('operator.home'));

        $this->assertSame('C.1 - TERPOTONG', $sub->fresh()->name);
    }

    public function test_store_sub_defect_normalizes_name_to_uppercase_and_index_computes_sub_affected_counts(): void
    {
        $dt = DefectType::create(['name' => 'TERMINAL', 'type' => 'Pre Assy']);

        $this->withSession($this->adminSession())
            ->post(route('admin.master.defect_types.sub.store', $dt->id), [
                'name' => '  c.2 - terkelupas  ',
            ])
            ->assertRedirect(route('admin.master.defect_types.index', ['type' => 'Pre Assy']))
            ->assertSessionHasNoErrors();

        $sub = SubDefectType::where('defect_type_id', $dt->id)->firstOrFail();
        $this->assertSame('C.2 - TERKELUPAS', $sub->name);

        Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP1',
            'shift'            => '1A',
            'jenis_assy'       => 'Pre Assy',
            'jenis_defect'     => 'TERMINAL',
            'jenis_sub_defect' => 'C.2 - TERKELUPAS',
            'quantity'         => 1,
        ]);

        // Different jenis_assy should not be counted
        Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP2',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'TERMINAL',
            'jenis_sub_defect' => 'C.2 - TERKELUPAS',
            'quantity'         => 1,
        ]);

        $res = $this->withSession($this->adminSession())
            ->get(route('admin.master.defect_types.index', ['type' => 'Pre Assy']))
            ->assertOk();

        $subAffectedCounts = $res->viewData('subAffectedCounts');
        $this->assertSame(1, $subAffectedCounts[$sub->id] ?? null);
    }
}
