<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    protected function getRedirectUrl(): string
    {
        return route('students.show', [$this->route('student'), 'tab' => 'dokumen']);
    }

    public static function fileRules(): array
    {
        $cfg = config('pokjar.upload');

        return [
            'file',
            'max:'.$cfg['max_kb'],
            'extensions:'.implode(',', $cfg['extensions']),
            'mimetypes:'.implode(',', $cfg['mimes']),
        ];
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(config('pokjar.documents')))],
            'file' => ['required', ...self::fileRules()],
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'file dokumen', 'type' => 'jenis dokumen'];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'Ukuran file maksimal '.(config('pokjar.upload.max_kb') / 1024).' MB.',
            'file.extensions' => 'File harus berformat PDF, JPG, atau PNG.',
            'file.mimetypes' => 'Isi file tidak valid. Hanya PDF, JPG, atau PNG yang diizinkan.',
            'file.uploaded' => 'Dokumen gagal diunggah. Periksa ukuran file (maks. '.(config('pokjar.upload.max_kb') / 1024).' MB).',
        ];
    }
}