<?php

namespace App\Http\Controllers;

use App\Models\DefectPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DefectPhotoController extends Controller
{
    public function show(DefectPhoto $photo, string $variant): StreamedResponse
    {
        if (!in_array($variant, ['thumb', 'full'], true)) {
            abort(404);
        }

        $defect = $photo->defect;
        if (!$defect) {
            abort(404);
        }

        $isAdmin = session('user_role') === 'Administrator';
        if (!$isAdmin && $defect->user_name !== session('user_name')) {
            abort(403, 'Anda tidak memiliki akses ke foto ini.');
        }

        $filePath = $variant === 'thumb' ? $photo->thumb_path : $photo->path;
        $disk = Storage::disk('local');

        if (!$filePath || !$disk->exists($filePath)) {
            abort(404);
        }

        return $disk->response($filePath, null, [
            'Content-Type'  => $photo->mime_type ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
