@props(['status'])
@php
    $map = ['aktif' => ['badge-green', 'Aktif'], 'lulus' => ['badge-blue', 'Lulus'], 'nonaktif' => ['badge-gray', 'Nonaktif']];
    [$class, $label] = $map[$status] ?? ['badge-gray', ucfirst($status)];
@endphp
<span class="{{ $class }}">{{ $label }}</span>