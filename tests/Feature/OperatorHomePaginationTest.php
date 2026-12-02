<?php

namespace Tests\Feature;

use App\Models\CarType;
use App\Models\Carline;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\SubDefectType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorHomePaginationTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsOperator(string $name = 'Operator 1')
    {
        return $this->withSession([
            'logged_in'     => true,
            'user_name'     => $name,
            'user_role'     => 'User',
            'current_shift' => '1A',
        ]);
    }

    private function createDefect(string $userName, int $index, string $subDefectPrefix = 'SUB'): Defect
    {
        return Defect::create([
            'waktu'            => now()->subMinutes(100 - $index),
            'user_name'        => $userName,
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'CALYA',
            'conveyor'         => 'CONV-1',
            'jenis_defect'     => 'DIMENSI',
            'jenis_sub_defect' => "{$subDefectPrefix}-{$index}",
            'quantity'         => 1,
            'inspect_quantity' => 10,
        ]);
    }

    public function test_operator_home_empty_state_renders_without_pagination(): void
    {
        $res = $this->actingAsOperator('OP_EMPTY')
            ->get(route('operator.home'))
            ->assertOk();

        $res->assertSee('Belum ada riwayat report defect.');
        $res->assertDontSee('Pagination Navigation');
    }

    public function test_operator_home_paginates_ten_per_page_and_filters_by_operator(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->createDefect('OP_SATU', $i, 'OP1SUB');
        }

        for ($i = 1; $i <= 12; $i++) {
            $this->createDefect('OP_DUA', $i, 'OP2SUB');
        }

        // Halaman 1: 10 item terbaru milik OP_SATU (index 15..6), tidak ada OP_DUA, tidak ada tombol Back
        $page1 = $this->actingAsOperator('OP_SATU')
            ->get(route('operator.home'))
            ->assertOk();

        $page1->assertSee('OP1SUB-15');
        $page1->assertSee('OP1SUB-6');
        $page1->assertDontSee('OP1SUB-5');
        $page1->assertDontSee('OP2SUB-12');
        $page1->assertSee('Pagination Navigation');
        $page1->assertDontSee('rel="prev"', false);
        $page1->assertSee('rel="next"', false);

        // Halaman 2: 5 item sisa milik OP_SATU (index 5..1), tidak ada OP_DUA, ada Back, tidak ada Next
        $page2 = $this->actingAsOperator('OP_SATU')
            ->get(route('operator.home', ['page' => 2]))
            ->assertOk();

        $page2->assertSee('OP1SUB-5');
        $page2->assertSee('OP1SUB-1');
        $page2->assertDontSee('OP1SUB-6');
        $page2->assertDontSee('OP2SUB-1');
        $page2->assertSee('rel="prev"', false);
        $page2->assertDontSee('rel="next"', false);
    }

    public function test_edit_defect_from_page_two_redirects_back_to_page_two(): void
    {
        $carType = CarType::create(['name' => 'CALYA']);
        Carline::create(['name' => 'CONV-1', 'car_type_id' => $carType->id]);
        $dt = DefectType::create(['name' => 'DIMENSI', 'type' => 'Final Assy']);
        $sub = SubDefectType::create(['defect_type_id' => $dt->id, 'name' => '1.A - DIMENSI PENDEK']);
        \App\Models\AreaDitemukan::firstOrCreate(
            ['name' => 'CK'],
            ['tipe' => \App\Models\AreaDitemukan::KATEGORI_FINAL_ASSY, 'kategori' => \App\Models\AreaDitemukan::KATEGORI_FINAL_ASSY]
        );

        $defects = [];
        for ($i = 1; $i <= 12; $i++) {
            $defects[$i] = $this->createDefect('OP_EDIT', $i, 'EDITSUB');
        }

        $target = $defects[1]; // berada di halaman 2
        $returnUrl = '/home?page=2';

        // Halaman home page=2 menyertakan return_url pada link edit
        $this->actingAsOperator('OP_EDIT')
            ->get(route('operator.home', ['page' => 2]))
            ->assertOk()
            ->assertSee('return_url=' . urlencode($returnUrl), false);

        // Buka halaman edit dengan return_url
        $this->actingAsOperator('OP_EDIT')
            ->get(route('input_defect.edit', ['id' => $target->id, 'return_url' => $returnUrl]))
            ->assertOk()
            ->assertSee('name="return_url" value="' . $returnUrl . '"', false);

        // Submit update -> harus kembali ke /home?page=2
        $this->actingAsOperator('OP_EDIT')
            ->put(route('input_defect.update', $target->id), [
                'tanggal'          => now()->format('Y-m-d'),
                'jam'              => '08:30',
                'type'             => 'Final Assy',
                'jenis_mobil'      => 'CALYA',
                'conveyor'         => 'CONV-1',
                'jenis_defect'     => 'DIMENSI',
                'defect_type_id'   => $dt->id,
                'jenis_sub_defect' => $sub->name,
                'sub_defect_type_id' => $sub->id,
                'jumlah'             => 2,
                'inspect_quantity'   => 10,
                'end_number'         => '1',
                'area_ditemukan'     => 'CK',
                'return_url'         => $returnUrl,
            ])
            ->assertRedirect('/home?page=2')
            ->assertSessionHas('success');
    }

    public function test_delete_defect_on_page_two_keeps_page_two_and_falls_back_to_last_page_when_empty(): void
    {
        $defects = [];
        for ($i = 1; $i <= 12; $i++) {
            $defects[$i] = $this->createDefect('OP_DEL', $i, 'DELSUB');
        }

        // Hapus 1 item di halaman 2 (sisa 11 item -> masih ada halaman 2) -> tetap redirect ke /home?page=2
        $this->actingAsOperator('OP_DEL')
            ->delete(route('input_defect.destroy', $defects[2]->id), [
                'return_url' => '/home?page=2',
            ])
            ->assertRedirect('/home?page=2')
            ->assertSessionHas('success');

        // Hapus item terakhir di halaman 2 (sisa 10 item -> lastPage = 1) -> redirect ke /home?page=1
        $this->actingAsOperator('OP_DEL')
            ->delete(route('input_defect.destroy', $defects[1]->id), [
                'return_url' => '/home?page=2',
            ])
            ->assertRedirect('/home?page=1')
            ->assertSessionHas('success');
    }
}
