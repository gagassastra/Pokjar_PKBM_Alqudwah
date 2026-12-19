@props(['student', 'bar' => true])
@php
    $s = $student->doc_status;
    $class = ['lengkap' => 'badge-green', 'belum_lengkap' => 'badge-yellow', 'belum_tersedia' => 'badge-red'][$s];
    $barColor = ['lengkap' => 'bg-emerald-500', 'belum_lengkap' => 'bg-amber-500', 'belum_tersedia' => 'bg-red-400'][$s];
@endphp
<div class="min-w-[7.5rem]">
    <div class="flex items-center justify-between gap-2">
        <span class="{{ $class }}">{{ $student->doc_status_label }}</span>
        <span class="text-xs font-semibold text-slate-600">{{ $student->doc_percent }}%</span>
    </div>
    @if ($bar)
        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $barColor }}" style="width: {{ $student->doc_percent }}%"></div></div>
    @endif
</div>