<?php

namespace App\Exports;

use App\Exports\Sheets\StudentsTemplateDataSheet;
use App\Exports\Sheets\StudentsTemplateGuideSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StudentsTemplateExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new StudentsTemplateDataSheet,
            new StudentsTemplateGuideSheet,
        ];
    }
}
