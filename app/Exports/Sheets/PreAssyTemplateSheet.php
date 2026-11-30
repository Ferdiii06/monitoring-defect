<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PreAssyTemplateSheet implements FromArray, WithTitle, WithStyles, WithEvents
{
    public const HEADERS = [
        'Tanggal',
        'Jam',
        'Shift',
        'Nama Operator',
        'Carline',
        'Area',
        'Jenis Defect',
        'Jenis Sub-Defect',
        'Jumlah',
        'Inspect Quantity',
        'No Sequence',
        'No Defective Tag',
        'Ditemukan Oleh',
        'No Terminal',
        'No Mesin',
        'Keterangan',
    ];

    protected array $ranges;

    public function __construct(array $ranges)
    {
        $this->ranges = $ranges;
    }

    public function title(): string
    {
        return 'Pre Assy';
    }

    public function array(): array
    {
        return [self::HEADERS];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F2937']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');

                $widths = [
                    'A' => 14, 'B' => 10, 'C' => 10, 'D' => 20, 'E' => 16,
                    'F' => 18, 'G' => 20, 'H' => 22, 'I' => 10, 'J' => 16,
                    'K' => 16, 'L' => 18, 'M' => 16, 'N' => 16, 'O' => 16,
                    'P' => 28,
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                $sheet->getStyle('A2:A1001')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                $sheet->getStyle('B2:B1001')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

                $dropdownMap = [
                    'C' => 'shift',
                    'E' => 'carline_pre',
                    'F' => 'area_pre',
                    'G' => 'defect_pre',
                    'M' => 'ditemukan_oleh',
                ];

                foreach ($dropdownMap as $col => $rangeKey) {
                    if (empty($this->ranges[$rangeKey])) {
                        continue;
                    }
                    $validation = $sheet->getCell("{$col}2")->getDataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setFormula1('=' . $this->ranges[$rangeKey]);
                    $sheet->setDataValidation("{$col}2:{$col}1001", $validation);
                }

                // Dropdown bertingkat: H (Sub-Defect) <- G (Jenis Defect), O (No Mesin) <- E (Carline)
                $cascading = [
                    ['col' => 'H', 'parent' => '$G2', 'map' => 'map_pre_subdefect'],
                    ['col' => 'O', 'parent' => '$E2', 'map' => 'map_pre_machine'],
                ];
                foreach ($cascading as $cfg) {
                    $m = $this->ranges[$cfg['map']] ?? null;
                    if (!$m) {
                        continue;
                    }
                    $formula = "=OFFSET(Master!\${$m['val_col']}\$1,INDEX(Master!\${$m['sum_start']}:\${$m['sum_start']},MATCH({$cfg['parent']},Master!\${$m['sum_key']}:\${$m['sum_key']},0))-1,0,INDEX(Master!\${$m['sum_count']}:\${$m['sum_count']},MATCH({$cfg['parent']},Master!\${$m['sum_key']}:\${$m['sum_key']},0)),1)";
                    $validation = $sheet->getCell("{$cfg['col']}2")->getDataValidation();
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setErrorStyle(DataValidation::STYLE_WARNING);
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setShowErrorMessage(true);
                    $validation->setErrorTitle('Peringatan');
                    $validation->setError('Pilih dari daftar; pasangan akan diperiksa lagi saat import');
                    $validation->setFormula1($formula);
                    $sheet->setDataValidation("{$cfg['col']}2:{$cfg['col']}1001", $validation);
                }

                // Header notes untuk kolom kondisional
                $notes = [
                    'A1' => 'Ketik yyyy-mm-dd, contoh 2026-11-30 atau dd/mm/yyyy',
                    'B1' => 'Ketik HH:mm 24 jam, contoh 13:59',
                    'H1' => 'Kosongkan jika Jenis Defect adalah Zero Defect.',
                    'I1' => 'Kosongkan atau isi 0 jika Jenis Defect adalah Zero Defect.',
                    'K1' => 'Opsional jika bukan Zero Defect; kosongkan jika Zero Defect.',
                    'L1' => 'Opsional jika bukan Zero Defect; kosongkan jika Zero Defect.',
                    'M1' => 'Wajib diisi jika bukan Zero Defect; kosongkan jika Zero Defect.',
                    'O1' => 'Wajib jika Carline punya mesin aktif & bukan Zero Defect; kosongkan jika Zero Defect.',
                ];
                foreach ($notes as $cell => $text) {
                    $sheet->getComment($cell)->getText()->createTextRun($text);
                }

                // Conditional formatting abu-abu saat Zero Defect
                foreach (['H2:H1001', 'I2:I1001', 'K2:K1001', 'L2:L1001', 'M2:M1001', 'O2:O1001'] as $zRange) {
                    $cond = new Conditional();
                    $cond->setConditionType(Conditional::CONDITION_EXPRESSION);
                    $cond->addCondition('$G2="Zero Defect"');
                    $cond->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
                    $cond->getStyle()->getFont()->getColor()->setRGB('6B7280');
                    $existing = $sheet->getStyle($zRange)->getConditionalStyles();
                    $existing[] = $cond;
                    $sheet->getStyle($zRange)->setConditionalStyles($existing);
                }
            },
        ];
    }
}
