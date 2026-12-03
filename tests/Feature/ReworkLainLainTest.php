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

    public function test_in_and_edit_forms_do_not_contain_rework_lain_lain_input(): void
    {
        $this->seedAreaAndNormalDefect();

        $this->withSession($this->reworkSession())
            ->get(route('rework.index'))
            ->assertOk()
            ->assertSee('rework_is_lain_lain')
            ->assertDontSee('name="rework_lain_lain"', false);

        $groupId = (string) Str::uuid();
        Defect::create([
            'rework_group_id' => $groupId,
            'waktu'           => now(),
            'waktu_in'        => now(),
            'status_rework'   => 'OPEN',
            'kanban_assy'     => 'TEST-ASSY-EDIT',
            'nameplate_lama'  => 'NP-EDIT',
            'area_ditemukan'  => 'CK',
            'user_name'       => 'RW_USER',
            'shift'           => '1A',
            'jenis_assy'      => 'Final Assy',
            'jenis_defect'    => 'Lain-lain',
            'quantity'        => 1,
        ]);

        $this->withSession($this->reworkSession())
            ->get(route('rework.edit', $groupId))
            ->assertOk()
            ->assertSee('rework_is_lain_lain')
            ->assertDontSee('name="rework_lain_lain"', false);
    }

    public function test_store_in_with_lain_lain_succeeds_without_rework_lain_lain_and_ignores_legacy_field(): void
    {
        $this->seedAreaAndNormalDefect();

        // Simpan Lain-lain tanpa rework_lain_lain dan tanpa posisi_detail_rework (opsional)
        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'         => 'TEST-ASSY-001',
                'nameplate'           => 'NP-001',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
            ])
            ->assertRedirect(route('rework.index'));

        $defect = Defect::first();
        $this->assertNotNull($defect);
        $this->assertSame('Lain-lain', $defect->jenis_defect);
        $this->assertNull($defect->jenis_sub_defect);
        $this->assertNull($defect->defect_type_id);
        $this->assertNull($defect->sub_defect_type_id);
        $this->assertNull($defect->rework_lain_lain);

        // Request lama yang masih mengirim rework_lain_lain tidak error dan tidak tersimpan
        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'         => 'TEST-ASSY-001B',
                'nameplate'           => 'NP-001B',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
                'rework_lain_lain'    => 'Isi lama yang diabaikan',
            ])
            ->assertRedirect(route('rework.index'));

        $defectB = Defect::where('kanban_assy', 'TEST-ASSY-001B')->first();
        $this->assertNotNull($defectB);
        $this->assertSame('Lain-lain', $defectB->jenis_defect);
        $this->assertNull($defectB->rework_lain_lain);

        // Not added to defect_types
        $this->assertDatabaseMissing('defect_types', ['name' => 'Lain-lain']);
    }

    public function test_legacy_rework_lain_lain_value_is_preserved_when_editing(): void
    {
        $this->seedAreaAndNormalDefect();
        $groupId = (string) Str::uuid();

        $defect = Defect::create([
            'rework_group_id'  => $groupId,
            'waktu'            => now(),
            'waktu_in'         => now(),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => 'TEST-LEGACY-001',
            'nameplate_lama'   => 'NP-LEGACY-001',
            'area_ditemukan'   => 'CK',
            'user_name'        => 'RW_USER',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => null,
            'rework_lain_lain' => 'Catatan lama tetap aman',
            'quantity'         => 1,
        ]);

        // Edit dengan Lain-lain dicentang + request lama mengirim rework_lain_lain baru
        $this->withSession($this->reworkSession())
            ->put(route('rework.update', $groupId), [
                'kanban_assy'          => 'TEST-LEGACY-001',
                'nameplate'            => 'NP-LEGACY-001',
                'area_ditemukan'       => 'CK',
                'rework_is_lain_lain'  => '1',
                'rework_lain_lain'     => 'Mencoba menimpa',
                'posisi_detail_rework' => 'Detail baru di posisi',
            ])
            ->assertRedirect(route('rework.index'));

        $defect->refresh();
        $this->assertSame('Catatan lama tetap aman', $defect->rework_lain_lain);
        $this->assertSame('Detail baru di posisi', $defect->posisi_detail_rework);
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
            ])
            ->assertRedirect(route('rework.index'));

        // Rework operator history
        $this->withSession($this->reworkSession())
            ->get(route('rework.index'))
            ->assertOk()
            ->assertSee('Lain-lain');

        // Admin rework history
        $this->withSession($this->adminSession())
            ->get(route('admin.rework_history.index'))
            ->assertOk()
            ->assertSee('Lain-lain');

        // Excluded from Final Assy report scope (sebelum membuat row operator)
        $this->assertSame(0, Defect::finalAssyReport()->count());

        // Admin recent defects tidak menampilkan rework_lain_lain meskipun ada data lama
        Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP_USER',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => null,
            'rework_lain_lain' => 'Text lama tidak tampil',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
        ]);

        $this->withSession($this->adminSession())
            ->get(route('recent_defects.index'))
            ->assertOk()
            ->assertSee('Lain-lain')
            ->assertDontSee('Lain-lain: Text lama tidak tampil');

        // Export rework
        $raw = Excel::raw(new ReworkHistoryExport(new Request()), \Maatwebsite\Excel\Excel::XLSX);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rw_lain_' . Str::uuid() . '.xlsx';
        file_put_contents($tmp, $raw);
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        @unlink($tmp);

        $rowValues = $sheet->rangeToArray('A6:Z6')[0];
        $this->assertSame('Lain-lain', $rowValues[13]);
        $this->assertSame('-', $rowValues[14]);
    }

    public function test_normal_defect_still_works_and_keeps_rework_lain_lain_null(): void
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
