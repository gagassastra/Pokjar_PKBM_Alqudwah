<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class StudentImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:'.config('pokjar.upload.max_kb', 5120),
                'extensions:xlsx,xls,csv',
                'mimetypes:application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,application/x-ole-storage,application/zip,text/csv,text/plain,application/csv',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }
                    $head = (string) @file_get_contents($value->getRealPath(), false, null, 0, 512);
                    if (preg_match('/<\?(?:php|=)|\A\s*(?:<!doctype|<html|<script)\b/i', ltrim($head, "\xEF\xBB\xBF"))) {
                        $fail('Isi file tidak valid atau mengandung skrip yang tidak diizinkan.');
                    }
                },
            ],
            'mode' => ['nullable', Rule::in(['create', 'upsert'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'file' => 'file import siswa',
            'mode' => 'mode import',
        ];
    }

    public function messages(): array
    {
        $maxMb = config('pokjar.upload.max_kb', 5120) / 1024;

        return [
            'file.required' => 'Pilih file Excel (.xlsx/.xls) atau CSV untuk diimpor.',
            'file.max' => "Ukuran file import maksimal {$maxMb} MB.",
            'file.extensions' => 'File import harus berformat XLSX, XLS, atau CSV.',
            'file.mimetypes' => 'Isi file tidak valid. Hanya file Excel (.xlsx/.xls) atau CSV yang diizinkan.',
            'file.uploaded' => "File import gagal diunggah. Periksa ukuran file (maks. {$maxMb} MB).",
        ];
    }
}
