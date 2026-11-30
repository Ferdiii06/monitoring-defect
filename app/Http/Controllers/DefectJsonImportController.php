<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Defect;
use App\Models\DefectImport;
use App\Services\DefectJsonParserService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DefectJsonImportController extends Controller
{
    private const TEMP_TTL_SECONDS = 3600;

    protected function isAdmin(): bool
    {
        return session('user_role') === 'Administrator';
    }

    protected function indexRouteName(): string
    {
        return $this->isAdmin() ? 'admin.json_import.index' : 'operator.json_import.index';
    }

    protected function previewRouteName(): string
    {
        return $this->isAdmin() ? 'admin.json_import.preview' : 'operator.json_import.preview';
    }

    protected function storeRouteName(): string
    {
        return $this->isAdmin() ? 'admin.json_import.store' : 'operator.json_import.store';
    }

    protected function storageDir(): string
    {
        $dir = storage_path('app/defect_json_imports');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        return $dir;
    }

    protected function cleanupExpiredFiles(): void
    {
        $dir = $this->storageDir();
        $now = time();
        foreach (glob($dir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) {
            if (is_file($file) && ($now - filemtime($file)) > self::TEMP_TTL_SECONDS) {
                @unlink($file);
            }
        }
    }

    protected function historyQuery()
    {
        $query = DefectImport::where('source', 'json')->orderByDesc('created_at');
        if (!$this->isAdmin()) {
            $query->where('imported_by', session('user_name', ''));
        }

        return $query->take(20)->get();
    }

    public function index()
    {
        return view('defect_json_import', [
            'isAdmin'          => $this->isAdmin(),
            'indexRoute'       => $this->indexRouteName(),
            'previewRoute'     => $this->previewRouteName(),
            'storeRoute'       => $this->storeRouteName(),
            'history'          => $this->historyQuery(),
        ]);
    }

    public function preview(Request $request, DefectJsonParserService $parser)
    {
        $request->validate([
            'file' => 'required|file|mimes:json,txt|max:2048',
        ], [
            'file.required' => 'Silakan pilih berkas hasil Form Offline terlebih dahulu.',
            'file.mimes'    => 'Format berkas tidak sesuai (harus .json atau .txt).',
            'file.max'      => 'Ukuran file maksimal adalah 2 MB.',
        ]);

        $this->cleanupExpiredFiles();

        $uploaded = $request->file('file');
        $originalName = $uploaded->getClientOriginalName();
        $token = Str::uuid()->toString();
        $storedPath = $this->storageDir() . DIRECTORY_SEPARATOR . $token . '.json';

        $uploaded->move($this->storageDir(), $token . '.json');

        $fileHash = hash_file('sha256', $storedPath);
        $existingBatch = DefectImport::where('file_hash', $fileHash)->first();

        if ($existingBatch) {
            @unlink($storedPath);

            return redirect()->route($this->indexRouteName())
                ->with('error', 'Berkas ini sudah pernah di-upload pada ' . $existingBatch->created_at?->format('d/m/Y H:i') . ' oleh ' . $existingBatch->imported_by . '.');
        }

        $forcedUserName = $this->isAdmin() ? null : (string) session('user_name', 'Operator');

        try {
            $parsed = $parser->parse($storedPath, $forcedUserName);
        } catch (\Throwable $e) {
            @unlink($storedPath);
            Log::error('Defect JSON preview failed', ['error' => $e->getMessage(), 'file' => $originalName]);

            return redirect()->route($this->indexRouteName())
                ->with('error', 'Berkas tidak bisa dibaca. Pastikan berkas berasal dari Form Offline IDRECT.');
        }

        session()->put("defect_json_import_tokens.{$token}", [
            'original_name' => $originalName,
            'created_at'    => time(),
        ]);

        return view('defect_json_import', [
            'isAdmin'      => $this->isAdmin(),
            'indexRoute'   => $this->indexRouteName(),
            'previewRoute' => $this->previewRouteName(),
            'storeRoute'   => $this->storeRouteName(),
            'history'      => $this->historyQuery(),
            'preview'      => $parsed,
            'token'        => $token,
            'originalName' => $originalName,
        ]);
    }

    public function store(Request $request, DefectJsonParserService $parser)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $token = (string) $request->input('token');
        if (!Str::isUuid($token)) {
            return redirect()->route($this->indexRouteName())
                ->with('error', 'Sesi upload tidak valid. Silakan pilih ulang berkas Anda.');
        }

        $meta = session("defect_json_import_tokens.{$token}");
        $storedPath = $this->storageDir() . DIRECTORY_SEPARATOR . $token . '.json';

        if (!$meta || !is_file($storedPath)) {
            return redirect()->route($this->indexRouteName())
                ->with('error', 'Sesi upload sudah kedaluwarsa. Silakan pilih ulang berkas Anda.');
        }

        $originalName = $meta['original_name'] ?? 'import.json';
        $fileHash = hash_file('sha256', $storedPath);
        $existingBatch = DefectImport::where('file_hash', $fileHash)->first();

        if ($existingBatch) {
            @unlink($storedPath);
            session()->forget("defect_json_import_tokens.{$token}");

            return redirect()->route($this->indexRouteName())
                ->with('error', 'Berkas ini sudah pernah di-upload pada ' . $existingBatch->created_at?->format('d/m/Y H:i') . '.');
        }

        $forcedUserName = $this->isAdmin() ? null : (string) session('user_name', 'Operator');

        try {
            $parsed = $parser->parse($storedPath, $forcedUserName);
        } catch (\Throwable $e) {
            Log::error('Defect JSON re-validation failed', ['error' => $e->getMessage(), 'file' => $originalName]);

            return redirect()->route($this->indexRouteName())
                ->with('error', 'Terjadi kesalahan saat memeriksa ulang berkas Form Offline.');
        }

        if (!empty($parsed['errors']) || empty($parsed['rows'])) {
            return redirect()->route($this->indexRouteName())
                ->with('error', 'Penyimpanan dibatalkan karena masih ada kesalahan atau tidak ada data yang bisa disimpan.');
        }

        $actorName = (string) session('user_name', $this->isAdmin() ? 'Administrator' : 'Operator');
        $savedFinal = 0;
        $savedPre = 0;
        $raceSkipped = 0;

        try {
            DB::transaction(function () use ($parsed, $originalName, $fileHash, $actorName, $request, &$savedFinal, &$savedPre, &$raceSkipped) {
                $batch = DefectImport::create([
                    'file_name'       => $originalName,
                    'file_hash'       => $fileHash,
                    'source'          => 'json',
                    'imported_by'     => $actorName,
                    'final_assy_rows' => 0,
                    'pre_assy_rows'   => 0,
                    'created_at'      => now(),
                ]);

                foreach ($parsed['rows'] as $row) {
                    $row['import_batch_id'] = $batch->id;

                    try {
                        DB::transaction(function () use ($row, &$savedFinal, &$savedPre) {
                            Defect::create($row);
                            if (($row['jenis_assy'] ?? '') === 'Final Assy') {
                                $savedFinal++;
                            } else {
                                $savedPre++;
                            }
                        });
                    } catch (UniqueConstraintViolationException $e) {
                        $raceSkipped++;
                    }
                }

                $batch->update([
                    'final_assy_rows' => $savedFinal,
                    'pre_assy_rows'   => $savedPre,
                ]);

                ActivityLog::create([
                    'waktu'        => now(),
                    'user_name'    => $actorName,
                    'jenis_aksi'   => 'Import JSON',
                    'aktivitas'    => "Import JSON '{$originalName}' — Final Assy: {$savedFinal} baris, Pre Assy: {$savedPre} baris",
                    'jenis_defect' => null,
                    'ip_address'   => $request->ip() ?? '127.0.0.1',
                ]);
            });
        } catch (\Throwable $e) {
            Log::error('Defect JSON store transaction failed', ['error' => $e->getMessage(), 'file' => $originalName]);

            return redirect()->route($this->indexRouteName())
                ->with('error', 'Gagal menyimpan data Form Offline ke database. Tidak ada baris yang disimpan.');
        } finally {
            @unlink($storedPath);
            session()->forget("defect_json_import_tokens.{$token}");
        }

        $totalSaved = $savedFinal + $savedPre;
        $totalSkipped = ($parsed['summary']['skipped'] ?? 0) + $raceSkipped;
        $warningCount = count($parsed['warnings'] ?? []) + ($raceSkipped > 0 ? 1 : 0);

        return redirect()->route($this->indexRouteName())
            ->with('success', "Berhasil menyimpan {$totalSaved} data ({$savedFinal} Final Assy, {$savedPre} Pre Assy). Dilewati: {$totalSkipped}, Peringatan: {$warningCount}.");
    }
}
