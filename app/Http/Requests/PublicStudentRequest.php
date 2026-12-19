<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
        return StudentRequest::commonRules(includeStatus: false);
    }

    public function attributes(): array
    {
        return StudentRequest::commonAttributes();
    }

    public function messages(): array
    {
        return StudentRequest::commonMessages();
    }
}
