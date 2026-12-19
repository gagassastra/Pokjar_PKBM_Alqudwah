{{-- Notifikasi --}}
<div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4">
    @foreach (['success' => ['green', 'check'], 'error' => ['red', 'warning'], 'warning' => ['yellow', 'warning']] as $key => [$color, $icon])
        @if (session($key))
            <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition.opacity role="alert"
                 class="pointer-events-auto flex w-full max-w-md items-start gap-3 rounded-xl border bg-white p-4 shadow-lg
                    {{ $color === 'green' ? 'border-emerald-200' : ($color === 'red' ? 'border-red-200' : 'border-amber-200') }}">
                <span class="mt-0.5 {{ $color === 'green' ? 'text-emerald-600' : ($color === 'red' ? 'text-red-600' : 'text-amber-600') }}"><x-icon :name="$icon" /></span>
                <p class="flex-1 text-sm font-medium text-slate-800">{{ session($key) }}</p>
                <button type="button" class="text-slate-400 hover:text-slate-600" @click="show = false" aria-label="Tutup"><x-icon name="x" class="h-4 w-4" /></button>
            </div>
        @endif
    @endforeach
</div>

{{-- Dialog konfirmasi --}}
<div x-data="confirmDialog" @confirm-open.window="show($event.detail)" @keydown.escape.window="cancel()">
    <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 p-4" role="dialog" aria-modal="true">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" @click.outside="cancel()">
            <div class="flex items-start gap-4">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full" :class="danger ? 'bg-red-100 text-red-600' : 'bg-blue-100 text-blue-600'">
                    <x-icon name="warning" class="h-6 w-6" />
                </span>
                <div>
                    <h3 class="text-base font-semibold text-slate-900" x-text="title"></h3>
                    <p class="mt-1 whitespace-pre-line text-sm text-slate-600" x-text="message"></p>
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" class="btn-secondary" @click="cancel()">Batal</button>
                <button type="button" :class="danger ? 'btn-danger' : 'btn-primary'" @click="accept()" x-text="button"></button>
            </div>
        </div>
    </div>
</div>

{{-- Loading --}}
<div x-data="loadingOverlay" x-cloak x-show="on" x-transition.opacity class="fixed inset-0 z-[80] flex items-center justify-center bg-white/70 backdrop-blur-sm" role="status" aria-live="polite">
    <div class="flex items-center gap-3 rounded-xl bg-white px-5 py-4 shadow-lg ring-1 ring-slate-200">
        <svg class="h-6 w-6 animate-spin text-navy-800" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-20"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
        <span class="text-sm font-medium text-slate-700">Memproses…</span>
    </div>
</div>