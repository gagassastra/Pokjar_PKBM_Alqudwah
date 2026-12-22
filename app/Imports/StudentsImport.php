<?php

namespace App\Imports;

use App\Http\Requests\StudentRequest;
use App\Models\Student;
use App\Support\StudentSpreadsheetSchema;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class StudentsImport implements ToCollection, WithHeadingRow, WithMultipleSheets
{
    public const MAX_ROWS = 5000;

    /** @var array<int, array{row: int|null, field: string, message: string}> */
    private array $errors = [];

    private int $created = 0;

    private int $updated = 0;

    public function __construct(private string $mode = 'create') {}

    public function sheets(): array
    {
        return [0 => $this];
    }

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            $this->addError(null, 'File', 'File tidak berisi data siswa. Pastikan data mulai diisi pada baris ke-2 di bawah judul kolom.');

            return;
        }

        $firstRowKeys = array_keys($rows->first()->toArray());
        $missingHeadings = $this->findMissingRequiredHeadings($firstRowKeys);
        if ($missingHeadings !== []) {
            $this->addError(
                1,
                'Header Kolom',
                'Kolom wajib tidak ditemukan pada baris judul: '.implode(', ', $missingHeadings).'. Pastikan Anda menggunakan template import resmi.'
            );

            return;
        }

        $prepared = [];
        $seenIdentifiers = ['nis' => [], 'nisn' => [], 'nik' => []];

        foreach ($rows as $index => $rawRow) {
            $excelRow = (int) $index + 2;
            $data = $this->normalizeRow($rawRow->toArray());

            if ($this->isEmptyRow($data)) {
                continue;
            }

            if (count($prepared) >= self::MAX_ROWS) {
                $this->addError($excelRow, 'Batas Baris', 'Maksimal '.number_format(self::MAX_ROWS, 0, ',', '.').' baris data siswa dalam satu kali import.');

                return;
            }

            $conflict = false;
            $existing = $this->resolveExistingStudent($excelRow, $data, $conflict);
            $this->checkDuplicateIdentifiersInFile($excelRow, $data, $seenIdentifiers);
            if ($conflict) {
                continue;
            }

            $validator = Validator::make(
                $data,
                StudentRequest::importRules($existing?->id),
                StudentRequest::commonMessages(),
                StudentRequest::commonAttributes()
            );

            if ($validator->fails()) {
                $columns = StudentSpreadsheetSchema::columns();
                foreach ($validator->errors()->messages() as $field => $messages) {
                    $label = $columns[$field]['heading'] ?? $field;
                    foreach ($messages as $message) {
                        $this->addError($excelRow, $label, $message);
                    }
                }

                continue;
            }

            $validated = $validator->validated();
            unset($validated['paket']);
            $validated['tahun_lulus'] = Student::resolveGraduationYear(
                $validated['status'],
                $validated['tahun_ajaran'],
                $validated['tahun_lulus'] ?? $existing?->tahun_lulus
            );

            $prepared[] = ['existing' => $existing, 'payload' => $validated];
        }

        if ($prepared === [] && $this->errors === []) {
            $this->addError(null, 'File', 'File tidak berisi baris data siswa yang dapat diimpor.');

            return;
        }

        if ($this->errors !== []) {
            return;
        }

        DB::transaction(function () use ($prepared) {
            foreach ($prepared as $item) {
                if ($item['existing'] instanceof Student) {
                    $item['existing']->update($item['payload']);
                    $this->updated++;
                } else {
                    Student::create($item['payload']);
                    $this->created++;
                }
            }
        });
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    /** @return array<int, array{row: int|null, field: string, message: string}> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function createdCount(): int
    {
        return $this->created;
    }

    public function updatedCount(): int
    {
        return $this->updated;
    }

    /** @return array<int, string> */
    private function findMissingRequiredHeadings(array $rawKeys): array
    {
        $aliases = StudentSpreadsheetSchema::headingAliases();
        $present = [];
        foreach ($rawKeys as $key) {
            if (! is_string($key)) {
                continue;
            }
            $normalizedKey = trim(strtolower($key));
            if (isset($aliases[$normalizedKey])) {
                $present[$aliases[$normalizedKey]] = true;
            }
        }

        $columns = StudentSpreadsheetSchema::columns();
        $missing = [];
        foreach (StudentSpreadsheetSchema::requiredImportFields() as $field) {
            if (! isset($present[$field])) {
                $missing[] = $columns[$field]['heading'];
            }
        }

        return $missing;
    }

    private function normalizeRow(array $rawRow): array
    {
        $aliases = StudentSpreadsheetSchema::headingAliases();
        $mapped = [];

        foreach ($rawRow as $key => $value) {
            if (! is_string($key)) {
                continue;
            }
            $canonical = $aliases[trim(strtolower($key))] ?? null;
            if ($canonical === null || $canonical === 'paket') {
                continue;
            }
            if (! array_key_exists($canonical, $mapped) || $mapped[$canonical] === null) {
                $mapped[$canonical] = $value;
            }
        }

        $data = [
            'nis' => $this->stringify($mapped['nis'] ?? null),
            'nisn' => $this->stringify($mapped['nisn'] ?? null),
            'nik' => $this->stringify($mapped['nik'] ?? null),
            'nama' => $this->stringify($mapped['nama'] ?? null),
            'jenis_kelamin' => $this->normalizeGender($mapped['jenis_kelamin'] ?? null),
            'tempat_lahir' => $this->stringify($mapped['tempat_lahir'] ?? null),
            'tanggal_lahir' => $this->normalizeDate($mapped['tanggal_lahir'] ?? null),
            'telepon' => $this->stringify($mapped['telepon'] ?? null),
            'alamat' => $this->stringify($mapped['alamat'] ?? null),
            'nama_ayah' => $this->stringify($mapped['nama_ayah'] ?? null),
            'nama_ibu' => $this->stringify($mapped['nama_ibu'] ?? null),
            'nama_wali' => $this->stringify($mapped['nama_wali'] ?? null),
            'asal_sekolah' => $this->stringify($mapped['asal_sekolah'] ?? null),
            'kelas' => $this->normalizeKelas($mapped['kelas'] ?? null),
            'tahun_ajaran' => $this->stringify($mapped['tahun_ajaran'] ?? null),
            'status' => $this->normalizeStatus($mapped['status'] ?? null),
            'tahun_lulus' => $this->stringify($mapped['tahun_lulus'] ?? null),
            'catatan' => $this->stringify($mapped['catatan'] ?? null),
        ];

        return $data;
    }

    private function isEmptyRow(array $data): bool
    {
        foreach ($data as $field => $value) {
            if ($field === 'status') {
                continue;
            }
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    private function resolveExistingStudent(int $excelRow, array $data, bool &$conflict = false): ?Student
    {
        if ($this->mode !== 'upsert') {
            return null;
        }

        $identifiers = array_filter([
            'nik' => $data['nik'],
            'nisn' => $data['nisn'],
            'nis' => $data['nis'],
        ], fn ($v) => $v !== null);

        if ($identifiers === []) {
            return null;
        }

        $matches = Student::query()
            ->where(function ($query) use ($identifiers) {
                foreach ($identifiers as $col => $value) {
                    $query->orWhere($col, $value);
                }
            })
            ->get();

        if ($matches->count() > 1) {
            $conflict = true;
            $this->addError(
                $excelRow,
                'NIS / NISN / NIK',
                'NIS, NISN, dan/atau NIK cocok dengan lebih dari satu data siswa yang berbeda.'
            );

            return null;
        }

        return $matches->first();
    }

    private function checkDuplicateIdentifiersInFile(int $excelRow, array $data, array &$seen): void
    {
        foreach (['nis' => 'NIS', 'nisn' => 'NISN', 'nik' => 'NIK'] as $field => $label) {
            $value = $data[$field];
            if ($value === null) {
                continue;
            }
            if (isset($seen[$field][$value])) {
                $this->addError(
                    $excelRow,
                    $label,
                    "{$label} '{$value}' duplikat dengan Baris {$seen[$field][$value]} pada file yang sama."
                );
            } else {
                $seen[$field][$value] = $excelRow;
            }
        }
    }

    private function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            $str = floor($value) == $value ? sprintf('%.0f', $value) : (string) $value;

            return $str === '' ? null : $str;
        }
        if (is_string($value)) {
            $trimmed = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $value);

            return ($trimmed === null || $trimmed === '') ? null : $trimmed;
        }

        return trim((string) $value) ?: null;
    }

    private function normalizeGender(mixed $value): ?string
    {
        $str = $this->stringify($value);
        if ($str === null) {
            return null;
        }

        return match (strtoupper($str)) {
            'L', 'LK', 'LAKI-LAKI', 'LAKI - LAKI', 'LAKI LAKI', 'PRIA' => 'L',
            'P', 'PR', 'PEREMPUAN', 'WANITA' => 'P',
            default => $str,
        };
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if ((is_int($value) || is_float($value)) && $value >= 1 && $value <= 100000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable) {
                return (string) $value;
            }
        }

        $str = $this->stringify($value);
        if ($str === null) {
            return null;
        }

        foreach (['!Y-m-d', '!d/m/Y', '!d-m-Y'] as $format) {
            $pattern = match ($format) {
                '!Y-m-d' => '/^\d{4}-\d{2}-\d{2}$/',
                '!d/m/Y' => '/^\d{1,2}\/\d{1,2}\/\d{4}$/',
                '!d-m-Y' => '/^\d{1,2}-\d{1,2}-\d{4}$/',
            };
            if (! preg_match($pattern, $str)) {
                continue;
            }
            $date = Carbon::createFromFormat($format, $str);
            $lastErrors = Carbon::getLastErrors() ?: [];
            if ($date && ($lastErrors['warning_count'] ?? 0) === 0 && ($lastErrors['error_count'] ?? 0) === 0) {
                return $date->format('Y-m-d');
            }

            return $str;
        }

        return $str;
    }

    private function normalizeKelas(mixed $value): int|string|null
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_float($value) && floor($value) == $value) {
            return (int) $value;
        }

        $str = $this->stringify($value);
        if ($str === null) {
            return null;
        }

        $cleaned = preg_replace('/^kelas\s+/i', '', $str);
        if (is_string($cleaned) && preg_match('/^\d+$/', $cleaned)) {
            return (int) $cleaned;
        }

        return $str;
    }

    private function normalizeStatus(mixed $value): string
    {
        $str = $this->stringify($value);
        if ($str === null) {
            return 'aktif';
        }

        return match (strtolower($str)) {
            'aktif' => 'aktif',
            'nonaktif', 'non-aktif', 'non aktif' => 'nonaktif',
            'lulus' => 'lulus',
            default => strtolower($str),
        };
    }

    private function addError(?int $row, string $field, string $message): void
    {
        $this->errors[] = [
            'row' => $row,
            'field' => $field,
            'message' => $message,
        ];
    }
}
