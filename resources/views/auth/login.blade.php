@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<div class="grid min-h-screen lg:grid-cols-2">
    {{-- Panel identitas --}}
    <div class="relative hidden flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-navy-900 via-navy-800 to-navy-950 p-12 text-center text-white lg:flex">
        <div class="absolute -left-24 -top-24 h-72 w-72 rounded-full bg-blue-500/10"></div>
        <div class="absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-blue-400/10"></div>
        <div class="relative">
            <div class="mx-auto flex h-52 w-52 items-center justify-center rounded-3xl bg-white p-3 shadow-2xl">
                <img src="{{ asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH" class="h-full w-full object-contain">
            </div>
            <h1 class="mt-8 text-3xl font-bold tracking-wide">POKJAR AL-QUDWAH</h1>
            <p class="mx-auto mt-3 max-w-sm text-navy-100">Sistem Informasi Pendataan Siswa Paket B dan Paket C</p>
        </div>
    </div>

    {{-- Form --}}
    <div class="flex items-center justify-center bg-slate-50 px-4 py-10 sm:px-8">
        <div class="w-full max-w-md">
            <div class="mb-8 text-center lg:hidden">
                <div class="mx-auto flex h-28 w-28 items-center justify-center rounded-2xl bg-white p-2 shadow">
                    <img src="{{ asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH" class="h-full w-full object-contain">
                </div>
                <h1 class="mt-4 text-xl font-bold text-navy-900">POKJAR AL-QUDWAH</h1>
                <p class="text-sm text-slate-500">Sistem Informasi Pendataan Siswa Paket B dan Paket C</p>
            </div>

            <div class="card p-6 sm:p-8">
                <h2 class="text-xl font-bold text-navy-900">Masuk ke akun Anda</h2>
                <p class="mt-1 text-sm text-slate-500">Gunakan username atau email yang terdaftar.</p>

                <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-5" novalidate>
                    @csrf
                    <div>
                        <label for="login" class="label">Username / Email</label>
                        <input id="login" name="login" type="text" value="{{ old('login') }}" autocomplete="username" autofocus required
                               class="input @error('login') input-error @enderror">
                        @error('login')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <div x-data="{ show: false }">
                        <label for="password" class="label">Password</label>
                        <div class="relative">
                            <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" required
                                   class="input pr-16 @error('password') input-error @enderror">
                            <button type="button" class="absolute inset-y-0 right-0 px-3 text-xs font-medium text-slate-500 hover:text-navy-800" @click="show = !show" x-text="show ? 'Sembunyikan' : 'Tampilkan'"></button>
                        </div>
                        @error('password')<p class="error-text">{{ $message }}</p>@enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-navy-800 focus:ring-navy-500"> Ingat saya
                    </label>
                    <button type="submit" class="btn-primary w-full py-2.5">Masuk</button>
                </form>
                <div class="mt-5 border-t border-slate-100 pt-4 text-center">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-navy-700 hover:text-blue-600 hover:underline">
                        <x-icon name="back" class="h-4 w-4" /> Kembali ke Formulir Pendataan Siswa
                    </a>
                </div>
            </div>
            <p class="mt-6 text-center text-xs text-slate-400">&copy; {{ now()->year }} {{ config('pokjar.name') }}</p>
        </div>
    </div>
</div>
@endsection