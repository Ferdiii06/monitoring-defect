<?php

namespace App\Services;

use App\Models\AreaDitemukan;
use App\Models\Carline;
use App\Models\Defect;
use App\Models\FinalAssyInspectType;
use App\Models\InspectProcessType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DefectJsonParserService
{
    public const MAX_ENTRIES = 1000;
    public const VALID_SHIFTS = ['1A', '1B', '2A', '2B'];

    public function __construct(
        protected OfflineMasterDataService $masterDataService
    ) {}

    public function parse(string $filePath, ?string $forcedUserName = null): array
    {
        $rows = [];
        $errors = [];
        $warnings = [];
        $summary = [
            'Final Assy' => ['total' => 0, 'valid' => 0, 'errors' => 0, 'warnings' => 0, 'skipped' => 0],
            'Pre Assy'   => ['total' => 0, 'valid' => 0, 'errors' => 0, 'warnings' => 0, 'skipped' => 0],
            'skipped'    => 0,
        ];

        if (!is_file($filePath)) {
            $errors[] = [
                'sheet'  => '-',
                'row'    => 1,
                'column' => '-',
                'reason' => 'Berkas Form Offline tidak ditemukan.',
            ];
            return compact('rows', 'errors', 'warnings', 'summary');
        }

        $raw = file_get_contents($filePath);
        try {
            $payload = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            $errors[] = [
                'sheet'  => '-',
                'row'    => 1,
                'column' => '-',
                'reason' => 'Berkas tidak bisa dibaca. Pastikan berkas berasal dari Form Offline IDRECT.',
            ];
            return compact('rows', 'errors', 'warnings', 'summary');
        }

        if (!is_array($payload) || !isset($payload['meta']) || !is_array($payload['meta']) || !isset($payload['entries']) || !is_array($payload['entries'])) {
            $errors[] = [
                'sheet'  => '-',
                'row'    => 1,
                'column' => '-',
                'reason' => 'Berkas tidak bisa dibaca. Pastikan berkas berasal dari Form Offline IDRECT.',
            ];
            return compact('rows', 'errors', 'warnings', 'summary');
        }

        $meta = $payload['meta'];
        $entries = $payload['entries'];

        if (($meta['schema_version'] ?? null) !== 1) {
            $errors[] = [
                'sheet'  => '-',
                'row'    => 1,
                'column' => 'meta.schema_version',
                'reason' => 'Berkas ini dibuat dari versi Form Offline yang tidak dikenal. Unduh Form Offline yang baru.',
            ];
            return compact('rows', 'errors', 'warnings', 'summary');
        }

        if (count($entries) > self::MAX_ENTRIES) {
            $errors[] = [
                'sheet'  => '-',
                'row'    => 1,
                'column' => 'entries',
                'reason' => 'Jumlah data terlalu banyak (maksimal ' . self::MAX_ENTRIES . ' data per berkas).',
            ];
            return compact('rows', 'errors', 'warnings', 'summary');
        }

        // Resolve user_name
        $userName = $forcedUserName;
        if ($userName === null || trim($userName) === '') {
            $metaUser = trim((string) ($meta['gl_user_name'] ?? ''));
            if ($metaUser === '' || !User::where('name', $metaUser)->exists()) {
                $errors[] = [
                    'sheet'  => '-',
                    'row'    => 1,
                    'column' => 'meta.gl_user_name',
                    'reason' => "Nama GL '{$metaUser}' tidak ditemukan di sistem. Pastikan akun GL sudah terdaftar.",
                ];
                return compact('rows', 'errors', 'warnings', 'summary');
            }
            $userName = $metaUser;
        }

        $metaShift = trim((string) ($meta['shift'] ?? ''));

        // Check master_data_version
        $currentVersion = $this->masterDataService->version();
        $metaVersion = (string) ($meta['master_data_version'] ?? '');
        if ($metaVersion !== $currentVersion) {
            $warnings[] = [
                'sheet'  => '-',
                'row'    => 1,
                'column' => 'meta.master_data_version',
                'reason' => 'Form Offline sudah lama karena daftar pilihan di server berubah. Sebaiknya unduh ulang Form Offline yang baru.',
            ];
        }

        // Preload existing client_uuids in DB
        $candidateUuids = [];
        foreach ($entries as $entry) {
            if (is_array($entry) && !empty($entry['client_uuid']) && is_string($entry['client_uuid'])) {
                $candidateUuids[] = trim($entry['client_uuid']);
            }
        }
        $existingUuids = !empty($candidateUuids)
            ? Defect::whereIn('client_uuid', array_unique($candidateUuids))->pluck('client_uuid')->flip()->all()
            : [];
        $seenUuids = [];

        $preAssyAreas = Schema::hasTable('area_ditemukans')
            ? AreaDitemukan::preAssy()->active()->pluck('name')->toArray()
            : ['Cutting', 'Manual Crimping', 'Joint Crimping', 'Bonder', 'Heatshrink', 'Reychern', 'Solder', 'La Term. WP', 'A/B', 'Jam Twist', 'WP', 'MN20', 'EJ30', 'MN10', 'TP25', 'EJ35'];

        $finalAssyAreas = Schema::hasTable('area_ditemukans')
            ? AreaDitemukan::finalAssy()->active()->pluck('name')->toArray()
            : ['CK', 'V1', 'V2', 'FC', 'WP', 'RI'];

        foreach ($entries as $idx => $entry) {
            $rowNum = $idx + 1;
            $sheetName = is_array($entry) && in_array($entry['type'] ?? '', ['Final Assy', 'Pre Assy'], true)
                ? $entry['type']
                : '-';

            if ($sheetName !== '-') {
                $summary[$sheetName]['total']++;
            }

            if (!is_array($entry)) {
                $errors[] = ['sheet' => $sheetName, 'row' => $rowNum, 'column' => '-', 'reason' => "Data ke-{$rowNum}: format data tidak sesuai. Pastikan berkas berasal dari Form Offline IDRECT."];
                continue;
            }

            $clientUuid = isset($entry['client_uuid']) ? trim((string) $entry['client_uuid']) : '';
            if ($clientUuid === '' || !Str::isUuid($clientUuid)) {
                $errors[] = ['sheet' => $sheetName, 'row' => $rowNum, 'column' => 'client_uuid', 'reason' => "Data ke-{$rowNum}: identitas data tidak valid. Unduh Form Offline yang baru lalu isi ulang."];
                if ($sheetName !== '-') {
                    $summary[$sheetName]['errors']++;
                }
                continue;
            }

            if (isset($existingUuids[$clientUuid]) || isset($seenUuids[$clientUuid])) {
                $warnings[] = [
                    'sheet'  => $sheetName,
                    'row'    => $rowNum,
                    'column' => 'client_uuid',
                    'reason' => "Data ke-{$rowNum}: sudah pernah di-upload sebelumnya, dilewati.",
                ];
                $summary['skipped']++;
                if ($sheetName !== '-') {
                    $summary[$sheetName]['skipped']++;
                    $summary[$sheetName]['warnings']++;
                }
                continue;
            }
            $seenUuids[$clientUuid] = true;

            $entryShift = isset($entry['shift']) && trim((string) $entry['shift']) !== ''
                ? trim((string) $entry['shift'])
                : $metaShift;

            if ($entryShift === '' || !in_array($entryShift, self::VALID_SHIFTS, true)) {
                $errors[] = [
                    'sheet'  => $sheetName,
                    'row'    => $rowNum,
                    'column' => 'shift',
                    'reason' => "Data ke-{$rowNum}: Shift '{$entryShift}' tidak valid. Pilih salah satu dari: " . implode(', ', self::VALID_SHIFTS) . '.',
                ];
                if ($sheetName !== '-') {
                    $summary[$sheetName]['errors']++;
                }
                continue;
            }

            $type = $entry['type'] ?? null;
            $isPreAssy = $type === 'Pre Assy';
            $isZeroDefect = ($entry['jenis_defect'] ?? null) === 'Zero Defect';
            $jenisMobil = $entry['jenis_mobil'] ?? null;
            $conveyor = $entry['conveyor'] ?? null;

            $isApplicable = $this->isFinalInspectTypeApplicable($type, $jenisMobil, $conveyor);
            $allowedAreas = $isPreAssy ? $preAssyAreas : $finalAssyAreas;

            $hasActiveMachines = $isPreAssy && !empty($entry['carline_id']) && Carline::where('id', $entry['carline_id'])
                ->whereHas('machines', fn ($q) => $q->where('is_active', true))
                ->exists();

            $areaRules = ($isZeroDefect && !$isPreAssy)
                ? ['nullable', 'string']
                : ['required', 'string', Rule::in($allowedAreas)];

            $finalInspectRules = [
                Rule::requiredIf(fn () => $isApplicable),
                'nullable',
                'exists:final_assy_inspect_types,id',
            ];
            if ($isApplicable) {
                $validIds = $this->finalInspectTypeOptionsFor($jenisMobil, $conveyor)->pluck('id')->all();
                $finalInspectRules[] = Rule::in($validIds);
            }

            $validator = Validator::make($entry, [
                'type'                    => 'required|string|in:Final Assy,Pre Assy',
                'jenis_mobil'             => 'required_if:type,Final Assy|nullable|string|max:255',
                'conveyor'                => 'required_if:type,Final Assy|nullable|string|max:255',
                'tanggal'                 => 'required|date_format:Y-m-d',
                'jam'                     => 'required|date_format:H:i',
                'jenis_defect'            => 'nullable|string|max:255',
                'sub_defect'              => 'nullable|string|max:255',
                'jumlah'                  => 'required|integer|min:0',
                'inspect_quantity'        => 'nullable|integer|min:0',
                'end_number'              => ($isPreAssy || $isZeroDefect) ? 'nullable|string|max:255' : 'required|string|max:255',
                'specification'           => 'nullable|string|max:255',
                'actual'                  => 'nullable|string|max:255',
                'area_ditemukan'          => $areaRules,
                'job_station'             => 'nullable|string|max:255',
                'keterangan'              => 'nullable|string',
                'no_terminal'             => 'nullable|string|max:255',
                'no_mesin'                => ($isPreAssy && !$isZeroDefect && $hasActiveMachines) ? 'required|string|max:255' : 'nullable|string|max:255',
                'nameplate_lama'          => 'nullable|string|max:255',
                'no_defective_tag'        => 'nullable|string|max:255',
                'no_sequence'             => 'nullable|string|max:255',
                'carline_id'              => 'required_if:type,Pre Assy|nullable|exists:carlines,id',
                'inspect_process_type_id' => 'nullable|exists:inspect_process_types,id',
                'final_inspect_type_id'   => $finalInspectRules,
                'defect_type_id'          => 'nullable|exists:defect_types,id',
                'sub_defect_type_id'      => 'nullable|exists:sub_defect_types,id',
                'ditemukan_oleh'          => ($isPreAssy && !$isZeroDefect) ? 'required|in:Inspektor,Operator' : 'nullable|in:Inspektor,Operator',
            ], [
                'required'             => ':attribute wajib diisi.',
                'required_if'          => ':attribute wajib diisi.',
                'jam.date_format'      => 'Jam salah. Gunakan format jam:menit, misalnya 14:30.',
                'tanggal.date_format'  => 'Tanggal salah. Gunakan format tahun-bulan-tanggal, misalnya 2026-11-30.',
                'in'                   => ':attribute tidak ada di daftar. Unduh Form Offline yang baru lalu isi ulang.',
                'exists'               => ':attribute tidak ada di daftar server. Unduh Form Offline yang baru lalu isi ulang.',
                'integer'              => ':attribute harus berupa angka.',
                'min'                  => ':attribute minimal :min.',
                'max'                  => ':attribute terlalu panjang.',
            ], [
                'type'                    => 'Tipe Assy',
                'jenis_mobil'             => 'Jenis Mobil',
                'conveyor'                => 'Konveyor',
                'tanggal'                 => 'Tanggal',
                'jam'                     => 'Jam',
                'jenis_defect'            => 'Jenis Defect',
                'sub_defect'              => 'Sub Defect',
                'jumlah'                  => 'Jumlah',
                'inspect_quantity'        => 'Jumlah Inspect',
                'end_number'              => 'Nomor End (#)',
                'area_ditemukan'          => 'Area Ditemukan',
                'no_mesin'                => 'No Mesin',
                'carline_id'              => 'Carline',
                'final_inspect_type_id'   => 'Tipe Inspect Final Assy',
                'ditemukan_oleh'          => 'Ditemukan Oleh',
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->messages() as $col => $msgs) {
                    foreach ($msgs as $msg) {
                        $errors[] = [
                            'sheet'  => $sheetName,
                            'row'    => $rowNum,
                            'column' => $col,
                            'reason' => "Data ke-{$rowNum}: {$msg}",
                        ];
                    }
                }
                if ($sheetName !== '-') {
                    $summary[$sheetName]['errors']++;
                }
                continue;
            }

            $v = $validator->validated();
            $subDefect = $isZeroDefect ? '-' : ($v['sub_defect'] ?? '-');
            $quantity = $isZeroDefect ? 0 : (int) $v['jumlah'];

            $endNumber = (!$isPreAssy && !$isZeroDefect && filled($v['end_number'] ?? null))
                ? trim((string) $v['end_number'])
                : null;
            $specification = (!$isPreAssy && !$isZeroDefect && filled($v['specification'] ?? null))
                ? trim((string) $v['specification'])
                : null;
            $actual = ($specification !== null && filled($v['actual'] ?? null))
                ? trim((string) $v['actual'])
                : null;

            $inspectProcessTypeId = $v['inspect_process_type_id'] ?? null;
            $areaDitemukan = $v['area_ditemukan'] ?? null;
            if ($isPreAssy && $inspectProcessTypeId === null && filled($areaDitemukan)) {
                $inspectProcessTypeId = InspectProcessType::where('name', $areaDitemukan)->value('id');
            }

            $rows[] = [
                'waktu'                   => Carbon::createFromFormat('Y-m-d H:i', $v['tanggal'] . ' ' . $v['jam']),
                'user_name'               => $userName,
                'shift'                   => $entryShift,
                'jenis_assy'              => $v['type'],
                'jenis_mobil'             => $isPreAssy ? null : ($v['jenis_mobil'] ?? null),
                'conveyor'                => $isPreAssy ? null : ($v['conveyor'] ?? null),
                'jenis_defect'            => $v['jenis_defect'] ?? null,
                'jenis_sub_defect'        => $subDefect,
                'quantity'                => $quantity,
                'inspect_quantity'        => $v['inspect_quantity'] ?? null,
                'end_number'              => $endNumber,
                'specification'           => $specification,
                'actual'                  => $actual,
                'area_ditemukan'          => $areaDitemukan,
                'job_station'             => $v['job_station'] ?? null,
                'keterangan'              => $v['keterangan'] ?? null,
                'no_terminal'             => $v['no_terminal'] ?? null,
                'no_mesin'                => ($isPreAssy && !$isZeroDefect && filled($v['no_mesin'] ?? null)) ? trim((string) $v['no_mesin']) : null,
                'nameplate_lama'          => $isPreAssy ? null : (filled($v['nameplate_lama'] ?? null) ? trim((string) $v['nameplate_lama']) : null),
                'no_defective_tag'        => ($isPreAssy && $isZeroDefect) ? null : (filled($v['no_defective_tag'] ?? null) ? trim((string) $v['no_defective_tag']) : null),
                'no_sequence'             => ($isPreAssy && $isZeroDefect) ? null : (filled($v['no_sequence'] ?? null) ? trim((string) $v['no_sequence']) : null),
                'carline_id'              => filled($v['carline_id'] ?? null) ? $v['carline_id'] : null,
                'inspect_process_type_id' => $inspectProcessTypeId,
                'final_inspect_type_id'   => (!$isPreAssy && $isApplicable && filled($v['final_inspect_type_id'] ?? null)) ? $v['final_inspect_type_id'] : null,
                'defect_type_id'          => filled($v['defect_type_id'] ?? null) ? $v['defect_type_id'] : null,
                'sub_defect_type_id'      => $isZeroDefect ? null : (filled($v['sub_defect_type_id'] ?? null) ? $v['sub_defect_type_id'] : null),
                'ditemukan_oleh'          => ($isPreAssy && !$isZeroDefect) ? ($v['ditemukan_oleh'] ?? null) : null,
                'client_uuid'             => $clientUuid,
            ];

            $summary[$sheetName]['valid']++;
        }

        return compact('rows', 'errors', 'warnings', 'summary');
    }

    protected function isFinalInspectTypeApplicable(?string $type, ?string $jenisMobil, ?string $conveyor): bool
    {
        if ($type !== 'Final Assy' || $jenisMobil !== 'MAZDA' || empty($conveyor)) {
            return false;
        }

        return $this->finalInspectTypeOptionsFor($jenisMobil, $conveyor)->isNotEmpty();
    }

    protected function finalInspectTypeOptionsFor(?string $jenisMobil, ?string $conveyor)
    {
        if ($jenisMobil !== 'MAZDA' || empty($conveyor)) {
            return collect();
        }

        return FinalAssyInspectType::orderBy('name')->get();
    }
}
