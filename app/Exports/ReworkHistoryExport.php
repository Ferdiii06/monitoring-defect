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

    protected $request;

    protected int $rowNumber = 0;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function columnFormats(): array
    {
        return [
            'C' => 'dd/mm/yyyy hh:mm:ss',
            'D' => 'dd/mm/yyyy hh:mm:ss',
            'E' => '0.00',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $tableHeadings = $this->tableHeadings();
        $lastColumn = Coordinate::stringFromColumnIndex(count($tableHeadings));
        $highestRow = max(5, $sheet->getHighestRow());

        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->freezePane('A6');

        return [
            1 => [
                'font' => ['bold' => true, 'size' => 13],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11],
            ],
            "A5:{$lastColumn}5" => [
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E0E0E0'],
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
            'No',
            'Status Rework',
            'Waktu In',
            'Waktu Out',
            'Waktu Rework (Menit)',
            'Shift',
            'Operator Rework',
            'ASSY NO',
            'No Nameplate Lama',
            'No Nameplate Baru',
            'Jenis Mobil',
            'Konveyor',
            'Kode Defect',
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

        return 'ALL CARLINE';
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
        $this->rowNumber++;
        $no = $this->rowNumber;

        $code = $row->subDefectType?->code ?? SubDefectHelper::deriveCode($row->jenis_sub_defect) ?? '-';
        $waktuIn = $row->waktu_in ?? $row->waktu;
        $status = in_array($row->status_rework, ['Selesai', 'CLOSE'], true)
            ? 'CLOSE'
            : ($row->status_rework === 'STOP' ? 'STOP' : 'OPEN');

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
        $conveyor = filled($row->conveyor)
            ? $row->conveyor
            : ($row->carline?->name ?: '-');

        $parsedKanban = filled($row->kanban_assy) ? KanbanCodeParser::parseKanban($row->kanban_assy) : null;
        $assyNo = $parsedKanban['assy_number'] ?? (filled($row->kanban_assy) ? $row->kanban_assy : '-');

        $subDefectName = $row->jenis_defect === 'Lain-lain'
            ? '-'
            : ($row->jenis_sub_defect ?? '-');

        return [
            $no,
            $status,
            $waktuInVal,
            $waktuOutVal,
            $durasiReworkMenit,
            $row->shift ?? '-',
            $row->user_name ?? '-',
            $assyNo,
            KanbanCodeParser::formatNameplateDisplay($row->nameplate_lama),
            KanbanCodeParser::formatNameplateDisplay($row->nameplate_baru),
            $carline,
            $conveyor,
            $code,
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
