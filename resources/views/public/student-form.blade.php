@extends('layouts.guest')
@section('title', 'Formulir Pendataan Siswa')
@section('content')
<div class="min-h-screen bg-slate-50">
    {{-- Header Publik --}}
    <header class="border-b border-navy-800 bg-gradient-to-r from-navy-900 to-navy-800 text-white shadow-sm">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <div class="flex min-w-0 items-center gap-3.5">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white p-1.5 shadow">
                    <img src="{{ asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH" class="h-full w-full object-contain">
                </div>
                <div class="min-w-0 leading-tight">
                    <p class="truncate text-base font-bold tracking-wide sm:text-lg">{{ config('pokjar.name') }}</p>
                    <p class="truncate text-xs text-navy-100 sm:text-sm">{{ config('pokjar.tagline') }}</p>
                </div>
            </div>
            <div class="shrink-0">
                @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 rounded-lg bg-white px-3.5 py-2 text-xs font-semibold text-navy-900 shadow-sm transition hover:bg-navy-50 sm:text-sm">
                        <x-icon name="home" class="h-4 w-4" />
                        <span>Buka Dashboard</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-lg border border-white/25 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20 sm:text-sm">
                        <x-icon name="key" class="h-4 w-4" />
                        <span>Masuk Pengelola</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-navy-900 sm:text-3xl">Formulir Pendataan Siswa</h1>
            <p class="mt-1 text-sm text-slate-600">Silakan isi data diri, informasi kelas Paket B / Paket C, serta unggah berkas pendukung jika tersedia.</p>
        </div>

        @if (session('registered'))
            @php $reg = session('registered'); @endphp
            <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900 shadow-sm" role="status">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
                        <x-icon name="check" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-base font-bold">Data Siswa Berhasil Dikirim</h2>
                        <p class="mt-1 text-sm text-emerald-800">
                            Terima kasih, data atas nama <strong>{{ $reg['nama'] }}</strong> telah tercatat pada
                            <strong>Paket {{ $reg['paket'] }} · Kelas {{ $reg['kelas'] }}</strong> (Tahun ajaran {{ $reg['tahun_ajaran'] }})
                            @if ($reg['uploaded'] > 0)
                                beserta <strong>{{ $reg['uploaded'] }} berkas dokumen</strong>.
                            @else
                                (berkas dokumen belum dilampirkan dan dapat diserahkan menyusul).
                            @endif
                        </p>
                    </div>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                <p class="font-semibold">Mohon periksa kembali isian Anda:</p>
                <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('public.students.store') }}" enctype="multipart/form-data" class="space-y-6"
              x-data="{ kelas: '{{ old('kelas', $student->kelas) }}', get paket() { return this.kelas ? (parseInt(this.kelas) <= 9 ? 'Paket B' : 'Paket C') : '—'; } }">
            @csrf

            <div class="card">
                <div class="card-header"><h2 class="card-title">A. Identitas Siswa</h2></div>
                <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @include('students.partials.identity-fields', ['student' => $student, 'public' => true])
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
                        <p class="help">Kelas 7–9 otomatis Paket B, kelas 10–12 otomatis Paket C.</p>
                    </div>
                    <x-input name="tahun_ajaran" label="Tahun ajaran" :value="$student->tahun_ajaran" required placeholder="2025/2026" maxlength="9" />
                    <x-input name="asal_sekolah" label="Asal sekolah" :value="$student->asal_sekolah" maxlength="150" class="sm:col-span-2 lg:col-span-3" />
                    <x-textarea name="catatan" label="Catatan tambahan (opsional)" :value="$student->catatan" class="sm:col-span-2 lg:col-span-3" maxlength="1000" />
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="card-title">C. Unggah Berkas Dokumen (Opsional)</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Tidak wajib diisi. Format yang diterima: PDF, JPG, JPEG, atau PNG (maks. {{ config('pokjar.upload.max_kb') / 1024 }} MB per file). Jika berkas belum siap, Anda tetap dapat mengirim formulir ini.</p>
                    </div>
                    <span class="badge-gray">Opsional</span>
                </div>
                <div class="card-body">
                    @include('students.partials.documents-fields', ['existingDocs' => collect()])
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">Kolom bertanda <span class="text-red-500">*</span> wajib diisi. Data Anda hanya dapat dilihat oleh pengelola resmi {{ config('pokjar.name') }}.</p>
                <button type="submit" class="btn-primary px-6 py-2.5"><x-icon name="check" class="h-4 w-4" /> Kirim Data Siswa</button>
            </div>
        </form>
    </main>

    <footer class="px-6 py-8 text-center text-xs text-slate-400">
        &copy; {{ now()->year }} {{ config('pokjar.name') }} — {{ config('pokjar.tagline') }}
    </footer>
</div>
@endsection
