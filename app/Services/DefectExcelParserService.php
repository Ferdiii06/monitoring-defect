<?php

namespace App\Services;

use App\Exports\Sheets\FinalAssyTemplateSheet;
use App\Exports\Sheets\PreAssyTemplateSheet;
use App\Models\AreaDitemukan;
use App\Models\Carline;
use App\Models\CarType;
use App\Models\Defect;
use App\Models\DefectType;
use App\Models\FinalAssyInspectType;
use App\Models\InspectProcessType;
use App\Models\PreAssyMachine;
use App\Models\SubDefectType;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class DefectExcelParserService
{
    public const MAX_ROWS_PER_SHEET = 1000;
    public const VALID_SHIFTS = ['1A', '1B', '2A', '2B'];

    protected Collection $carTypes;
    protected Collection $carlinesFinal;
    protected Collection $carlinesPre;
    protected Collection $finalInspectTypes;
    protected Collection $defectTypesFinal;
    protected Collection $defectTypesPre;
    protected Collection $subDefectTypes;
    protected Collection $areasFinal;
    protected Collection $areasPre;
    protected Collection $inspectProcesses;
    protected Collection $machinesByCarline;

    protected array $rowWarnings = [];

    public function parse(string $filePath): array
    {
        $this->loadMasterData();

        $spreadsheet = IOFactory::load($filePath);

        $rows = [];
        $errors = [];
        $warnings = [];
        $this->rowWarnings = [];
        $summary = [
            'Final Assy' => ['total' => 0, 'valid' => 0, 'errors' => 0, 'warnings' => 0],
            'Pre Assy'   => ['total' => 0, 'valid' => 0, 'errors' => 0, 'warnings' => 0],
        ];

        $finalSheet = $spreadsheet->getSheetByName('Final Assy');
        $preSheet = $spreadsheet->getSheetByName('Pre Assy');

        if (!$finalSheet && !$preSheet) {
            $errors[] = [
                'sheet'  => '-',
                'row'    => 1,
                'column' => '-',
                'reason' => 'Sheet "Final Assy" atau "Pre Assy" tidak ditemukan dalam file Excel.',
            ];

            return compact('rows', 'errors', 'warnings', 'summary');
        }

        if ($finalSheet) {
            $this->processSheet($finalSheet, 'Final Assy', FinalAssyTemplateSheet::HEADERS, $rows, $errors, $warnings, $summary);
        }

        if ($preSheet) {
            $this->processSheet($preSheet, 'Pre Assy', PreAssyTemplateSheet::HEADERS, $rows, $errors, $warnings, $summary);
        }

        $this->detectDuplicates($rows, $warnings, $summary);

        foreach ($this->rowWarnings as $rw) {
            $warnings[] = $rw;
            if (isset($summary[$rw['sheet']])) {
                $summary[$rw['sheet']]['warnings']++;
            }
        }

        return compact('rows', 'errors', 'warnings', 'summary');
    }

    protected function loadMasterData(): void
    {
        $this->carTypes = CarType::all()->keyBy(fn($item) => $this->norm($item->name));

        $this->carlinesFinal = Carline::finalAssy()->with('carType')->get();
        $this->carlinesPre = Carline::preAssy()->with('carType')->get()
            ->keyBy(fn($item) => $this->norm($item->name));

        $this->finalInspectTypes = FinalAssyInspectType::all()
            ->keyBy(fn($item) => $this->norm($item->name));

        $this->defectTypesFinal = DefectType::where('type', 'Final Assy')->get()
            ->keyBy(fn($item) => $this->norm($item->name));

        $this->defectTypesPre = DefectType::where('type', 'Pre Assy')->get()
            ->keyBy(fn($item) => $this->norm($item->name));

        $this->subDefectTypes = SubDefectType::all()->groupBy('defect_type_id');

        $this->areasFinal = AreaDitemukan::finalAssy()->active()->get()
            ->keyBy(fn($item) => $this->norm($item->name));

        $this->areasPre = AreaDitemukan::preAssy()->active()->get()
            ->keyBy(fn($item) => $this->norm($item->name));

        $this->inspectProcesses = InspectProcessType::all()
            ->keyBy(fn($item) => $this->norm($item->name));

        $this->machinesByCarline = PreAssyMachine::where('is_active', true)->get()
            ->groupBy('carline_id');
    }

    protected function processSheet($sheet, string $sheetName, array $expectedHeaders, array &$rows, array &$errors, array &$warnings, array &$summary): void
    {
        $rawRows = $sheet->toArray(null, false, false, false);
        if (empty($rawRows)) {
            return;
        }

        $headerRow = $rawRows[0] ?? [];
        $colMap = [];
        foreach ($headerRow as $idx => $cell) {
            $normalized = $this->norm((string) $cell);
            if ($normalized !== '') {
                $colMap[$normalized] = $idx;
            }
        }

        $missingHeaders = [];
        foreach ($expectedHeaders as $expected) {
            if (!array_key_exists($this->norm($expected), $colMap)) {
                $missingHeaders[] = $expected;
            }
        }

        if (!empty($missingHeaders)) {
            $errors[] = [
                'sheet'  => $sheetName,
                'row'    => 1,
                'column' => implode(', ', $missingHeaders),
                'reason' => 'Header kolom tidak ditemukan: ' . implode(', ', $missingHeaders),
            ];
            return;
        }

        $dataCount = 0;
        $totalRaw = count($rawRows);

        for ($i = 1; $i < $totalRaw; $i++) {
            $rowArray = $rawRows[$i];
            $excelRowNum = $i + 1;

            if ($this->isRowEmpty($rowArray, $colMap, $expectedHeaders)) {
                continue;
            }

            $dataCount++;
            if ($dataCount > self::MAX_ROWS_PER_SHEET) {
                $errors[] = [
                    'sheet'  => $sheetName,
                    'row'    => $excelRowNum,
                    'column' => '-',
                    'reason' => 'Jumlah baris data melebihi batas maksimal (' . self::MAX_ROWS_PER_SHEET . ' baris per sheet).',
                ];
                break;
            }

            $summary[$sheetName]['total']++;
            $assoc = [];
            foreach ($expectedHeaders as $header) {
                $idx = $colMap[$this->norm($header)];
                $assoc[$header] = $rowArray[$idx] ?? null;
            }

            $rowErrors = [];
            $attributes = $sheetName === 'Final Assy'
                ? $this->validateFinalAssyRow($assoc, $excelRowNum, $rowErrors)
                : $this->validatePreAssyRow($assoc, $excelRowNum, $rowErrors);

            if (!empty($rowErrors)) {
                $summary[$sheetName]['errors'] += count($rowErrors);
                array_push($errors, ...$rowErrors);
            } else {
                $summary[$sheetName]['valid']++;
                $rows[] = [
                    'sheet'      => $sheetName,
                    'row'        => $excelRowNum,
                    'attributes' => $attributes,
                ];
            }
        }
    }

    protected function validateFinalAssyRow(array $assoc, int $rowNum, array &$errors): ?array
    {
        $sheet = 'Final Assy';
        if ($this->checkFormulaInjection($assoc, $sheet, $rowNum, $errors)) {
            return null;
        }

        $waktu = $this->parseDateTime($assoc['Tanggal'], $assoc['Jam'], $sheet, $rowNum, $errors);
        $shift = $this->validateShift($assoc['Shift'], $sheet, $rowNum, $errors);
        $userName = $this->validateRequiredText($assoc['Nama Operator'], 'Nama Operator', $sheet, $rowNum, $errors);

        $jenisMobilRaw = $this->validateRequiredText($assoc['Jenis Mobil'], 'Jenis Mobil', $sheet, $rowNum, $errors);
        $conveyorRaw = $this->validateRequiredText($assoc['Conveyor'], 'Conveyor', $sheet, $rowNum, $errors);

        $carType = $jenisMobilRaw !== null ? $this->carTypes->get($this->norm($jenisMobilRaw)) : null;
        if ($jenisMobilRaw !== null && !$carType) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Jenis Mobil', 'reason' => "Jenis Mobil '{$jenisMobilRaw}' tidak ditemukan di master."];
        }

        $matchedCarline = null;
        if ($carType && $conveyorRaw !== null) {
            $matchedCarline = $this->carlinesFinal->first(function ($c) use ($carType, $conveyorRaw) {
                return (int) $c->car_type_id === (int) $carType->id
                    && $this->norm($c->name) === $this->norm($conveyorRaw);
            });
            if (!$matchedCarline) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Conveyor', 'reason' => "Conveyor '{$conveyorRaw}' bukan carline Final Assy milik '{$carType->name}'."];
            }
        }

        $jenisMobil = $carType?->name ?? $jenisMobilRaw;
        $conveyor = $matchedCarline?->name ?? $conveyorRaw;

        // Quantity Inspect Type (wajib hanya jika MAZDA + AB6/AB9)
        $isMazdaAb = $jenisMobil === 'MAZDA' && $conveyor !== null && (str_contains(strtoupper($conveyor), 'AB6') || str_contains(strtoupper($conveyor), 'AB9'));
        $inspectTypeRaw = $this->trimOrNull($assoc['Quantity Inspect Type']);
        $finalInspectTypeId = null;
        if ($isMazdaAb) {
            if ($inspectTypeRaw === null) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Quantity Inspect Type', 'reason' => 'Quantity Inspect Type wajib diisi untuk MAZDA AB6/AB9.'];
            } else {
                $fit = $this->finalInspectTypes->get($this->norm($inspectTypeRaw));
                if (!$fit) {
                    $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Quantity Inspect Type', 'reason' => "Quantity Inspect Type '{$inspectTypeRaw}' tidak ditemukan di master."];
                } else {
                    $finalInspectTypeId = $fit->id;
                }
            }
        } elseif ($inspectTypeRaw !== null) {
            $this->rowWarnings[] = [
                'sheet'  => $sheet,
                'row'    => $rowNum,
                'column' => 'Quantity Inspect Type',
                'reason' => 'Quantity Inspect Type diabaikan karena hanya berlaku untuk Mazda AB6/AB9.',
            ];
        }

        // Jenis Defect & Sub Defect
        $jenisDefectRaw = $this->validateRequiredText($assoc['Jenis Defect'], 'Jenis Defect', $sheet, $rowNum, $errors);
        $isZeroDefect = $jenisDefectRaw !== null && strcasecmp($jenisDefectRaw, 'Zero Defect') === 0;
        $defectType = null;
        if ($jenisDefectRaw !== null && !$isZeroDefect) {
            $defectType = $this->defectTypesFinal->get($this->norm($jenisDefectRaw));
            if (!$defectType) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Jenis Defect', 'reason' => "Jenis Defect '{$jenisDefectRaw}' tidak ditemukan di master Final Assy."];
            }
        } elseif ($isZeroDefect) {
            $defectType = $this->defectTypesFinal->get($this->norm('Zero Defect'));
        }

        $subDefectName = '-';
        $subDefectTypeId = null;
        if (!$isZeroDefect) {
            $subRaw = $this->validateRequiredText($assoc['Jenis Sub-Defect'], 'Jenis Sub-Defect', $sheet, $rowNum, $errors);
            if ($subRaw !== null && $defectType) {
                $subs = $this->subDefectTypes->get($defectType->id, collect());
                $matchedSub = $subs->first(fn($s) => $this->norm($s->name) === $this->norm($subRaw));
                if (!$matchedSub) {
                    $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Jenis Sub-Defect', 'reason' => "Sub-Defect '{$subRaw}' tidak ditemukan pada Jenis Defect '{$defectType->name}'."];
                } else {
                    $subDefectName = $matchedSub->name;
                    $subDefectTypeId = $matchedSub->id;
                }
            }
        }

        // Jumlah & Inspect Quantity
        $quantity = $isZeroDefect ? 0 : $this->validateNonNegativeInt($assoc['Jumlah'], 'Jumlah', true, $sheet, $rowNum, $errors);
        $inspectQty = $this->validateNonNegativeInt($assoc['Inspect Quantity'], 'Inspect Quantity', false, $sheet, $rowNum, $errors);

        // END (#)
        $endNumber = null;
        if (!$isZeroDefect) {
            $endNumber = $this->validateRequiredText($assoc['END (#)'], 'END (#)', $sheet, $rowNum, $errors);
        }

        // Area Ditemukan (Final Assy Zero Defect dipaksa null seperti ReportController)
        $areaRaw = $this->trimOrNull($assoc['Area Ditemukan']);
        $areaDitemukan = null;
        if (!$isZeroDefect && $areaRaw === null) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Area Ditemukan', 'reason' => 'Area Ditemukan wajib diisi.'];
        } elseif (!$isZeroDefect && $areaRaw !== null) {
            $areaModel = $this->areasFinal->get($this->norm($areaRaw));
            if (!$areaModel) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Area Ditemukan', 'reason' => "Area Ditemukan '{$areaRaw}' tidak aktif atau tidak ada di kategori Final Assy."];
            } else {
                $areaDitemukan = $areaModel->name;
            }
        }

        // Specification & Actual
        $specification = !$isZeroDefect ? $this->trimOrNull($assoc['Specification']) : null;
        $actual = ($specification !== null) ? $this->trimOrNull($assoc['Actual']) : null;

        if ($isZeroDefect) {
            $ignoredCols = [];
            $rawSub = $this->trimOrNull($assoc['Jenis Sub-Defect']);
            if ($rawSub !== null && $rawSub !== '-') {
                $ignoredCols[] = 'Jenis Sub-Defect';
            }
            $rawQty = $this->trimOrNull($assoc['Jumlah']);
            if ($rawQty !== null && $rawQty !== '0') {
                $ignoredCols[] = 'Jumlah';
            }
            foreach (['END (#)', 'Specification', 'Actual', 'Area Ditemukan'] as $zCol) {
                if ($this->trimOrNull($assoc[$zCol]) !== null) {
                    $ignoredCols[] = $zCol;
                }
            }
            foreach ($ignoredCols as $ic) {
                $this->rowWarnings[] = [
                    'sheet'  => $sheet,
                    'row'    => $rowNum,
                    'column' => $ic,
                    'reason' => "{$ic} diabaikan karena Jenis Defect adalah Zero Defect.",
                ];
            }
        }

        if (!empty($errors)) {
            return null;
        }

        return [
            'waktu'                   => $waktu,
            'user_name'               => $userName,
            'shift'                   => $shift,
            'jenis_assy'              => 'Final Assy',
            'jenis_mobil'             => $jenisMobil,
            'conveyor'                => $conveyor,
            'jenis_defect'            => $isZeroDefect ? 'Zero Defect' : $defectType->name,
            'jenis_sub_defect'        => $subDefectName,
            'quantity'                => $quantity,
            'inspect_quantity'        => $inspectQty,
            'end_number'              => $endNumber,
            'specification'           => $specification,
            'actual'                  => $actual,
            'area_ditemukan'          => $areaDitemukan,
            'job_station'             => $this->trimOrNull($assoc['Job Station']),
            'keterangan'              => $this->trimOrNull($assoc['Keterangan']),
            'no_terminal'             => null,
            'no_mesin'                => null,
            'nameplate_lama'          => $this->trimOrNull($assoc['Nameplate Lama']),
            'no_defective_tag'        => $this->trimOrNull($assoc['No Defective Tag']),
            'no_sequence'             => null,
            'carline_id'              => null,
            'inspect_process_type_id' => null,
            'final_inspect_type_id'   => $finalInspectTypeId,
            'defect_type_id'          => $defectType?->id,
            'sub_defect_type_id'      => $subDefectTypeId,
            'ditemukan_oleh'          => null,
            'rework_group_id'         => null,
        ];
    }

    protected function validatePreAssyRow(array $assoc, int $rowNum, array &$errors): ?array
    {
        $sheet = 'Pre Assy';
        if ($this->checkFormulaInjection($assoc, $sheet, $rowNum, $errors)) {
            return null;
        }

        $waktu = $this->parseDateTime($assoc['Tanggal'], $assoc['Jam'], $sheet, $rowNum, $errors);
        $shift = $this->validateShift($assoc['Shift'], $sheet, $rowNum, $errors);
        $userName = $this->validateRequiredText($assoc['Nama Operator'], 'Nama Operator', $sheet, $rowNum, $errors);

        $carlineRaw = $this->validateRequiredText($assoc['Carline'], 'Carline', $sheet, $rowNum, $errors);
        $carline = $carlineRaw !== null ? $this->carlinesPre->get($this->norm($carlineRaw)) : null;
        if ($carlineRaw !== null && !$carline) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Carline', 'reason' => "Carline '{$carlineRaw}' tidak ditemukan di master Pre Assy."];
        }

        // Area (Pre Assy wajib); inspect_process_type_id selalu null seperti ReportController
        $areaRaw = $this->validateRequiredText($assoc['Area'], 'Area', $sheet, $rowNum, $errors);
        $areaDitemukan = null;
        $inspectProcessTypeId = null;
        if ($areaRaw !== null) {
            $areaModel = $this->areasPre->get($this->norm($areaRaw));
            if (!$areaModel) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Area', 'reason' => "Area '{$areaRaw}' tidak aktif atau tidak ada di kategori Pre Assy."];
            } else {
                $areaDitemukan = $areaModel->name;
            }
        }

        // Jenis Defect & Sub Defect
        $jenisDefectRaw = $this->validateRequiredText($assoc['Jenis Defect'], 'Jenis Defect', $sheet, $rowNum, $errors);
        $isZeroDefect = $jenisDefectRaw !== null && strcasecmp($jenisDefectRaw, 'Zero Defect') === 0;
        $defectType = null;
        if ($jenisDefectRaw !== null && !$isZeroDefect) {
            $defectType = $this->defectTypesPre->get($this->norm($jenisDefectRaw));
            if (!$defectType) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Jenis Defect', 'reason' => "Jenis Defect '{$jenisDefectRaw}' tidak ditemukan di master Pre Assy."];
            }
        } elseif ($isZeroDefect) {
            $defectType = $this->defectTypesPre->get($this->norm('Zero Defect'));
        }

        $subDefectName = '-';
        $subDefectTypeId = null;
        if (!$isZeroDefect) {
            $subRaw = $this->validateRequiredText($assoc['Jenis Sub-Defect'], 'Jenis Sub-Defect', $sheet, $rowNum, $errors);
            if ($subRaw !== null && $defectType) {
                $subs = $this->subDefectTypes->get($defectType->id, collect());
                $matchedSub = $subs->first(fn($s) => $this->norm($s->name) === $this->norm($subRaw));
                if (!$matchedSub) {
                    $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Jenis Sub-Defect', 'reason' => "Sub-Defect '{$subRaw}' tidak ditemukan pada Jenis Defect '{$defectType->name}'."];
                } else {
                    $subDefectName = $matchedSub->name;
                    $subDefectTypeId = $matchedSub->id;
                }
            }
        }

        $quantity = $isZeroDefect ? 0 : $this->validateNonNegativeInt($assoc['Jumlah'], 'Jumlah', true, $sheet, $rowNum, $errors);
        $inspectQty = $this->validateNonNegativeInt($assoc['Inspect Quantity'], 'Inspect Quantity', false, $sheet, $rowNum, $errors);

        // Ditemukan Oleh (wajib jika non-Zero Defect)
        $ditemukanOleh = null;
        if (!$isZeroDefect) {
            $doRaw = $this->validateRequiredText($assoc['Ditemukan Oleh'], 'Ditemukan Oleh', $sheet, $rowNum, $errors);
            if ($doRaw !== null) {
                if (strcasecmp($doRaw, 'Inspektor') === 0) {
                    $ditemukanOleh = 'Inspektor';
                } elseif (strcasecmp($doRaw, 'Operator') === 0) {
                    $ditemukanOleh = 'Operator';
                } else {
                    $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Ditemukan Oleh', 'reason' => "Ditemukan Oleh harus 'Inspektor' atau 'Operator'."];
                }
            }
        }

        // No Mesin (wajib jika carline punya mesin aktif & non-Zero Defect)
        $noMesin = null;
        if (!$isZeroDefect && $carline) {
            $carlineMachines = $this->machinesByCarline->get($carline->id, collect());
            $hasActiveMachines = $carlineMachines->isNotEmpty();
            $mesinRaw = $this->trimOrNull($assoc['No Mesin']);

            if ($hasActiveMachines && $mesinRaw === null) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'No Mesin', 'reason' => "No Mesin wajib diisi untuk carline '{$carline->name}'."];
            } elseif ($mesinRaw !== null) {
                $matchedMesin = $carlineMachines->first(fn($m) => $this->norm($m->name) === $this->norm($mesinRaw));
                if (!$matchedMesin) {
                    $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'No Mesin', 'reason' => "No Mesin '{$mesinRaw}' tidak aktif atau bukan milik carline '{$carline->name}'."];
                } else {
                    $noMesin = $matchedMesin->name;
                }
            }
        }

        if ($isZeroDefect) {
            $ignoredCols = [];
            $rawSub = $this->trimOrNull($assoc['Jenis Sub-Defect']);
            if ($rawSub !== null && $rawSub !== '-') {
                $ignoredCols[] = 'Jenis Sub-Defect';
            }
            $rawQty = $this->trimOrNull($assoc['Jumlah']);
            if ($rawQty !== null && $rawQty !== '0') {
                $ignoredCols[] = 'Jumlah';
            }
            foreach (['No Sequence', 'No Defective Tag', 'Ditemukan Oleh', 'No Mesin'] as $zCol) {
                if ($this->trimOrNull($assoc[$zCol]) !== null) {
                    $ignoredCols[] = $zCol;
                }
            }
            foreach ($ignoredCols as $ic) {
                $this->rowWarnings[] = [
                    'sheet'  => $sheet,
                    'row'    => $rowNum,
                    'column' => $ic,
                    'reason' => "{$ic} diabaikan karena Jenis Defect adalah Zero Defect.",
                ];
            }
        }

        if ($isZeroDefect) {
            $ignoredCols = [];
            $rawSub = $this->trimOrNull($assoc['Jenis Sub-Defect']);
            if ($rawSub !== null && $rawSub !== '-') {
                $ignoredCols[] = 'Jenis Sub-Defect';
            }
            $rawQty = $this->trimOrNull($assoc['Jumlah']);
            if ($rawQty !== null && $rawQty !== '0') {
                $ignoredCols[] = 'Jumlah';
            }
            foreach (['No Sequence', 'No Defective Tag', 'Ditemukan Oleh', 'No Mesin'] as $zCol) {
                if ($this->trimOrNull($assoc[$zCol]) !== null) {
                    $ignoredCols[] = $zCol;
                }
            }
            foreach ($ignoredCols as $ic) {
                $this->rowWarnings[] = [
                    'sheet'  => $sheet,
                    'row'    => $rowNum,
                    'column' => $ic,
                    'reason' => "{$ic} diabaikan karena Jenis Defect adalah Zero Defect.",
                ];
            }
        }

        if (!empty($errors)) {
            return null;
        }

        return [
            'waktu'                   => $waktu,
            'user_name'               => $userName,
            'shift'                   => $shift,
            'jenis_assy'              => 'Pre Assy',
            'jenis_mobil'             => null,
            'conveyor'                => null,
            'jenis_defect'            => $isZeroDefect ? 'Zero Defect' : $defectType->name,
            'jenis_sub_defect'        => $subDefectName,
            'quantity'                => $quantity,
            'inspect_quantity'        => $inspectQty,
            'end_number'              => null,
            'specification'           => null,
            'actual'                  => null,
            'area_ditemukan'          => $areaDitemukan,
            'job_station'             => null,
            'keterangan'              => $this->trimOrNull($assoc['Keterangan']),
            'no_terminal'             => $this->trimOrNull($assoc['No Terminal']),
            'no_mesin'                => $noMesin,
            'nameplate_lama'          => null,
            'no_defective_tag'        => $isZeroDefect ? null : $this->trimOrNull($assoc['No Defective Tag']),
            'no_sequence'             => $isZeroDefect ? null : $this->trimOrNull($assoc['No Sequence']),
            'carline_id'              => $carline->id,
            'inspect_process_type_id' => $inspectProcessTypeId,
            'final_inspect_type_id'   => null,
            'defect_type_id'          => $defectType?->id,
            'sub_defect_type_id'      => $subDefectTypeId,
            'ditemukan_oleh'          => $ditemukanOleh,
            'rework_group_id'         => null,
        ];
    }

    protected function checkFormulaInjection(array $assoc, string $sheet, int $rowNum, array &$errors): bool
    {
        $found = false;
        foreach ($assoc as $col => $val) {
            if (!is_string($val)) {
                continue;
            }
            $trimmed = trim($val);
            if ($trimmed === '' || $trimmed === '-') {
                continue;
            }
            $first = $trimmed[0];
            if (in_array($first, ['=', '+', '@'], true) || ($first === '-' && strlen($trimmed) > 1)) {
                $errors[] = [
                    'sheet'  => $sheet,
                    'row'    => $rowNum,
                    'column' => $col,
                    'reason' => "Sel mengandung karakter formula tidak diizinkan ('{$first}').",
                ];
                $found = true;
            }
        }
        return $found;
    }

    protected function parseDateTime($rawDate, $rawTime, string $sheet, int $rowNum, array &$errors): ?Carbon
    {
        $dateStr = null;
        if (is_numeric($rawDate)) {
            try {
                $dateStr = ExcelDate::excelToDateTimeObject((float) $rawDate)->format('Y-m-d');
            } catch (\Throwable $e) {
                $dateStr = null;
            }
        } elseif ($rawDate !== null && trim((string) $rawDate) !== '') {
            $t = trim((string) $rawDate);
            foreach (['Y-m-d', 'd/m/Y', 'j/n/Y', 'd-m-Y'] as $fmt) {
                try {
                    $dt = Carbon::createFromFormat($fmt, $t);
                    if ($dt && $dt->format($fmt) === $t) {
                        $dateStr = $dt->format('Y-m-d');
                        break;
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        if ($dateStr === null) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Tanggal', 'reason' => 'Format Tanggal tidak valid (gunakan yyyy-mm-dd, dd/mm/yyyy, d/m/yyyy, atau dd-mm-yyyy).'];
        }

        $timeStr = null;
        if (is_numeric($rawTime) && !str_contains((string) $rawTime, '.')) {
            // integer murni bukan jam valid
            $timeStr = null;
        } elseif (is_string($rawTime) && preg_match('/^\s*([01]?\d|2[0-3])[:.]([0-5]\d)(:[0-5]\d)?\s*$/', $rawTime, $m)) {
            $timeStr = sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        } elseif (is_numeric($rawTime)) {
            try {
                $timeStr = ExcelDate::excelToDateTimeObject((float) $rawTime)->format('H:i');
            } catch (\Throwable $e) {
                $timeStr = null;
            }
        } elseif ($rawTime !== null && trim((string) $rawTime) !== '') {
            $t = trim((string) $rawTime);
            if (preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)(:[0-5]\d)?$/', $t, $m)) {
                $timeStr = sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
            }
        }

        if ($timeStr === null) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Jam', 'reason' => 'Format Jam tidak valid (gunakan 24 jam HH:mm, H:mm, HH.mm, atau HH:mm:ss).'];
        }

        if ($dateStr === null || $timeStr === null) {
            return null;
        }

        $waktu = Carbon::parse($dateStr . ' ' . $timeStr);
        if ($waktu->isFuture()) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Tanggal / Jam', 'reason' => 'Tanggal dan Jam tidak boleh di masa depan.'];
            return null;
        }

        return $waktu;
    }

    protected function validateShift($raw, string $sheet, int $rowNum, array &$errors): ?string
    {
        $val = strtoupper((string) $this->trimOrNull($raw));
        if ($val === '' || !in_array($val, self::VALID_SHIFTS, true)) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => 'Shift', 'reason' => 'Shift wajib salah satu dari: 1A, 1B, 2A, 2B.'];
            return null;
        }
        return $val;
    }

    protected function validateRequiredText($raw, string $col, string $sheet, int $rowNum, array &$errors): ?string
    {
        $val = $this->trimOrNull($raw);
        if ($val === null) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => $col, 'reason' => "{$col} wajib diisi."];
            return null;
        }
        return $val;
    }

    protected function validateNonNegativeInt($raw, string $col, bool $required, string $sheet, int $rowNum, array &$errors): ?int
    {
        if ($raw === null || trim((string) $raw) === '') {
            if ($required) {
                $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => $col, 'reason' => "{$col} wajib diisi."];
            }
            return null;
        }

        if (!is_numeric($raw) || (int) $raw != (float) $raw || (int) $raw < 0) {
            $errors[] = ['sheet' => $sheet, 'row' => $rowNum, 'column' => $col, 'reason' => "{$col} harus berupa bilangan bulat >= 0."];
            return null;
        }

        return (int) $raw;
    }

    protected function detectDuplicates(array $rows, array &$warnings, array &$summary): void
    {
        if (empty($rows)) {
            return;
        }

        $dates = collect($rows)->map(fn($r) => $r['attributes']['waktu']->format('Y-m-d'))->unique()->values();
        $existingDbKeys = [];

        if ($dates->isNotEmpty()) {
            $minDate = $dates->min() . ' 00:00:00';
            $maxDate = $dates->max() . ' 23:59:59';

            Defect::operatorInput()
                ->whereBetween('waktu', [$minDate, $maxDate])
                ->get()
                ->each(function ($d) use (&$existingDbKeys) {
                    $existingDbKeys[$this->makeDuplicateKey($d->toArray(), $d->waktu)] = true;
                });
        }

        $seenInFile = [];
        foreach ($rows as $entry) {
            $attr = $entry['attributes'];
            $key = $this->makeDuplicateKey($attr, $attr['waktu']);

            if (isset($seenInFile[$key])) {
                $warnings[] = [
                    'sheet'  => $entry['sheet'],
                    'row'    => $entry['row'],
                    'column' => '-',
                    'reason' => 'Terindikasi duplikat dengan baris lain dalam file ini.',
                ];
                $summary[$entry['sheet']]['warnings']++;
            } elseif (isset($existingDbKeys[$key])) {
                $warnings[] = [
                    'sheet'  => $entry['sheet'],
                    'row'    => $entry['row'],
                    'column' => '-',
                    'reason' => 'Terindikasi duplikat dengan data yang sudah ada di database.',
                ];
                $summary[$entry['sheet']]['warnings']++;
            }

            $seenInFile[$key] = true;
        }
    }

    protected function makeDuplicateKey(array $attr, Carbon $waktu): string
    {
        return implode('|', [
            $waktu->format('Y-m-d H:i'),
            $attr['jenis_assy'] ?? '',
            $attr['jenis_mobil'] ?? ($attr['carline_id'] ?? ''),
            $attr['conveyor'] ?? '',
            $attr['jenis_defect'] ?? '',
            $attr['jenis_sub_defect'] ?? '',
            $attr['quantity'] ?? 0,
            $attr['area_ditemukan'] ?? '',
        ]);
    }

    protected function isRowEmpty(array $rowArray, array $colMap, array $expectedHeaders): bool
    {
        foreach ($expectedHeaders as $header) {
            $idx = $colMap[$this->norm($header)] ?? null;
            if ($idx !== null && isset($rowArray[$idx]) && trim((string) $rowArray[$idx]) !== '') {
                return false;
            }
        }
        return true;
    }

    protected function trimOrNull($raw): ?string
    {
        if ($raw === null) {
            return null;
        }
        $trimmed = trim((string) $raw);
        return $trimmed === '' ? null : $trimmed;
    }

    protected function norm(string $value): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($value)));
    }
}
