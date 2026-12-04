<?php

namespace Tests\Feature;

use App\Models\Defect;
use App\Services\DefectPhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DefectPhotoDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function createDefect(string $assy, string $owner, int $photoCount = 0): Defect
    {
        $defect = Defect::create([
            'waktu'            => now(),
            'user_name'        => $owner,
            'shift'            => '1A',
            'jenis_assy'       => $assy,
            'jenis_mobil'      => $assy === 'Final Assy' ? 'TOYOTA' : null,
            'conveyor'         => $assy === 'Final Assy' ? 'C1' : null,
            'jenis_defect'     => $assy === 'Final Assy' ? 'INSER CIRCUIT' : 'CORE',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => $assy === 'Final Assy' ? 'CK' : 'Cutting',
            'ditemukan_oleh'   => $assy === 'Pre Assy' ? 'Inspektor' : null,
        ]);

        if ($photoCount > 0) {
            $service = app(DefectPhotoService::class);
            for ($i = 0; $i < $photoCount; $i++) {
                $service->store(UploadedFile::fake()->image("p{$i}.jpg", 400, 300), $defect);
            }
        }

        return $defect;
    }

    public function test_admin_pages_display_photo_thumbnail_or_dash(): void
    {
        Storage::fake('local');

        $faWithPhoto = $this->createDefect('Final Assy', 'OP1', 2);
        $this->createDefect('Final Assy', 'OP2', 0);

        $paWithPhoto = $this->createDefect('Pre Assy', 'OP3', 1);
        $this->createDefect('Pre Assy', 'OP4', 0);

        $faThumbUrl = route('defect_photos.show', ['photo' => $faWithPhoto->photos()->first()->id, 'variant' => 'thumb']);
        $paThumbUrl = route('defect_photos.show', ['photo' => $paWithPhoto->photos()->first()->id, 'variant' => 'thumb']);

        $adminSession = [
            'logged_in' => true,
            'user_name' => 'Admin QA',
            'user_role' => 'Administrator',
        ];

        $resFa = $this->withSession($adminSession)->get(route('final_assy.index'));
        $resFa->assertOk();
        $resFa->assertSee($faThumbUrl, false);
        $resFa->assertSee('Lihat 2 foto', false);
        $resFa->assertSee('<span class="text-gray-400 text-xs">-</span>', false);

        $resPa = $this->withSession($adminSession)->get(route('pre_assy.index'));
        $resPa->assertOk();
        $resPa->assertSee($paThumbUrl, false);
        $resPa->assertSee('Lihat 1 foto', false);
        $resPa->assertSee('<span class="text-gray-400 text-xs">-</span>', false);

        $resRecent = $this->withSession($adminSession)->get(route('recent_defects.index'));
        $resRecent->assertOk();
        $resRecent->assertSee($faThumbUrl, false);
        $resRecent->assertSee($paThumbUrl, false);
        $resRecent->assertSee('<span class="text-gray-400 text-xs">-</span>', false);
    }

    public function test_operator_history_shows_only_own_photos_and_blocks_others(): void
    {
        Storage::fake('local');

        $defectA = $this->createDefect('Final Assy', 'Operator A', 1);
        $defectB = $this->createDefect('Final Assy', 'Operator B', 1);

        $photoAUrl = route('defect_photos.show', ['photo' => $defectA->photos()->first()->id, 'variant' => 'thumb']);
        $photoB = $defectB->photos()->first();
        $photoBUrl = route('defect_photos.show', ['photo' => $photoB->id, 'variant' => 'thumb']);

        $sessionA = [
            'logged_in'     => true,
            'user_name'     => 'Operator A',
            'user_role'     => 'User',
            'current_shift' => '1A',
        ];

        $resHome = $this->withSession($sessionA)->get(route('operator.home'));
        $resHome->assertOk();
        $resHome->assertSee($photoAUrl, false);
        $resHome->assertDontSee($photoBUrl, false);

        $this->withSession($sessionA)
            ->get(route('defect_photos.show', ['photo' => $photoB->id, 'variant' => 'full']))
            ->assertForbidden();
    }

    public function test_live_polling_endpoints_include_photos_payload(): void
    {
        Storage::fake('local');

        $fa = $this->createDefect('Final Assy', 'OP1', 2);
        $pa = $this->createDefect('Pre Assy', 'OP2', 1);

        $resFa = $this->getJson('/api/final-assy/live')->assertOk();
        $faItem = collect($resFa->json('data'))->firstWhere('id', $fa->id);
        $this->assertSame(2, $faItem['photos_count']);
        $this->assertCount(2, $faItem['photos']);

        $resPa = $this->getJson('/api/pre-assy/live')->assertOk();
        $paItem = collect($resPa->json('data'))->firstWhere('id', $pa->id);
        $this->assertSame(1, $paItem['photos_count']);
        $this->assertCount(1, $paItem['photos']);

        $resRecent = $this->getJson('/api/recent-defects/live')->assertOk();
        $recentItem = collect($resRecent->json('data'))->firstWhere('id', $fa->id);
        $this->assertSame(2, $recentItem['photos_count']);
    }

    public function test_no_n_plus_one_queries_for_photos_on_1_vs_10_rows(): void
    {
        Storage::fake('local');

        $this->createDefect('Final Assy', 'Operator N1', 2);

        $opSession = [
            'logged_in'     => true,
            'user_name'     => 'Operator N1',
            'user_role'     => 'User',
            'current_shift' => '1A',
        ];

        // Baseline: 1 row
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/final-assy/live')->assertOk();
        $liveCount1 = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->withSession($opSession)->get(route('operator.home'))->assertOk();
        $homeCount1 = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Add 9 more rows (total 10 rows, all with 2 photos)
        for ($i = 0; $i < 9; $i++) {
            $this->createDefect('Final Assy', 'Operator N1', 2);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson('/api/final-assy/live')->assertOk();
        $liveCount10 = count(DB::getQueryLog());

        DB::flushQueryLog();
        $this->withSession($opSession)->get(route('operator.home'))->assertOk();
        $homeCount10 = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($liveCount1, $liveCount10);
        $this->assertSame($homeCount1, $homeCount10);
    }
}
