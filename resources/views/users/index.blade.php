@extends('layouts.app')
@section('title', 'Manajemen Pengguna')
@section('content')
<x-page-header title="Manajemen Pengguna" subtitle="Kelola akun, hak akses, dan status pengguna.">
    <x-slot:actions>
        <a href="{{ route('users.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna</a>
    </x-slot:actions>
</x-page-header>

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
        <p class="font-semibold">Terjadi kesalahan validasi:</p>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="card">
    <form method="GET" action="{{ route('users.index') }}" class="flex flex-col gap-2 border-b border-slate-100 p-4 sm:flex-row" data-no-loading>
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama, username, atau email…" class="input sm:max-w-sm">
        <button type="submit" class="btn-primary"><x-icon name="search" class="h-4 w-4" /> Cari</button>
        @if (request('q'))<a href="{{ route('users.index') }}" class="btn-secondary">Reset</a>@endif
    </form>
    <div class="table-wrap">
        <table class="table-base">
            <thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Hak akses</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr x-data="{ reset: false }">
                    <td class="font-semibold text-slate-900">{{ $u->name }} @if ($u->id === auth()->id())<span class="badge-gray ml-1">Anda</span>@endif</td>
                    <td>{{ $u->username }}</td>
                    <td>{{ $u->email }}</td>
                    <td><span class="{{ $u->role === 'admin' ? 'badge-navy' : 'badge-blue' }}">{{ $u->role_label }}</span></td>
                    <td><span class="{{ $u->is_active ? 'badge-green' : 'badge-red' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td>
                        <div class="flex items-center justify-end gap-0.5">
                            <a href="{{ route('users.edit', $u) }}" class="btn-icon" title="Edit" aria-label="Edit"><x-icon name="pencil" class="h-4 w-4" /></a>
                            <button type="button" class="btn-icon" title="Reset password" aria-label="Reset password" @click="reset = true"><x-icon name="key" class="h-4 w-4" /></button>
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.toggle', $u) }}" data-confirm="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun &quot;{{ $u->name }}&quot;?" data-confirm-title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun" data-confirm-danger="{{ $u->is_active ? 'true' : 'false' }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn-icon" title="{{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}" aria-label="Aktif/nonaktif"><x-icon :name="$u->is_active ? 'x' : 'check'" class="h-4 w-4" /></button>
                                </form>
                                <form method="POST" action="{{ route('users.destroy', $u) }}" data-confirm="Hapus pengguna &quot;{{ $u->name }}&quot;? Tindakan ini tidak dapat dibatalkan." data-confirm-title="Hapus pengguna" data-confirm-button="Ya, hapus">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon hover:!text-red-600" title="Hapus" aria-label="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                                </form>
                            @endif
                        </div>

                        {{-- Modal reset password --}}
                        <template x-teleport="body">
                            <div x-cloak x-show="reset" x-transition.opacity class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 p-4" @keydown.escape.window="reset = false">
                                <form method="POST" action="{{ route('users.reset-password', $u) }}" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" @click.outside="reset = false">
                                    @csrf @method('PUT')
                                    <h3 class="text-base font-semibold text-slate-900">Reset password — {{ $u->name }}</h3>
                                    <div class="mt-4 space-y-3">
                                        <div><label class="label">Password baru</label><input type="password" name="password" required minlength="8" autocomplete="new-password" class="input"></div>
                                        <div><label class="label">Konfirmasi password</label><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="input"></div>
                                        <p class="help">Minimal 8 karakter, mengandung huruf dan angka.</p>
                                    </div>
                                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                        <button type="button" class="btn-secondary" @click="reset = false">Batal</button>
                                        <button type="submit" class="btn-primary">Simpan Password</button>
                                    </div>
                                </form>
                            </div>
                        </template>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state title="Pengguna tidak ditemukan" icon="users" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())<div class="border-t border-slate-100 p-4">{{ $users->links() }}</div>@endif
</div>
@endsection