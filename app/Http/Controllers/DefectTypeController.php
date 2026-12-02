<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\ActivityLog;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\SubDefectType;
use App\Support\SubDefectHelper;

class DefectTypeController extends Controller
{
    public function index(Request $request)
    {
        $filterType = $request->input('type'); // Final Assy / Pre Assy

        $query = DefectType::with('subDefectTypes');
        if ($filterType) {
            $query->where('type', $filterType);
        }

        $defectTypes = $query->orderBy('type')->orderBy('name')->get();

        $affectedCounts = [];
        $subAffectedCounts = [];

        $defectNames = $defectTypes->pluck('name')->unique()->values()->all();
        $groupedSubCounts = collect();

        if (!empty($defectNames)) {
            $subQuery = Defect::select('jenis_assy', 'jenis_defect', 'jenis_sub_defect', DB::raw('COUNT(*) as total'))
                ->where(function ($q) {
                    $q->whereNull('rework_group_id')
                      ->orWhere('jenis_defect', '!=', 'Lain-lain');
                })
                ->whereIn('jenis_defect', $defectNames)
                ->whereNotNull('jenis_sub_defect');

            if ($filterType) {
                $subQuery->where('jenis_assy', $filterType);
            }

            $groupedSubCounts = $subQuery
                ->groupBy('jenis_assy', 'jenis_defect', 'jenis_sub_defect')
                ->get()
                ->mapWithKeys(function ($row) {
                    $key = $row->jenis_assy . "\0" . $row->jenis_defect . "\0" . $row->jenis_sub_defect;
                    return [$key => (int) $row->total];
                });
        }

        foreach ($defectTypes as $dt) {
            $affectedCounts[$dt->id] = $this->affectedDefectTypeQuery($dt->type, $dt->name)->count();
            foreach ($dt->subDefectTypes as $sub) {
                $key = $dt->type . "\0" . $dt->name . "\0" . $sub->name;
                $subAffectedCounts[$sub->id] = $groupedSubCounts[$key] ?? 0;
            }
        }

        return view('master.defect_types', compact('defectTypes', 'filterType', 'affectedCounts', 'subAffectedCounts'));
    }

    protected function affectedDefectTypeQuery(string $assyType, string $oldDefectName)
    {
        return Defect::where('jenis_assy', $assyType)
            ->where('jenis_defect', $oldDefectName)
            ->where(function ($q) {
                $q->whereNull('rework_group_id')
                  ->orWhere('jenis_defect', '!=', 'Lain-lain');
            });
    }

