<?php

namespace Tests\Feature;

use App\Exports\ReworkHistoryExport;
use App\Models\AreaDitemukan;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\SubDefectType;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReworkStopLanjutTest extends TestCase
{
    use RefreshDatabase;

    private function reworkSession(string $name = 'RW_STOP'): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'Rework',
            'user_name'     => $name,
            'current_shift' => '1A',
        ];
    }

    private function adminSession(): array
    {
        return [
            'logged_in'     => true,
            'user_role'     => 'Administrator',
            'user_name'     => 'ADMIN_STOP',
            'current_shift' => '1A',
        ];
    }

    private function seedReworkHarness(string $owner = 'RW_STOP', bool $isSusulan = false): string
    {
        AreaDitemukan::firstOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => 'internal_defect', 'is_active' => true]
        );
        $dt = DefectType::firstOrCreate(['name' => 'INSER CIRCUIT', 'type' => 'Final Assy']);
        $sub = SubDefectType::firstOrCreate(
            ['defect_type_id' => $dt->id, 'name' => '1.A - CROSS CIRCUIT'],
            ['code' => '1A']
        );

        $groupId = Str::uuid()->toString();
        Defect::create([
            'rework_group_id'     => $groupId,
            'waktu'               => now(),
            'waktu_in'            => now(),
            'waktu_out'           => $isSusulan ? now()->addMinutes(5) : null,
            'durasi_rework_menit' => $isSusulan ? 5 : null,
            'status_rework'       => $isSusulan ? 'CLOSE' : 'OPEN',
            'is_susulan'          => $isSusulan,
            'kanban_assy'         => 'ASSY-STOP-01',
            'nameplate_lama'      => 'NP-STOP-01',
            'area_ditemukan'      => 'CK',
            'user_name'           => $owner,
            'shift'               => '1A',
            'jenis_assy'          => 'Final Assy',
            'quantity'            => 1,
            'defect_type_id'      => $dt->id,
            'sub_defect_type_id'  => $sub->id,
            'jenis_defect'        => $dt->name,
            'jenis_sub_defect'    => $sub->name,
        ]);

        return $groupId;
    }

    public function test_open_to_stop_to_open_to_close_excludes_pause_duration(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:00:00'));
        $groupId = $this->seedReworkHarness();

        // 08:10 -> STOP (10 mins active)
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:10:00'));
        $this->withSession($this->reworkSession())
            ->post(route('rework.stop', $groupId))
            ->assertRedirect(route('rework.index'));

        $this->assertDatabaseHas('defects', [
            'rework_group_id' => $groupId,
            'status_rework'   => 'STOP',
            'waktu_stop'      => '2026-12-01 08:10:00',
        ]);

        // 08:40 -> LANJUT (30 mins paused = 1800s)
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:40:00'));
        $this->withSession($this->reworkSession())
            ->post(route('rework.lanjut', $groupId))
            ->assertRedirect(route('rework.index'));

        $this->assertDatabaseHas('defects', [
            'rework_group_id'   => $groupId,
            'status_rework'     => 'OPEN',
            'waktu_stop'        => null,
            'durasi_jeda_detik' => 1800,
        ]);

        // 08:45 -> OUT (5 mins active; total elapsed = 45 mins, minus 30 mins pause = 15 mins)
        Carbon::setTestNow(Carbon::parse('2026-12-01 08:45:00'));
        $this->withSession($this->reworkSession())
            ->post(route('rework.store_out', $groupId))
            ->assertRedirect(route('rework.index'));

        $this->assertDatabaseHas('defects', [
            'rework_group_id'     => $groupId,
            'status_rework'       => 'CLOSE',
            'durasi_rework_menit' => 15,
            'durasi_jeda_detik'   => 1800,
            'waktu_stop'          => null,
        ]);

        Carbon::setTestNow();
    }

    public function test_out_directly_from_stop_adds_remaining_pause_duration(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        $groupId = $this->seedReworkHarness();

        // 09:08 -> STOP (8 mins active)
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:08:00'));
        $this->withSession($this->reworkSession())->post(route('rework.stop', $groupId));

        // 09:20 -> OUT directly from STOP (12 mins paused = 720s; net = 8 mins)
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:20:00'));
        $this->withSession($this->reworkSession())
            ->post(route('rework.store_out', $groupId))
            ->assertRedirect(route('rework.index'));

        $this->assertDatabaseHas('defects', [
            'rework_group_id'     => $groupId,
            'status_rework'       => 'CLOSE',
            'durasi_rework_menit' => 8,
            'durasi_jeda_detik'   => 720,
            'waktu_stop'          => null,
        ]);

        Carbon::setTestNow();
    }

    public function test_unauthorized_user_and_invalid_transitions_are_rejected(): void
    {
        $groupId = $this->seedReworkHarness('OWNER_1');

        // Another user cannot stop or lanjut -> 403
        $this->withSession($this->reworkSession('OTHER_USER'))
            ->post(route('rework.stop', $groupId))
            ->assertForbidden();

        // Cannot lanjut when OPEN -> 422
        $this->withSession($this->reworkSession('OWNER_1'))
            ->post(route('rework.lanjut', $groupId))
            ->assertStatus(422);

        // Stop succeeds
        $this->withSession($this->reworkSession('OWNER_1'))
            ->post(route('rework.stop', $groupId))
            ->assertRedirect();

        // Cannot stop again when STOP -> 422
        $this->withSession($this->reworkSession('OWNER_1'))
            ->post(route('rework.stop', $groupId))
            ->assertStatus(422);

        // Susulan cannot stop -> 422
        $susulanId = $this->seedReworkHarness('OWNER_1', true);
        $this->withSession($this->reworkSession('OWNER_1'))
            ->post(route('rework.stop', $susulanId))
            ->assertStatus(422);
    }

    public function test_stop_status_displays_in_operator_admin_and_export_and_legacy_rows_unchanged(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:00:00'));
        $groupId = $this->seedReworkHarness();
        $this->withSession($this->reworkSession())->post(route('rework.stop', $groupId));

        $this->withSession($this->reworkSession())
            ->get(route('rework.index'))
            ->assertOk()
            ->assertSee('STOP')
            ->assertSee('Lanjut');

        $this->withSession($this->adminSession())
            ->get(route('admin.rework_history.index'))
            ->assertOk()
            ->assertSee('STOP');

        $raw = Excel::raw(new ReworkHistoryExport(new Request()), \Maatwebsite\Excel\Excel::XLSX);
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'rw_stop_' . Str::uuid() . '.xlsx';
        file_put_contents($tmp, $raw);
        $sheet = IOFactory::load($tmp)->getActiveSheet();
        @unlink($tmp);

        $rowValues = $sheet->rangeToArray('A2:AF2')[0];
        $this->assertContains('STOP', $rowValues);

        // Legacy row without pause still computes normal duration
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:15:00'));
        $legacyId = $this->seedReworkHarness('RW_LEGACY');
        Carbon::setTestNow(Carbon::parse('2026-12-01 10:25:00'));
        $this->withSession($this->reworkSession('RW_LEGACY'))
            ->post(route('rework.store_out', $legacyId))
            ->assertRedirect();

        $this->assertDatabaseHas('defects', [
            'rework_group_id'     => $legacyId,
            'status_rework'       => 'CLOSE',
            'durasi_rework_menit' => 10,
        ]);

        Carbon::setTestNow();
    }

    public function test_in_succeeds_independently_when_another_harness_is_in_stop_status(): void
    {
        $stoppedGroupId = $this->seedReworkHarness('RW_STOP');
        $this->withSession($this->reworkSession('RW_STOP'))
            ->post(route('rework.stop', $stoppedGroupId))
            ->assertRedirect();

        $sub = SubDefectType::first();
        $this->withSession($this->reworkSession('RW_STOP'))
            ->post(route('rework.store_in'), [
                'kanban_assy'    => 'ASSY-NEW-02',
                'nameplate'      => 'NP-NEW-02',
                'area_ditemukan' => 'CK',
                'sub_defect_ids' => [$sub->id],
            ])
            ->assertRedirect(route('rework.index'));

        $this->assertDatabaseHas('defects', [
            'rework_group_id' => $stoppedGroupId,
            'status_rework'   => 'STOP',
        ]);
        $this->assertDatabaseHas('defects', [
            'kanban_assy'   => 'ASSY-NEW-02',
            'status_rework' => 'OPEN',
        ]);
    }
}
