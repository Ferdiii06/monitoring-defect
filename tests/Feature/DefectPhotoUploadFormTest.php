<?php

namespace Tests\Feature;

use App\Models\AreaDitemukan;
use App\Models\Defect;
use App\Models\DefectPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DefectPhotoUploadFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AreaDitemukan::firstOrCreate(
            ['name' => 'CK', 'kategori' => AreaDitemukan::KATEGORI_FINAL_ASSY],
            ['tipe' => AreaDitemukan::TIPE_INTERNAL_DEFECT, 'is_active' => true]
        );
    }

    private function baseFinalAssyPayload(array $overrides = []): array
    {
        return array_merge([
            'type'           => 'Final Assy',
            'jenis_mobil'    => 'TOYOTA',
            'conveyor'       => 'C1',
            'tanggal'        => now()->format('Y-m-d'),
            'jam'            => '10:00',
            'jenis_defect'   => 'INSER CIRCUIT',
            'sub_defect'     => '1.A - CROSS CIRCUIT',
            'jumlah'         => 1,
            'end_number'     => 'E-01',
            'area_ditemukan' => 'CK',
        ], $overrides);
    }

    private function operatorSession(string $name = 'Operator Foto'): array
    {
        return [
            'logged_in'     => true,
            'user_name'     => $name,
            'user_role'     => 'User',
            'current_shift' => '1A',
        ];
    }

    private function adminSession(string $name = 'Admin Foto'): array
    {
        return [
            'logged_in' => true,
            'user_name' => $name,
            'user_role' => 'Administrator',
        ];
    }

    public function test_store_without_photos_succeeds_with_zero_photos(): void
    {
        Storage::fake('local');

        $res = $this->withSession($this->operatorSession())
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload());

        $res->assertRedirect(route('operator.home'));
        $this->assertSame(1, Defect::count());
        $this->assertSame(0, DefectPhoto::count());
    }

    public function test_store_with_one_and_three_photos_saves_order_and_uploaded_by(): void
    {
        Storage::fake('local');

        $user = User::create([
            'name' => 'Operator Foto',
            'role' => 'User',
            'pin'  => '123456',
        ]);

        // 1 photo
        $res1 = $this->withSession($this->operatorSession('Operator Foto'))
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'photos' => [UploadedFile::fake()->image('one.jpg', 800, 600)],
            ]));
        $res1->assertRedirect(route('operator.home'));

        $defect1 = Defect::latest('id')->first();
        $this->assertCount(1, $defect1->photos);
        $this->assertSame(0, $defect1->photos[0]->sort_order);
        $this->assertSame($user->id, $defect1->photos[0]->uploaded_by);
        Storage::disk('local')->assertExists($defect1->photos[0]->path);
        Storage::disk('local')->assertExists($defect1->photos[0]->thumb_path);

        // 3 photos
        $res3 = $this->withSession($this->operatorSession('Operator Foto'))
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'photos' => [
                    UploadedFile::fake()->image('p1.jpg', 600, 400),
                    UploadedFile::fake()->image('p2.png', 600, 400),
                    UploadedFile::fake()->image('p3.jpg', 600, 400),
                ],
            ]));
        $res3->assertRedirect(route('operator.home'));

        $defect3 = Defect::latest('id')->first();
        $photos3 = $defect3->photos()->get();
        $this->assertCount(3, $photos3);
        $this->assertSame([0, 1, 2], $photos3->pluck('sort_order')->all());
    }

    public function test_store_rejects_more_than_three_photos_oversized_and_non_image(): void
    {
        Storage::fake('local');

        // 4 photos rejected
        $res4 = $this->withSession($this->operatorSession())
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'photos' => [
                    UploadedFile::fake()->image('1.jpg'),
                    UploadedFile::fake()->image('2.jpg'),
                    UploadedFile::fake()->image('3.jpg'),
                    UploadedFile::fake()->image('4.jpg'),
                ],
            ]));
        $res4->assertSessionHasErrors('photos');
        $this->assertSame(0, Defect::count());

        // > 3 MB rejected
        $resBig = $this->withSession($this->operatorSession())
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'photos' => [UploadedFile::fake()->create('huge.jpg', 3073, 'image/jpeg')],
            ]));
        $resBig->assertSessionHasErrors('photos.0');
        $this->assertSame(0, Defect::count());

        // Non-image rejected by validation
        $resBad = $this->withSession($this->operatorSession())
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'photos' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
            ]));
        $resBad->assertSessionHasErrors('photos.0');
        $this->assertSame(0, Defect::count());

        // Spoofed extension (.jpg with plain-text) fails DefectPhotoService without aborting Defect save
        $resSpoof = $this->withSession($this->operatorSession())
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'photos' => [UploadedFile::fake()->createWithContent('bad.jpg', 'plain-text')],
            ]));
        $resSpoof->assertRedirect(route('operator.home'));
        $resSpoof->assertSessionHas('warning', 'Defect tersimpan, tetapi 1 foto gagal diunggah.');
        $this->assertSame(1, Defect::count());
        $this->assertSame(0, DefectPhoto::count());
    }

    public function test_store_zero_defect_ignores_uploaded_photos(): void
    {
        Storage::fake('local');

        $res = $this->withSession($this->operatorSession())
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'jenis_defect'   => 'Zero Defect',
                'sub_defect'     => '-',
                'jumlah'         => 0,
                'end_number'     => null,
                'area_ditemukan' => null,
                'photos'         => [UploadedFile::fake()->image('should_ignore.jpg')],
            ]));

        $res->assertRedirect(route('operator.home'));
        $this->assertSame(1, Defect::count());
        $this->assertSame(0, DefectPhoto::count());
    }

    public function test_edit_can_delete_add_up_to_three_reject_over_three_and_enforce_ownership(): void
    {
        Storage::fake('local');

        $this->withSession($this->operatorSession('Operator Pemilik'))
            ->post(route('input_defect.store'), $this->baseFinalAssyPayload([
                'photos' => [
                    UploadedFile::fake()->image('a.jpg', 500, 500),
                    UploadedFile::fake()->image('b.jpg', 500, 500),
                ],
            ]))
            ->assertRedirect(route('operator.home'));

        $defect = Defect::latest('id')->first();
        $photos = $defect->photos()->get();
        $this->assertCount(2, $photos);
        $firstPhoto = $photos[0];

        // Non-owner operator rejected 403
        $this->withSession($this->operatorSession('Operator Lain'))
            ->put(route('input_defect.update', $defect->id), $this->baseFinalAssyPayload([
                'delete_photo_ids' => [$firstPhoto->id],
            ]))
            ->assertForbidden();
        $this->assertDatabaseHas('defect_photos', ['id' => $firstPhoto->id]);

        // Adding 2 without deleting when 2 exist (total 4) rejected
        $this->withSession($this->operatorSession('Operator Pemilik'))
            ->put(route('input_defect.update', $defect->id), $this->baseFinalAssyPayload([
                'photos' => [
                    UploadedFile::fake()->image('c.jpg', 500, 500),
                    UploadedFile::fake()->image('d.jpg', 500, 500),
                ],
            ]))
            ->assertSessionHasErrors('photos');
        $this->assertCount(2, $defect->photos()->get());

        // Owner deletes 1 and adds 2 -> total 3
        $this->withSession($this->operatorSession('Operator Pemilik'))
            ->put(route('input_defect.update', $defect->id), $this->baseFinalAssyPayload([
                'delete_photo_ids' => [$firstPhoto->id],
                'photos'           => [
                    UploadedFile::fake()->image('c.jpg', 500, 500),
                    UploadedFile::fake()->image('d.jpg', 500, 500),
                ],
            ]))
            ->assertRedirect(route('operator.home'));

        Storage::disk('local')->assertMissing($firstPhoto->path);
        Storage::disk('local')->assertMissing($firstPhoto->thumb_path);
        $this->assertDatabaseMissing('defect_photos', ['id' => $firstPhoto->id]);
        $this->assertCount(3, $defect->photos()->get());

        // Admin converts defect to Zero Defect -> all existing photos deleted
        $remainingIds = $defect->photos()->pluck('id')->all();
        $this->withSession($this->adminSession())
            ->put(route('admin.report.update', $defect->id), $this->baseFinalAssyPayload([
                'jenis_defect'   => 'Zero Defect',
                'sub_defect'     => '-',
                'jumlah'         => 0,
                'end_number'     => null,
                'area_ditemukan' => null,
            ]))
            ->assertRedirect(route('recent_defects.index'));

        foreach ($remainingIds as $id) {
            $this->assertDatabaseMissing('defect_photos', ['id' => $id]);
        }
        $this->assertSame(0, DefectPhoto::count());
    }
}