    protected function affectedSubDefectQuery(string $assyType, string $parentDefectName, string $oldSubName)
    {
        return Defect::where('jenis_assy', $assyType)
            ->where('jenis_defect', $parentDefectName)
            ->where('jenis_sub_defect', $oldSubName)
            ->where(function ($q) {
                $q->whereNull('rework_group_id')
                  ->orWhere('jenis_defect', '!=', 'Lain-lain');
            });
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:Final Assy,Pre Assy',
        ]);

        DefectType::create($validated);

        return redirect()->route('admin.master.defect_types.index', ['type' => $validated['type']])->with('success', 'Defect Type berhasil ditambahkan!');
    }

    public function update(Request $request, $id)
    {
        $defectType = DefectType::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:Final Assy,Pre Assy',
        ]);

        $oldName = (string) $defectType->name;
        $oldType = (string) $defectType->type;
        $newName = (string) $validated['name'];

        DB::transaction(function () use ($defectType, $validated, $oldName, $oldType, $newName, $request) {
            $defectType->update($validated);

            if ($oldName !== $newName) {
                $updatedCount = $this->affectedDefectTypeQuery($oldType, $oldName)
                    ->update(['jenis_defect' => $newName]);

                ActivityLog::create([
                    'waktu'        => now(),
                    'user_name'    => session('user_name', 'Administrator'),
                    'jenis_aksi'   => 'Update Master Defect',
                    'aktivitas'    => "Rename Jenis Defect ({$oldType}): '{$oldName}' -> '{$newName}' ({$updatedCount} data defect ikut diperbarui)",
                    'jenis_defect' => $newName,
                    'ip_address'   => $request->ip() ?? '127.0.0.1',
                ]);
            }
        });

        return redirect()->route('admin.master.defect_types.index', ['type' => $validated['type']])->with('success', 'Defect Type berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $defectType = DefectType::findOrFail($id);
        $type = $defectType->type;
        $defectType->delete();

        return redirect()->route('admin.master.defect_types.index', ['type' => $type])->with('success', 'Defect Type berhasil dihapus!');
    }

    protected function validateSubDefectPayload(Request $request, ?DefectType $defectType, int $defectTypeId, ?int $ignoreSubId = null): array
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $name = mb_strtoupper(trim($validated['name']), 'UTF-8');
        if ($name === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => 'Nama sub defect wajib diisi.',
            ]);
        }

        $nameDuplicateQuery = SubDefectType::where('defect_type_id', $defectTypeId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')]);

        if ($ignoreSubId !== null) {
            $nameDuplicateQuery->where('id', '!=', $ignoreSubId);
        }

        if ($nameDuplicateQuery->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'name' => "Nama sub defect '{$name}' sudah ada pada jenis defect ini.",
            ]);
        }

        $derivedCode = SubDefectHelper::deriveCode($name);

        if ($defectType && $defectType->type === 'Final Assy' && $derivedCode !== null) {
            $codeDuplicateQuery = SubDefectType::whereHas('defectType', function ($query) {
                    $query->where('type', 'Final Assy');
                })
                ->where('code', $derivedCode);

            if ($ignoreSubId !== null) {
                $codeDuplicateQuery->where('id', '!=', $ignoreSubId);
            }

            if ($codeDuplicateQuery->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'name' => "Kode sub defect '{$derivedCode}' sudah digunakan oleh sub defect Final Assy lain.",
                ]);
            }
        }

        return [
            'name' => $name,
            'code' => $derivedCode,
        ];
    }

    public function storeSub(Request $request, $defectTypeId)
    {
        $defectType = DefectType::findOrFail($defectTypeId);
        $payload = $this->validateSubDefectPayload($request, $defectType, (int) $defectType->id);

        $defectType->subDefectTypes()->create($payload);

        return redirect()->route('admin.master.defect_types.index', ['type' => $defectType->type])->with('success', 'Sub-Defect Type berhasil ditambahkan!');
    }

    public function updateSub(Request $request, $id)
    {
        $sub = SubDefectType::with('defectType')->findOrFail($id);
        $defectType = $sub->defectType;

        $payload = $this->validateSubDefectPayload($request, $defectType, (int) $sub->defect_type_id, (int) $sub->id);

        $oldName = (string) $sub->name;
        $newName = $payload['name'];
        $derivedCode = $payload['code'];

        DB::transaction(function () use ($sub, $defectType, $oldName, $newName, $derivedCode, $request) {
            $sub->update([
                'name' => $newName,
                'code' => $derivedCode,
            ]);

            if ($defectType && $oldName !== $newName) {
                $updatedCount = $this->affectedSubDefectQuery((string) $defectType->type, (string) $defectType->name, $oldName)
                    ->update(['jenis_sub_defect' => $newName]);

                ActivityLog::create([
                    'waktu'        => now(),
                    'user_name'    => session('user_name', 'Administrator'),
                    'jenis_aksi'   => 'Update Master Sub-Defect',
                    'aktivitas'    => "Rename Sub-Defect ({$defectType->type} / {$defectType->name}): '{$oldName}' -> '{$newName}' ({$updatedCount} data defect ikut diperbarui)",
                    'jenis_defect' => $defectType->name,
                    'ip_address'   => $request->ip() ?? '127.0.0.1',
                ]);
            }
        });

        return redirect()->route('admin.master.defect_types.index', ['type' => $defectType->type ?? null])->with('success', 'Sub-Defect Type berhasil diperbarui!');
    }

    public function destroySub($id)
    {
        $sub = SubDefectType::with('defectType')->findOrFail($id);
        $type = $sub->defectType->type ?? null;
        $sub->delete();

        return redirect()->route('admin.master.defect_types.index', ['type' => $type])->with('success', 'Sub-Defect Type berhasil dihapus!');
    }
}
