@extends('layouts.app')
@section('title', 'Laporan & Rekapitulasi')
@section('content')
@php
    $f = $report['filters'];
    $q = array_filter(request()->query(), fn ($v) => filled($v));
    $q['type'] = $report['type'];
    $limit = 500;
    $rows = array_slice($report['rows'], 0, $limit);
    $isMoney = $report['type'] === 'pendapatan';
@endphp

<x-page-header title="Laporan & Rekapitulasi" subtitle="Pilih jenis laporan, terapkan filter, lalu cetak atau ekspor.">
    <x-slot:actions>
        <a href="{{ route('reports.print', $q) }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="printer" class="h-4 w-4" /> Cetak</a>
        <a href="{{ route('reports.pdf', $q) }}" class="btn-danger"><x-icon name="download" class="h-4 w-4" /> Export PDF</a>
        <a href="{{ route('reports.excel', $q) }}" class="btn-success"><x-icon name="download" class="h-4 w-4" /> Export Excel</a>
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" action="{{ route('reports.index') }}" class="border-b border-slate-100 p-4" data-no-loading>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="sm:col-span-2">
                <label for="type" class="label">Jenis laporan</label>
                <select id="type" name="type" class="input">
                    @foreach ($types as $k => $label)<option value="{{ $k }}" @selected($report['type'] === $k)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="paket" class="label">Paket</label>
                <select id="paket" name="paket" class="input"><option value="">Semua</option>
                    @foreach (['B', 'C'] as $p)<option value="{{ $p }}" @selected($f['paket'] === $p)>Paket {{ $p }}</option>@endforeach</select>
            </div>
            <div>
                <label for="kelas" class="label">Kelas</label>
                <select id="kelas" name="kelas" class="input"><option value="">Semua</option>
                    @foreach (\App\Models\Student::kelasOptions() as $k)<option value="{{ $k }}" @selected($f['kelas'] === $k)>Kelas {{ $k }}</option>@endforeach</select>
            </div>
            <div>
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="input"><option value="">Semua</option>
                    @foreach (\App\Models\Student::STATUSES as $k => $v)<option value="{{ $k }}" @selected($f['status'] === $k)>{{ $v }}</option>@endforeach</select>
            </div>
            <div>
                <label for="tahun_ajaran" class="label">Periode (tahun ajaran)</label>
                <select id="tahun_ajaran" name="tahun_ajaran" class="input"><option value="">Semua</option>
                    @foreach ($years as $y)<option value="{{ $y }}" @selected($f['tahun_ajaran'] === $y)>{{ $y }}</option>@endforeach</select>
            </div>
            <div>
                <label for="doc" class="label">Dokumen</label>
                <select id="doc" name="doc" class="input"><option value="">Semua</option>
                    <option value="lengkap" @selected($f['doc'] === 'lengkap')>Lengkap</option>
                    <option value="kurang" @selected($f['doc'] === 'kurang')>Semua belum lengkap (&lt; 100%)</option>
                    <option value="belum_lengkap" @selected($f['doc'] === 'belum_lengkap')>Belum lengkap (sebagian)</option>
                    <option value="belum_tersedia" @selected($f['doc'] === 'belum_tersedia')>Belum tersedia (0 dokumen)</option></select>
            </div>
            <div>
                <label for="q" class="label">Pencarian</label>
                <input id="q" name="q" value="{{ $f['q'] }}" placeholder="Nama / NIS / NISN…" class="input">
            </div>
        </div>
        <div class="mt-4 flex flex-wrap gap-2">
            <button type="submit" class="btn-primary"><x-icon name="search" class="h-4 w-4" /> Tampilkan Laporan</button>
            <a href="{{ route('reports.index') }}" class="btn-secondary"><x-icon name="refresh" class="h-4 w-4" /> Reset</a>
        </div>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-2 px-5 py-4">
        <div>
            <h2 class="card-title">{{ $report['title'] }}</h2>
            <p class="text-xs text-slate-500">Filter: {{ $report['filter_desc'] }}</p>
        </div>
        <span class="badge-navy">{{ $report['count'] }} data</span>
    </div>

    @if ($report['summary'])
        <div class="grid gap-3 border-t border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($report['summary'] as $label => $value)
                <div class="rounded-lg bg-slate-50 p-3"><p class="text-xs text-slate-500">{{ $label }}</p><p class="mt-0.5 text-sm font-bold text-slate-900">{{ $value }}</p></div>
            @endforeach
        </div>
    @endif

    <div class="table-wrap border-t border-slate-100">
        <table class="table-base">
            <thead><tr>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $i => $cell)
                    <td class="{{ $isMoney && $i === count($row) - 1 ? 'text-right' : '' }}">{{ $isMoney && $i === count($row) - 1 ? number_format($cell, 0, ',', '.') : $cell }}</td>
                @endforeach</tr>
            @empty
                <tr><td colspan="{{ count($report['columns']) }}"><x-empty-state title="Tidak ada data untuk laporan ini" icon="chart" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($report['count'] > $limit)
        <p class="border-t border-slate-100 px-5 py-3 text-sm text-amber-700">Menampilkan {{ $limit }} data pertama di layar. Cetak, PDF, dan Excel memuat seluruh {{ $report['count'] }} data.</p>
    @endif
</div>
@endsection