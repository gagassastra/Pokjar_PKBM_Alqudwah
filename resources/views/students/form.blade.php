@extends('layouts.app')
@php
    $editing = $student->exists;
    $existingDocs = $editing ? $student->documents->keyBy('type') : collect();
@endphp
@section('title', $editing ? 'Edit Siswa' : 'Tambah Siswa')
@section('content')
<x-page-header :title="$editing ? 'Edit Data Siswa' : 'Tambah Siswa'" :subtitle="$editing ? $student->nama : 'Isi data siswa dengan lengkap dan benar.'">
    <x-slot:actions>
        @if (! $editing && auth()->user()->isAdmin())
            <a href="{{ route('students.import.form') }}" class="btn-secondary"><x-icon name="upload" class="h-4 w-4" /> Import Excel</a>
        @endif
        <a href="{{ $editing ? route('students.show', $student) : route('students.index') }}" class="btn-secondary"><x-icon name="back" class="h-4 w-4" /> Kembali</a>
    </x-slot:actions>
</x-page-header>

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
        <p class="font-semibold">Form belum lengkap / ada isian yang tidak valid:</p>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ $editing ? route('students.update', $student) : route('students.store') }}" enctype="multipart/form-data" class="space-y-6"
      x-data="{ kelas: '{{ old('kelas', $student->kelas) }}', get paket() { return this.kelas ? (parseInt(this.kelas) <= 9 ? 'Paket B' : 'Paket C') : '—'; } }">
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="card">
        <div class="card-header"><h2 class="card-title">A. Identitas Siswa</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @include('students.partials.identity-fields', ['student' => $student, 'public' => false])
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">B. Informasi Pendidikan</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label for="kelas" class="label">Kelas <span class="text-red-500">*</span></label>
                <select id="kelas" name="kelas" x-model="kelas" required class="input @error('kelas') input-error @enderror">
                    <option value="">Pilih kelas</option>
                    <optgroup label="Paket B">@foreach ([7, 8, 9] as $k)<option value="{{ $k }}" @selected((string) old('kelas', $student->kelas) === (string) $k)>Kelas {{ $k }}</option>@endforeach</optgroup>
                    <optgroup label="Paket C">@foreach ([10, 11, 12] as $k)<option value="{{ $k }}" @selected((string) old('kelas', $student->kelas) === (string) $k)>Kelas {{ $k }}</option>@endforeach</optgroup>
                </select>
                @error('kelas')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div>
                <span class="label">Paket (otomatis)</span>
                <div class="input flex items-center bg-slate-50 font-semibold text-navy-800" x-text="paket"></div>
                <p class="help">Ditentukan otomatis oleh kelas (7–9 = Paket B, 10–12 = Paket C).</p>
            </div>
            <x-input name="tahun_ajaran" label="Tahun ajaran" :value="$student->tahun_ajaran" required placeholder="2025/2026" maxlength="9" />
            <x-select name="status" label="Status siswa" :options="\App\Models\Student::STATUSES" :value="$student->status" required />
            <x-input name="asal_sekolah" label="Asal sekolah" :value="$student->asal_sekolah" maxlength="150" class="sm:col-span-2" />
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="card-title">C. Informasi Administrasi</h2></div>
        <div class="card-body grid gap-4 sm:grid-cols-2">
            <div>
                <span class="label">Biaya per siswa aktif (otomatis)</span>
                <div class="input bg-slate-50 text-slate-700">
                    Paket B: Rp{{ number_format(config('pokjar.fees.B'), 0, ',', '.') }} · Paket C: Rp{{ number_format(config('pokjar.fees.C'), 0, ',', '.') }}
                </div>
                <p class="help">Biaya hanya dihitung untuk siswa berstatus aktif dengan usia di bawah {{ \App\Models\Student::revenueMaxAge() }} tahun.</p>
            </div>
            <div>
                <span class="label">Kelengkapan dokumen</span>
                <div class="input bg-slate-50 text-slate-700">{{ $editing ? $student->doc_percent.'% ('.$student->doc_status_label.')' : 'Dapat langsung diunggah pada bagian D (opsional)' }}</div>
            </div>
            <x-textarea name="catatan" label="Catatan administrasi" :value="$student->catatan" class="sm:col-span-2" maxlength="1000" />
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">D. Unggah Berkas Dokumen (Opsional)</h2>
                <p class="mt-0.5 text-xs text-slate-500">Tidak wajib diisi. Anda dapat mengunggah berkas PDF, JPG, JPEG, atau PNG (maks. {{ config('pokjar.upload.max_kb') / 1024 }} MB per file) sekarang atau menyusul.</p>
            </div>
            <span class="badge-gray">Opsional</span>
        </div>
        <div class="card-body">
            @include('students.partials.documents-fields', ['existingDocs' => $existingDocs])
        </div>
    </div>

    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <a href="{{ $editing ? route('students.show', $student) : route('students.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> {{ $editing ? 'Simpan Perubahan' : 'Simpan Siswa' }}</button>
    </div>
</form>
@endsection
