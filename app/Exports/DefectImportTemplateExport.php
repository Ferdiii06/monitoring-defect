<?php

namespace App\Exports;

use App\Exports\Sheets\FinalAssyTemplateSheet;
use App\Exports\Sheets\MasterSheet;
use App\Exports\Sheets\PetunjukSheet;
use App\Exports\Sheets\PreAssyTemplateSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DefectImportTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        $masterSheet = new MasterSheet();
        $ranges = $masterSheet->getRanges();
        $wildcardNames = $masterSheet->getWildcardNames();

        return [
            new PetunjukSheet($wildcardNames),
            new FinalAssyTemplateSheet($ranges),
            new PreAssyTemplateSheet($ranges),
            $masterSheet,
        ];
    }
}
