<?php

namespace App\Exports;

use App\Exports\Concerns\HasHeaderAutoFilter;
use App\Http\Controllers\Admin\ReworkHistoryController;
use App\Support\KanbanCodeParser;
use App\Support\SubDefectHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReworkHistoryExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithColumnFormatting, WithEvents
{
    use Exportable, HasHeaderAutoFilter;

    private const HEADER_FILL_COLOR = '1F2433';

    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    protected function columnLetter(string $heading): string
    {
        $index = array_search($heading, $this->tableHeadings(), true);
        if ($index === false) {
            throw new \InvalidArgumentException("Unknown export heading: {$heading}");
        }

        return Coordinate::stringFromColumnIndex($index + 1);
    }

    public function columnFormats(): array
    {
        return [
            $this->columnLetter('DATE')                 => '[$-409]dd-mmm-yyyy',
            $this->columnLetter('Waktu In')             => 'dd/mm/yyyy hh:mm:ss',
            $this->columnLetter('Waktu Out')            => 'dd/mm/yyyy hh:mm:ss',
            $this->columnLetter('Waktu Rework (Menit)') => '0',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $tableHeadings = $this->tableHeadings();
        $lastColumn = Coordinate::stringFromColumnIndex(count($tableHeadings));
        $highestRow = max(5, $sheet->getHighestRow());

        $subDefectCol = $this->columnLetter('Nama Sub Defect');
        $detailCol = $this->columnLetter('Posisi & Detail Rework');

        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->freezePane('A6');
        $sheet->getRowDimension(5)->setRowHeight(28);

        $styles = [
            1 => [
                'font' => ['bold' => true, 'size' => 13],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                ],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                ],
            ],
            "A5:{$lastColumn}5" => [
                'font' => [
                    'bold'  => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                    'wrapText'   => true,
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => self::HEADER_FILL_COLOR],
                ],
            ],
            "A5:{$lastColumn}{$highestRow}" => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ],
        ];

        if ($highestRow >= 6) {
            $styles["A6:{$lastColumn}{$highestRow}"] = [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ];
            $styles["{$subDefectCol}6:{$subDefectCol}{$highestRow}"] = [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ];
            $styles["{$detailCol}6:{$detailCol}{$highestRow}"] = [
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ];
        }

        return $styles;
    }

    public function query()
    {
        return ReworkHistoryController::baseQuery($this->request)
            ->with(['defectType', 'subDefectType', 'carline.carType'])
            ->orderBy(DB::raw('COALESCE(waktu_in, waktu)'), 'asc')
            ->orderBy('rework_group_id', 'asc')
            ->orderBy('id', 'asc');
    }

    public function tableHeadings(): array
    {
        return [
            'CONV',
            'DATE',
            'SHIFT',
            'ASSY NO',
            'CODE',
            'Status Rework',
            'Waktu In',
            'Waktu Out',
            'Waktu Rework (Menit)',
            'Operator Rework',
            'No Nameplate Lama',
            'No Nameplate Baru',
            'Jenis Mobil',
            'Jenis Defect',
            'Nama Sub Defect',
            'Quantity',
            'Area Ditemukan',
            'No Defective Tag',
            '4M Change Status',
            'Ujung (#End)',
            'Carton Box / No Box',
            'Posisi & Detail Rework',
            'F C/H',
            'F C/W',
            'R C/H',
            'R C/W',
        ];
    }

    public function headings(): array
    {
        return [
            ['PT. JATIM AUTOCOMP INDONESIA'],
            [$this->buildSubtitle()],
            [''],
            [''],
            $this->tableHeadings(),
        ];
    }

    protected function buildSubtitle(): string
    {
        $carlineLabel = $this->resolveCarlineLabel();
        $periodeLabel = $this->resolvePeriodeLabel();

        return "In-DATA Rework Area {$carlineLabel} Periode {$periodeLabel}";
    }

    protected function resolveCarlineLabel(): string
    {
        $filterCarline = $this->request->input('carline')
            ?? $this->request->input('line')
            ?? $this->request->input('jenis_mobil');

        if (is_string($filterCarline) && trim($filterCarline) !== '' && strtolower(trim($filterCarline)) !== 'all') {
            return strtoupper(trim($filterCarline));
        }

        $rows = ReworkHistoryController::baseQuery($this->request)
            ->with(['carline.carType'])
            ->get(['id', 'jenis_mobil', 'carline_id']);

        $carlines = $rows->map(function ($row) {
            $val = filled($row->jenis_mobil)
                ? $row->jenis_mobil
                : ($row->carline?->carType?->name ?: $row->carline?->name);

            return filled($val) ? strtoupper(trim((string) $val)) : null;
        })->filter()->unique()->values();

        if ($carlines->count() === 1) {
            return $carlines->first();
        }

        return 'ALL';
    }

    protected function resolvePeriodeLabel(): string
    {
        $dateRange = trim((string) $this->request->input('date_range', ''));
        if ($dateRange !== '') {
            $dates = explode(' to ', $dateRange);
            try {
                if (count($dates) === 2) {
                    $start = Carbon::parse(trim($dates[0]));
                    $end = Carbon::parse(trim($dates[1]));
                    return $start->format('d-M-Y') . ' sd ' . $end->format('d-M-Y');
                }
                if (count($dates) === 1 && filled(trim($dates[0]))) {
                    $single = Carbon::parse(trim($dates[0]));
                    return $single->format('d-M-Y') . ' sd ' . $single->format('d-M-Y');
                }
            } catch (\Throwable) {
                // Abaikan format invalid, fallback ke rentang data aktual
            }
        }

        $baseQuery = ReworkHistoryController::baseQuery($this->request);
        $minTime = (clone $baseQuery)->min(DB::raw('COALESCE(waktu_in, waktu)'));
        $maxTime = (clone $baseQuery)->max(DB::raw('COALESCE(waktu_in, waktu)'));

        if ($minTime && $maxTime) {
            return Carbon::parse($minTime)->format('d-M-Y') . ' sd ' . Carbon::parse($maxTime)->format('d-M-Y');
        }

        $today = now()->format('d-M-Y');
        return "{$today} sd {$today}";
    }

    public function map($row): array
    {
        $code = $row->subDefectType?->code ?? SubDefectHelper::deriveCode($row->jenis_sub_defect) ?? '-';
        $waktuIn = $row->waktu_in ?? $row->waktu;
        $status = in_array($row->status_rework, ['Selesai', 'CLOSE'], true)
            ? 'CLOSE'
            : ($row->status_rework === 'STOP' ? 'STOP' : 'OPEN');

        $dateVal = $waktuIn ? Date::dateTimeToExcel(Carbon::parse($waktuIn)->startOfDay()) : '-';
        $waktuInVal = $waktuIn ? Date::dateTimeToExcel(Carbon::parse($waktuIn)) : '-';

        if (in_array($status, ['OPEN', 'STOP'], true) || !$row->waktu_out) {
            $waktuOutVal = '-';
            $durasiReworkMenit = '-';
        } else {
            $waktuOutVal = Date::dateTimeToExcel(Carbon::parse($row->waktu_out));
            if ($waktuIn) {
                $cIn = Carbon::parse($waktuIn);
                $cOut = Carbon::parse($row->waktu_out);
                $diffSeconds = max(0, $cIn->diffInSeconds($cOut) - (int) ($row->durasi_jeda_detik ?? 0));
                $durasiReworkMenit = round($diffSeconds / 60, 2);
            } else {
                $durasiReworkMenit = '-';
            }
        }

        $carline = filled($row->jenis_mobil)
            ? $row->jenis_mobil
            : ($row->carline?->carType?->name ?: ($row->carline?->name ?: '-'));
        $conveyorRaw = filled($row->conveyor)
            ? $row->conveyor
            : ($row->carline?->name ?: '-');
        $conveyor = KanbanCodeParser::formatConveyorDisplay($conveyorRaw);

        $parsedKanban = filled($row->kanban_assy) ? KanbanCodeParser::parseKanban($row->kanban_assy) : null;
        $assyNo = $parsedKanban['assy_number'] ?? (filled($row->kanban_assy) ? $row->kanban_assy : '-');

        $subDefectName = $row->jenis_defect === 'Lain-lain'
            ? (filled($row->rework_lain_lain) ? $row->rework_lain_lain : (filled($row->jenis_sub_defect) ? $row->jenis_sub_defect : '-'))
            : (filled($row->jenis_sub_defect) ? $row->jenis_sub_defect : '-');

        return [
            $conveyor,
            $dateVal,
            $row->shift ?? '-',
            $assyNo,
            $code,
            $status,
            $waktuInVal,
            $waktuOutVal,
            $durasiReworkMenit,
            $row->user_name ?? '-',
            KanbanCodeParser::formatNameplateDisplay($row->nameplate_lama),
            KanbanCodeParser::formatNameplateDisplay($row->nameplate_baru),
            $carline,
            $row->jenis_defect ?? '-',
            $subDefectName,
            $row->quantity ?? 1,
            $row->area_ditemukan ?? '-',
            $row->no_defective_tag ?? '-',
            $row->status_4m ?? 'NO',
            $row->ujung ?? '-',
            $row->no_box ?? '-',
            $row->posisi_detail_rework ?? '-',
            $row->fc_h ?? '-',
            $row->fc_w ?? '-',
            $row->rc_h ?? '-',
            $row->rc_w ?? '-',
        ];
    }
}
