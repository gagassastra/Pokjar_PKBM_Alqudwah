@extends('layouts.app')
@section('title', 'Import Data Siswa')
@section('content')
@php
    $importErrors = session('import_errors', []);
    $displayErrors = array_slice($importErrors, 0, 100);
@endphp

<x-page-header title="Import Data Siswa" subtitle="Tambahkan atau perbarui data siswa secara massal menggunakan file Excel atau CSV.">
    <x-slot:actions>
        <a href="{{ route('students.export') }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" /> Export Data Siswa</a>
        <a href="{{ route('students.index') }}" class="btn-secondary"><x-icon name="back" class="h-4 w-4" /> Kembali</a>
    </x-slot:actions>
</x-page-header>

@if ($errors->any())
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
        <p class="font-semibold">File import belum memenuhi ketentuan:</p>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

@if ($importErrors !== [])
    <div class="card mb-6 border-red-200">
        <div class="card-header border-red-100 bg-red-50/70">
            <div>
                <h2 class="card-title text-red-800">Detail Kesalahan Data ({{ count($importErrors) }})</h2>
                <p class="mt-0.5 text-xs text-red-700">Tidak ada data yang disimpan. Silakan perbaiki baris di bawah pada file Anda lalu unggah ulang.</p>
            </div>
            <span class="badge-red">Dibatalkan</span>
        </div>
        <div class="table-wrap max-h-80 overflow-y-auto">
            <table class="table-base">
                <thead><tr><th>Baris Excel</th><th>Kolom</th><th>Keterangan Kesalahan</th></tr></thead>
                <tbody>
                @foreach ($displayErrors as $err)
                    <tr>
                        <td class="whitespace-nowrap font-semibold text-slate-900">{{ $err['row'] ? 'Baris '.$err['row'] : 'File' }}</td>
                        <td class="whitespace-nowrap"><span class="badge-gray">{{ $err['field'] }}</span></td>
                        <td class="text-red-700">{{ $err['message'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if (count($importErrors) > count($displayErrors))
            <p class="border-t border-red-100 px-5 py-3 text-xs text-red-700">Menampilkan 100 kesalahan pertama dari total {{ count($importErrors) }} kesalahan.</p>
        @endif
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-5">
    <div class="card lg:col-span-2">
        <div class="card-header">
            <div>
                <h2 class="card-title">1. Unduh Template Excel</h2>
                <p class="mt-0.5 text-xs text-slate-500">Gunakan template resmi agar urutan kolom dan format teks (NIK/NISN) sesuai.</p>
            </div>
        </div>
        <div class="card-body space-y-4">
            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
                <p class="font-semibold">Ketentuan penting pengisian:</p>
                <ul class="mt-1.5 list-inside list-disc space-y-1 text-xs leading-relaxed">
                    <li>Isi data pada sheet pertama (<strong>Data Siswa</strong>) mulai baris ke-2 tanpa mengubah baris judul.</li>
                    <li><strong>Paket B / C</strong> ditentukan otomatis oleh sistem dari kolom <strong>Kelas</strong> (7–9 = Paket B, 10–12 = Paket C).</li>
                    <li>Format tanggal lahir: <strong>YYYY-MM-DD</strong> (contoh <code>2010-05-10</code>) atau <strong>DD/MM/YYYY</strong>.</li>
                    <li>Simpan kolom NIS, NISN, NIK, dan Telepon sebagai <strong>Teks</strong> agar angka <code>0</code> di depan tidak hilang.</li>
                    <li>Anda juga dapat mengunggah ulang hasil <strong>Export Data Siswa</strong> yang telah diedit.</li>
                </ul>
            </div>
            <a href="{{ route('students.import.template') }}" class="btn-success w-full sm:w-auto">
                <x-icon name="download" class="h-4 w-4" /> Unduh Template Excel (.xlsx)
            </a>
        </div>
    </div>

    <div class="card lg:col-span-3">
        <div class="card-header">
            <div>
                <h2 class="card-title">2. Unggah File Data Siswa</h2>
                <p class="mt-0.5 text-xs text-slate-500">Format yang didukung: .xlsx, .xls, atau .csv (maks. {{ $maxMb }} MB, maks. {{ number_format(\App\Imports\StudentsImport::MAX_ROWS, 0, ',', '.') }} baris).</p>
            </div>
        </div>
        <form method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data" class="card-body space-y-5" x-data="{ fileName: '' }">
            @csrf

            <div>
                <label class="label">File Excel / CSV <span class="text-red-500">*</span></label>
                <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-4 py-7 text-center transition hover:border-navy-400 hover:bg-navy-50/40">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-navy-100 text-navy-800">
                        <x-icon name="upload" class="h-5 w-5" />
                    </span>
                    <span class="mt-3 text-sm font-semibold text-slate-800" x-text="fileName || 'Pilih file Excel atau CSV dari komputer Anda'"></span>
                    <span class="mt-1 text-xs text-slate-500">Format .xlsx, .xls, atau .csv · Maksimal {{ $maxMb }} MB</span>
                    <input type="file" name="file" required
                           accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel,text/csv"
                           class="sr-only" @change="fileName = $event.target.files[0]?.name ?? ''">
                </label>
                @error('file')<p class="error-text">{{ $message }}</p>@enderror
            </div>

            <div>
                <span class="label">Mode Import</span>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-navy-300 has-[:checked]:border-navy-600 has-[:checked]:bg-navy-50/40">
                        <input type="radio" name="mode" value="create" @checked(old('mode', 'create') === 'create') class="mt-1 text-navy-800 focus:ring-navy-500">
                        <span class="text-sm">
                            <span class="block font-semibold text-slate-900">Tambah siswa baru saja</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Setiap baris membuat siswa baru. Ditolak jika NIS, NISN, atau NIK sudah terdaftar.</span>
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-navy-300 has-[:checked]:border-navy-600 has-[:checked]:bg-navy-50/40">
                        <input type="radio" name="mode" value="upsert" @checked(old('mode') === 'upsert') class="mt-1 text-navy-800 focus:ring-navy-500">
                        <span class="text-sm">
                            <span class="block font-semibold text-slate-900">Tambah baru &amp; perbarui</span>
                            <span class="mt-0.5 block text-xs text-slate-500">Memperbarui siswa aktif jika NIS, NISN, atau NIK cocok; sisanya ditambahkan sebagai siswa baru.</span>
                        </span>
                    </label>
                </div>
                @error('mode')<p class="error-text">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end">
                <a href="{{ route('students.index') }}" class="btn-secondary">Batal</a>
                <button type="submit" class="btn-primary"><x-icon name="upload" class="h-4 w-4" /> Proses Import Data</button>
            </div>
        </form>
    </div>
</div>

<div class="card mt-6">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Kolom Template</h2>
            <p class="mt-0.5 text-xs text-slate-500">Ringkasan kolom pada sheet pertama template beserta sifat dan formatnya.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr>
                    <th class="w-12">No</th>
                    <th>Nama Kolom</th>
                    <th>Sifat</th>
                    <th>Ketentuan</th>
                    <th>Contoh</th>
                </tr>
            </thead>
            <tbody>
            @foreach (array_values($columns) as $i => $col)
                <tr>
                    <td class="text-slate-500">{{ $i + 1 }}</td>
                    <td class="whitespace-nowrap font-semibold text-slate-900">{{ $col['heading'] }}</td>
                    <td class="whitespace-nowrap">
                        <span class="{{ $col['required'] ? 'badge-red' : 'badge-gray' }}">{{ $col['required'] ? 'Wajib' : 'Opsional' }}</span>
                    </td>
                    <td>{{ $col['guide'] }}</td>
                    <td class="whitespace-nowrap font-mono text-xs text-slate-600">{{ $col['example'] !== '' ? $col['example'] : '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
