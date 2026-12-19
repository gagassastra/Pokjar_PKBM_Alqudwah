@extends('layouts.app')
@section('title', 'Kenaikan Kelas')
@section('content')
@php $totalEligible = collect($summary)->sum('total'); @endphp

<x-page-header title="Kenaikan Kelas" subtitle="Periksa data siswa terlebih dahulu, lalu proses kenaikan kelas secara kolektif." />

<div class="mb-6 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
    <p class="font-semibold">Aturan kenaikan kelas</p>
    <p class="mt-1">Paket B: 7 → 8 → 9 → <strong>Paket C kelas 10</strong>. Paket C: 10 → 11 → 12 → <strong>LULUS</strong>.
        Hanya siswa <strong>aktif</strong> yang diproses. Siswa lulus tidak dihapus, riwayat tetap tersimpan, dan tidak dihitung sebagai siswa aktif.
        Siswa yang sudah diproses untuk tahun ajaran tujuan tidak dapat diproses ulang.</p>
</div>

<div class="card mb-6">
    <form method="GET" action="{{ route('promotions.index') }}" class="flex flex-col gap-3 p-4 sm:flex-row sm:items-end" data-no-loading>
        <div>
            <label for="tahun_ajaran" class="label">Tahun ajaran tujuan</label>
            <input id="tahun_ajaran" name="tahun_ajaran" value="{{ $target }}" pattern="\d{4}/\d{4}" placeholder="2026/2027" class="input sm:w-44">
        </div>
        <div>
            <label for="kelas" class="label">Tampilkan kelas</label>
            <select id="kelas" name="kelas" class="input sm:w-44">
                <option value="">Semua kelas</option>
                @foreach (\App\Models\Student::kelasOptions() as $k)<option value="{{ $k }}" @selected($kelas === $k)>Kelas {{ $k }}</option>@endforeach
            </select>
        </div>
        <button type="submit" class="btn-secondary"><x-icon name="search" class="h-4 w-4" /> Periksa Data</button>
    </form>
</div>

<div class="card mb-6">
    <div class="card-header"><h2 class="card-title">Ringkasan Siswa yang Akan Diproses (→ {{ $target }})</h2></div>
    <div class="table-wrap">
        <table class="table-base">
            <thead><tr><th>Kelas asal</th><th>Paket</th><th class="text-right">Siswa siap diproses</th><th>Hasil proses</th></tr></thead>
            <tbody>
            @foreach ($summary as $r)
                <tr>
                    <td class="font-medium">Kelas {{ $r['kelas'] }}</td>
                    <td><span class="badge-navy">Paket {{ $r['paket'] }}</span></td>
                    <td class="text-right font-semibold">{{ $r['total'] }}</td>
                    <td>@if ($r['tipe'] === 'lulus')<span class="badge-blue">LULUS</span>@else Paket {{ $r['to_paket'] }} · Kelas {{ $r['to_kelas'] }}@if($r['to_paket'] !== $r['paket']) <span class="badge-yellow ml-1">pindah paket</span>@endif @endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<form method="POST" action="{{ route('promotions.store') }}" id="promoForm"
      x-data="{ selected: {{ $students->count() }}, all: true, toggle(v) { document.querySelectorAll('.pick').forEach(c => c.checked = v); this.count(); }, count() { this.selected = document.querySelectorAll('.pick:checked').length; this.all = this.selected === {{ $students->count() }}; } }"
      data-confirm="Proses kenaikan kelas untuk siswa terpilih menuju tahun ajaran {{ $target }}? Siswa kelas 12 akan berstatus LULUS. Pastikan data sudah diperiksa."
      data-confirm-title="Konfirmasi kenaikan kelas" data-confirm-button="Ya, proses sekarang" data-confirm-danger="false">
    @csrf
    <input type="hidden" name="tahun_ajaran" value="{{ $target }}">

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Siswa ({{ $students->count() }})</h2>
            <button type="submit" class="btn-primary" :disabled="selected === 0"><x-icon name="trend-up" class="h-4 w-4" /> Proses Kenaikan Kelas (<span x-text="selected"></span>)</button>
        </div>
        @error('students')<p class="px-5 pt-3 text-sm font-medium text-red-600">{{ $message }}</p>@enderror
        <div class="table-wrap max-h-[32rem] overflow-y-auto">
            <table class="table-base">
                <thead><tr>
                    <th class="w-10"><input type="checkbox" :checked="all" @change="toggle($event.target.checked)" class="rounded border-slate-300" aria-label="Pilih semua"></th>
                    <th>Nama</th><th>Paket</th><th>Kelas</th><th>Tahun ajaran</th><th>Menjadi</th>
                </tr></thead>
                <tbody>
                @forelse ($students as $s)
                    @php [$tp, $tk, $tt] = \App\Services\PromotionService::destination($s->kelas); @endphp
                    <tr>
                        <td><input type="checkbox" name="students[]" value="{{ $s->id }}" checked class="pick rounded border-slate-300" @change="count()"></td>
                        <td class="font-medium"><a href="{{ route('students.show', $s) }}" class="hover:text-blue-600">{{ $s->nama }}</a></td>
                        <td>Paket {{ $s->paket }}</td>
                        <td>Kelas {{ $s->kelas }}</td>
                        <td>{{ $s->tahun_ajaran ?: '—' }}</td>
                        <td>@if ($tt === 'lulus')<span class="badge-blue">LULUS</span>@else Paket {{ $tp }} · Kelas {{ $tk }}@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state title="Tidak ada siswa yang perlu diproses" text="Semua siswa aktif sudah berada di tahun ajaran {{ $target }} atau belum ada data." icon="check" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

<div class="card mt-6">
    <div class="card-header"><h2 class="card-title">Riwayat Proses Terakhir</h2></div>
    @if ($recent->isEmpty())
        <x-empty-state title="Belum ada riwayat kenaikan kelas" icon="trend-up" />
    @else
        <div class="table-wrap">
            <table class="table-base">
                <thead><tr><th>Waktu</th><th>Siswa</th><th>Proses</th><th>Dari</th><th>Ke</th><th>Tahun ajaran</th><th>Oleh</th></tr></thead>
                <tbody>
                @foreach ($recent as $h)
                    <tr>
                        <td class="whitespace-nowrap">{{ $h->created_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="font-medium">{{ $h->student->nama ?? '—' }}</td>
                        <td><span class="{{ $h->tipe === 'lulus' ? 'badge-blue' : 'badge-green' }}">{{ $h->tipe === 'lulus' ? 'Lulus' : 'Naik' }}</span></td>
                        <td>P{{ $h->dari_paket }} · Kelas {{ $h->dari_kelas }}</td>
                        <td>{{ $h->tipe === 'lulus' ? 'LULUS' : 'P'.$h->ke_paket.' · Kelas '.$h->ke_kelas }}</td>
                        <td>{{ $h->tahun_ajaran }}</td>
                        <td>{{ $h->processor->name ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection