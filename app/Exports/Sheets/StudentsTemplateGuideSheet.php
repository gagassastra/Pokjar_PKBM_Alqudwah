<?php

namespace App\Exports\Sheets;

use App\Support\StudentSpreadsheetSchema;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsTemplateGuideSheet extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithEvents, WithHeadings, WithStyles, WithTitle
{
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function headings(): array
    {
        return ['Nama Kolom', 'Sifat', 'Ketentuan Pengisian', 'Contoh'];
    }

    public function array(): array
    {
        $rows = [];
        foreach (StudentSpreadsheetSchema::templateColumns() as $col) {
            $rows[] = [
                $col['heading'],
                $col['required'] ? 'Wajib' : 'Opsional',
                $col['guide'],
                $col['example'] !== '' ? $col['example'] : '-',
            ];
        }

        $rows[] = [];
        $rows[] = ['Catatan Penting', '', 'Isi data siswa pada sheet pertama ("Data Siswa") mulai baris ke-2. Jangan mengubah judul kolom pada baris ke-1.', ''];

        return $rows;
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

    public function title(): string
    {
        return 'Petunjuk Pengisian';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => static fn () => Cell::setValueBinder(new DefaultValueBinder),
        ];
    }
}
