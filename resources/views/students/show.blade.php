@extends('layouts.app')
@section('title', 'Detail Siswa')
@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $tab = $errors->hasAny(['file', 'type'])
        ? 'dokumen'
        : (in_array(request('tab'), ['identitas', 'pendidikan', 'administrasi', 'dokumen', 'riwayat']) ? request('tab') : 'identitas');
    $docs = $student->documents->keyBy('type');
    $fmt = fn ($v) => filled($v) ? $v : '—';
    $prev = url()->previous();
    $back = parse_url($prev, PHP_URL_PATH) === parse_url(route('students.index'), PHP_URL_PATH) ? $prev : route('students.index');
@endphp

<x-page-header title="Detail Siswa" subtitle="Informasi lengkap siswa, dokumen, dan riwayat kelas.">
    <x-slot:actions>
        <a href="{{ $back }}" class="btn-secondary"><x-icon name="back" class="h-4 w-4" /> Kembali</a>
        <a href="{{ route('students.edit', $student) }}" class="btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit Data</a>
        <a href="{{ route('students.print', $student) }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="printer" class="h-4 w-4" /> Cetak Data</a>
        <a href="{{ route('students.pdf', $student) }}" class="btn-secondary"><x-icon name="download" class="h-4 w-4" /> Export PDF</a>
        @if ($isAdmin)
            <form method="POST" action="{{ route('students.destroy', $student) }}" data-confirm="Hapus data siswa &quot;{{ $student->nama }}&quot;? Data tidak akan tampil lagi di daftar." data-confirm-title="Hapus data siswa" data-confirm-button="Ya, hapus">
                @csrf @method('DELETE')
                <button type="submit" class="btn-danger"><x-icon name="trash" class="h-4 w-4" /> Hapus Data</button>
            </form>
        @endif
    </x-slot:actions>
</x-page-header>

{{-- Ringkasan --}}
<div class="card mb-6">
    <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-navy-800 text-2xl font-bold text-white">{{ strtoupper(mb_substr($student->nama, 0, 1)) }}</span>
        <div class="min-w-0 flex-1">
            <h2 class="truncate text-xl font-bold text-slate-900">{{ $student->nama }}</h2>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="badge-navy">Paket {{ $student->paket }}</span>
                <span class="badge-navy">Kelas {{ $student->kelas }}</span>
                <x-status-badge :status="$student->status" />
                @if ($student->mark)<span class="badge-yellow"><x-icon name="star" filled class="h-3 w-3" /> Ditandai</span>@endif
            </div>
        </div>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('students.mark', $student) }}" data-no-loading>
                @csrf
                <button type="submit" class="btn-secondary {{ $student->mark ? '!border-amber-300 !bg-amber-50 !text-amber-700' : '' }}">
                    <x-icon name="star" :filled="(bool) $student->mark" class="h-4 w-4" /> {{ $student->mark ? 'Batalkan Tanda' : 'Tandai Siswa' }}
                </button>
            </form>
        </div>
    </div>
    <div class="grid border-t border-slate-100 sm:grid-cols-3">
        <div class="p-5"><p class="text-xs font-medium uppercase text-slate-500">Kelengkapan dokumen</p>
            <div class="mt-2"><x-doc-badge :student="$student" /></div></div>
        <div class="border-t border-slate-100 p-5 sm:border-l sm:border-t-0"><p class="text-xs font-medium uppercase text-slate-500">Biaya</p>
            <p class="mt-1 text-lg font-bold text-slate-900">Rp{{ number_format(config('pokjar.fees.'.$student->paket), 0, ',', '.') }}</p>
            <p class="text-xs text-slate-500">{{ $student->isRevenueEligible() ? 'Dihitung (aktif, usia '.$student->age.' tahun)' : 'Tidak dihitung ('.$student->revenue_exclusion_reason.')' }}</p></div>
        <div class="border-t border-slate-100 p-5 sm:border-l sm:border-t-0"><p class="text-xs font-medium uppercase text-slate-500">Tahun ajaran</p>
            <p class="mt-1 text-lg font-bold text-slate-900">{{ $fmt($student->tahun_ajaran) }}</p>
            @if ($student->status === 'lulus')<p class="text-xs text-slate-500">Lulus: {{ $fmt($student->tahun_lulus) }}</p>@endif</div>
    </div>
