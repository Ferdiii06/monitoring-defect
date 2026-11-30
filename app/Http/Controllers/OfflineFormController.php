<?php

namespace App\Http\Controllers;

use App\Services\DefectJsonParserService;
use App\Services\OfflineMasterDataService;
use Illuminate\Http\Response;

class OfflineFormController extends Controller
{
    public function download(OfflineMasterDataService $masterData): Response
    {
        $alpinePath = base_path('node_modules/alpinejs/dist/cdn.min.js');
        if (!is_file($alpinePath)) {
            abort(500, 'Alpine.js local bundle not found.');
        }

        $alpineJs = (string) file_get_contents($alpinePath);
        $embedData = [
            'schema_version'      => 1,
            'generated_at'        => now()->toIso8601String(),
            'master_data_version' => $masterData->version(),
            'gl_user_name'        => (string) session('user_name', 'Operator'),
            'default_shift'       => (string) session('current_shift', '1A'),
            'valid_shifts'        => DefectJsonParserService::VALID_SHIFTS,
            'snapshot'            => $masterData->snapshot(),
        ];

        $embedJson = json_encode(
            $embedData,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );

        $html = view('offline_form', [
            'alpineJs'  => $alpineJs,
            'embedJson' => $embedJson,
            'glName'    => $embedData['gl_user_name'],
            'version8'  => substr($embedData['master_data_version'], 0, 8),
            'genDate'   => now()->format('d/m/Y H:i'),
        ])->render();

        $fileName = 'idrect-form-offline_' . now()->format('Y-m-d') . '.html';

        return response($html, 200, [
            'Content-Type'        => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ]);
    }
}
