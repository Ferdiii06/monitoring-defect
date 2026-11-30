<?php

namespace App\Http\Controllers\Admin;

use App\Exports\DefectImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Defect;
use App\Models\DefectImport;
use App\Services\DefectExcelParserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class DefectImportController extends Controller
{
    protected function storageDir(): string
    {
        $dir = storage_path('app/private/defect-imports');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    protected function cleanupExpiredFiles(): void
    {
        $dir = $this->storageDir();
        $cutoff = time() - 3600;
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file) && filemtime($file) < $cutoff) {
                @unlink($file);
            }
        }
    }

    public function index()
    {
        $history = DefectImport::orderByDesc('created_at')->take(20)->get();

        return view('admin.defect_import', [
            'history' => $history,
            'preview' => null,
            'token'   => null,
        ]);
    }

    public function downloadTemplate()
    {
        $filename = 'template-import-defect-' . now()->format('Y-m-d') . '.xlsx';

        return Excel::download(new DefectImportTemplateExport(), $filename);
    }

    public function preview(Request $request, DefectExcelParserService $parser)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:2048',
        ], [
            'file.required' => 'Silakan pilih file Excel terlebih dahulu.',
            'file.mimes'    => 'Format file harus .xlsx atau .xls.',
            'file.max'      => 'Ukuran file maksimal adalah 2 MB.',
        ]);

        $this->cleanupExpiredFiles();

        $uploaded = $request->file('file');
        $originalName = $uploaded->getClientOriginalName();
        $token = Str::uuid()->toString();
        $ext = $uploaded->getClientOriginalExtension() ?: 'xlsx';
        $storedPath = $this->storageDir() . DIRECTORY_SEPARATOR . $token . '.' . $ext;

        $uploaded->move($this->storageDir(), $token . '.' . $ext);

        $fileHash = hash_file('sha256', $storedPath);
        $existingBatch = DefectImport::where('file_hash', $fileHash)->first();

        if ($existingBatch) {
            @unlink($storedPath);
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'File yang sama sudah pernah di-import pada ' . $existingBatch->created_at?->format('d/m/Y H:i') . ' oleh ' . $existingBatch->imported_by . '.');
        }

        try {
            $parsed = $parser->parse($storedPath);
        } catch (\Throwable $e) {
            @unlink($storedPath);
            Log::error('Defect Excel preview failed', ['error' => $e->getMessage(), 'file' => $originalName]);
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'Gagal membaca file Excel. Pastikan menggunakan template resmi yang tidak rusak.');
        }

        session()->put("defect_import_tokens.{$token}", [
            'ext'           => $ext,
            'original_name' => $originalName,
            'created_at'    => time(),
        ]);

        $history = DefectImport::orderByDesc('created_at')->take(20)->get();

        return view('admin.defect_import', [
            'history'      => $history,
            'preview'      => $parsed,
            'token'        => $token,
            'originalName' => $originalName,
        ]);
    }

    public function store(Request $request, DefectExcelParserService $parser)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $token = (string) $request->input('token');
        if (!Str::isUuid($token)) {
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'Token import tidak valid.');
        }

        $meta = session("defect_import_tokens.{$token}");
        $ext = ($meta['ext'] ?? 'xlsx') === 'xls' ? 'xls' : 'xlsx';
        $storedPath = $this->storageDir() . DIRECTORY_SEPARATOR . $token . '.' . $ext;

        if (!$meta || !is_file($storedPath)) {
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'Sesi file import tidak ditemukan atau sudah kedaluwarsa. Silakan upload ulang.');
        }

        $originalName = $meta['original_name'] ?? 'import.xlsx';

        $fileHash = hash_file('sha256', $storedPath);
        $existingBatch = DefectImport::where('file_hash', $fileHash)->first();
        if ($existingBatch) {
            @unlink($storedPath);
            session()->forget("defect_import_tokens.{$token}");
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'File yang sama sudah pernah di-import pada ' . $existingBatch->created_at?->format('d/m/Y H:i') . '.');
        }

        try {
            $parsed = $parser->parse($storedPath);
        } catch (\Throwable $e) {
            Log::error('Defect Excel re-validation failed', ['error' => $e->getMessage(), 'file' => $originalName]);
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'Terjadi kesalahan saat memvalidasi ulang file Excel.');
        }

        if (!empty($parsed['errors']) || empty($parsed['rows'])) {
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'Import dibatalkan karena masih terdapat error atau tidak ada baris valid.');
        }

        $adminName = session('user_name', 'Administrator');
        $finalCount = $parsed['summary']['Final Assy']['valid'] ?? 0;
        $preCount = $parsed['summary']['Pre Assy']['valid'] ?? 0;

        try {
            DB::transaction(function () use ($parsed, $originalName, $fileHash, $adminName, $finalCount, $preCount, $request) {
                $batch = DefectImport::create([
                    'file_name'       => $originalName,
                    'file_hash'       => $fileHash,
                    'imported_by'     => $adminName,
                    'final_assy_rows' => $finalCount,
                    'pre_assy_rows'   => $preCount,
                    'created_at'      => now(),
                ]);

                foreach ($parsed['rows'] as $entry) {
                    $attrs = $entry['attributes'];
                    $attrs['import_batch_id'] = $batch->id;
                    Defect::create($attrs);
                }

                ActivityLog::create([
                    'waktu'        => now(),
                    'user_name'    => $adminName,
                    'jenis_aksi'   => 'Import Excel',
                    'aktivitas'    => "Import Excel '{$originalName}' — Final Assy: {$finalCount} baris, Pre Assy: {$preCount} baris",
                    'jenis_defect' => null,
                    'ip_address'   => $request->ip() ?? '127.0.0.1',
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('Defect Excel store transaction failed', ['error' => $e->getMessage(), 'file' => $originalName]);
            return redirect()->route('admin.defect_import.index')
                ->with('error', 'Gagal menyimpan data import ke database. Tidak ada baris yang disimpan.');
        } finally {
            @unlink($storedPath);
            session()->forget("defect_import_tokens.{$token}");
        }

        return redirect()->route('admin.defect_import.index')
            ->with('success', "Berhasil meng-import {$finalCount} baris Final Assy dan {$preCount} baris Pre Assy.");
    }
}
