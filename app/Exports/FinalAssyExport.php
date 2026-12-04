<?php

namespace App\Exports;

use App\Exports\Concerns\HasDefectPhotoDrawings;
use App\Exports\Concerns\HasHeaderAutoFilter;
use App\Models\Defect;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;

class FinalAssyExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithColumnFormatting, WithCustomValueBinder, WithDrawings, WithStrictNullComparison, WithEvents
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

    public function columnFormats(): array
    {
        return [
            'R' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() === 'R') {
            $cell->setValueExplicit((string) ($value ?? '-'), DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function query()
    {
        $selectedCategory = strtolower((string) $this->request->input('category', 'all'));

        $query = Defect::with(['finalInspectType', 'areaDitemukanRef', 'photos:id,defect_id,thumb_path,sort_order']);

        if ($selectedCategory === 'internal') {
            $query->finalAssyInternalDefect();
        } elseif ($selectedCategory === 'assembly') {
            $query->finalAssyAssemblyDefect();
        } elseif ($selectedCategory === 'unclassified') {
            $query->whereRaw('1 = 0');
        } else {
            $query->finalAssyReport();
        }

        $dateRange = $this->request->input('date_range');
        $selectedDefect = $this->request->input('defect');
        $selectedLine = $this->request->input('line');
        $selectedConveyor = $this->request->input('conveyor');
        $selectedPattern = $this->request->input('pattern');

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

        if ($selectedConveyor && $selectedConveyor !== 'all') {
            $query->where('conveyor', $selectedConveyor);
        }

        if ($selectedPattern && $selectedPattern !== 'all') {
            $query->where('pattern', $selectedPattern);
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
            'Data Mobil',
            'Conveyor',
            'Quantity Inspect Type',
            'Jenis Defect',
            'Jenis Sub Defect',
            'END (#)',
            'Specification',
            'Actual',
            'Area Ditemukan',
            'Tipe Area',
            'Job Station',
            'Inspect Quantity',
            'Defect Quantity',
            'No Nameplate',
            ...$this->photoHeadings(),
        ];
    }

    public function map($row): array
    {
        $tipeArea = $row->areaDitemukanRef?->tipe ?? \App\Models\AreaDitemukan::resolveTipeByName($row->area_ditemukan);
        $tipeAreaLabel = ($tipeArea === \App\Models\AreaDitemukan::TIPE_ASSEMBLY_DEFECT) ? 'Assembly Defect' : 'Internal Defect';

        $isZeroDefect = ($row->jenis_defect === 'Zero Defect' || (int)$row->quantity === 0);

        if ($isZeroDefect) {
            $tipeAreaCol = '-';
        } elseif (empty($row->area_ditemukan)) {
            $tipeAreaCol = 'Internal Defect'; // area NULL = Internal Defect
        } else {
            $tipeAreaCol = $tipeAreaLabel;
        }

        $rawNameplate = trim((string) ($row->nameplate_lama ?? ''));
        $noNameplate = ($isZeroDefect || $rawNameplate === '' || $rawNameplate === '-')
            ? '-'
            : $rawNameplate;

        return [
            $row->id,
            Carbon::parse($row->waktu)->format('Y-m-d H:i:s'),
            $row->user_name,
            $row->shift ?? '-',
            $row->jenis_mobil ?? '-',
            $row->conveyor,
            $row->finalInspectType?->name ?? '-',
            $row->jenis_defect,
            $row->jenis_sub_defect,
            $row->end_number,
            $row->specification,
            $row->actual,
            $isZeroDefect ? '-' : ($row->area_ditemukan ?? '-'),
            $tipeAreaCol,
            $row->job_station,
            $row->inspect_quantity ?? 0,
            $row->quantity,
            $noNameplate,
            ...$this->recordRowPhotosAndMap($row),
        ];
    }
}
