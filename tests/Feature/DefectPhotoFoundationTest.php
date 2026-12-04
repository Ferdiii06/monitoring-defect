<?php

namespace Tests\Feature;

use App\Models\Defect;
use App\Models\DefectPhoto;
use App\Services\DefectPhotoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DefectPhotoFoundationTest extends TestCase
{
    use RefreshDatabase;

    private function makeDefect(string $owner = 'Operator A'): Defect
    {
        return Defect::create([
            'waktu'            => now(),
            'user_name'        => $owner,
            'shift'            => '1A',
            'jenis_assy'       => 'Final Assy',
            'jenis_mobil'      => 'TOYOTA',
            'conveyor'         => 'C1',
            'jenis_defect'     => 'INSER CIRCUIT',
            'jenis_sub_defect' => '1.A - CROSS CIRCUIT',
            'quantity'         => 1,
            'area_ditemukan'   => 'CK',
        ]);
    }

    public function test_store_creates_resized_full_and_thumb_files_with_uuid_names(): void
    {
        Storage::fake('local');
        $defect = $this->makeDefect();
        $service = app(DefectPhotoService::class);

        $file = UploadedFile::fake()->image('camera_photo.png', 2000, 1000);
        $photo = $service->store($file, $defect);

        $this->assertDatabaseHas('defect_photos', [
            'id'        => $photo->id,
            'defect_id' => $defect->id,
            'mime_type' => 'image/jpeg',
        ]);

        $this->assertStringStartsWith('defect_photos/', $photo->path);
        $this->assertStringEndsWith('.jpg', $photo->path);
        $this->assertStringNotContainsString('camera_photo', $photo->path);

        Storage::disk('local')->assertExists($photo->path);
        Storage::disk('local')->assertExists($photo->thumb_path);

        $fullInfo = getimagesizefromstring(Storage::disk('local')->get($photo->path));
        $thumbInfo = getimagesizefromstring(Storage::disk('local')->get($photo->thumb_path));

        $this->assertSame(1280, $fullInfo[0]);
        $this->assertSame(640, $fullInfo[1]);
        $this->assertSame(240, $thumbInfo[0]);
        $this->assertSame(120, $thumbInfo[1]);
    }

    public function test_store_rejects_non_image_file(): void
    {
        Storage::fake('local');
        $defect = $this->makeDefect();
        $service = app(DefectPhotoService::class);

        $fakeImage = UploadedFile::fake()->createWithContent('evil.jpg', 'not-an-image-content');

        $this->expectException(ValidationException::class);
        $service->store($fakeImage, $defect);
    }

    public function test_store_rejects_file_larger_than_3mb(): void
    {
        Storage::fake('local');
        $defect = $this->makeDefect();
        $service = app(DefectPhotoService::class);

        $oversized = UploadedFile::fake()->create('huge.jpg', 3073, 'image/jpeg');

        $this->expectException(ValidationException::class);
        $service->store($oversized, $defect);
    }

    public function test_store_rejects_fourth_photo_for_same_defect(): void
    {
        Storage::fake('local');
        $defect = $this->makeDefect();
        $service = app(DefectPhotoService::class);

        for ($i = 0; $i < 3; $i++) {
            $service->store(UploadedFile::fake()->image("p{$i}.jpg", 400, 300), $defect);
        }

        $this->assertCount(3, $defect->photos()->get());

        $this->expectException(ValidationException::class);
        $service->store(UploadedFile::fake()->image('p4.jpg', 400, 300), $defect);
    }

    public function test_deleting_defect_removes_physical_photo_files(): void
    {
        Storage::fake('local');
        $defect = $this->makeDefect();
        $service = app(DefectPhotoService::class);

        $photo = $service->store(UploadedFile::fake()->image('delete_me.jpg', 400, 300), $defect);

        Storage::disk('local')->assertExists($photo->path);
        Storage::disk('local')->assertExists($photo->thumb_path);

        $defect->delete();

        Storage::disk('local')->assertMissing($photo->path);
        Storage::disk('local')->assertMissing($photo->thumb_path);
        $this->assertDatabaseMissing('defect_photos', ['id' => $photo->id]);
    }

    public function test_protected_photo_route_authorization_and_missing_file(): void
    {
        Storage::fake('local');
        $defect = $this->makeDefect('Operator Pemilik');
        $service = app(DefectPhotoService::class);

        $photo = $service->store(UploadedFile::fake()->image('secure.jpg', 400, 300), $defect);

        // 1. Guest rejected
        $this->get(route('defect_photos.show', ['photo' => $photo->id, 'variant' => 'thumb']))
            ->assertRedirect(route('login'));

        // 2. Non-owner operator gets 403
        $this->withSession([
            'logged_in' => true,
            'user_name' => 'Operator Lain',
            'user_role' => 'User',
        ])->get(route('defect_photos.show', ['photo' => $photo->id, 'variant' => 'full']))
            ->assertForbidden();

        // 3. Owner operator gets 200 with private Cache-Control
        $ownerResp = $this->withSession([
            'logged_in' => true,
            'user_name' => 'Operator Pemilik',
            'user_role' => 'User',
        ])->get(route('defect_photos.show', ['photo' => $photo->id, 'variant' => 'thumb']));

        $ownerResp->assertOk();
        $this->assertStringContainsString('private', (string) $ownerResp->headers->get('Cache-Control'));

        // 4. Admin gets 200 for any defect photo
        $this->withSession([
            'logged_in' => true,
            'user_name' => 'Admin QA',
            'user_role' => 'Administrator',
        ])->get(route('defect_photos.show', ['photo' => $photo->id, 'variant' => 'full']))
            ->assertOk();

        // 5. Missing physical file returns 404
        Storage::disk('local')->delete($photo->full ?? $photo->path);
        $this->withSession([
            'logged_in' => true,
            'user_name' => 'Admin QA',
            'user_role' => 'Administrator',
        ])->get(route('defect_photos.show', ['photo' => $photo->id, 'variant' => 'full']))
            ->assertNotFound();
    }
}
