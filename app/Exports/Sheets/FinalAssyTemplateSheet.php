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

class FinalAssyTemplateSheet implements FromArray, WithTitle, WithStyles, WithEvents
{
    public const HEADERS = [
        'Tanggal',
        'Jam',
        'Shift',
        'Nama Operator',
        'Jenis Mobil',
        'Conveyor',
        'Quantity Inspect Type',
        'Jenis Defect',
        'Jenis Sub-Defect',
        'Jumlah',
        'Inspect Quantity',
        'Nameplate Lama',
        'No Defective Tag',
        'END (#)',
        'Specification',
        'Actual',
        'Area Ditemukan',
        'Job Station',
        'Keterangan',
    ];

    protected array $ranges;

    public function __construct(array $ranges)
    {
        $this->ranges = $ranges;
    }

    public function title(): string
    {
        return 'Final Assy';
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
                    'F' => 16, 'G' => 26, 'H' => 20, 'I' => 22, 'J' => 10,
                    'K' => 16, 'L' => 18, 'M' => 18, 'N' => 12, 'O' => 16,
                    'P' => 16, 'Q' => 18, 'R' => 16, 'S' => 28,
                ];
                foreach ($widths as $col => $width) {
                    $sheet->getColumnDimension($col)->setWidth($width);
                }

                $sheet->getStyle('A2:A1001')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                $sheet->getStyle('B2:B1001')->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);

                $dropdownMap = [
                    'C' => 'shift',
                    'E' => 'jenis_mobil',
                    'G' => 'final_inspect_type',
                    'H' => 'defect_final',
                    'Q' => 'area_final',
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

                // Dropdown bertingkat: F (Conveyor) <- E (Jenis Mobil), I (Sub-Defect) <- H (Jenis Defect)
                $cascading = [
                    ['col' => 'F', 'parent' => '$E2', 'map' => 'map_fa_conveyor'],
                    ['col' => 'I', 'parent' => '$H2', 'map' => 'map_fa_subdefect'],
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
                    'G1' => 'Isi hanya untuk Mazda dengan konveyor AB6/AB9. Selain itu kosongkan.',
                    'I1' => 'Kosongkan jika Jenis Defect adalah Zero Defect.',
                    'J1' => 'Kosongkan atau isi 0 jika Jenis Defect adalah Zero Defect.',
                    'N1' => 'Wajib diisi jika bukan Zero Defect; kosongkan jika Zero Defect.',
                    'O1' => 'Opsional jika bukan Zero Defect; kosongkan jika Zero Defect.',
                    'P1' => 'Opsional jika Specification diisi; kosongkan jika Zero Defect.',
                    'Q1' => 'Wajib diisi jika bukan Zero Defect; kosongkan jika Zero Defect.',
                ];
                foreach ($notes as $cell => $text) {
                    $sheet->getComment($cell)->getText()->createTextRun($text);
                }

                // Conditional formatting abu-abu saat kolom tidak berlaku
                $applyGray = function (string $range, string $formula) use ($sheet) {
                    $cond = new Conditional();
                    $cond->setConditionType(Conditional::CONDITION_EXPRESSION);
                    $cond->addCondition($formula);
                    $cond->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E5E7EB');
                    $cond->getStyle()->getFont()->getColor()->setRGB('6B7280');
                    $existing = $sheet->getStyle($range)->getConditionalStyles();
                    $existing[] = $cond;
                    $sheet->getStyle($range)->setConditionalStyles($existing);
                };

                $applyGray('G2:G1001', 'NOT(AND($E2="MAZDA",OR(ISNUMBER(SEARCH("AB6",$F2)),ISNUMBER(SEARCH("AB9",$F2)))))');
                foreach (['I2:I1001', 'J2:J1001', 'N2:N1001', 'O2:O1001', 'P2:P1001', 'Q2:Q1001'] as $zRange) {
                    $applyGray($zRange, '$H2="Zero Defect"');
                }
            },
        ];
    }
}
