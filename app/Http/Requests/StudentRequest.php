<?php

namespace App\Http\Requests;

use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    protected function prepareForValidation(): void
    {
        $clean = [];
        foreach (['nis', 'nisn', 'nik', 'nama', 'tempat_lahir', 'telepon', 'nama_ayah', 'nama_ibu', 'nama_wali', 'asal_sekolah'] as $k) {
            if ($this->has($k)) {
                $clean[$k] = is_string($this->input($k)) ? (trim($this->input($k)) ?: null) : $this->input($k);
            }
        }
        $this->merge($clean);
    }

    public function rules(): array
    {
        return self::commonRules($this->route('student')?->id, includeStatus: true);
    }

    public static function commonRules(?int $ignoreId = null, bool $includeStatus = true, bool $includeDocuments = true): array
    {
        $unique = fn (string $col) => Rule::unique('students', $col)->ignore($ignoreId)->whereNull('deleted_at');

        $rules = [
            'nis' => ['nullable', 'string', 'max:30', $unique('nis')],
            'nisn' => ['nullable', 'digits:10', $unique('nisn')],
            'nik' => ['nullable', 'digits:16', $unique('nik')],
            'nama' => ['required', 'string', 'max:150'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'regex:/^[0-9+\-\s()]{6,25}$/'],
            'nama_ayah' => ['required', 'string', 'max:150'],
            'nama_ibu' => ['required', 'string', 'max:150'],
            'nama_wali' => ['nullable', 'string', 'max:150'],
            'asal_sekolah' => ['nullable', 'string', 'max:150'],
            // paket TIDAK diterima dari form; selalu diturunkan dari kelas
            'kelas' => ['required', 'integer', Rule::in(Student::kelasOptions())],
            'tahun_ajaran' => self::academicYearRule(),
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];

        if ($includeStatus) {
            $rules['status'] = ['required', Rule::in(array_keys(Student::STATUSES))];
        }

        if ($includeDocuments) {
            $rules['documents'] = ['nullable', 'array'];
            // Unggahan berkas bersifat opsional (nullable), divalidasi per jenis dokumen.
            $fileRules = DocumentRequest::fileRules();
            foreach (array_keys(config('pokjar.documents')) as $type) {
                $rules["documents.$type"] = ['nullable', ...$fileRules];
            }
        }

        return $rules;
    }

    public static function academicYearRule(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'regex:/^\d{4}\/\d{4}$/',
            function ($attr, $value, $fail) {
                if (! is_string($value) || ! str_contains($value, '/')) {
                    return;
                }
                [$a, $b] = array_map('intval', explode('/', $value));
                if ($b !== $a + 1) {
                    $fail('Tahun ajaran harus berurutan, contoh 2025/2026.');
                }
            },
        ];
    }

    public static function importRules(?int $ignoreId = null): array
    {
        return array_merge(
            self::commonRules($ignoreId, includeStatus: true, includeDocuments: false),
            ['tahun_lulus' => self::academicYearRule(required: false)]
        );
    }

    public function attributes(): array
    {
        return self::commonAttributes();
    }

    public function messages(): array
    {
        return self::commonMessages();
    }

    public static function commonAttributes(): array
    {
        $attrs = ['nis' => 'NIS', 'nisn' => 'NISN', 'nik' => 'NIK', 'tahun_lulus' => 'Tahun lulus'];
        foreach (config('pokjar.documents') as $type => $cfg) {
            $attrs["documents.$type"] = $cfg['label'];
        }

        return $attrs;
    }

    public static function commonMessages(): array
    {
        $maxMb = config('pokjar.upload.max_kb') / 1024;
        $msgs = [
            'telepon.regex' => 'Nomor telepon hanya boleh berisi 6–25 karakter angka, +, -, spasi, atau tanda kurung.',
            'tahun_ajaran.regex' => 'Format Tahun ajaran harus YYYY/YYYY, contoh 2025/2026.',
            'tahun_lulus.regex' => 'Format Tahun lulus harus YYYY/YYYY, contoh 2025/2026.',
        ];
        foreach (config('pokjar.documents') as $type => $cfg) {
            $msgs["documents.$type.max"] = "Ukuran {$cfg['label']} maksimal {$maxMb} MB.";
            $msgs["documents.$type.extensions"] = "{$cfg['label']} harus berformat PDF, JPG, atau PNG.";
            $msgs["documents.$type.mimetypes"] = "Isi file {$cfg['label']} tidak valid. Hanya PDF, JPG, atau PNG yang diizinkan.";
            $msgs["documents.$type.uploaded"] = "{$cfg['label']} gagal diunggah. Periksa ukuran file (maks. {$maxMb} MB).";
        }

        return $msgs;
    }
}