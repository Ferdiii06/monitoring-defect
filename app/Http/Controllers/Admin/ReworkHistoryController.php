<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReworkHistoryExport;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AreaDitemukan;
use App\Models\Defect;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReworkHistoryController extends Controller
{
    /**
     * Build base filtered query for rework history (shared between index and export).
     */
    public static function baseQuery(Request $request)
    {
        $query = Defect::query()
            ->where('jenis_assy', 'Final Assy')
            ->whereNotNull('rework_group_id');

        // 1. Date Range Filter (waktu_in with fallback to waktu)
        $dateRange = (string) $request->input('date_range', '');
        if ($dateRange !== '') {
            $dates = explode(' to ', $dateRange);
            if (count($dates) === 2) {
                try {
                    $startDate = Carbon::parse(trim($dates[0]))->startOfDay();
                    $endDate = Carbon::parse(trim($dates[1]))->endOfDay();
                    $query->where(function ($q) use ($startDate, $endDate) {
                        $q->whereBetween('waktu_in', [$startDate, $endDate])
                          ->orWhere(function ($sub) use ($startDate, $endDate) {
                              $sub->whereNull('waktu_in')->whereBetween('waktu', [$startDate, $endDate]);
                          });
                    });
                } catch (\Throwable $e) {
                    // Invalid date format ignored
                }
            } elseif (count($dates) === 1 && filled(trim($dates[0]))) {
                try {
                    $startDate = Carbon::parse(trim($dates[0]))->startOfDay();
                    $endDate = Carbon::parse(trim($dates[0]))->endOfDay();
                    $query->where(function ($q) use ($startDate, $endDate) {
                        $q->whereBetween('waktu_in', [$startDate, $endDate])
                          ->orWhere(function ($sub) use ($startDate, $endDate) {
                              $sub->whereNull('waktu_in')->whereBetween('waktu', [$startDate, $endDate]);
                          });
                    });
                } catch (\Throwable $e) {
                    // Invalid date format ignored
                }
            }
        }

        // 2. Search NP (Nameplate Lama) & Kanban Assy Filter
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $searchTerm = '%' . mb_strtolower($search, 'UTF-8') . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(nameplate_lama) LIKE ?', [$searchTerm])
                  ->orWhereRaw('LOWER(kanban_assy) LIKE ?', [$searchTerm]);
            });
        }

        // 3. Status Filter (OPEN / CLOSE / all, backward-compatible dengan Berjalan / Selesai)
        $selectedStatus = strtoupper((string) $request->input('status', 'all'));
        if ($selectedStatus === 'OPEN' || $selectedStatus === 'BERJALAN') {
            $query->whereIn('status_rework', ['OPEN', 'Berjalan']);
        } elseif ($selectedStatus === 'STOP') {
            $query->where('status_rework', 'STOP');
        } elseif ($selectedStatus === 'CLOSE' || $selectedStatus === 'SELESAI') {
            $query->whereIn('status_rework', ['CLOSE', 'Selesai']);
        }

        // 4. Shift Filter (1A, 1B, 2A, 2B, all)
        $selectedShift = trim((string) $request->input('shift', 'all'));
        if ($selectedShift !== '' && $selectedShift !== 'all') {
            $query->where('shift', $selectedShift);
        }

        // 5. Area Ditemukan Filter
        $selectedArea = trim((string) $request->input('area', 'all'));
        if ($selectedArea !== '' && $selectedArea !== 'all') {
            $query->where('area_ditemukan', $selectedArea);
        }

        return $query;
    }

    /**
     * Display a paginated, read-only list of rework history grouped by harness (rework_group_id).
     */
    public function index(Request $request)
    {
        $dateRange = (string) $request->input('date_range', '');
        $search = trim((string) $request->input('search', ''));
        $selectedStatus = (string) $request->input('status', 'all');
        $selectedShift = (string) $request->input('shift', 'all');
        $selectedArea = (string) $request->input('area', 'all');

        $shiftOptions = ['1A', '1B', '2A', '2B'];
        $areaOptions = AreaDitemukan::rework()->orderBy('name')->get();

        $query = static::baseQuery($request);

        // 4. Paginate distinct rework groups (15 items per page)
        $paginatedGroups = $query
            ->select(
                'rework_group_id',
                DB::raw('MAX(COALESCE(waktu_in, waktu)) as latest_time'),
                DB::raw('MAX(id) as max_id')
            )
            ->groupBy('rework_group_id')
            ->orderByDesc('latest_time')
            ->orderByDesc('max_id')
            ->paginate(15)
            ->withQueryString();

        $groupIds = $paginatedGroups->pluck('rework_group_id')->filter()->all();

        // 5. Eager load defect details for groups in current page
        $defectsByGroup = collect();
        if (!empty($groupIds)) {
            $defectsByGroup = Defect::whereIn('rework_group_id', $groupIds)
                ->with(['defectType', 'subDefectType', 'carline.carType'])
                ->orderByDesc('waktu_in')
                ->orderBy('id')
                ->get()
                ->groupBy('rework_group_id');
        }

        $totalHarnesses = $paginatedGroups->total();

        return view('admin.rework_history', compact(
            'paginatedGroups',
            'defectsByGroup',
            'dateRange',
            'search',
            'selectedStatus',
            'selectedShift',
            'selectedArea',
            'shiftOptions',
            'areaOptions',
            'totalHarnesses'
        ));
    }

    /**
     * Export rework history to Excel based on active filters.
     */
    public function export(Request $request)
    {
        return Excel::download(
            new ReworkHistoryExport($request),
            'riwayat_rework_' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /**
     * Delete an entire rework harness group and all defects belonging to it.
     */
    public function destroyGroup(Request $request, string $groupId)
    {
        $defects = Defect::where('rework_group_id', $groupId)->get();

        if ($defects->isEmpty()) {
            return redirect()->back()->with('error', 'Data riwayat rework tidak ditemukan.');
        }

        $count = $defects->count();
        $defectSummary = $defects->pluck('jenis_defect')->filter()->unique()->implode(', ');
        if ($defectSummary === '') {
            $defectSummary = '-';
        }

        DB::transaction(function () use ($groupId, $request, $count, $defectSummary) {
            Defect::where('rework_group_id', $groupId)->delete();

            ActivityLog::create([
                'waktu'        => now(),
                'user_name'    => session('user_name', 'Admin'),
                'jenis_aksi'   => 'Delete Rework Group',
                'aktivitas'    => "Menghapus riwayat rework harness group {$groupId} ({$count} defect)",
                'jenis_defect' => $defectSummary,
                'ip_address'   => $request->ip() ?? '127.0.0.1',
            ]);
        });

        return redirect()->back()->with('success', "Data riwayat rework berhasil dihapus ({$count} defect ikut terhapus).");
    }
}
