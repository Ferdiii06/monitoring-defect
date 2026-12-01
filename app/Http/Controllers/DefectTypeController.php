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
        foreach ($defectTypes as $dt) {
            $affectedCounts[$dt->id] = $this->affectedDefectTypeQuery($dt->type, $dt->name)->count();
        }

        return view('master.defect_types', compact('defectTypes', 'filterType', 'affectedCounts'));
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

    public function storeSub(Request $request, $defectTypeId)
    {
        $defectType = DefectType::findOrFail($defectTypeId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $derivedCode = SubDefectHelper::deriveCode($validated['name']);

        if ($defectType->type === 'Final Assy' && $derivedCode !== null) {
            $duplicateExists = SubDefectType::whereHas('defectType', function ($query) {
                    $query->where('type', 'Final Assy');
                })
                ->where('code', $derivedCode)
                ->exists();

            if ($duplicateExists) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'name' => "Kode sub defect '{$derivedCode}' sudah digunakan oleh sub defect Final Assy lain.",
                ]);
            }
        }

        $defectType->subDefectTypes()->create([
            'name' => $validated['name'],
            'code' => $derivedCode,
        ]);

        return redirect()->route('admin.master.defect_types.index', ['type' => $defectType->type])->with('success', 'Sub-Defect Type berhasil ditambahkan!');
    }

    public function updateSub(Request $request, $id)
    {
        $sub = SubDefectType::with('defectType')->findOrFail($id);
        $defectType = $sub->defectType;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $derivedCode = SubDefectHelper::deriveCode($validated['name']);

        if ($defectType && $defectType->type === 'Final Assy' && $derivedCode !== null) {
            $duplicateExists = SubDefectType::whereHas('defectType', function ($query) {
                    $query->where('type', 'Final Assy');
                })
                ->where('code', $derivedCode)
                ->where('id', '!=', $sub->id)
                ->exists();

            if ($duplicateExists) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'name' => "Kode sub defect '{$derivedCode}' sudah digunakan oleh sub defect Final Assy lain.",
                ]);
            }
        }

        $oldName = (string) $sub->name;
        $newName = (string) $validated['name'];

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
