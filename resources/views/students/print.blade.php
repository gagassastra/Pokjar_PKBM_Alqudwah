<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Siswa — {{ $student->nama }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: {{ ($pdf ?? false) ? 'DejaVu Sans' : "'Segoe UI', Arial" }}, sans-serif; color: #111827; font-size: {{ ($pdf ?? false) ? '10.5px' : '12.5px' }}; margin: 0; {{ ($pdf ?? false) ? '' : 'padding: 16px;' }} }
        table { width: 100%; border-collapse: collapse; }
        .kop { border-bottom: 3px double #112347; margin-bottom: 14px; }
        .kop td { border: 0; padding: 0 0 8px; vertical-align: middle; }
        .kop .logo { width: 88px; }
        .kop img { width: 76px; height: 76px; }
        .kop h1 { margin: 0; font-size: {{ ($pdf ?? false) ? '16px' : '18px' }}; color: #112347; letter-spacing: .5px; }
        .kop p { margin: 2px 0 0; color: #4b5563; font-size: {{ ($pdf ?? false) ? '10px' : '12px' }}; }
        h2 { font-size: {{ ($pdf ?? false) ? '12px' : '14px' }}; margin: 14px 0 6px; color: #112347; border-left: 4px solid #1b3562; padding-left: 8px; }
        table.data td, table.data th { border: 1px solid #d1d5db; padding: 5px 8px; vertical-align: top; text-align: left; }
        table.data th { background: #f3f4f6; width: 32%; font-weight: 600; }
        table.grid th { width: auto; background: #1b3562; color: #fff; border-color: #1b3562; }
        table.sign { width: 100%; margin-top: 28px; page-break-inside: avoid; }
        table.sign td { border: 0; width: 60%; }
        table.sign td.right { width: 40%; text-align: center; }
        .space { height: 64px; }
        .bar { margin-bottom: 12px; }
        .btn { padding: 7px 14px; border: 0; border-radius: 6px; background: #1b3562; color: #fff; cursor: pointer; font-size: 13px; }
        @media print { .bar { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
@php $fmt = fn ($v) => filled($v) ? $v : '-'; @endphp
@unless ($pdf ?? false)
<div class="bar"><button class="btn" onclick="window.print()">Cetak</button> <button class="btn" style="background:#6b7280" onclick="window.close()">Tutup</button></div>
@endunless

<table class="kop">
    <tr>
        <td class="logo"><img src="{{ $logo ?? asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH"></td>
        <td>
            <h1>{{ config('pokjar.institution') }}</h1>
            <p>{{ config('pokjar.name') }} — {{ config('pokjar.tagline') }}</p>
            @if (config('pokjar.address'))<p>{{ config('pokjar.address') }}</p>@endif
        </td>
    </tr>
</table>

<h1 style="font-size:{{ ($pdf ?? false) ? '14px' : '16px' }};text-align:center;margin:0 0 4px">DATA SISWA</h1>
<p style="text-align:center;margin:0 0 10px;color:#6b7280">Dicetak pada {{ now()->translatedFormat('d F Y H:i') }}</p>

<h2>A. Identitas Siswa</h2>
<table class="data">
    <tr><th>Nama lengkap</th><td>{{ $student->nama }}</td></tr>
    <tr><th>NIS / Nomor induk</th><td>{{ $fmt($student->nis) }}</td></tr>
    <tr><th>NISN</th><td>{{ $fmt($student->nisn) }}</td></tr>
    <tr><th>NIK</th><td>{{ $fmt($student->nik) }}</td></tr>
    <tr><th>Jenis kelamin</th><td>{{ $student->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</td></tr>
    <tr><th>Tempat, tanggal lahir</th><td>{{ $fmt($student->tempat_lahir) }}, {{ $student->tanggal_lahir ? $student->tanggal_lahir->translatedFormat('d F Y').' ('.$student->age.' tahun)' : '-' }}</td></tr>
    <tr><th>Alamat</th><td>{{ $fmt($student->alamat) }}</td></tr>
    <tr><th>Nomor telepon</th><td>{{ $fmt($student->telepon) }}</td></tr>
    <tr><th>Nama ayah</th><td>{{ $fmt($student->nama_ayah) }}</td></tr>
    <tr><th>Nama ibu</th><td>{{ $fmt($student->nama_ibu) }}</td></tr>
    <tr><th>Nama wali</th><td>{{ $fmt($student->nama_wali) }}</td></tr>
</table>

<h2>B. Informasi Pendidikan</h2>
<table class="data">
    <tr><th>Paket / Kelas</th><td>Paket {{ $student->paket }} / Kelas {{ $student->kelas }}</td></tr>
    <tr><th>Tahun ajaran</th><td>{{ $fmt($student->tahun_ajaran) }}</td></tr>
    <tr><th>Status</th><td>{{ $student->status_label }}@if($student->tahun_lulus) (lulus {{ $student->tahun_lulus }})@endif</td></tr>
    <tr><th>Asal sekolah</th><td>{{ $fmt($student->asal_sekolah) }}</td></tr>
</table>

<h2>C. Informasi Administrasi</h2>
<table class="data">
    <tr><th>Biaya paket</th><td>Rp{{ number_format(config('pokjar.fees.'.$student->paket), 0, ',', '.') }} ({{ $student->isRevenueEligible() ? 'dihitung' : 'tidak dihitung — '.$student->revenue_exclusion_reason }})</td></tr>
    <tr><th>Kelengkapan dokumen</th><td>{{ $student->doc_percent }}% — {{ $student->doc_status_label }}</td></tr>
    <tr><th>Catatan</th><td>{{ $fmt($student->catatan) }}</td></tr>
</table>

<h2>Daftar Dokumen</h2>
<table class="data grid">
    <tr><th>Dokumen</th><th>Status</th></tr>
    @foreach (config('pokjar.documents') as $type => $cfg)
        <tr><td>{{ $cfg['label'] }}{{ $cfg['required'] ? '' : ' (opsional)' }}</td><td>{{ $student->documents->firstWhere('type', $type) ? 'Tersedia' : 'Belum tersedia' }}</td></tr>
    @endforeach
</table>

@if ($student->histories->isNotEmpty())
<h2>Riwayat Kenaikan Kelas</h2>
<table class="data grid">
    <tr><th>Tanggal</th><th>Dari</th><th>Ke</th><th>Tahun ajaran</th></tr>
    @foreach ($student->histories as $h)
        <tr><td>{{ $h->created_at->translatedFormat('d M Y') }}</td><td>Paket {{ $h->dari_paket }} Kelas {{ $h->dari_kelas }}</td>
            <td>{{ $h->tipe === 'lulus' ? 'LULUS' : 'Paket '.$h->ke_paket.' Kelas '.$h->ke_kelas }}</td><td>{{ $h->tahun_ajaran ?: '-' }}</td></tr>
    @endforeach
</table>
@endif

<table class="sign">
    <tr>
        <td></td>
        <td class="right">
            {{ config('pokjar.city') ? config('pokjar.city').', ' : '' }}{{ now()->translatedFormat('d F Y') }}<br>{{ config('pokjar.head_title') }}
            <div class="space"></div>
            <strong>{{ config('pokjar.head_name') ?: '( ............................ )' }}</strong>
        </td>
    </tr>
</table>
</body>
</html>
