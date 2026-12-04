<?php

namespace App\Exports\Concerns;

use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

trait HasDefectPhotoDrawings
{
    public const EXPORT_MAX_PHOTO_ROWS = 300;

    protected int $currentExcelRow = 1;
    protected int $photoRowCount = 0;
    protected bool $photoLimitExceeded = false;

    /** @var array<int, array{row: int, paths: array<int, string>}> */
    protected array $photoPlacements = [];

    /** @var array<int, int> */
    protected array $rowsWithPhotoHeight = [];

    protected function maxPhotoRows(): int
    {
        return defined('static::EXPORT_MAX_PHOTO_ROWS')
            ? (int) static::EXPORT_MAX_PHOTO_ROWS
            : self::EXPORT_MAX_PHOTO_ROWS;
    }

    protected function photoHeadings(): array
    {
        return ['Jumlah Foto', 'Foto 1', 'Foto 2', 'Foto 3'];
    }

    protected function recordRowPhotosAndMap($row): array
    {
        $this->currentExcelRow++;

        $photos = $row->relationLoaded('photos') ? $row->photos : $row->photos()->get();
        $photoCount = $photos->count();

        if ($photoCount > 0) {
            $this->photoRowCount++;

            if ($this->photoRowCount > $this->maxPhotoRows()) {
                $this->photoLimitExceeded = true;
                $this->photoPlacements = [];
                $this->rowsWithPhotoHeight = [];
            } elseif (!$this->photoLimitExceeded) {
                $paths = $photos->take(3)
                    ->pluck('thumb_path')
                    ->filter(fn ($p) => is_string($p) && $p !== '')
                    ->values()
                    ->all();

                if (!empty($paths)) {
                    $this->photoPlacements[] = [
                        'row'   => $this->currentExcelRow,
                        'paths' => $paths,
                    ];
                }
            }
        }

        return [$photoCount, '', '', ''];
    }

    protected function photoColumnStartIndex(): int
    {
        $headings = $this->headings();
        $total = (isset($headings[0]) && is_array($headings[0])) ? count(end($headings)) : count($headings);

        // Last 4 columns are: Jumlah Foto, Foto 1, Foto 2, Foto 3
        return max(1, $total - 2);
    }

    public function drawings(): array
    {
        if ($this->photoLimitExceeded || empty($this->photoPlacements)) {
            return [];
        }

        $disk = Storage::disk('local');
        $startColIdx = $this->photoColumnStartIndex();
        $drawings = [];
        $this->rowsWithPhotoHeight = [];

        foreach ($this->photoPlacements as $placement) {
            $rowNum = $placement['row'];
            $rowHasDrawing = false;

            foreach ($placement['paths'] as $offset => $thumbPath) {
                if ($offset >= 3) {
                    break;
                }
                if (!$disk->exists($thumbPath)) {
                    continue;
                }

                $fullLocalPath = $disk->path($thumbPath);
                if (!is_file($fullLocalPath)) {
                    continue;
                }

                $colLetter = Coordinate::stringFromColumnIndex($startColIdx + $offset);
                $drawing = new Drawing();
                $drawing->setName("DefectPhoto_{$rowNum}_{$offset}");
                $drawing->setPath($fullLocalPath);
                $drawing->setHeight(80);
                $drawing->setCoordinates($colLetter . $rowNum);
                $drawing->setOffsetX(5);
                $drawing->setOffsetY(5);
                $drawing->setEditAs(BaseDrawing::EDIT_AS_TWOCELL);

                $drawings[] = $drawing;
                $rowHasDrawing = true;
            }

            if ($rowHasDrawing) {
                $this->rowsWithPhotoHeight[] = $rowNum;
            }
        }

        return $drawings;
    }

    protected function afterExportSheet(Worksheet $sheet, int $headerRow, int $columnCount, int $highestRow): void
    {
        $foto1ColIdx = $this->photoColumnStartIndex();

        for ($i = 0; $i < 3; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($foto1ColIdx + $i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(false);
            $sheet->getColumnDimension($colLetter)->setWidth(18);
        }

        if ($this->photoLimitExceeded && $highestRow > $headerRow) {
            $foto1Letter = Coordinate::stringFromColumnIndex($foto1ColIdx);
            $firstDataRow = $headerRow + 1;
            $sheet->setCellValue(
                $foto1Letter . $firstDataRow,
                'Foto tidak disertakan (> ' . $this->maxPhotoRows() . ' baris berfoto). Persempit filter tanggal untuk menyertakan foto.'
            );
            $sheet->getColumnDimension($foto1Letter)->setWidth(45);
            return;
        }

        foreach ($this->rowsWithPhotoHeight as $rowNum) {
            $sheet->getRowDimension($rowNum)->setRowHeight(68);
        }
    }
}
