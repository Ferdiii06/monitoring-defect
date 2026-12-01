<?php

namespace Tests\Feature;

use App\Exports\ReworkHistoryExport;
use App\Models\AreaDitemukan;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\SubDefectType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReworkLainLainTest extends TestCase
{
    use RefreshDatabase;

    private function reworkSession(string $name = 'RW_USER'): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'Rework',
            'user_name'     => $name,
            'current_shift' => '1A',
        ];
    }

    private function adminSession(string $name = 'ADMIN_USER'): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'Administrator',
            'user_name'     => $name,
            'current_shift' => '1A',
        ];
    }

    private function seedAreaAndNormalDefect(): SubDefectType
    {
        AreaDitemukan::firstOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => 'internal_defect', 'is_active' => true]
        );

        $dt = DefectType::create(['name' => 'INSER CIRCUIT', 'type' => 'Final Assy']);
        return SubDefectType::create([
            'defect_type_id' => $dt->id,
            'name'           => '1.A - CROSS CIRCUIT',
            'code'           => '1A',
        ]);
    }

    public function test_store_in_with_lain_lain_saves_correctly_and_rejects_empty_text(): void
    {
        $this->seedAreaAndNormalDefect();

        // Empty text rejected
        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'         => 'TEST-ASSY-001',
                'nameplate'           => 'NP-001',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
                'rework_lain_lain'    => '   ',
            ])
            ->assertSessionHasErrors('rework_lain_lain');

        // Valid Lain-lain saved
        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'         => 'TEST-ASSY-001',
                'nameplate'           => 'NP-001',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
                'rework_lain_lain'    => '  Perbaikan kabel terkelupas  ',
            ])
            ->assertRedirect(route('rework.index'));

        $defect = Defect::first();
        $this->assertNotNull($defect);
        $this->assertSame('Lain-lain', $defect->jenis_defect);
        $this->assertNull($defect->jenis_sub_defect);
        $this->assertNull($defect->defect_type_id);
        $this->assertNull($defect->sub_defect_type_id);
        $this->assertSame('Perbaikan kabel terkelupas', $defect->rework_lain_lain);

        // Not added to defect_types
        $this->assertDatabaseMissing('defect_types', ['name' => 'Lain-lain']);
    }

    public function test_lain_lain_appears_in_rework_history_admin_recent_and_export_and_excluded_from_final_assy_report(): void
    {
        $this->seedAreaAndNormalDefect();

        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'         => 'TEST-ASSY-002',
                'nameplate'           => 'NP-002',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
                'rework_lain_lain'    => 'Ganti selongsong',
            ])
            ->assertRedirect(route('rework.index'));

        // Rework operator history
        $this->withSession($this->reworkSession())
            ->get(route('rework.index'))
            ->assertOk()
            ->assertSee('Lain-lain: Ganti selongsong');

        // Admin rework history
        $this->withSession($this->adminSession())
            ->get(route('admin.rework_history.index'))
            ->assertOk()
            ->assertSee('Lain-lain: Ganti selongsong');

        // Export rework
        $raw = Excel::raw(new ReworkHistoryExport(new Request()), \Maatwebsite\Excel\Excel::XLSX);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rw_lain_' . Str::uuid() . '.xlsx';
        file_put_contents($tmp, $raw);
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        @unlink($tmp);

        $rowValues = $sheet->rangeToArray('A2:AF2')[0];
        $this->assertContains('Lain-lain', $rowValues);
        $this->assertContains('Lain-lain: Ganti selongsong', $rowValues);

        // Excluded from Final Assy report scope
        $this->assertSame(0, Defect::finalAssyReport()->count());
    }

    public function test_normal_defect_still_works_and_clears_rework_lain_lain(): void
    {
        $sub = $this->seedAreaAndNormalDefect();

        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'    => 'TEST-ASSY-003',
                'nameplate'      => 'NP-003',
                'area_ditemukan' => 'CK',
                'sub_defect_ids' => [$sub->id],
            ])
            ->assertRedirect(route('rework.index'));

        $defect = Defect::first();
        $this->assertNotNull($defect);
        $this->assertSame('INSER CIRCUIT', $defect->jenis_defect);
        $this->assertSame('1.A - CROSS CIRCUIT', $defect->jenis_sub_defect);
        $this->assertNull($defect->rework_lain_lain);
    }
}
