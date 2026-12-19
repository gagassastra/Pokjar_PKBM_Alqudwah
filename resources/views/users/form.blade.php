@extends('layouts.app')
@php $editing = $user->exists; @endphp
@section('title', $editing ? 'Edit Pengguna' : 'Tambah Pengguna')
@section('content')
<x-page-header :title="$editing ? 'Edit Pengguna' : 'Tambah Pengguna'" :subtitle="$editing ? $user->name : 'Buat akun baru dan tentukan hak akses.'">
    <x-slot:actions><a href="{{ route('users.index') }}" class="btn-secondary"><x-icon name="back" class="h-4 w-4" /> Kembali</a></x-slot:actions>
</x-page-header>

<form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" class="card max-w-3xl">
    @csrf
    @if ($editing) @method('PUT') @endif
    <div class="card-body grid gap-4 sm:grid-cols-2">
        <x-input name="name" label="Nama lengkap" :value="$user->name" required class="sm:col-span-2" maxlength="150" />
        <x-input name="username" label="Username" :value="$user->username" required autocomplete="off" maxlength="50" hint="Huruf, angka, strip, garis bawah." />
        <x-input name="email" type="email" label="Email" :value="$user->email" required maxlength="150" />
        <x-select name="role" label="Hak akses" :options="\App\Models\User::ROLES" :value="$user->role" required />
        <div class="flex items-end">
            <label class="flex items-center gap-2 pb-2 text-sm text-slate-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="rounded border-slate-300 text-navy-800"> Akun aktif
            </label>
        </div>
        <x-input name="password" type="password" :label="$editing ? 'Password baru (opsional)' : 'Password'" :required="! $editing" autocomplete="new-password" hint="Minimal 8 karakter, huruf dan angka." />
        <x-input name="password_confirmation" type="password" label="Konfirmasi password" :required="! $editing" autocomplete="new-password" />
    </div>
    <div class="flex flex-col-reverse gap-2 border-t border-slate-100 p-5 sm:flex-row sm:justify-end">
        <a href="{{ route('users.index') }}" class="btn-secondary">Batal</a>
        <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan</button>
    </div>
</form>
<p class="mt-3 max-w-3xl text-xs text-slate-500">Administrator: akses penuh. Petugas: mengelola data siswa &amp; dokumen, melihat laporan (tanpa hapus data, kenaikan kelas, pengguna, dan laporan pendapatan).</p>
@endsection