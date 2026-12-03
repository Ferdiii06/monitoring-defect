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

    public function test_in_and_edit_forms_contain_new_label_and_no_legacy_wording(): void
    {
        $this->seedAreaAndNormalDefect();

        $resIn = $this->withSession($this->reworkSession())
            ->get(route('rework.index'))
            ->assertOk()
            ->assertSee('rework_is_lain_lain')
            ->assertSee('name="rework_lain_lain"', false)
            ->assertSee('Nama Defect (Lain-lain)')
            ->assertSee('Tuliskan nama defect');
        $this->assertStringNotContainsStringIgnoringCase('Rework yang dilakukan', $resIn->getContent());

        $groupId = (string) Str::uuid();
        Defect::create([
            'rework_group_id'  => $groupId,
            'waktu'            => now(),
            'waktu_in'         => now(),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => 'TEST-ASSY-EDIT',
            'nameplate_lama'   => 'NP-EDIT',
            'area_ditemukan'   => 'CK',
            'user_name'        => 'RW_USER',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'rework_lain_lain' => 'Kabel Terkelupas',
            'quantity'         => 1,
        ]);

        $resEdit = $this->withSession($this->reworkSession())
            ->get(route('rework.edit', $groupId))
            ->assertOk()
            ->assertSee('rework_is_lain_lain')
            ->assertSee('name="rework_lain_lain"', false)
            ->assertSee('Nama Defect (Lain-lain)')
            ->assertSee('Tuliskan nama defect')
            ->assertSee('Kabel Terkelupas');
        $this->assertStringNotContainsStringIgnoringCase('Rework yang dilakukan', $resEdit->getContent());
    }

    public function test_store_in_with_lain_lain_requires_rework_lain_lain_and_saves_without_posisi_detail(): void
    {
        $this->seedAreaAndNormalDefect();

        // Tanpa isian rework_lain_lain -> ditolak dengan pesan error baru
        $resReject = $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'         => 'TEST-ASSY-EMPTY',
                'nameplate'           => 'NP-EMPTY',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
            ]);
        $resReject->assertSessionHasErrors(['rework_lain_lain' => 'Nama defect wajib diisi untuk Lain-lain.']);
        $this->assertDatabaseMissing('defects', ['kanban_assy' => 'TEST-ASSY-EMPTY']);

        // Dengan isian rework_lain_lain dan tanpa posisi_detail_rework (tetap opsional) -> berhasil
        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'         => 'TEST-ASSY-001',
                'nameplate'           => 'NP-001',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
                'rework_lain_lain'    => '  Konektor Retak  ',
            ])
            ->assertRedirect(route('rework.index'));

        $defect = Defect::where('kanban_assy', 'TEST-ASSY-001')->first();
        $this->assertNotNull($defect);
        $this->assertSame('Lain-lain', $defect->jenis_defect);
        $this->assertNull($defect->jenis_sub_defect);
        $this->assertNull($defect->defect_type_id);
        $this->assertNull($defect->sub_defect_type_id);
        $this->assertSame('Konektor Retak', $defect->rework_lain_lain);
        $this->assertNull($defect->posisi_detail_rework);

        // Not added to defect_types
        $this->assertDatabaseMissing('defect_types', ['name' => 'Lain-lain']);
    }

    public function test_edit_legacy_lain_lain_empty_requires_input_and_filled_updates_cleanly(): void
    {
        $this->seedAreaAndNormalDefect();
        $groupIdEmpty = (string) Str::uuid();

        // Data lama dari masa Batch 2: Lain-lain dengan rework_lain_lain NULL
        $legacyEmpty = Defect::create([
            'rework_group_id'  => $groupIdEmpty,
            'waktu'            => now(),
            'waktu_in'         => now(),
            'status_rework'    => 'OPEN',
            'kanban_assy'      => 'TEST-LEGACY-EMPTY',
            'nameplate_lama'   => 'NP-LEGACY-EMPTY',
            'area_ditemukan'   => 'CK',
            'user_name'        => 'RW_USER',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => null,
            'rework_lain_lain' => null,
            'quantity'         => 1,
        ]);

        // Edit tanpa mengisi rework_lain_lain -> ditolak dengan pesan jelas
        $resEmpty = $this->withSession($this->reworkSession())
            ->put(route('rework.update', $groupIdEmpty), [
                'kanban_assy'         => 'TEST-LEGACY-EMPTY',
                'nameplate'           => 'NP-LEGACY-EMPTY',
                'area_ditemukan'      => 'CK',
                'rework_is_lain_lain' => '1',
                'rework_lain_lain'    => '',
            ]);
        $resEmpty->assertSessionHasErrors(['rework_lain_lain' => 'Nama defect wajib diisi untuk Lain-lain.']);
        $this->assertNull($legacyEmpty->fresh()->rework_lain_lain);

        // Edit setelah diisi -> tersimpan
        $this->withSession($this->reworkSession())
            ->put(route('rework.update', $groupIdEmpty), [
                'kanban_assy'          => 'TEST-LEGACY-EMPTY',
                'nameplate'            => 'NP-LEGACY-EMPTY',
                'area_ditemukan'       => 'CK',
                'rework_is_lain_lain'  => '1',
                'rework_lain_lain'     => 'Solder Lepas',
                'posisi_detail_rework' => 'Pin 4',
            ])
            ->assertRedirect(route('rework.index'));

        $legacyEmpty->refresh();
        $this->assertSame('Solder Lepas', $legacyEmpty->rework_lain_lain);
        $this->assertSame('Pin 4', $legacyEmpty->posisi_detail_rework);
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
                'rework_lain_lain'    => 'Ganti Seal Rusak',
            ])
            ->assertRedirect(route('rework.index'));

        // Rework operator history
        $this->withSession($this->reworkSession())
            ->get(route('rework.index'))
            ->assertOk()
            ->assertSee('Lain-lain: Ganti Seal Rusak');

        // Admin rework history
        $this->withSession($this->adminSession())
            ->get(route('admin.rework_history.index'))
            ->assertOk()
            ->assertSee('Lain-lain: Ganti Seal Rusak');

        // Excluded from Final Assy report scope (sebelum membuat row operator)
        $this->assertSame(0, Defect::finalAssyReport()->count());

        // Admin recent defects menampilkan rework_lain_lain untuk baris Lain-lain
        Defect::create([
            'waktu'            => now(),
            'user_name'        => 'OP_USER',
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_defect'     => 'Lain-lain',
            'jenis_sub_defect' => null,
            'rework_lain_lain' => 'Tampil di Recent',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
        ]);

        $this->withSession($this->adminSession())
            ->get(route('recent_defects.index'))
            ->assertOk()
            ->assertSee('Lain-lain: Tampil di Recent');

        // Export rework: rework_lain_lain tampil di kolom Nama Sub Defect
        $raw = Excel::raw(new ReworkHistoryExport(new Request()), \Maatwebsite\Excel\Excel::XLSX);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rw_lain_' . Str::uuid() . '.xlsx';
        file_put_contents($tmp, $raw);
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        @unlink($tmp);

        $rowValues = $sheet->rangeToArray('A6:Z6')[0];
        $this->assertSame('Lain-lain', $rowValues[13]);
        $this->assertSame('Ganti Seal Rusak', $rowValues[14]);
    }

    public function test_normal_defect_still_works_and_keeps_rework_lain_lain_null(): void
    {
        $sub = $this->seedAreaAndNormalDefect();

        $this->withSession($this->reworkSession())
            ->post(route('rework.store_in'), [
                'kanban_assy'      => 'TEST-ASSY-003',
                'nameplate'        => 'NP-003',
                'area_ditemukan'   => 'CK',
                'sub_defect_ids'   => [$sub->id],
                'rework_lain_lain' => 'Tidak Boleh Tersimpan',
            ])
            ->assertRedirect(route('rework.index'));

        $defect = Defect::first();
        $this->assertNotNull($defect);
        $this->assertSame('INSER CIRCUIT', $defect->jenis_defect);
        $this->assertSame('1.A - CROSS CIRCUIT', $defect->jenis_sub_defect);
        $this->assertNull($defect->rework_lain_lain);
    }
}