</div>

<div x-data="{ tab: '{{ $tab }}' }">
    <div class="mb-4 overflow-x-auto border-b border-slate-200">
        <nav class="-mb-px flex min-w-max gap-1" role="tablist">
            @foreach (['identitas' => 'Identitas', 'pendidikan' => 'Pendidikan', 'administrasi' => 'Administrasi', 'dokumen' => 'Dokumen', 'riwayat' => 'Riwayat Kelas'] as $key => $label)
                <button type="button" role="tab" @click="tab = '{{ $key }}'"
                        :class="tab === '{{ $key }}' ? 'border-navy-800 text-navy-800' : 'border-transparent text-slate-500 hover:text-slate-700'"
                        class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-semibold">{{ $label }}</button>
            @endforeach
        </nav>
    </div>

    {{-- Identitas --}}
    <div x-show="tab === 'identitas'" class="card">
        <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                'NIS / Nomor induk' => $student->nis, 'NISN' => $student->nisn, 'NIK' => $student->nik,
                'Nama lengkap' => $student->nama, 'Jenis kelamin' => $student->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
                'Tempat lahir' => $student->tempat_lahir, 'Tanggal lahir' => $student->tanggal_lahir ? $student->tanggal_lahir->translatedFormat('d F Y').' ('.$student->age.' tahun)' : null,
                'Nomor telepon' => $student->telepon, 'Nama ayah' => $student->nama_ayah, 'Nama ibu' => $student->nama_ibu, 'Nama wali' => $student->nama_wali,
            ] as $label => $val)
                <div><dt class="text-xs font-medium uppercase text-slate-500">{{ $label }}</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $fmt($val) }}</dd></div>
            @endforeach
            <div class="sm:col-span-2 lg:col-span-3"><dt class="text-xs font-medium uppercase text-slate-500">Alamat</dt><dd class="mt-1 whitespace-pre-line text-sm font-medium text-slate-900">{{ $fmt($student->alamat) }}</dd></div>
        </dl>
    </div>

    {{-- Pendidikan --}}
    <div x-cloak x-show="tab === 'pendidikan'" class="card">
        <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                'Paket' => 'Paket '.$student->paket, 'Kelas' => 'Kelas '.$student->kelas, 'Tahun ajaran' => $student->tahun_ajaran,
                'Status siswa' => $student->status_label, 'Tahun lulus' => $student->tahun_lulus, 'Asal sekolah' => $student->asal_sekolah,
            ] as $label => $val)
                <div><dt class="text-xs font-medium uppercase text-slate-500">{{ $label }}</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $fmt($val) }}</dd></div>
            @endforeach
        </dl>
    </div>

    {{-- Administrasi --}}
    <div x-cloak x-show="tab === 'administrasi'" class="card">
        <dl class="grid gap-x-6 gap-y-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-xs font-medium uppercase text-slate-500">Biaya paket</dt><dd class="mt-1 text-sm font-medium text-slate-900">Rp{{ number_format(config('pokjar.fees.'.$student->paket), 0, ',', '.') }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Dihitung sebagai pendapatan</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $student->isRevenueEligible() ? 'Ya — Rp'.number_format($student->fee, 0, ',', '.') : 'Tidak ('.$student->revenue_exclusion_reason.')' }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Kelengkapan dokumen</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $student->doc_percent }}% — {{ $student->doc_status_label }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Status penanda</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $student->mark ? 'Ditandai oleh '.($student->mark->user->name ?? '-').' ('.$student->mark->created_at->translatedFormat('d M Y').')' : 'Tidak ditandai' }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Dibuat</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $student->created_at->translatedFormat('d F Y H:i') }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Terakhir diperbarui</dt><dd class="mt-1 text-sm font-medium text-slate-900">{{ $student->updated_at->translatedFormat('d F Y H:i') }}</dd></div>
            <div class="sm:col-span-2 lg:col-span-3"><dt class="text-xs font-medium uppercase text-slate-500">Catatan administrasi</dt><dd class="mt-1 whitespace-pre-line text-sm font-medium text-slate-900">{{ $fmt($student->catatan) }}</dd></div>
        </dl>
    </div>

    {{-- Dokumen --}}
    <div x-cloak x-show="tab === 'dokumen'" class="card">
        <div class="card-header">
            <h2 class="card-title">Dokumen Persyaratan</h2>
            <p class="text-sm text-slate-500">Format PDF/JPG/PNG, maks. {{ config('pokjar.upload.max_kb') / 1024 }} MB per file.</p>
        </div>
        @if ($errors->hasAny(['file', 'type']))
            <div class="mx-5 mt-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                <p class="font-semibold">Dokumen gagal diunggah:</p>
                <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </div>
        @endif
        <ul class="divide-y divide-slate-100">
            @foreach (config('pokjar.documents') as $type => $cfg)
                @php $doc = $docs->get($type); @endphp
                <li class="flex flex-col gap-3 p-5 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $doc ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-400' }}"><x-icon name="document" /></span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">{{ $cfg['label'] }}
                                @if (! $cfg['required'])<span class="ml-1 text-xs font-normal text-slate-500">(opsional)</span>@endif</p>
                            @if ($doc)
                                <p class="truncate text-xs text-slate-500">{{ $doc->original_name }} · {{ $doc->human_size }} · diunggah {{ $doc->updated_at->translatedFormat('d M Y H:i') }}</p>
                                <span class="badge-green mt-1">Tersedia</span>
                            @else
                                <span class="badge-red mt-1">Belum tersedia</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($doc)
                            <a href="{{ route('documents.view', $doc) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="eye" class="h-4 w-4" /> Lihat</a>
                            <a href="{{ route('documents.download', $doc) }}" class="btn-secondary btn-sm"><x-icon name="download" class="h-4 w-4" /> Unduh</a>
                        @endif
                        <form method="POST" action="{{ route('students.documents.store', $student) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2" x-data="{ name: '' }">
                            @csrf
                            <input type="hidden" name="type" value="{{ $type }}">
                            <label class="btn-secondary btn-sm cursor-pointer">
                                <x-icon name="upload" class="h-4 w-4" /> <span x-text="name || '{{ $doc ? 'Pilih file pengganti' : 'Pilih file' }}'" class="max-w-[10rem] truncate"></span>
                                <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="sr-only" required
                                       @change="name = $event.target.files[0]?.name ?? ''">
                            </label>
                            <button type="submit" class="btn-primary btn-sm" x-bind:disabled="!name"><x-icon name="check" class="h-4 w-4" /> {{ $doc ? 'Ganti' : 'Unggah' }}</button>
                        </form>
                        @if ($doc && $isAdmin)
                            <form method="POST" action="{{ route('documents.destroy', $doc) }}" data-confirm="Hapus dokumen {{ $cfg['label'] }}? File akan dihapus permanen." data-confirm-title="Hapus dokumen" data-confirm-button="Ya, hapus">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-icon hover:!text-red-600" title="Hapus dokumen" aria-label="Hapus dokumen"><x-icon name="trash" class="h-4 w-4" /></button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Riwayat --}}
    <div x-cloak x-show="tab === 'riwayat'" class="card">
        @if ($student->histories->isEmpty())
            <x-empty-state title="Belum ada riwayat kenaikan kelas" icon="trend-up" />
        @else
            <div class="table-wrap">
                <table class="table-base">
                    <thead><tr><th>Tanggal</th><th>Proses</th><th>Dari</th><th>Ke</th><th>Tahun ajaran</th><th>Diproses oleh</th></tr></thead>
                    <tbody>
                    @foreach ($student->histories as $h)
                        <tr>
                            <td class="whitespace-nowrap">{{ $h->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td><span class="{{ $h->tipe === 'lulus' ? 'badge-blue' : 'badge-green' }}">{{ $h->tipe === 'lulus' ? 'Lulus' : 'Naik kelas' }}</span></td>
                            <td>Paket {{ $h->dari_paket }} · Kelas {{ $h->dari_kelas }}</td>
                            <td>{{ $h->tipe === 'lulus' ? 'LULUS' : 'Paket '.$h->ke_paket.' · Kelas '.$h->ke_kelas }}</td>
                            <td>{{ $h->tahun_ajaran ?: '—' }}</td>
                            <td>{{ $h->processor->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection