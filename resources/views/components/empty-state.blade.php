@props(['title' => 'Data tidak ditemukan', 'text' => null, 'icon' => 'folder'])
<div class="flex flex-col items-center justify-center px-4 py-12 text-center">
    <span class="flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-icon :name="$icon" class="h-7 w-7" /></span>
    <p class="mt-4 text-sm font-semibold text-slate-700">{{ $title }}</p>
    @if ($text)<p class="mt-1 text-sm text-slate-500">{{ $text }}</p>@endif
    {{ $slot }}
</div>