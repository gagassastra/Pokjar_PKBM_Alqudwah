@props(['label', 'value', 'icon', 'color' => 'navy', 'hint' => null, 'href' => null])
@php
    $colors = [
        'navy' => 'bg-navy-50 text-navy-800', 'blue' => 'bg-blue-50 text-blue-600', 'green' => 'bg-emerald-50 text-emerald-600',
        'yellow' => 'bg-amber-50 text-amber-600', 'red' => 'bg-red-50 text-red-600', 'indigo' => 'bg-indigo-50 text-indigo-600',
    ];
    $tag = $href ? 'a' : 'div';
@endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif class="card flex items-center gap-4 p-5 {{ $href ? 'transition hover:border-blue-300 hover:shadow-md' : '' }}">
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $colors[$color] ?? $colors['navy'] }}"><x-icon :name="$icon" class="h-6 w-6" /></span>
    <div class="min-w-0">
        <p class="truncate text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
        <p class="truncate text-2xl font-bold text-slate-900">{{ $value }}</p>
        @if ($hint)<p class="truncate text-xs text-slate-500">{{ $hint }}</p>@endif
    </div>
</{{ $tag }}>