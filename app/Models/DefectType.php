<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class DefectType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'type'];

    public function subDefectTypes()
    {
        return $this->hasMany(SubDefectType::class);
    }

    public static function mapForAssyType(string $type): array
    {
        $defectTypes = static::with('subDefectTypes')
            ->where('type', $type)
            ->orderBy('id')
            ->get();

        return static::buildDefectMap($defectTypes);
    }

    public static function buildDefectMap(Collection $defectTypes): array
    {
        $map = [];

        foreach ($defectTypes->sortBy('id') as $dt) {
            if (strcasecmp((string) $dt->name, 'Zero Defect') === 0) {
                continue;
            }

            $subs = $dt->subDefectTypes
                ->sort(function ($a, $b) {
                    $keyA = (string) ($a->code ?: $a->name);
                    $keyB = (string) ($b->code ?: $b->name);

                    return strnatcasecmp($keyA, $keyB);
                })
                ->pluck('name')
                ->values()
                ->all();

            $map[$dt->name] = $subs;
        }

        $map['Zero Defect'] = [];

        return $map;
    }
}
