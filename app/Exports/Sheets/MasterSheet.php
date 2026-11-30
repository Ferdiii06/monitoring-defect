<?php

namespace App\Exports\Sheets;

use App\Models\AreaDitemukan;
use App\Models\Carline;
use App\Models\CarType;
use App\Models\DefectType;
use App\Models\FinalAssyInspectType;
use App\Models\PreAssyMachine;
use App\Models\SubDefectType;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MasterSheet implements FromArray, WithTitle, WithEvents
{
    protected array $columns = [];
    protected array $ranges = [];
    protected array $wildcardNames = [];

    public function __construct()
    {
        $this->buildMasterColumns();
    }

    public function title(): string
    {
        return 'Master';
    }

    protected function buildMasterColumns(): void
    {
        $shifts = ['1A', '1B', '2A', '2B'];
        $jenisMobil = Schema::hasTable('car_types')
            ? CarType::orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        $conveyors = Schema::hasTable('carlines')
            ? Carline::finalAssy()->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        $finalInspectTypes = Schema::hasTable('final_assy_inspect_types')
            ? FinalAssyInspectType::orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        $defectFinal = Schema::hasTable('defect_types')
            ? DefectType::where('type', 'Final Assy')->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        if (!in_array('Zero Defect', $defectFinal, true)) {
            $defectFinal[] = 'Zero Defect';
        }
        $subDefectFinal = Schema::hasTable('sub_defect_types')
            ? SubDefectType::whereHas('defectType', fn($q) => $q->where('type', 'Final Assy'))->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        $areaFinal = Schema::hasTable('area_ditemukans')
            ? AreaDitemukan::finalAssy()->active()->orderBy('name')->pluck('name')->unique()->values()->all()
            : ['CK', 'V1', 'V2', 'FC', 'WP', 'RI'];

        $carlinePre = Schema::hasTable('carlines')
            ? Carline::preAssy()->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        $areaPre = Schema::hasTable('area_ditemukans')
            ? AreaDitemukan::preAssy()->active()->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        $defectPre = Schema::hasTable('defect_types')
            ? DefectType::where('type', 'Pre Assy')->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        if (!in_array('Zero Defect', $defectPre, true)) {
            $defectPre[] = 'Zero Defect';
        }
        $subDefectPre = Schema::hasTable('sub_defect_types')
            ? SubDefectType::whereHas('defectType', fn($q) => $q->where('type', 'Pre Assy'))->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];
        $ditemukanOleh = ['Inspektor', 'Operator'];
        $noMesin = Schema::hasTable('pre_assy_machines')
            ? PreAssyMachine::where('is_active', true)->orderBy('name')->pluck('name')->unique()->values()->all()
            : [];

        $this->columns = [
            'shift'               => ['header' => 'Shift', 'values' => $shifts],
            'jenis_mobil'         => ['header' => 'Jenis Mobil', 'values' => $jenisMobil],
            'conveyor'            => ['header' => 'Conveyor', 'values' => $conveyors],
            'final_inspect_type'  => ['header' => 'Quantity Inspect Type', 'values' => $finalInspectTypes],
            'defect_final'        => ['header' => 'Jenis Defect Final', 'values' => $defectFinal],
            'sub_defect_final'    => ['header' => 'Sub Defect Final', 'values' => $subDefectFinal],
            'area_final'          => ['header' => 'Area Final', 'values' => $areaFinal],
            'carline_pre'         => ['header' => 'Carline Pre', 'values' => $carlinePre],
            'area_pre'            => ['header' => 'Area Pre', 'values' => $areaPre],
            'defect_pre'          => ['header' => 'Jenis Defect Pre', 'values' => $defectPre],
            'sub_defect_pre'      => ['header' => 'Sub Defect Pre', 'values' => $subDefectPre],
            'ditemukan_oleh'      => ['header' => 'Ditemukan Oleh', 'values' => $ditemukanOleh],
            'no_mesin'            => ['header' => 'No Mesin', 'values' => $noMesin],
        ];

        $colIdx = 1;
        foreach ($this->columns as $key => $col) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $count = count($col['values']);
            $endRow = max(2, $count + 1);
            $this->ranges[$key] = "Master!\${$colLetter}\$2:\${$colLetter}\${$endRow}";
            $colIdx++;
        }

        // Blok pemetaan bertingkat (kolom N..AG)
        $this->addMappingBlock('map_fa_conveyor', 'Jenis Mobil', 'Conveyor', $this->buildFinalAssyConveyorMap(), $colIdx);
        $this->addMappingBlock('map_fa_subdefect', 'Jenis Defect FA', 'Sub Defect FA', $this->buildSubDefectMap('Final Assy'), $colIdx);
        $this->addMappingBlock('map_pre_subdefect', 'Jenis Defect Pre', 'Sub Defect Pre', $this->buildSubDefectMap('Pre Assy'), $colIdx);
        $this->addMappingBlock('map_pre_machine', 'Carline Pre', 'No Mesin', $this->buildPreAssyMachineMap(), $colIdx);
    }

    protected function addMappingBlock(string $key, string $parentHeader, string $childHeader, array $grouped, int &$colIdx): void
    {
        $pairKeys = [];
        $pairVals = [];
        $sumKeys = [];
        $sumStarts = [];
        $sumCounts = [];

        $currentRow = 2;
        foreach ($grouped as $parentName => $children) {
            if (empty($children)) {
                continue;
            }
            $parentStr = (string) $parentName;
            if (preg_match('/[~*?]/', $parentStr)) {
                $this->wildcardNames[] = $parentStr;
                Log::warning('Master data name contains Excel wildcard character', ['name' => $parentStr]);
            }
            $sumKeys[] = $parentStr;
            $sumStarts[] = $currentRow;
            $sumCounts[] = count($children);

            foreach ($children as $childName) {
                $pairKeys[] = $parentStr;
                $pairVals[] = $childName;
                $currentRow++;
            }
        }

        $cKey = Coordinate::stringFromColumnIndex($colIdx++);
        $cVal = Coordinate::stringFromColumnIndex($colIdx++);
        $cSumKey = Coordinate::stringFromColumnIndex($colIdx++);
        $cSumStart = Coordinate::stringFromColumnIndex($colIdx++);
        $cSumCount = Coordinate::stringFromColumnIndex($colIdx++);

        $this->columns["{$key}_k"] = ['header' => $parentHeader, 'values' => $pairKeys];
        $this->columns["{$key}_v"] = ['header' => $childHeader, 'values' => $pairVals];
        $this->columns["{$key}_sk"] = ['header' => "{$parentHeader} (Sum)", 'values' => $sumKeys];
        $this->columns["{$key}_ss"] = ['header' => 'BarisAwal', 'values' => $sumStarts];
        $this->columns["{$key}_sc"] = ['header' => 'Jumlah', 'values' => $sumCounts];

        $this->ranges[$key] = [
            'val_col'   => $cVal,
            'sum_key'   => $cSumKey,
            'sum_start' => $cSumStart,
            'sum_count' => $cSumCount,
        ];
    }

    protected function buildFinalAssyConveyorMap(): array
    {
        if (!Schema::hasTable('car_types') || !Schema::hasTable('carlines')) {
            return [];
        }
        $carlines = Carline::finalAssy()->orderBy('name')->get()->groupBy('car_type_id');
        $map = [];
        foreach (CarType::orderBy('name')->get() as $ct) {
            $map[$ct->name] = $carlines->get($ct->id, collect())->pluck('name')->unique()->values()->all();
        }
        return $map;
    }

    protected function buildSubDefectMap(string $type): array
    {
        $map = ['Zero Defect' => ['-']];
        if (!Schema::hasTable('defect_types') || !Schema::hasTable('sub_defect_types')) {
            return $map;
        }
        $subs = SubDefectType::orderBy('name')->get()->groupBy('defect_type_id');
        foreach (DefectType::where('type', $type)->orderBy('name')->get() as $dt) {
            if (strcasecmp($dt->name, 'Zero Defect') === 0) {
                continue;
            }
            $map[$dt->name] = $subs->get($dt->id, collect())->pluck('name')->unique()->values()->all();
        }
        return $map;
    }

    protected function buildPreAssyMachineMap(): array
    {
        if (!Schema::hasTable('carlines') || !Schema::hasTable('pre_assy_machines')) {
            return [];
        }
        $machines = PreAssyMachine::where('is_active', true)->orderBy('name')->get()->groupBy('carline_id');
        $map = [];
        foreach (Carline::preAssy()->orderBy('name')->get() as $carline) {
            $map[$carline->name] = $machines->get($carline->id, collect())->pluck('name')->unique()->values()->all();
        }
        return $map;
    }

    public function getRanges(): array
    {
        return $this->ranges;
    }

    public function getWildcardNames(): array
    {
        return array_values(array_unique($this->wildcardNames));
    }

    public function array(): array
    {
        $headers = array_map(fn($c) => $c['header'], $this->columns);
        $maxRows = 0;
        foreach ($this->columns as $col) {
            $maxRows = max($maxRows, count($col['values']));
        }

        $rows = [$headers];
        $colValues = array_values(array_map(fn($c) => $c['values'], $this->columns));

        for ($r = 0; $r < $maxRows; $r++) {
            $row = [];
            foreach ($colValues as $vals) {
                $row[] = $vals[$r] ?? '';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $event->sheet->getDelegate()->setSheetState(Worksheet::SHEETSTATE_HIDDEN);
            },
        ];
    }
}
