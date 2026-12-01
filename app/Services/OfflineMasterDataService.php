<?php

namespace App\Services;

use App\Models\AreaDitemukan;
use App\Models\CarType;
use App\Models\Carline;
use App\Models\DefectType;
use App\Models\FinalAssyInspectType;
use App\Models\InspectProcessType;
use Illuminate\Support\Facades\Schema;

class OfflineMasterDataService
{
    public function snapshot(): array
    {
        $carTypes = CarType::with(['carlines' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $conveyorMap = $carTypes->mapWithKeys(function ($ct) {
            return [$ct->name => $ct->carlines->pluck('name')->values()->all()];
        })->all();

        $preAssyCarlines = Carline::preAssy()
            ->with(['machines' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->map(function ($carline) {
                return [
                    'id'       => $carline->id,
                    'name'     => $carline->name,
                    'machines' => $carline->machines->map(fn ($m) => [
                        'id'   => $m->id,
                        'name' => $m->name,
                    ])->values()->all(),
                ];
            })
            ->values()
            ->all();

        $inspectProcessTypesList = InspectProcessType::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
            ->values()
            ->all();

        $finalAssyInspectTypesList = FinalAssyInspectType::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name])
            ->values()
            ->all();

        $hasAreaTable = Schema::hasTable('area_ditemukans');
        $areaDitemukanFinal = $hasAreaTable
            ? AreaDitemukan::finalAssy()->active()->orderBy('name')->pluck('name')->values()->all()
            : ['CK', 'V1', 'V2', 'FC', 'WP', 'RI'];

        $areaDitemukanPre = $hasAreaTable
            ? AreaDitemukan::preAssy()->active()->orderBy('name')->pluck('name')->values()->all()
            : ['Cutting', 'Manual Crimping', 'Joint Crimping', 'Bonder', 'Heatshrink', 'Reychern', 'Solder', 'La Term. WP', 'A/B', 'Jam Twist', 'WP', 'MN20', 'EJ30', 'MN10', 'TP25', 'EJ35'];

        return [
            'conveyorMap'              => $conveyorMap,
            'preAssyCarlines'          => $preAssyCarlines,
            'inspectProcessTypesList'  => $inspectProcessTypesList,
            'finalAssyInspectTypesList' => $finalAssyInspectTypesList,
            'areaDitemukanFinal'       => $areaDitemukanFinal,
            'areaDitemukanPre'         => $areaDitemukanPre,
            'finalAssyDefects'         => self::finalAssyDefects(),
            'preAssyDefects'           => self::preAssyDefects(),
        ];
    }

    public function version(): string
    {
        $normalized = $this->normalizeForHash($this->snapshot());

        return hash('sha256', json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected function normalizeForHash(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn ($item) => $this->normalizeForHash($item), $value);
        }

        ksort($value);
        foreach ($value as $k => $v) {
            $value[$k] = $this->normalizeForHash($v);
        }

        return $value;
    }

    public static function finalAssyDefects(): array
    {
        return DefectType::mapForAssyType('Final Assy');
    }

    public static function preAssyDefects(): array
    {
        return DefectType::mapForAssyType('Pre Assy');
    }
}
