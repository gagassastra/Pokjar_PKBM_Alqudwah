@extends('layouts.app')
@section('title', 'Akun Saya')
@section('content')
<x-page-header title="Akun Saya" subtitle="Informasi akun dan pengubahan password." />
<div class="grid max-w-4xl gap-6 md:grid-cols-2">
    <div class="card">
        <div class="card-header"><h2 class="card-title">Informasi Akun</h2></div>
        <dl class="space-y-4 p-5 text-sm">
            <div><dt class="text-xs font-medium uppercase text-slate-500">Nama</dt><dd class="font-medium">{{ auth()->user()->name }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Username</dt><dd class="font-medium">{{ auth()->user()->username }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Email</dt><dd class="font-medium">{{ auth()->user()->email }}</dd></div>
            <div><dt class="text-xs font-medium uppercase text-slate-500">Hak akses</dt><dd class="font-medium">{{ auth()->user()->role_label }}</dd></div>
        </dl>
    </div>
    <form method="POST" action="{{ route('profile.password') }}" class="card">
        @csrf @method('PUT')
        <div class="card-header"><h2 class="card-title">Ubah Password</h2></div>
        <div class="card-body space-y-4">
            <x-input name="current_password" type="password" label="Password saat ini" required autocomplete="current-password" />
            <x-input name="password" type="password" label="Password baru" required autocomplete="new-password" hint="Minimal 8 karakter, huruf dan angka." />
            <x-input name="password_confirmation" type="password" label="Konfirmasi password baru" required autocomplete="new-password" />
            <button type="submit" class="btn-primary"><x-icon name="check" class="h-4 w-4" /> Simpan Password</button>
        </div>
    </form>
</div>
@endsection