@php $existingDocs = $existingDocs ?? collect(); @endphp
<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach (config('pokjar.documents') as $type => $cfg)
        @php
            $existing = $existingDocs->get($type);
            $errKey = "documents.$type";
        @endphp
        <div class="flex flex-col justify-between rounded-xl border {{ $errors->has($errKey) ? 'border-red-300 bg-red-50/40' : 'border-slate-200 bg-slate-50/50' }} p-4"
             x-data="{ fileName: '' }">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <label for="doc_{{ $type }}" class="text-sm font-semibold text-slate-800">{{ $cfg['label'] }}</label>
                    @if ($existing)
                        <span class="badge-green shrink-0">Sudah ada</span>
                    @else
                        <span class="badge-gray shrink-0">Opsional</span>
                    @endif
                </div>
                @if ($existing)
                    <p class="mt-1.5 truncate text-xs text-slate-600" title="{{ $existing->original_name }}">
                        File saat ini: <span class="font-medium">{{ $existing->original_name }}</span> ({{ $existing->human_size }})
                    </p>
                    <div class="mt-1.5 flex items-center gap-3 text-xs">
                        <a href="{{ route('documents.view', $existing) }}" target="_blank" rel="noopener" class="font-medium text-blue-600 hover:underline">Lihat</a>
                        <a href="{{ route('documents.download', $existing) }}" class="font-medium text-slate-600 hover:underline">Unduh</a>
                    </div>
                @endif
            </div>

            <div class="mt-3">
                <input id="doc_{{ $type }}" type="file" name="documents[{{ $type }}]"
                       accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                       x-ref="input"
                       @change="fileName = $event.target.files[0]?.name ?? ''"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:cursor-pointer file:rounded-lg file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-50">
                <div x-cloak x-show="fileName" class="mt-1.5 flex items-center justify-between gap-2 text-xs text-navy-800">
                    <span class="truncate" x-text="'Dipilih: ' + fileName"></span>
                    <button type="button" class="shrink-0 font-medium text-red-600 hover:underline" @click="fileName = ''; $refs.input.value = ''">Batal</button>
                </div>
                @if ($existing && ! $errors->has($errKey))
                    <p class="help">Pilih file baru hanya jika ingin mengganti berkas ini.</p>
                @endif
                @error($errKey)<p class="error-text">{{ $message }}</p>@enderror
            </div>
        </div>
    @endforeach
</div>
