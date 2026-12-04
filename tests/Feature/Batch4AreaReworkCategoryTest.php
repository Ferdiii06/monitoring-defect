<?php

namespace Tests\Feature;

use App\Models\AreaDitemukan;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\SubDefectType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Tests\TestCase;

class Batch4AreaReworkCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (class_exists(Once::class)) {
            Once::flush();
        }

        Http::fake([
            '*/users*' => Http::response(['data' => []], 200),
            '*'        => Http::response([], 200),
        ]);
    }

    private function adminSession(): array
    {
        return [
            'logged_in'     => true,
            'user_name'     => 'Admin QA',
            'user_role'     => 'Administrator',
            'current_shift' => '1A',
        ];
    }

    private function operatorSession(): array
    {
        return [
            'logged_in'     => true,
            'user_name'     => 'Operator QA',
            'user_role'     => 'User',
            'current_shift' => '1A',
        ];
    }

    private function reworkSession(): array
    {
        return [
            'logged_in'     => true,
            'user_name'     => 'Rework QA',
            'user_role'     => 'Rework',
            'current_shift' => '1A',
        ];
    }

    public function test_a_ck_rework_dan_ck_final_assy_bisa_ada_bersamaan(): void
    {
        $ckFinal = AreaDitemukan::updateOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => AreaDitemukan::TIPE_ASSEMBLY_DEFECT, 'is_active' => true]
        );

        $ckRework = AreaDitemukan::updateOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_REWORK],
            ['tipe' => AreaDitemukan::TIPE_ASSEMBLY_DEFECT, 'is_active' => true]
        );

        $this->assertNotSame($ckFinal->id, $ckRework->id);
        $this->assertSame(AreaDitemukan::KATEGORI_FINAL_ASSY, $ckFinal->kategori);
        $this->assertSame(AreaDitemukan::KATEGORI_REWORK, $ckRework->kategori);
        // Rework selalu dipaksa internal_defect (tidak punya pilihan Tipe Defect)
        $this->assertSame(AreaDitemukan::TIPE_INTERNAL_DEFECT, $ckRework->tipe);

        // Model assemblyNames() default hanya Final Assy agar Dashboard Final Assy tidak terpengaruh
        $this->assertContains('CK', AreaDitemukan::assemblyNames());
        $this->assertNotContains('CK', AreaDitemukan::assemblyNames(AreaDitemukan::KATEGORI_REWORK));
        $this->assertSame(
            AreaDitemukan::TIPE_ASSEMBLY_DEFECT,
            AreaDitemukan::resolveTipeByName('CK', AreaDitemukan::KATEGORI_FINAL_ASSY)
        );
        $this->assertSame(
            AreaDitemukan::TIPE_INTERNAL_DEFECT,
            AreaDitemukan::resolveTipeByName('CK', AreaDitemukan::KATEGORI_REWORK)
        );
    }

    public function test_b_rename_hapus_nonaktifkan_ck_rework_tidak_menyentuh_ck_final_assy_dan_sebaliknya(): void
    {
        $ckFinal = AreaDitemukan::firstOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => true]
        );
        $ckRework = AreaDitemukan::firstOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_REWORK],
            ['tipe' => AreaDitemukan::TIPE_ASSEMBLY_DEFECT, 'is_active' => true]
        );

        // 1. Nonaktifkan CK Rework -> CK Final Assy tetap aktif
        $this->withSession($this->adminSession())
            ->patch(route('admin.master.area_ditemukans.toggle', ['id' => $ckRework->id, 'kategori' => 'Rework']))
            ->assertRedirect();

        $this->assertFalse($ckRework->fresh()->is_active);
        $this->assertTrue($ckFinal->fresh()->is_active);

        // 2. Rename CK Rework -> CK Final Assy tetap bernama CK
        $this->withSession($this->adminSession())
            ->put(route('admin.master.area_ditemukans.update', ['id' => $ckRework->id, 'kategori' => 'Rework']), [
                'name'     => 'CK_RWK_RENAMED',
                'kategori' => AreaDitemukan::KATEGORI_REWORK,
                'tipe'     => AreaDitemukan::TIPE_ASSEMBLY_DEFECT,
            ])
            ->assertRedirect();

        $this->assertSame('CK_RWK_RENAMED', $ckRework->fresh()->name);
        $this->assertSame('CK', $ckFinal->fresh()->name);

        // 3. Hapus CK Rework -> CK Final Assy tetap ada
        $this->withSession($this->adminSession())
            ->delete(route('admin.master.area_ditemukans.destroy', ['id' => $ckRework->id, 'kategori' => 'Rework']))
            ->assertRedirect();

        $this->assertDatabaseMissing('area_ditemukans', ['id' => $ckRework->id]);
        $this->assertDatabaseHas('area_ditemukans', ['id' => $ckFinal->id, 'name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY]);
    }

    public function test_c_lock_rule_dan_rename_sync_per_kategori_memakai_rework_group_id(): void
    {
        $ckFinal = AreaDitemukan::firstOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => true]
        );
        $ckRework = AreaDitemukan::firstOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_REWORK],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => true]
        );

        $opDefect = Defect::create([
            'waktu'          => now(),
            'user_name'      => 'OP1',
            'shift'          => '1A',
            'jenis_assy'     => 'Final Assy',
            'jenis_defect'   => 'WIRING',
            'area_ditemukan' => 'CK',
            'quantity'       => 1,
        ]);

        // CK Rework belum dipakai data rework -> bisa dihapus meski CK Final Assy sudah dipakai operator
        $this->withSession($this->adminSession())
            ->delete(route('admin.master.area_ditemukans.destroy', ['id' => $ckRework->id, 'kategori' => 'Rework']))
            ->assertRedirect();
        $this->assertDatabaseMissing('area_ditemukans', ['id' => $ckRework->id]);

        // Buat ulang CK Rework dan buat 1 defect rework
        $ckRework2 = AreaDitemukan::create([
            'name'     => 'CK',
            'kategori' => AreaDitemukan::KATEGORI_REWORK,
            'tipe'     => AreaDitemukan::TIPE_INTERNAL_DEFECT,
        ]);

        $rwDefect = Defect::create([
            'rework_group_id' => (string) Str::uuid(),
            'waktu'           => now(),
            'waktu_in'        => now(),
            'status_rework'   => 'OPEN',
            'user_name'       => 'RW1',
            'shift'           => '1A',
            'jenis_assy'      => 'Final Assy',
            'jenis_defect'    => 'WIRING',
            'area_ditemukan'  => 'CK',
            'quantity'        => 1,
        ]);

        // Rename CK Rework -> hanya update $rwDefect, $opDefect tetap 'CK'
        $this->withSession($this->adminSession())
            ->put(route('admin.master.area_ditemukans.update', ['id' => $ckRework2->id, 'kategori' => 'Rework']), [
                'name'     => 'CK_RW_NEW',
                'kategori' => AreaDitemukan::KATEGORI_REWORK,
                'tipe'     => AreaDitemukan::TIPE_INTERNAL_DEFECT,
            ])
            ->assertRedirect();

        $this->assertSame('CK_RW_NEW', $rwDefect->fresh()->area_ditemukan);
        $this->assertSame('CK', $opDefect->fresh()->area_ditemukan);

        // CK Rework sekarang terkunci karena dipakai 1 defect rework
        $this->withSession($this->adminSession())
            ->delete(route('admin.master.area_ditemukans.destroy', ['id' => $ckRework2->id, 'kategori' => 'Rework']))
            ->assertSessionHasErrors(['error']);
        $this->assertDatabaseHas('area_ditemukans', ['id' => $ckRework2->id]);

        // Rename CK Final Assy -> hanya update $opDefect, $rwDefect tidak tersentuh
        $this->withSession($this->adminSession())
            ->put(route('admin.master.area_ditemukans.update', ['id' => $ckFinal->id, 'kategori' => 'Final Assy']), [
                'name'     => 'CK_FA_NEW',
                'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY,
                'tipe'     => AreaDitemukan::TIPE_INTERNAL_DEFECT,
            ])
            ->assertRedirect();

        $this->assertSame('CK_FA_NEW', $opDefect->fresh()->area_ditemukan);
        $this->assertSame('CK_RW_NEW', $rwDefect->fresh()->area_ditemukan);
    }

    public function test_d_dropdown_tiap_form_dan_filter_riwayat_rework_hanya_memuat_kategorinya(): void
    {
        AreaDitemukan::create([
            'name'     => 'ONLY_FINAL_AREA',
            'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY,
            'tipe'     => AreaDitemukan::TIPE_INTERNAL_DEFECT,
        ]);
        AreaDitemukan::create([
            'name'     => 'ONLY_PRE_AREA',
            'kategori' => AreaDitemukan::KATEGORI_PRE_ASSY,
            'tipe'     => AreaDitemukan::TIPE_INTERNAL_DEFECT,
        ]);
        AreaDitemukan::create([
            'name'     => 'ONLY_REWORK_AREA',
            'kategori' => AreaDitemukan::KATEGORI_REWORK,
            'tipe'     => AreaDitemukan::TIPE_INTERNAL_DEFECT,
        ]);

        // 1. Form Operator -> hanya Final Assy & Pre Assy di blok masing-masing, tidak memuat ONLY_REWORK_AREA
        $opRes = $this->withSession($this->operatorSession())->get(route('input_defect.create'));
        $opRes->assertOk();
        $opRes->assertSee('ONLY_FINAL_AREA');
        $opRes->assertSee('ONLY_PRE_AREA');
        $opRes->assertDontSee('ONLY_REWORK_AREA');

        // 2. Form Rework -> hanya Rework
        $rwRes = $this->withSession($this->reworkSession())->get(route('rework.index'));
        $rwRes->assertOk();
        $rwRes->assertSee('ONLY_REWORK_AREA');
        $rwRes->assertDontSee('ONLY_FINAL_AREA');
        $rwRes->assertDontSee('ONLY_PRE_AREA');

        // 3. Filter Area di Riwayat Rework -> hanya Rework (WP tidak muncul 2x)
        AreaDitemukan::firstOrCreate(
            ['name' => 'WP', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => true]
        );
        AreaDitemukan::firstOrCreate(
            ['name' => 'WP', 'kategori' => AreaDitemukan::KATEGORI_REWORK],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => true]
        );

        $histRes = $this->withSession($this->adminSession())->get(route('admin.rework_history.index'));
        $histRes->assertOk();
        $histRes->assertSee('ONLY_REWORK_AREA');
        $histRes->assertDontSee('ONLY_FINAL_AREA');
        $histRes->assertDontSee('ONLY_PRE_AREA');
        $this->assertSame(1, substr_count($histRes->getContent(), '<option value="WP"'));
    }

    public function test_e_area_rework_lama_nonaktif_tetap_tampil_di_riwayat_dan_edit_tanpa_error(): void
    {
        AreaDitemukan::firstOrCreate(
            ['name' => 'REWORK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => false]
        )->update(['is_active' => false]);

        $defectType = DefectType::create(['name' => 'WIRING', 'type' => 'Final Assy']);
        $sub = SubDefectType::create(['defect_type_id' => $defectType->id, 'name' => '1.A - CROSS CIRCUIT']);

        $groupId = (string) Str::uuid();
        Defect::create([
            'rework_group_id'    => $groupId,
            'waktu'              => now(),
            'waktu_in'           => now(),
            'status_rework'      => 'OPEN',
            'kanban_assy'        => 'KB-LEGACY-RWK',
            'nameplate_lama'     => 'NP-LEGACY-RWK',
            'user_name'          => 'Rework QA',
            'shift'              => '1A',
            'jenis_assy'         => 'Final Assy',
            'area_ditemukan'     => 'REWORK',
            'defect_type_id'     => $defectType->id,
            'sub_defect_type_id' => $sub->id,
            'jenis_defect'       => $defectType->name,
            'jenis_sub_defect'   => $sub->name,
            'quantity'           => 1,
        ]);

        // Hilang dari dropdown input baru
        $rwIndex = $this->withSession($this->reworkSession())->get(route('rework.index'));
        $rwIndex->assertOk();
        $this->assertDoesNotMatchRegularExpression('/<option[^>]*value="REWORK"[^>]*>/', $rwIndex->getContent());

        // Tetap tampil di riwayat admin
        $adminHist = $this->withSession($this->adminSession())->get(route('admin.rework_history.index'));
        $adminHist->assertOk();
        $adminHist->assertSee('REWORK');

        // Tetap bisa dibuka & disimpan di form edit tanpa mengubah area lama
        $editRes = $this->withSession($this->reworkSession())->get(route('rework.edit', $groupId));
        $editRes->assertOk();
        $editRes->assertSee('REWORK (Nonaktif)');

        $updateRes = $this->withSession($this->reworkSession())->put(route('rework.update', $groupId), [
            'kanban_assy'    => 'KB-LEGACY-RWK',
            'nameplate'      => 'NP-LEGACY-RWK',
            'area_ditemukan' => 'REWORK',
            'sub_defect_ids' => [$sub->id],
        ]);
        $updateRes->assertRedirect(route('rework.index'));
    }

    public function test_f_migration_add_rework_areas_idempotent_dan_salin_tipe_final_assy(): void
    {
        // Set tipe berbeda di Final Assy untuk verifikasi penyalinan tipe
        AreaDitemukan::where('name', 'WP')
            ->where('kategori', AreaDitemukan::KATEGORI_FINAL_ASSY)
            ->update(['tipe' => AreaDitemukan::TIPE_ASSEMBLY_DEFECT]);

        // Hapus dulu area Rework hasil migrate awal agar bisa uji eksekusi ulang dari awal
        AreaDitemukan::where('kategori', AreaDitemukan::KATEGORI_REWORK)->delete();
        AreaDitemukan::firstOrCreate(
            ['name' => 'REWORK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => true]
        )->update(['is_active' => true]);

        $migration = require database_path('migrations/2026_12_03_000001_add_rework_areas_to_area_ditemukans_table.php');
        $migration->up();
        $migration->up(); // Idempotent: aman dijalankan 2x

        foreach (['CK', 'V1', 'V2', 'FC', 'WP', 'RI'] as $name) {
            $this->assertSame(
                1,
                AreaDitemukan::where('name', $name)->where('kategori', AreaDitemukan::KATEGORI_REWORK)->count(),
                "Area Rework {$name} harus tepat 1 baris"
            );
        }

        $wpRework = AreaDitemukan::where('name', 'WP')->where('kategori', AreaDitemukan::KATEGORI_REWORK)->first();
        $this->assertNotNull($wpRework);
        $this->assertSame(AreaDitemukan::TIPE_ASSEMBLY_DEFECT, $wpRework->tipe);
        $this->assertTrue($wpRework->is_active);

        $legacyRework = AreaDitemukan::where('name', 'REWORK')
            ->where('kategori', AreaDitemukan::KATEGORI_FINAL_ASSY)
            ->first();
        $this->assertNotNull($legacyRework);
        $this->assertFalse($legacyRework->is_active);
    }
}
