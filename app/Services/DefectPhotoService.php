<?php

namespace App\Services;

use App\Models\Defect;
use App\Models\DefectPhoto;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DefectPhotoService
{
    public const MAX_SIZE_BYTES = 3145728; // 3 MB (3072 KB)
    public const MAX_PHOTOS_PER_DEFECT = 3;
    public const FULL_MAX_SIDE = 1280;
    public const FULL_QUALITY = 80;
    public const THUMB_MAX_SIDE = 240;
    public const THUMB_QUALITY = 75;

    private const ALLOWED_IMAGE_TYPES = [
        IMAGETYPE_JPEG,
        IMAGETYPE_PNG,
        IMAGETYPE_WEBP,
    ];

    public function store(UploadedFile $file, Defect $defect, ?int $userId = null): DefectPhoto
    {
        if (!extension_loaded('gd')) {
            throw new RuntimeException('Ekstensi PHP GD tidak tersedia untuk memproses foto.');
        }

        if ($defect->photos()->count() >= self::MAX_PHOTOS_PER_DEFECT) {
            throw ValidationException::withMessages([
                'photos' => 'Maksimal ' . self::MAX_PHOTOS_PER_DEFECT . ' foto per defect.',
            ]);
        }

        $size = $file->getSize();
        if ($size === false || $size <= 0 || $size > self::MAX_SIZE_BYTES) {
            throw ValidationException::withMessages([
                'photos' => 'Ukuran foto maksimal 3 MB per file.',
            ]);
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || !is_file($realPath)) {
            throw ValidationException::withMessages([
                'photos' => 'File foto tidak valid atau tidak dapat dibaca.',
            ]);
        }

        $imageInfo = @getimagesize($realPath);
        if ($imageInfo === false || !in_array($imageInfo[2] ?? 0, self::ALLOWED_IMAGE_TYPES, true)) {
            throw ValidationException::withMessages([
                'photos' => 'File harus berupa gambar valid berformat JPEG, PNG, atau WebP.',
            ]);
        }

        $source = $this->createGdImageFromPath($realPath, (int) $imageInfo[2]);
        if ($source === null) {
            throw ValidationException::withMessages([
                'photos' => 'File gambar rusak atau tidak dapat diproses.',
            ]);
        }

        try {
            if ((int) $imageInfo[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
                $source = $this->applyExifOrientation($source, $realPath);
            }

            $fullImage = $this->resizeToMaxSide($source, self::FULL_MAX_SIDE);
            $thumbImage = $this->resizeToMaxSide($source, self::THUMB_MAX_SIDE);

            try {
                $fullBytes = $this->encodeJpeg($fullImage, self::FULL_QUALITY);
                $thumbBytes = $this->encodeJpeg($thumbImage, self::THUMB_QUALITY);
            } finally {
                imagedestroy($fullImage);
                imagedestroy($thumbImage);
            }
        } finally {
            imagedestroy($source);
        }

        $uuid = Str::uuid()->toString();
        $dir = 'defect_photos/' . now()->format('Y/m');
        $path = "{$dir}/{$uuid}.jpg";
        $thumbPath = "{$dir}/{$uuid}_thumb.jpg";

        $disk = Storage::disk('local');
        $disk->put($path, $fullBytes);
        $disk->put($thumbPath, $thumbBytes);

        $nextSortOrder = ((int) $defect->photos()->max('sort_order')) + 1;
        if ($defect->photos()->count() === 0) {
            $nextSortOrder = 0;
        }

        try {
            return DefectPhoto::create([
                'defect_id'     => $defect->id,
                'path'          => $path,
                'thumb_path'    => $thumbPath,
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => 'image/jpeg',
                'size_bytes'    => strlen($fullBytes),
                'sort_order'    => min(255, $nextSortOrder),
                'uploaded_by'   => $userId,
            ]);
        } catch (\Throwable $e) {
            $disk->delete([$path, $thumbPath]);
            throw $e;
        }
    }

    private function createGdImageFromPath(string $path, int $imageType): ?GdImage
    {
        $image = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default        => false,
        };

        return $image instanceof GdImage ? $image : null;
    }

    private function applyExifOrientation(GdImage $image, string $path): GdImage
    {
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        return match ($orientation) {
            2 => $this->flipImage($image, IMG_FLIP_HORIZONTAL),
            3 => $this->rotateImage($image, 180),
            4 => $this->flipImage($image, IMG_FLIP_VERTICAL),
            5 => $this->rotateImage($this->flipImage($image, IMG_FLIP_HORIZONTAL), -90),
            6 => $this->rotateImage($image, -90),
            7 => $this->rotateImage($this->flipImage($image, IMG_FLIP_HORIZONTAL), 90),
            8 => $this->rotateImage($image, 90),
            default => $image,
        };
    }

    private function flipImage(GdImage $image, int $mode): GdImage
    {
        imageflip($image, $mode);

        return $image;
    }

    private function rotateImage(GdImage $image, float $angle): GdImage
    {
        $rotated = imagerotate($image, $angle, 0);
        if ($rotated instanceof GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    private function resizeToMaxSide(GdImage $source, int $maxSide): GdImage
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);

        if ($srcW <= $maxSide && $srcH <= $maxSide) {
            $dstW = $srcW;
            $dstH = $srcH;
        } elseif ($srcW >= $srcH) {
            $dstW = $maxSide;
            $dstH = max(1, (int) round($srcH * ($maxSide / $srcW)));
        } else {
            $dstH = $maxSide;
            $dstW = max(1, (int) round($srcW * ($maxSide / $srcH)));
        }

        $canvas = imagecreatetruecolor($dstW, $dstH);
        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        return $canvas;
    }

    private function encodeJpeg(GdImage $image, int $quality): string
    {
        ob_start();
        imagejpeg($image, null, $quality);
        $bytes = ob_get_clean();

        if (!is_string($bytes) || $bytes === '') {
            throw new RuntimeException('Gagal mengompresi foto ke format JPEG.');
        }

        return $bytes;
    }
}
