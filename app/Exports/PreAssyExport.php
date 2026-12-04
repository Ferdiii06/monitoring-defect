<?php

namespace App\Exports;

use App\Exports\Concerns\HasDefectPhotoDrawings;
use App\Exports\Concerns\HasHeaderAutoFilter;
use App\Models\Defect;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;

class PreAssyExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithDrawings, WithStrictNullComparison, WithEvents
{
    use Exportable, HasHeaderAutoFilter, HasDefectPhotoDrawings;

    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function query()
    {
        $selectedCategory = strtolower((string) $this->request->input('category', 'all'));

        $query = Defect::with(['carline', 'inspectProcessType', 'photos:id,defect_id,thumb_path,sort_order'])->where('jenis_assy', 'Pre Assy');

        if ($selectedCategory === 'internal' || $selectedCategory === 'inspektor') {
            $query->preAssyInspektor();
        } elseif ($selectedCategory === 'assembly' || $selectedCategory === 'process' || $selectedCategory === 'operator') {
            $query->preAssyOperator();
        } elseif ($selectedCategory === 'unknown') {
            $query->preAssyUnknown();
        } else {
            $query->operatorInput();
        }

        $dateRange = $this->request->input('date_range');
        $selectedDefect = $this->request->input('defect');
        $selectedLine = $this->request->input('line');
        $selectedCarline = $this->request->input('carline') ?? $this->request->input('conveyor');

        if ($dateRange) {
            $dates = explode(' to ', $dateRange);
            if (count($dates) === 2) {
                $query->whereBetween('waktu', [
                    Carbon::parse($dates[0])->startOfDay(),
                    Carbon::parse($dates[1])->endOfDay()
                ]);
            } else if (count($dates) === 1) {
                $query->whereBetween('waktu', [
                    Carbon::parse($dates[0])->startOfDay(),
                    Carbon::parse($dates[0])->endOfDay()
                ]);
            }
        }

        if ($selectedDefect && $selectedDefect !== 'all') {
            $query->where('jenis_defect', $selectedDefect);
        }

        if ($selectedLine && $selectedLine !== 'all') {
            $query->where('jenis_mobil', $selectedLine);
        }

        if ($selectedCarline && $selectedCarline !== 'all') {
            $query->where(function ($q) use ($selectedCarline) {
                if (is_numeric($selectedCarline)) {
                    $q->where('carline_id', $selectedCarline);
                } else {
                    $q->whereHas('carline', function ($sub) use ($selectedCarline) {
                        $sub->where('name', $selectedCarline);
                    })->orWhere('conveyor', $selectedCarline);
                }
            });
        }

        return $query->orderBy('waktu', 'desc');
    }

    public function headings(): array
    {
        return [
            'ID',
            'Waktu',
            'User',
            'Shift',
            'Kategori Sumber',
            'Carline',
            'Area Ditemukan Pre Assy',
            'Jenis Defect',
            'Jenis Sub Defect',
            'No Terminal',
            'No Mesin',
            'No Sequence',
            'Inspect Quantity',
            'Defect Quantity',
            ...$this->photoHeadings(),
        ];
    }

    public function map($row): array
    {
        $isZeroDefect = ($row->jenis_defect === 'Zero Defect' || (int)$row->quantity === 0);

        $kategoriSumber = match ($row->ditemukan_oleh) {
            'Inspektor' => 'Inspektor',
            'Operator'  => 'Operator',
            default     => $isZeroDefect ? 'Zero Defect' : '-',
        };

        return [
            $row->id,
            Carbon::parse($row->waktu)->format('Y-m-d H:i:s'),
            $row->user_name,
            $row->shift ?? '-',
            $kategoriSumber,
            $row->carline?->name ?? $row->conveyor ?? '-',
            $row->area_ditemukan ?: ($row->inspectProcessType?->name ?? '-'),
            $row->jenis_defect,
            $row->jenis_sub_defect,
            $row->no_terminal,
            $row->no_mesin ?? '-',
            $row->no_sequence ?? '-',
            $row->inspect_quantity ?? 0,
            $row->quantity,
            ...$this->recordRowPhotosAndMap($row),
        ];
    }
}
