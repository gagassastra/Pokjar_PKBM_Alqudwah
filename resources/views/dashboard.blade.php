@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php $isAdmin = auth()->user()->isAdmin(); $rev = $d['revenue']; @endphp

<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-center gap-3.5">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white p-1.5 shadow-sm">
            <img src="{{ asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH" class="h-full w-full object-contain">
        </div>
        <div class="min-w-0">
            <h1 class="truncate text-xl font-bold text-navy-900 sm:text-2xl">{{ config('pokjar.name') }}</h1>
            <p class="truncate text-sm text-slate-500">{{ config('pokjar.tagline') }}</p>
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('students.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Siswa</a>
        <a href="{{ route('reports.index') }}" class="btn-secondary"><x-icon name="chart" class="h-4 w-4" /> Laporan</a>
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Siswa" :value="number_format($d['total'], 0, ',', '.')" icon="users" color="navy" :href="route('students.index')" hint="Seluruh data siswa" />
    <x-stat-card label="Siswa Paket B" :value="number_format($d['paket_b'], 0, ',', '.')" icon="cap" color="blue" :href="route('students.index', ['paket' => 'B'])" hint="Kelas 7, 8, 9" />
    <x-stat-card label="Siswa Paket C" :value="number_format($d['paket_c'], 0, ',', '.')" icon="cap" color="indigo" :href="route('students.index', ['paket' => 'C'])" hint="Kelas 10, 11, 12" />
    <x-stat-card label="Siswa Aktif" :value="number_format($d['aktif'], 0, ',', '.')" icon="check" color="green" :href="route('students.index', ['status' => 'aktif'])" :hint="'Usia < '.\App\Models\Student::revenueMaxAge().' th masuk pendapatan'" />
    <x-stat-card label="Siswa Lulus" :value="number_format($d['lulus'], 0, ',', '.')" icon="cap" color="blue" :href="route('students.index', ['status' => 'lulus'])" hint="Riwayat tetap tersimpan" />
    <x-stat-card label="Dokumen Belum Lengkap" :value="number_format($d['doc_incomplete'], 0, ',', '.')" icon="document" color="yellow" :href="route('students.index', ['doc' => 'kurang'])" hint="Siswa dengan dokumen kurang" />
    <x-stat-card label="Siswa Ditandai" :value="number_format($d['marked_count'], 0, ',', '.')" icon="star" color="yellow" :href="route('students.index', ['marked' => 1])" hint="Penanda tersimpan di database" />
    @if ($isAdmin)
        <x-stat-card label="Total Pendapatan" :value="'Rp'.number_format($rev['total'], 0, ',', '.')" icon="money" color="green" :hint="'Usia < '.\App\Models\Student::revenueMaxAge().' th · B: Rp'.number_format($rev['pendapatan_b'], 0, ',', '.').' · C: Rp'.number_format($rev['pendapatan_c'], 0, ',', '.')" />
    @else
        <x-stat-card label="Siswa Nonaktif" :value="number_format($d['nonaktif'], 0, ',', '.')" icon="users" color="red" :href="route('students.index', ['status' => 'nonaktif'])" hint="Tidak dihitung aktif" />
    @endif
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="card-header"><h2 class="card-title">Jumlah Siswa Berdasarkan Kelas</h2></div>
        <div class="card-body"><div class="h-72"><canvas id="chartKelas"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Paket B dan Paket C</h2></div>
        <div class="card-body"><div class="h-72"><canvas id="chartPaket"></canvas></div></div>
    </div>
    <div class="card">
        <div class="card-header"><h2 class="card-title">Siswa Aktif vs Lulus</h2></div>
        <div class="card-body"><div class="h-64"><canvas id="chartStatus"></canvas></div></div>
    </div>
    <div class="card lg:col-span-2">
        <div class="card-header"><h2 class="card-title">Statistik Siswa per Tahun Ajaran</h2></div>
        <div class="card-body">
            @if ($d['by_year']->isEmpty())
                <x-empty-state title="Belum ada data tahun ajaran" icon="chart" />
            @else
                <div class="h-64"><canvas id="chartYear"></canvas></div>
            @endif
        </div>
    </div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    {{-- Ringkasan per kelas --}}
    <div class="card">
        <div class="card-header"><h2 class="card-title">Ringkasan Siswa per Kelas</h2></div>
        <div class="table-wrap">
            <table class="table-base">
                <thead><tr><th>Kelas</th><th>Paket</th><th class="text-right">Total</th><th class="text-right">Aktif</th>@if($isAdmin)<th class="text-right">Pendapatan</th>@endif</tr></thead>
                <tbody>
                @foreach ($d['kelas_rows'] as $r)
                    <tr>
                        <td class="font-medium"><a class="text-navy-800 hover:underline" href="{{ route('students.index', ['kelas' => $r['kelas']]) }}">Kelas {{ $r['kelas'] }}</a></td>
                        <td><span class="badge-navy">Paket {{ $r['paket'] }}</span></td>
                        <td class="text-right">{{ $r['total'] }}</td>
                        <td class="text-right">{{ $r['aktif'] }}</td>
                        @if($isAdmin)<td class="text-right">Rp{{ number_format($r['pendapatan'], 0, ',', '.') }}</td>@endif
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Siswa terbaru --}}
    <div class="card">
        <div class="card-header"><h2 class="card-title">Data Siswa Terbaru</h2><a href="{{ route('students.index') }}" class="text-sm font-medium text-blue-600 hover:underline">Lihat semua</a></div>
        @if ($d['latest']->isEmpty())
            <x-empty-state title="Belum ada data siswa" text="Mulai dengan menambahkan siswa pertama.">
                <a href="{{ route('students.create') }}" class="btn-primary mt-4"><x-icon name="plus" class="h-4 w-4" /> Tambah Siswa</a>
            </x-empty-state>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($d['latest'] as $s)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('students.show', $s) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-blue-600">{{ $s->nama }}</a>
                            <p class="text-xs text-slate-500">Paket {{ $s->paket }} · Kelas {{ $s->kelas }} · {{ $s->created_at->diffForHumans() }}</p>
                        </div>
                        <x-status-badge :status="$s->status" />
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Dokumen belum lengkap --}}
    <div class="card">
        <div class="card-header"><h2 class="card-title">Dokumen Belum Lengkap</h2><a href="{{ route('students.index', ['doc' => 'kurang']) }}" class="text-sm font-medium text-blue-600 hover:underline">Lihat semua</a></div>
        @if ($d['incomplete_list']->isEmpty())
            <x-empty-state title="Semua dokumen siswa sudah lengkap" icon="check" />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($d['incomplete_list'] as $s)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('students.show', ['student' => $s, 'tab' => 'dokumen']) }}" class="block truncate text-sm font-semibold text-slate-900 hover:text-blue-600">{{ $s->nama }}</a>
                            <p class="text-xs text-slate-500">Paket {{ $s->paket }} · Kelas {{ $s->kelas }}</p>
                        </div>
                        <x-doc-badge :student="$s" :bar="false" />
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Siswa ditandai --}}
    <div class="card">
        <div class="card-header"><h2 class="card-title">Siswa yang Ditandai</h2><a href="{{ route('students.index', ['marked' => 1]) }}" class="text-sm font-medium text-blue-600 hover:underline">Lihat semua</a></div>
        @if ($d['marked_list']->isEmpty())
            <x-empty-state title="Belum ada siswa yang ditandai" icon="star" />
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($d['marked_list'] as $s)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="flex min-w-0 items-center gap-2">
                            <x-icon name="star" filled class="h-4 w-4 shrink-0 text-amber-400" />
                            <a href="{{ route('students.show', $s) }}" class="truncate text-sm font-semibold text-slate-900 hover:text-blue-600">{{ $s->nama }}</a>
                        </div>
                        <span class="text-xs text-slate-500">Paket {{ $s->paket }} · Kelas {{ $s->kelas }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const navy = '#1b3562', blue = '#3b82f6', green = '#10b981', amber = '#f59e0b', grey = '#94a3b8';
    const kelas = @json($d['kelas_rows']);
    const opts = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } };
    const ticks = { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } };

    new Chart(document.getElementById('chartKelas'), {
        type: 'bar',
        data: {
            labels: kelas.map(r => 'Kelas ' + r.kelas),
            datasets: [
                { label: 'Total', data: kelas.map(r => r.total), backgroundColor: navy, borderRadius: 6 },
                { label: 'Aktif', data: kelas.map(r => r.aktif), backgroundColor: green, borderRadius: 6 },
            ],
        },
        options: { ...opts, ...ticks },
    });
    new Chart(document.getElementById('chartPaket'), {
        type: 'doughnut',
        data: { labels: ['Paket B', 'Paket C'], datasets: [{ data: [{{ $d['paket_b'] }}, {{ $d['paket_c'] }}], backgroundColor: [blue, navy], borderWidth: 0 }] },
        options: { ...opts, cutout: '62%' },
    });
    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: { labels: ['Aktif', 'Lulus', 'Nonaktif'], datasets: [{ data: [{{ $d['aktif'] }}, {{ $d['lulus'] }}, {{ $d['nonaktif'] }}], backgroundColor: [green, blue, grey], borderWidth: 0 }] },
        options: { ...opts, cutout: '62%' },
    });
    @if ($d['by_year']->isNotEmpty())
    new Chart(document.getElementById('chartYear'), {
        type: 'bar',
        data: { labels: @json($d['by_year']->keys()), datasets: [{ label: 'Jumlah siswa', data: @json($d['by_year']->values()), backgroundColor: blue, borderRadius: 6 }] },
        options: { ...opts, ...ticks },
    });
    @endif
});
</script>
@endpush