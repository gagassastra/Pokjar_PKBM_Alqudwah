<?php

namespace App\Exports\Sheets;

use App\Support\StudentSpreadsheetSchema;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsTemplateDataSheet implements FromArray, WithColumnFormatting, WithEvents, WithHeadings, WithStyles, WithTitle
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return StudentSpreadsheetSchema::templateHeadings();
    }

    public function columnFormats(): array
    {
        $formats = [];
        $idx = 1;
        foreach (StudentSpreadsheetSchema::templateColumns() as $col) {
            if ($col['text']) {
                $colLetter = Coordinate::stringFromColumnIndex($idx);
                $formats["{$colLetter}:{$colLetter}"] = NumberFormat::FORMAT_TEXT;
            }
            $idx++;
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B3562']],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->getRowDimension(1)->setRowHeight(24);

                $columns = array_values(StudentSpreadsheetSchema::templateColumns());
                $keys = array_keys(StudentSpreadsheetSchema::templateColumns());

                foreach ($keys as $i => $key) {
                    $colLetter = Coordinate::stringFromColumnIndex($i + 1);
                    $width = max(18, mb_strlen($columns[$i]['heading']) + 6);
                    $sheet->getColumnDimension($colLetter)->setWidth($width);
                }

                $dropdowns = [
                    'jenis_kelamin' => '"L,P"',
                    'kelas' => '"7,8,9,10,11,12"',
                    'status' => '"aktif,nonaktif,lulus"',
                ];

                foreach ($dropdowns as $key => $formula) {
                    $pos = array_search($key, $keys, true);
                    if ($pos === false) {
                        continue;
                    }
                    $colLetter = Coordinate::stringFromColumnIndex($pos + 1);
                    $validation = new DataValidation;
                    $validation->setType(DataValidation::TYPE_LIST);
                    $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
                    $validation->setAllowBlank(true);
                    $validation->setShowDropDown(true);
                    $validation->setFormula1($formula);
                    $sheet->setDataValidation("{$colLetter}2:{$colLetter}500", $validation);
                }
            },
        ];
    }

    public function title(): string
    {
        return 'Data Siswa';
    }
}
