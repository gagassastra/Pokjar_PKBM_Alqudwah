@extends('layouts.app')
@section('title', request()->boolean('marked') ? 'Siswa Ditandai' : 'Data Siswa')
@section('content')
@php
    $isAdmin = auth()->user()->isAdmin();
    $sortLink = function (string $col, string $label) use ($sort, $dir) {
        $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
        $url = request()->fullUrlWithQuery(['sort' => $col, 'dir' => $nextDir, 'page' => null]);
        $arrow = $sort === $col ? ($dir === 'asc' ? '↑' : '↓') : '';
        return new \Illuminate\Support\HtmlString('<a href="'.e($url).'" class="inline-flex items-center gap-1 hover:text-navy-800">'.e($label).' <span class="text-blue-600">'.$arrow.'</span></a>');
    };
    $hasFilter = request()->hasAny(['q', 'paket', 'kelas', 'status', 'doc', 'tahun_ajaran', 'marked']);
    $exportQuery = array_filter(
        request()->only(['q', 'paket', 'kelas', 'status', 'doc', 'tahun_ajaran', 'marked', 'sort', 'dir']),
        fn ($v) => filled($v)
    );
@endphp

<x-page-header :title="request()->boolean('marked') ? 'Siswa Ditandai' : 'Data Siswa'" subtitle="Kelola identitas, pendidikan, dan administrasi siswa.">
    <x-slot:actions>
        <a href="{{ route('reports.index') }}" class="btn-secondary"><x-icon name="chart" class="h-4 w-4" /> Laporan</a>
        @if ($isAdmin)
            <a href="{{ route('students.export', $exportQuery) }}" class="btn-success" title="Export data siswa sesuai filter aktif ke Excel"><x-icon name="download" class="h-4 w-4" /> Export Excel</a>
            <a href="{{ route('students.import.form') }}" class="btn-secondary"><x-icon name="upload" class="h-4 w-4" /> Import Excel</a>
        @endif
        <a href="{{ route('students.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Siswa</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" action="{{ route('students.index') }}" class="border-b border-slate-100 p-4" data-no-loading>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-6">
            <div class="sm:col-span-2">
                <label for="q" class="label">Pencarian</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
                    <input id="q" name="q" value="{{ request('q') }}" placeholder="Nama, NIS, NISN, NIK, orang tua, telepon…" class="input pl-9">
                </div>
            </div>
            <div>
                <label for="paket" class="label">Paket</label>
                <select id="paket" name="paket" class="input">
                    <option value="">Semua paket</option>
                    @foreach (['B', 'C'] as $p)<option value="{{ $p }}" @selected(request('paket') === $p)>Paket {{ $p }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="kelas" class="label">Kelas</label>
                <select id="kelas" name="kelas" class="input">
                    <option value="">Semua kelas</option>
                    @foreach (\App\Models\Student::kelasOptions() as $k)<option value="{{ $k }}" @selected((int) request('kelas') === $k)>Kelas {{ $k }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="doc" class="label">Dokumen</label>
                <select id="doc" name="doc" class="input">
                    <option value="">Semua</option>
                    <option value="lengkap" @selected(request('doc') === 'lengkap')>Lengkap</option>
                    <option value="kurang" @selected(request('doc') === 'kurang')>Semua belum lengkap (&lt; 100%)</option>
                    <option value="belum_lengkap" @selected(request('doc') === 'belum_lengkap')>Belum lengkap (sebagian)</option>
                    <option value="belum_tersedia" @selected(request('doc') === 'belum_tersedia')>Belum tersedia (0 dokumen)</option>
                </select>
            </div>
            <div>
                <label for="tahun_ajaran" class="label">Tahun ajaran</label>
                <select id="tahun_ajaran" name="tahun_ajaran" class="input">
                    <option value="">Semua</option>
                    @foreach ($years as $y)<option value="{{ $y }}" @selected(request('tahun_ajaran') === $y)>{{ $y }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="per_page" class="label">Per halaman</label>
                <select id="per_page" name="per_page" class="input">
                    @foreach ([10, 15, 25, 50, 100] as $n)<option value="{{ $n }}" @selected((int) request('per_page', 15) === $n)>{{ $n }}</option>@endforeach
                </select>
            </div>
            <div class="flex items-end">
                <label class="flex items-center gap-2 pb-2 text-sm text-slate-700">
                    <input type="checkbox" name="marked" value="1" @checked(request()->boolean('marked')) class="rounded border-slate-300 text-amber-500 focus:ring-amber-400"> Hanya yang ditandai
                </label>
            </div>
        </div>
        <input type="hidden" name="sort" value="{{ $sort }}"><input type="hidden" name="dir" value="{{ $dir }}">
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="btn-primary"><x-icon name="search" class="h-4 w-4" /> Cari / Terapkan Filter</button>
            @if ($hasFilter)<a href="{{ route('students.index') }}" class="btn-secondary"><x-icon name="refresh" class="h-4 w-4" /> Reset</a>@endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table-base">
            <thead>
                <tr>
                    <th class="w-10"></th>
                    <th>{{ $sortLink('nama', 'Nama') }}</th>
                    <th>{{ $sortLink('nis', 'NIS / NISN') }}</th>
                    <th>{{ $sortLink('paket', 'Paket') }}</th>
                    <th>{{ $sortLink('kelas', 'Kelas') }}</th>
                    <th>{{ $sortLink('tahun_ajaran', 'Tahun Ajaran') }}</th>
                    <th>{{ $sortLink('status', 'Status') }}</th>
                    <th>Dokumen</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($students as $s)
                <tr>
                    <td>
                        <form method="POST" action="{{ route('students.mark', $s) }}" data-no-loading>
                            @csrf
                            <button type="submit" class="btn-icon {{ $s->mark ? 'text-amber-500' : '' }}" title="{{ $s->mark ? 'Batalkan tanda' : 'Tandai siswa' }}" aria-label="{{ $s->mark ? 'Batalkan tanda' : 'Tandai siswa' }}">
                                <x-icon name="star" :filled="(bool) $s->mark" />
                            </button>
                        </form>
                    </td>
                    <td>
                        <a href="{{ route('students.show', $s) }}" class="font-semibold text-slate-900 hover:text-blue-600">{{ $s->nama }}</a>
                        <p class="text-xs text-slate-500">{{ $s->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</p>
                    </td>
                    <td class="whitespace-nowrap text-xs"><span class="block">{{ $s->nis ?: '-' }}</span><span class="text-slate-500">{{ $s->nisn ?: '-' }}</span></td>
                    <td><span class="badge-navy">Paket {{ $s->paket }}</span></td>
                    <td class="whitespace-nowrap">Kelas {{ $s->kelas }}</td>
                    <td class="whitespace-nowrap">{{ $s->tahun_ajaran ?: '-' }}</td>
                    <td><x-status-badge :status="$s->status" /></td>
                    <td><x-doc-badge :student="$s" /></td>
                    <td>
                        <div class="flex items-center justify-end gap-0.5">
                            <a href="{{ route('students.show', $s) }}" class="btn-icon" title="Detail" aria-label="Detail"><x-icon name="eye" class="h-4 w-4" /></a>
                            <a href="{{ route('students.edit', $s) }}" class="btn-icon" title="Edit" aria-label="Edit"><x-icon name="pencil" class="h-4 w-4" /></a>
                            @if ($isAdmin)
                                <form method="POST" action="{{ route('students.destroy', $s) }}" data-confirm="Hapus data siswa &quot;{{ $s->nama }}&quot;? Data tidak akan tampil lagi di daftar." data-confirm-title="Hapus data siswa" data-confirm-button="Ya, hapus">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon hover:!text-red-600" title="Hapus" aria-label="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">
                    <x-empty-state title="Data tidak ditemukan" :text="$hasFilter ? 'Coba ubah kata kunci atau filter pencarian.' : 'Belum ada data siswa. Tambahkan siswa pertama.'" icon="users" />
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($students->hasPages())<div class="border-t border-slate-100 p-4">{{ $students->links() }}</div>
    @else<p class="border-t border-slate-100 px-5 py-3 text-sm text-slate-500">Total {{ $students->total() }} data</p>@endif
</div>
@endsection