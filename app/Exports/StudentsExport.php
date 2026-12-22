<?php

namespace App\Exports;

use App\Models\Student;
use App\Support\StudentSpreadsheetSchema;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsExport extends DefaultValueBinder implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithEvents, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(private array $filters = []) {}

    public function bindValue(Cell $cell, mixed $value): bool
    {
        // Simpan seluruh teks secara eksplisit sebagai string untuk mencegah formula injection
        // sekaligus menjaga angka 0 di depan (NISN/telepon) dan NIK 16 digit agar tidak berubah format.
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function query(): Builder
    {
        return Student::query()->applyFilters($this->filters);
    }

    public function headings(): array
    {
        return StudentSpreadsheetSchema::exportHeadings();
    }

    /** @param  Student  $student */
    public function map($student): array
    {
        return [
            $student->nis,
            $student->nisn,
            $student->nik,
            $student->nama,
            $student->jenis_kelamin,
            $student->tempat_lahir,
            $student->tanggal_lahir?->format('Y-m-d'),
            $student->telepon,
            $student->alamat,
            $student->nama_ayah,
            $student->nama_ibu,
            $student->nama_wali,
            $student->asal_sekolah,
            $student->paket,
            (int) $student->kelas,
            $student->tahun_ajaran,
            $student->status,
            $student->tahun_lulus,
            $student->catatan,
        ];
    }

    public function columnFormats(): array
    {
        $formats = [];
        $idx = 1;
        foreach (StudentSpreadsheetSchema::columns() as $col) {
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

    public function title(): string
    {
        return 'Data Siswa';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => static fn () => Cell::setValueBinder(new DefaultValueBinder),
        ];
    }
}
