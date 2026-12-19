<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $report['title'] }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: {{ $pdf ? 'DejaVu Sans' : "'Segoe UI', Arial" }}, sans-serif; color: #111827; font-size: {{ $pdf ? '9px' : '11.5px' }}; margin: 0; {{ $pdf ? '' : 'padding: 16px;' }} }
        table { width: 100%; border-collapse: collapse; }
        .kop { border-bottom: 3px double #112347; margin-bottom: 12px; }
        .kop td { border: 0; padding: 0 0 8px; vertical-align: middle; }
        .kop .logo { width: 84px; }
        .kop img { width: 74px; height: 74px; }
        .kop h1 { margin: 0; font-size: {{ $pdf ? '15px' : '18px' }}; color: #112347; letter-spacing: .5px; }
        .kop p { margin: 2px 0 0; color: #4b5563; font-size: {{ $pdf ? '9px' : '11.5px' }}; }
        .title { text-align: center; margin: 4px 0 2px; font-size: {{ $pdf ? '13px' : '15px' }}; font-weight: bold; text-transform: uppercase; }
        .meta { text-align: center; color: #4b5563; margin-bottom: 10px; }
        table.data th { background: #1b3562; color: #fff; border: 1px solid #1b3562; padding: 5px 6px; text-align: left; }
        table.data td { border: 1px solid #9ca3af; padding: 4px 6px; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #f3f4f6; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        .summary { width: auto; margin-top: 10px; }
        .summary td { border: 1px solid #d1d5db; padding: 4px 10px; }
        .summary td:first-child { background: #f3f4f6; font-weight: bold; }
        .sign { width: 100%; margin-top: 28px; page-break-inside: avoid; }
        .sign td { border: 0; width: 60%; }
        .sign td.right { width: 40%; text-align: center; }
        .space { height: 60px; }
        .bar { margin-bottom: 12px; }
        .btn { padding: 7px 14px; border: 0; border-radius: 6px; background: #1b3562; color: #fff; cursor: pointer; font-size: 13px; }
        @media print { .bar { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
@unless ($pdf)
    <div class="bar"><button class="btn" onclick="window.print()">Cetak</button> <button class="btn" style="background:#6b7280" onclick="window.close()">Tutup</button></div>
@endunless

<table class="kop">
    <tr>
        <td class="logo"><img src="{{ $logo }}" alt="Logo PKBM AL-QUDWAH"></td>
        <td>
            <h1>{{ config('pokjar.institution') }}</h1>
            <p>{{ config('pokjar.name') }} — {{ config('pokjar.tagline') }}</p>
            @if (config('pokjar.address'))<p>{{ config('pokjar.address') }}</p>@endif
        </td>
    </tr>
</table>

<div class="title">{{ $report['title'] }}</div>
<div class="meta">Filter: {{ $report['filter_desc'] }} &nbsp;|&nbsp; Tanggal cetak: {{ now()->translatedFormat('d F Y H:i') }} &nbsp;|&nbsp; Jumlah data: {{ $report['count'] }}</div>

<table class="data">
    <thead><tr>@foreach ($report['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($report['rows'] as $row)
        <tr>@foreach ($row as $i => $cell)<td @if(is_int($cell) && $report['type'] === 'pendapatan' && $i === count($row) - 1) style="text-align:right" @endif>{{ $report['type'] === 'pendapatan' && $i === count($row) - 1 ? number_format($cell, 0, ',', '.') : $cell }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($report['columns']) }}" style="text-align:center;padding:14px">Tidak ada data.</td></tr>
    @endforelse
    </tbody>
</table>

<table class="summary">
    <tr><td>Jumlah data</td><td>{{ $report['count'] }}</td></tr>
    @foreach ($report['summary'] as $label => $value)
        <tr><td>{{ $label }}</td><td>{{ $value }}</td></tr>
    @endforeach
</table>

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
@if ($autoprint)<script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>@endif
</body>
</html>