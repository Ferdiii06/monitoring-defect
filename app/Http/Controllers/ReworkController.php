<?php

namespace App\Http\Controllers;

use App\Models\AreaDitemukan;
use App\Models\CarType;
use App\Models\Carline;
use App\Models\Defect;
use App\Models\SubDefectType;
use App\Support\AdminReturnUrl;
use App\Support\ConveyorGroup;
use App\Support\KanbanCodeParser;
use App\Support\RoleRouteHelper;
use App\Support\SubDefectHelper;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReworkController extends Controller
{
    /**
     * Display a grouped list of rework defect harnesses.
     * Rework user: only sees own harnesses.
     * Administrator: sees harnesses from all rework users, without In form and Out buttons.
     */
    public function index(Request $request)
    {
        $isAdmin = session('user_role') === 'Administrator';
        $userName = session('user_name');

        $query = Defect::where('jenis_assy', 'Final Assy')
            ->whereNotNull('rework_group_id');

        if (!$isAdmin) {
            $query->where('user_name', $userName);
        }

        $paginatedGroups = $query
            ->select(
                'rework_group_id',
                DB::raw('MAX(COALESCE(waktu_in, waktu)) as latest_time'),
                DB::raw('MAX(id) as max_id')
            )
            ->groupBy('rework_group_id')
            ->orderByDesc('latest_time')
            ->orderByDesc('max_id')
            ->paginate(15);

        $groupIds = $paginatedGroups->pluck('rework_group_id')->filter()->all();

        $defectsByGroup = collect();
        if (!empty($groupIds)) {
            $defectsByGroup = Defect::whereIn('rework_group_id', $groupIds)
                ->with(['defectType', 'subDefectType', 'carline.carType'])
                ->orderByDesc('waktu_in')
                ->orderBy('id')
                ->get()
                ->groupBy('rework_group_id');
        }

        $finalAssySubDefects = SubDefectType::whereHas('defectType', function ($q) {
                $q->where('type', 'Final Assy');
            })
            ->with('defectType:id,name')
            ->select('id', 'defect_type_id', 'name', 'code')
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        $areas = AreaDitemukan::rework()->active()->orderBy('name')->get();
        $carTypes = CarType::with(['carlines' => fn($q) => $q->orderBy('name')])->orderBy('name')->get();

        return view('rework.index', compact('paginatedGroups', 'defectsByGroup', 'finalAssySubDefects', 'isAdmin', 'areas', 'carTypes'));
    }

    /**
     * Handle harness check-in (In) with one or more defects.
     * Only accessible by Rework role.
     */
    /**
     * Handle harness check-in (In) with one or more defects.
     * Supports both Live mode (status OPEN) and Susulan / Kertas Manual mode (status CLOSE).
     * Only accessible by Rework role.
     */
    public function storeIn(Request $request)
    {
        if (session('user_role') !== 'Rework') {
            return RoleRouteHelper::redirectForRole();
        }

        $isSusulan = $request->input('mode_input') === 'susulan';

        $isLainLain = $request->boolean('rework_is_lain_lain');

        $request->merge([
            'kanban_assy'      => is_string($request->kanban_assy) ? trim($request->kanban_assy) : $request->kanban_assy,
            'nameplate'        => is_string($request->nameplate) ? strtoupper(trim($request->nameplate)) : $request->nameplate,
            'rework_lain_lain' => is_string($request->rework_lain_lain) ? trim($request->rework_lain_lain) : $request->rework_lain_lain,
        ]);

        $rules = [
            'kanban_assy'          => 'required|string|max:255',
            'nameplate'            => 'required|string|max:255',
            'sub_defect_ids'       => $isLainLain ? 'nullable|array' : 'required|array|min:1',
            'sub_defect_ids.*'     => 'required|integer|exists:sub_defect_types,id',
            'rework_lain_lain'     => $isLainLain ? 'required|string|max:255' : 'nullable|string|max:255',
            'nameplate_baru'       => 'nullable|string|max:255',
            'no_defective_tag'     => 'nullable|string|max:255',
            'ujung'                => 'nullable|string|max:255',
            'status_4m'            => 'nullable|string|max:50',
            'area_ditemukan'       => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    $area = AreaDitemukan::where('name', trim((string) $value))
                        ->where('kategori', AreaDitemukan::KATEGORI_REWORK)
                        ->first();
                    if (!$area) {
                        $fail('Area ditemukan harus merupakan area kategori Rework.');
                    } elseif (!$area->is_active) {
                        $fail('Area ditemukan yang dipilih sedang nonaktif.');
                    }
                },
            ],
            'posisi_detail_rework' => 'nullable|string',
            'fc_h'                 => 'nullable|string|max:255',
            'fc_w'                 => 'nullable|string|max:255',
            'rc_h'                 => 'nullable|string|max:255',
            'rc_w'                 => 'nullable|string|max:255',
            'no_box'               => 'nullable|string|max:255',
        ];

        $messages = [
            'kanban_assy.required'    => 'Kanban Assy wajib diisi.',
            'nameplate.required'      => 'Nameplate wajib diisi.',
            'sub_defect_ids.required' => 'Minimal satu defect harus dipilih.',
            'sub_defect_ids.min'      => 'Minimal satu defect harus dipilih.',
            'sub_defect_ids.*.exists'   => 'Defect yang dipilih tidak valid.',
            'rework_lain_lain.required' => 'Nama defect wajib diisi untuk Lain-lain.',
            'rework_lain_lain.max'      => 'Nama defect maksimal 255 karakter.',
            'area_ditemukan.required'   => 'Area ditemukan wajib dipilih.',
        ];

        if ($isSusulan) {
            $rules['shift'] = 'required|in:1A,1B,2A,2B';
            $rules['tanggal'] = 'required|date';
            $rules['jam_in'] = 'required';
            $rules['jam_out'] = 'required';

            $messages['shift.required']   = 'Shift wajib dipilih di mode susulan.';
            $messages['shift.in']         = 'Shift harus salah satu dari: 1A, 1B, 2A, atau 2B.';
            $messages['tanggal.required'] = 'Tanggal kejadian rework wajib diisi.';
            $messages['tanggal.date']     = 'Format tanggal kejadian tidak valid.';
            $messages['jam_in.required']  = 'Jam In wajib diisi.';
            $messages['jam_out.required'] = 'Jam Out wajib diisi.';
        } else {
            $rules['shift'] = 'nullable|string|max:50';
        }

        $validated = $request->validate($rules, $messages);

        // Validasi waktu untuk mode susulan
        $waktuIn = null;
        $waktuOut = null;
        $durasiMenit = null;
        $shift = null;

        if ($isSusulan) {
            $tanggal = $validated['tanggal'];
            $tanggalOut = $request->filled('tanggal_out') ? $request->input('tanggal_out') : $tanggal;
            $jamIn = $validated['jam_in'];
            $jamOut = $validated['jam_out'];
            $shift = $validated['shift'];

            try {
                $waktuIn = Carbon::parse($tanggal . ' ' . $jamIn);
            } catch (\Throwable $e) {
                return back()->withErrors(['jam_in' => 'Format tanggal atau jam In tidak valid.'])->withInput();
            }

            try {
                $waktuOut = Carbon::parse($tanggalOut . ' ' . $jamOut);
            } catch (\Throwable $e) {
                return back()->withErrors(['jam_out' => 'Format tanggal atau jam Out tidak valid.'])->withInput();
            }

            // Jika Out < In (dan tanggal_out tidak ditentukan eksplisit), tambah 1 hari untuk shift malam (lintas tengah malam)
            if (!$request->filled('tanggal_out') && $waktuOut->lt($waktuIn)) {
                $waktuOut = $waktuOut->copy()->addDay();
            }

            $now = now();
            if ($waktuIn->gt($now)) {
                return back()->withErrors(['jam_in' => 'Waktu In tidak boleh di masa depan.'])->withInput();
            }

            if ($waktuOut->gt($now)) {
                return back()->withErrors(['jam_out' => 'Waktu Out tidak boleh di masa depan.'])->withInput();
            }

            // Durasi minimal 1 menit (Out harus setelah In)
            $diffInMinutes = $waktuIn->diffInMinutes($waktuOut, false);
            if ($diffInMinutes < 1) {
                return back()->withErrors(['jam_out' => 'Waktu Out harus setelah waktu In (durasi minimal 1 menit).'])->withInput();
            }

            // Durasi maksimal 24 jam (1440 menit)
            if ($diffInMinutes > 1440) {
                return back()->withErrors(['jam_out' => 'Durasi rework tidak boleh lebih dari 24 jam.'])->withInput();
            }

            // Waktu In tidak boleh lebih dari 7 hari ke belakang
            if ($waktuIn->lt($now->copy()->subDays(7)->startOfDay())) {
                return back()->withErrors(['tanggal' => 'Waktu In tidak boleh lebih dari 7 hari ke belakang.'])->withInput();
            }

            $durasiMenit = (int) $diffInMinutes;
        } else {
            $now = now();
            $waktuIn = $now;
            $waktuOut = null;
            $durasiMenit = null;
            $shift = $request->filled('shift') ? $request->input('shift') : session('current_shift', '1A');
        }

        $subDefects = collect();
        if (!$isLainLain) {
            // Duplicate check in one harness
            if (count($validated['sub_defect_ids']) !== count(array_unique($validated['sub_defect_ids']))) {
                return back()->withErrors(['sub_defect_ids' => 'Defect tidak boleh duplikat dalam satu harness.'])->withInput();
            }

            $uniqueIds = array_unique($validated['sub_defect_ids']);
            $subDefects = SubDefectType::with('defectType')
                ->whereIn('id', $uniqueIds)
                ->get()
                ->keyBy('id');

            if ($subDefects->count() !== count($uniqueIds)) {
                return back()->withErrors(['sub_defect_ids' => 'Defect yang dipilih tidak valid.'])->withInput();
            }

            foreach ($subDefects as $subDefect) {
                if (!$subDefect->defectType || $subDefect->defectType->type !== 'Final Assy') {
                    return back()->withErrors(['sub_defect_ids' => 'Defect harus berasal dari tipe Final Assy.'])->withInput();
                }
            }
        }

        // BATCH 5: Area Ditemukan wajib dipilih
        $reworkArea = trim((string) $validated['area_ditemukan']);

        $kanbanEval = KanbanCodeParser::evaluateKanban($validated['kanban_assy']);
        [$resolvedConveyor, $resolvedCarlineId, $resolvedJenisMobil] = $this->resolveConveyorAndCarline($request, $kanbanEval);

        $groupId = (string) Str::uuid();
        $userName = session('user_name');
        $nameplateBaru = ($isSusulan && $request->filled('nameplate_baru'))
            ? strtoupper(trim((string) $request->input('nameplate_baru')))
            : null;

        if ($isLainLain) {
            Defect::create([
                'rework_group_id'      => $groupId,
                'waktu'                => $waktuIn,
                'waktu_in'             => $waktuIn,
                'waktu_out'            => $waktuOut,
                'durasi_rework_menit'  => $durasiMenit,
                'status_rework'        => $isSusulan ? 'CLOSE' : 'OPEN',
                'is_susulan'           => $isSusulan,
                'kanban_assy'          => $validated['kanban_assy'],
                'kanban_serial'        => $kanbanEval['kanban_serial'],
                'kanban_status'        => $kanbanEval['kanban_status'],
                'nameplate_lama'       => $validated['nameplate'],
                'nameplate_baru'       => $nameplateBaru,
                'no_defective_tag'     => $request->input('no_defective_tag') ?: null,
                'ujung'                => $request->input('ujung') ?: null,
                'status_4m'            => $request->input('status_4m') ?: 'NO',
                'area_ditemukan'       => $reworkArea,
                'posisi_detail_rework' => $request->input('posisi_detail_rework') ?: null,
                'fc_h'                 => $request->input('fc_h') ?: null,
                'fc_w'                 => $request->input('fc_w') ?: null,
                'rc_h'                 => $request->input('rc_h') ?: null,
                'rc_w'                 => $request->input('rc_w') ?: null,
                'no_box'               => $request->input('no_box') ?: null,
                'user_name'            => $userName,
                'shift'                => $shift,
                'jenis_assy'           => 'Final Assy',
                'quantity'             => 1,
                'defect_type_id'       => null,
                'sub_defect_type_id'   => null,
                'jenis_defect'         => 'Lain-lain',
                'jenis_sub_defect'     => null,
                'rework_lain_lain'     => $validated['rework_lain_lain'],
                'conveyor'             => $resolvedConveyor,
                'carline_id'           => $resolvedCarlineId,
                'jenis_mobil'          => $resolvedJenisMobil,
            ]);
        } else {
            foreach ($validated['sub_defect_ids'] as $subDefectId) {
                $sub = $subDefects->get($subDefectId);
                if (!$sub) {
                    continue;
                }

                Defect::create([
                    'rework_group_id'      => $groupId,
                    'waktu'                => $waktuIn,
                    'waktu_in'             => $waktuIn,
                    'waktu_out'            => $waktuOut,
                    'durasi_rework_menit'  => $durasiMenit,
                    'status_rework'        => $isSusulan ? 'CLOSE' : 'OPEN',
                    'is_susulan'           => $isSusulan,
                    'kanban_assy'          => $validated['kanban_assy'],
                    'kanban_serial'        => $kanbanEval['kanban_serial'],
                    'kanban_status'        => $kanbanEval['kanban_status'],
                    'nameplate_lama'       => $validated['nameplate'],
                    'nameplate_baru'       => $nameplateBaru,
                    'no_defective_tag'     => $request->input('no_defective_tag') ?: null,
                    'ujung'                => $request->input('ujung') ?: null,
                    'status_4m'            => $request->input('status_4m') ?: 'NO',
                    'area_ditemukan'       => $reworkArea,
                    'posisi_detail_rework' => $request->input('posisi_detail_rework') ?: null,
                    'fc_h'                 => $request->input('fc_h') ?: null,
                    'fc_w'                 => $request->input('fc_w') ?: null,
                    'rc_h'                 => $request->input('rc_h') ?: null,
                    'rc_w'                 => $request->input('rc_w') ?: null,
                    'no_box'               => $request->input('no_box') ?: null,
                    'user_name'            => $userName,
                    'shift'                => $shift,
                    'jenis_assy'           => 'Final Assy',
                    'quantity'             => 1,
                    'defect_type_id'       => $sub->defect_type_id,
                    'sub_defect_type_id'   => $sub->id,
                    'jenis_defect'         => $sub->defectType?->name,
                    'jenis_sub_defect'     => $sub->name,
                    'rework_lain_lain'     => null,
                    'conveyor'             => $resolvedConveyor,
                    'carline_id'           => $resolvedCarlineId,
                    'jenis_mobil'          => $resolvedJenisMobil,
                ]);
            }
        }

        if ($isSusulan) {
            $msg = sprintf(
                'Rework susulan berhasil disimpan (CLOSE). Waktu In: %s, Out: %s, Durasi: %d menit.',
                $waktuIn->format('d/m/Y H:i'),
                $waktuOut->format('d/m/Y H:i'),
                $durasiMenit
            );
            return redirect()->route('rework.index')->with('success', $msg);
        }

        return redirect()->route('rework.index')->with('success', 'Rework harness berhasil dimulai (In).');
    }

    /**
     * Handle harness completion (Out).
     * Only accessible by Rework role (and owner of the group).
     */
    public function storeOut(Request $request, string $groupId)
    {
        if (session('user_role') !== 'Rework') {
            return RoleRouteHelper::redirectForRole();
        }

        $defects = Defect::where('rework_group_id', $groupId)->get();

        if ($defects->isEmpty()) {
            abort(404, 'Data harness tidak ditemukan.');
        }

        // Hanya pemilik group yang boleh menyelesaikan
        if ($defects->first()->user_name !== session('user_name')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyelesaikan rework harness ini.');
        }

        // Group yang sudah selesai tidak bisa di-Out ulang
        if (in_array($defects->first()->status_rework, ['Selesai', 'CLOSE'], true)) {
            return redirect()->route('rework.index')->with('error', 'Harness ini sudah selesai di-rework.');
        }

        $validated = $request->validate([
            'nameplate_baru' => 'nullable|string|max:255',
        ]);

        $waktuOut = now();
        $first = $defects->first();
        $waktuIn = $first->waktu_in ? Carbon::parse($first->waktu_in) : $waktuOut;
        $jedaDetik = (int) ($first->durasi_jeda_detik ?? 0);
        if ($first->status_rework === 'STOP' && $first->waktu_stop) {
            $jedaDetik += (int) max(0, Carbon::parse($first->waktu_stop)->diffInSeconds($waktuOut));
        }
        $netSeconds = max(0, $waktuIn->diffInSeconds($waktuOut) - $jedaDetik);
        $durasiMenit = (int) max(0, round($netSeconds / 60));

        $updateData = [
            'waktu_out'           => $waktuOut,
            'status_rework'       => 'CLOSE',
            'durasi_rework_menit' => $durasiMenit,
            'durasi_jeda_detik'   => $jedaDetik,
            'waktu_stop'          => null,
        ];

        if ($request->filled('nameplate_baru')) {
            $updateData['nameplate_baru'] = strtoupper(trim((string) $request->input('nameplate_baru')));
        }

        Defect::where('rework_group_id', $groupId)->update($updateData);

        return redirect()->route('rework.index')->with('success', 'Rework harness berhasil diselesaikan (Out). Durasi: ' . $durasiMenit . ' menit.');
    }

    public function stop(string $groupId)
    {
        if (session('user_role') !== 'Rework') {
            return RoleRouteHelper::redirectForRole();
        }

        $defects = Defect::where('rework_group_id', $groupId)->get();
        if ($defects->isEmpty()) {
            abort(404, 'Data harness tidak ditemukan.');
        }

        $first = $defects->first();
        if ($first->user_name !== session('user_name')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghentikan sementara rework harness ini.');
        }

        if ($first->is_susulan || $first->status_rework !== 'OPEN') {
            abort(422, 'Hanya harness berstatus OPEN (non-susulan) yang dapat di-Stop.');
        }

        Defect::where('rework_group_id', $groupId)->update([
            'status_rework' => 'STOP',
            'waktu_stop'    => now(),
        ]);

        return redirect()->route('rework.index')->with('success', 'Rework harness dijeda (STOP).');
    }

    public function lanjut(string $groupId)
    {
        if (session('user_role') !== 'Rework') {
            return RoleRouteHelper::redirectForRole();
        }

        $defects = Defect::where('rework_group_id', $groupId)->get();
        if ($defects->isEmpty()) {
            abort(404, 'Data harness tidak ditemukan.');
        }

        $first = $defects->first();
        if ($first->user_name !== session('user_name')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melanjutkan rework harness ini.');
        }

        if ($first->is_susulan || $first->status_rework !== 'STOP') {
            abort(422, 'Hanya harness berstatus STOP yang dapat dilanjutkan.');
        }

        $now = now();
        $addedPause = $first->waktu_stop
            ? (int) max(0, Carbon::parse($first->waktu_stop)->diffInSeconds($now))
            : 0;
        $totalPause = (int) ($first->durasi_jeda_detik ?? 0) + $addedPause;

        Defect::where('rework_group_id', $groupId)->update([
            'status_rework'     => 'OPEN',
            'durasi_jeda_detik' => $totalPause,
            'waktu_stop'        => null,
        ]);

        return redirect()->route('rework.index')->with('success', 'Rework harness dilanjutkan (OPEN).');
    }

    /**
     * Show edit form for a rework group.
     * Accessible by group owner or Administrator.
     */
    public function edit(Request $request, string $groupId)
    {
        $defects = Defect::where('rework_group_id', $groupId)
            ->with(['defectType', 'subDefectType', 'carline.carType'])
            ->orderBy('id')
            ->get();

        if ($defects->isEmpty()) {
            abort(404, 'Data harness tidak ditemukan.');
        }

        $first = $defects->first();
        $isAdmin = session('user_role') === 'Administrator';
        $isOwner = $first->user_name === session('user_name');

        if (!$isOwner && !$isAdmin) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit harness ini.');
        }

        $finalAssySubDefects = SubDefectType::whereHas('defectType', function ($q) {
                $q->where('type', 'Final Assy');
            })
            ->with('defectType:id,name')
            ->select('id', 'defect_type_id', 'name', 'code')
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        // Map existing defects to structured array for UI chips
        $currentDefects = $defects->map(function ($d) {
            return [
                'id'   => $d->sub_defect_type_id,
                'name' => $d->jenis_sub_defect ?? $d->subDefectType?->name ?? '-',
                'code' => $d->subDefectType?->code ?? SubDefectHelper::deriveCode($d->jenis_sub_defect) ?? '',
            ];
        })->values();

        $returnUrl = $isAdmin ? $this->sanitizeAdminReturnUrl($request->input('return_url')) : null;
        $areas = AreaDitemukan::rework()->active()->orderBy('name')->get();
        $carTypes = CarType::with(['carlines' => fn($q) => $q->orderBy('name')])->orderBy('name')->get();

        return view('rework.edit', compact('defects', 'first', 'groupId', 'finalAssySubDefects', 'currentDefects', 'isAdmin', 'returnUrl', 'areas', 'carTypes'));
    }

    /**
     * Update rework group defects, kanban, and nameplate.
     * Retains original in/out time, duration, and owner account.
     */
    public function update(Request $request, string $groupId)
    {
        $existingDefects = Defect::where('rework_group_id', $groupId)->get();

        if ($existingDefects->isEmpty()) {
            abort(404, 'Data harness tidak ditemukan.');
        }

        $first = $existingDefects->first();
        $isAdmin = session('user_role') === 'Administrator';
        $isOwner = $first->user_name === session('user_name');

        if (!$isOwner && !$isAdmin) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengedit harness ini.');
        }

        $isLainLain = $request->boolean('rework_is_lain_lain');

        $request->merge([
            'kanban_assy'      => is_string($request->kanban_assy) ? trim($request->kanban_assy) : $request->kanban_assy,
            'nameplate'        => is_string($request->nameplate) ? strtoupper(trim($request->nameplate)) : $request->nameplate,
            'rework_lain_lain' => is_string($request->rework_lain_lain) ? trim($request->rework_lain_lain) : $request->rework_lain_lain,
        ]);

        $validated = $request->validate([
            'kanban_assy'          => 'required|string|max:255',
            'nameplate'            => 'required|string|max:255',
            'sub_defect_ids'       => $isLainLain ? 'nullable|array' : 'required|array|min:1',
            'sub_defect_ids.*'     => 'required|integer|exists:sub_defect_types,id',
            'rework_lain_lain'     => $isLainLain ? 'required|string|max:255' : 'nullable|string|max:255',
            'nameplate_baru'       => 'nullable|string|max:255',
            'no_defective_tag'     => 'nullable|string|max:255',
            'ujung'                => 'nullable|string|max:255',
            'status_4m'            => 'nullable|string|max:50',
            'area_ditemukan'       => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($first) {
                    if (!$value) return;
                    $trimmed = trim((string) $value);
                    if ($first && $first->area_ditemukan === $trimmed) {
                        return;
                    }
                    $area = AreaDitemukan::where('name', $trimmed)
                        ->where('kategori', AreaDitemukan::KATEGORI_REWORK)
                        ->first();
                    if (!$area) {
                        $fail('Area ditemukan harus merupakan area kategori Rework.');
                    } elseif (!$area->is_active) {
                        $fail('Area ditemukan yang dipilih sedang nonaktif.');
                    }
                },
            ],
            'posisi_detail_rework' => 'nullable|string',
            'fc_h'                 => 'nullable|string|max:255',
            'fc_w'                 => 'nullable|string|max:255',
            'rc_h'                 => 'nullable|string|max:255',
            'rc_w'                 => 'nullable|string|max:255',
            'no_box'               => 'nullable|string|max:255',
            'shift'                => 'nullable|string|max:50',
        ], [
            'kanban_assy.required'    => 'Kanban Assy wajib diisi.',
            'nameplate.required'      => 'Nameplate wajib diisi.',
            'sub_defect_ids.required' => 'Minimal satu defect harus dipilih.',
            'sub_defect_ids.min'        => 'Minimal satu defect harus dipilih.',
            'sub_defect_ids.*.exists'   => 'Defect yang dipilih tidak valid.',
            'rework_lain_lain.required' => 'Nama defect wajib diisi untuk Lain-lain.',
            'rework_lain_lain.max'      => 'Nama defect maksimal 255 karakter.',
        ]);

        $subDefects = collect();
        if (!$isLainLain) {
            // Duplicate check in one harness
            if (count($validated['sub_defect_ids']) !== count(array_unique($validated['sub_defect_ids']))) {
                return back()->withErrors(['sub_defect_ids' => 'Defect tidak boleh duplikat dalam satu harness.'])->withInput();
            }

            $uniqueIds = array_unique($validated['sub_defect_ids']);
            $subDefects = SubDefectType::with('defectType')
                ->whereIn('id', $uniqueIds)
                ->get()
                ->keyBy('id');

            if ($subDefects->count() !== count($uniqueIds)) {
                return back()->withErrors(['sub_defect_ids' => 'Defect yang dipilih tidak valid.'])->withInput();
            }

            foreach ($subDefects as $subDefect) {
                if (!$subDefect->defectType || $subDefect->defectType->type !== 'Final Assy') {
                    return back()->withErrors(['sub_defect_ids' => 'Defect harus berasal dari tipe Final Assy.'])->withInput();
                }
            }
        }

        // BATCH 5: Resolusi area rework
        $reworkArea = $request->filled('area_ditemukan')
            ? trim((string) $request->input('area_ditemukan'))
            : ($first->area_ditemukan ?: AreaDitemukan::rework()->active()->orderBy('id')->value('name'));

        if (!$reworkArea) {
            return back()->withErrors([
                'area_ditemukan' => 'Area ditemukan belum diatur. Hubungi admin untuk menambahkannya di Master Data > Area Ditemukan.',
            ])->withInput();
        }

        $kanbanEval = KanbanCodeParser::evaluateKanban($validated['kanban_assy']);
        $hasConveyorOrCarlineInput = $request->has('conveyor') || $request->has('carline') || $request->has('carline_id') || $request->has('jenis_mobil');
        $kanbanChangedWithScan = $validated['kanban_assy'] !== $first->kanban_assy
            && !empty($kanbanEval['parsed']['conveyor']);

        if ($hasConveyorOrCarlineInput || $kanbanChangedWithScan) {
            [$resolvedConveyor, $resolvedCarlineId, $resolvedJenisMobil] = $this->resolveConveyorAndCarline($request, $kanbanEval);
        } else {
            $resolvedConveyor = $first->conveyor;
            $resolvedCarlineId = $first->carline_id;
            $resolvedJenisMobil = $first->jenis_mobil;
        }

        DB::transaction(function () use ($existingDefects, $groupId, $validated, $subDefects, $first, $reworkArea, $request, $resolvedConveyor, $resolvedCarlineId, $resolvedJenisMobil, $kanbanEval, $isLainLain) {
            $kanban = $validated['kanban_assy'];
            $nameplate = $validated['nameplate'];
            $template = $first;

            $sharedUpdates = [
                'kanban_assy'          => $kanban,
                'kanban_serial'        => $kanbanEval['kanban_serial'],
                'kanban_status'        => $kanbanEval['kanban_status'],
                'nameplate_lama'       => $nameplate,
                'area_ditemukan'       => $reworkArea,
                'nameplate_baru'       => $request->has('nameplate_baru') ? ($request->input('nameplate_baru') ?: null) : $template->nameplate_baru,
                'no_defective_tag'     => $request->has('no_defective_tag') ? ($request->input('no_defective_tag') ?: null) : $template->no_defective_tag,
                'ujung'                => $request->has('ujung') ? ($request->input('ujung') ?: null) : $template->ujung,
                'status_4m'            => $request->has('status_4m') ? ($request->input('status_4m') ?: 'NO') : ($template->status_4m ?: 'NO'),
                'posisi_detail_rework' => $request->has('posisi_detail_rework') ? ($request->input('posisi_detail_rework') ?: null) : $template->posisi_detail_rework,
                'fc_h'                 => $request->has('fc_h') ? ($request->input('fc_h') ?: null) : $template->fc_h,
                'fc_w'                 => $request->has('fc_w') ? ($request->input('fc_w') ?: null) : $template->fc_w,
                'rc_h'                 => $request->has('rc_h') ? ($request->input('rc_h') ?: null) : $template->rc_h,
                'rc_w'                 => $request->has('rc_w') ? ($request->input('rc_w') ?: null) : $template->rc_w,
                'no_box'               => $request->has('no_box') ? ($request->input('no_box') ?: null) : $template->no_box,
                'shift'                => $request->has('shift') ? ($request->input('shift') ?: $template->shift) : $template->shift,
                'conveyor'             => $resolvedConveyor,
                'carline_id'           => $resolvedCarlineId,
                'jenis_mobil'          => $resolvedJenisMobil,
            ];

            if ($isLainLain) {
                $template->update(array_merge($sharedUpdates, [
                    'defect_type_id'     => null,
                    'sub_defect_type_id' => null,
                    'jenis_defect'       => 'Lain-lain',
                    'jenis_sub_defect'   => null,
                    'rework_lain_lain'   => $validated['rework_lain_lain'],
                ]));

                $existingDefects->where('id', '!=', $template->id)->each->delete();
                return;
            }

            $sharedUpdates['rework_lain_lain'] = null;

            $newSubIds = array_map('intval', $validated['sub_defect_ids']);

            $existingDefects->whereNull('sub_defect_type_id')->each->delete();
            $existingBySubId = $existingDefects->whereNotNull('sub_defect_type_id')->keyBy('sub_defect_type_id');
            $existingSubIds = $existingBySubId->keys()->map(fn($k) => (int) $k)->all();

            // 1. Defect yang dihapus (ada di existing tapi tidak ada di newSubIds)
            $toDeleteSubIds = array_diff($existingSubIds, $newSubIds);
            foreach ($toDeleteSubIds as $delSubId) {
                if (isset($existingBySubId[$delSubId])) {
                    $existingBySubId[$delSubId]->delete();
                }
            }

            // 2. Defect yang tetap (ada di existing dan ada di newSubIds)
            $toKeepSubIds = array_intersect($existingSubIds, $newSubIds);
            foreach ($toKeepSubIds as $keepSubId) {
                if (isset($existingBySubId[$keepSubId])) {
                    $existingBySubId[$keepSubId]->update($sharedUpdates);
                }
            }

            // 3. Defect baru (ada di newSubIds tapi tidak ada di existing)
            $toAddSubIds = array_diff($newSubIds, $existingSubIds);
            foreach ($toAddSubIds as $addSubId) {
                $sub = $subDefects->get($addSubId);
                if (!$sub) {
                    continue;
                }

                Defect::create(array_merge($sharedUpdates, [
                    'rework_group_id'      => $groupId,
                    'waktu'                => $template->waktu,
                    'waktu_in'             => $template->waktu_in,
                    'waktu_out'            => $template->waktu_out,
                    'durasi_rework_menit'  => $template->durasi_rework_menit,
                    'status_rework'        => $template->status_rework,
                    'is_susulan'           => (bool) $template->is_susulan,
                    'user_name'            => $template->user_name, // Akun pembuat tetap pemilik asli
                    'jenis_assy'           => 'Final Assy',
                    'quantity'             => 1,
                    'defect_type_id'       => $sub->defect_type_id,
                    'sub_defect_type_id'   => $sub->id,
                    'jenis_defect'         => $sub->defectType?->name,
                    'jenis_sub_defect'     => $sub->name,
                ]));
            }
        });

        $returnUrl = $isAdmin
            ? AdminReturnUrl::toRedirectTarget(
                $this->sanitizeAdminReturnUrl($request->input('return_url'), $request->getBasePath()),
                $request->getBasePath()
            )
            : null;

        if ($isAdmin) {
            if ($returnUrl) {
                return redirect()->to($returnUrl)->with('success', 'Riwayat rework harness berhasil diperbarui.');
            }
            return redirect()->route('admin.rework_history.index')->with('success', 'Riwayat rework harness berhasil diperbarui.');
        }

        return redirect()->route('rework.index')->with('success', 'Riwayat rework harness berhasil diperbarui.');
    }

    /**
     * Validate and sanitize return_url parameter for administrator.
     */
    protected function sanitizeAdminReturnUrl(?string $returnUrl, ?string $basePath = null): ?string
    {
        return AdminReturnUrl::sanitize($returnUrl, $basePath);
    }

    /**
     * Resolve conveyor, carline_id, and jenis_mobil for rework flow.
     * Relaxed validation (Batch 5a): accepts any conveyor/carline name (including long carline names
     * like 909W-AT11.HEV LHD or scanned conveyor codes) without rejecting mismatches against master.
     *
     * @return array{0: ?string, 1: ?int, 2: ?string}
     */
    protected function resolveConveyorAndCarline(Request $request, ?array $kanbanEval = null): array
    {
        $rawConveyor = $request->input('conveyor');
        $rawCarline = $request->input('carline') ?: $request->input('jenis_mobil');
        $rawCarlineId = $request->input('carline_id');

        $conveyor = filled($rawConveyor) ? trim((string) $rawConveyor) : null;
        $carline = filled($rawCarline) ? trim((string) $rawCarline) : null;
        $carlineId = filled($rawCarlineId) ? (int) $rawCarlineId : null;

        $master = $kanbanEval['master'] ?? null;
        $parsedConveyor = isset($kanbanEval['parsed']['conveyor']) && trim((string) $kanbanEval['parsed']['conveyor']) !== ''
            ? strtoupper(trim((string) $kanbanEval['parsed']['conveyor']))
            : null;
        $kanbanStatus = $kanbanEval['kanban_status'] ?? null;

        // 1. Jika Jenis Mobil belum dipilih dari dropdown, ambil dari master assy (atau "-" jika tidak ditemukan)
        if ($carline === null) {
            if ($master !== null) {
                $carline = $master->carType?->name ?? $master->carline?->carType?->name ?? null;
            } elseif ($kanbanStatus === 'tidak_terdaftar') {
                $carline = '-';
            }
        }

        // 2. Best-effort lookup carline_id dari master carline (tanpa menolak nama panjang / tidak terdaftar)
        $resolvedCarlineRecord = null;
        if ($carlineId !== null) {
            $resolvedCarlineRecord = Carline::with('carType')->find($carlineId);
        } elseif ($conveyor !== null) {
            $carlineQuery = Carline::finalAssy()->where('name', $conveyor)->with('carType');
            if ($carline !== null && $carline !== '-') {
                $carlineQuery->whereHas('carType', function ($q) use ($carline) {
                    $q->where('name', $carline);
                });
            }
            $resolvedCarlineRecord = $carlineQuery->first()
                ?? Carline::finalAssy()->where('name', $conveyor)->with('carType')->first();
        } elseif ($master !== null && $master->carline_id !== null) {
            $resolvedCarlineRecord = $master->carline;
        }

        if ($resolvedCarlineRecord !== null) {
            $carlineId = $resolvedCarlineRecord->id;
            if ($conveyor === null) {
                $conveyor = $resolvedCarlineRecord->name;
            }
            if ($carline === null) {
                $carline = $resolvedCarlineRecord->carType?->name;
            }
        } else {
            $carlineId = null;
        }

        // 3. Prioritas konveyor dari hasil scan kanban:
        //    - Jika conveyor_beda -> wajib simpan konveyor dari scan (huruf besar)
        //    - Jika dropdown conveyor kosong -> pakai konveyor dari scan (huruf besar)
        //    - Jika dropdown conveyor berbeda dengan konveyor dari scan (dan bukan grup yang sama) -> pakai konveyor dari scan
        if ($parsedConveyor !== null) {
            $dropdownMatchesScanGroup = $conveyor !== null && (
                strcasecmp($conveyor, $parsedConveyor) === 0
                || strcasecmp(ConveyorGroup::of($conveyor), $parsedConveyor) === 0
            );

            if ($kanbanStatus === 'conveyor_beda' || $conveyor === null || !$dropdownMatchesScanGroup) {
                $conveyor = $parsedConveyor;
            }
        }

        return [$conveyor, $carlineId, $carline];
    }
}
