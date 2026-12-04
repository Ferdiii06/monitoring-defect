<?php

namespace App\Exports\Concerns;

use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

trait HasHeaderAutoFilter
{
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $headings = $this->headings();
                $isMultiRow = isset($headings[0]) && is_array($headings[0]);
                $headerRow = method_exists($this, 'headerRow')
                    ? $this->headerRow()
                    : ($isMultiRow ? count($headings) : 1);
                $columnCount = $isMultiRow ? count(end($headings)) : count($headings);
                if ($columnCount < 1) {
                    return;
                }
                $lastColumn = Coordinate::stringFromColumnIndex($columnCount);
                $highestRow = max($headerRow, (int) $sheet->getHighestDataRow());
                $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$highestRow}");

                if (method_exists($this, 'afterExportSheet')) {
                    $this->afterExportSheet($sheet, $headerRow, $columnCount, $highestRow);
                }
            },
        ];
    }
}
