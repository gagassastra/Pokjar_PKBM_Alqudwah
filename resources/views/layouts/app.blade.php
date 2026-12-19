<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('pokjar.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset(config('pokjar.logo')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen" x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false">

@php
    $user = auth()->user();
    $nav = [
        ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'home'],
        ['route' => 'students.index', 'match' => 'students.*', 'label' => 'Data Siswa', 'icon' => 'users', 'unless_query' => 'marked'],
        ['route' => 'students.index', 'params' => ['marked' => 1], 'match' => 'students.index', 'label' => 'Siswa Ditandai', 'icon' => 'star', 'only_query' => 'marked'],
        ['route' => 'promotions.index', 'match' => 'promotions.*', 'label' => 'Kenaikan Kelas', 'icon' => 'trend-up', 'admin' => true],
        ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Laporan & Rekap', 'icon' => 'chart'],
        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Manajemen Pengguna', 'icon' => 'key', 'admin' => true],
    ];
@endphp

{{-- Overlay mobile --}}
<div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-30 bg-slate-900/50 lg:hidden" @click="sidebar = false"></div>

{{-- Sidebar --}}
<aside class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-gradient-to-b from-navy-900 to-navy-950 transition-transform duration-200 lg:w-64 lg:translate-x-0"
       :class="{ 'translate-x-0': sidebar }">
    <div class="flex items-center gap-3 border-b border-white/10 px-5 py-5">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white p-1 shadow">
            <img src="{{ asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH" class="h-full w-full object-contain">
        </div>
        <div class="min-w-0 leading-tight">
            <p class="truncate text-sm font-bold tracking-wide text-white">POKJAR AL-QUDWAH</p>
            <p class="truncate text-xs text-navy-200">Paket B &amp; Paket C</p>
        </div>
        <button type="button" class="ml-auto rounded-lg p-1 text-navy-200 hover:bg-white/10 lg:hidden" @click="sidebar = false" aria-label="Tutup menu">
            <x-icon name="x" />
        </button>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
        <p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-navy-300">Menu Utama</p>
        @foreach ($nav as $item)
            @continue(($item['admin'] ?? false) && ! $user->isAdmin())
            @php
                $active = request()->routeIs($item['match']);
                if (isset($item['only_query'])) { $active = $active && request()->boolean($item['only_query']); }
                if (isset($item['unless_query'])) { $active = $active && ! request()->boolean($item['unless_query']); }
            @endphp
            <a href="{{ route($item['route'], $item['params'] ?? []) }}" class="nav-link {{ $active ? 'nav-link-active' : '' }}" @if($active) aria-current="page" @endif>
                <x-icon :name="$item['icon']" />
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="border-t border-white/10 p-4">
        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-lg p-2 hover:bg-white/10">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-500 text-sm font-bold text-white">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-sm font-semibold text-white">{{ $user->name }}</span>
                <span class="block text-xs text-navy-200">{{ $user->role_label }}</span>
            </span>
        </a>
    </div>
</aside>

<div class="lg:pl-64">
    {{-- Header --}}
    <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
        <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" @click="sidebar = true" aria-label="Buka menu">
            <x-icon name="menu" class="h-6 w-6" />
        </button>
        <div class="flex min-w-0 items-center gap-3">
            <img src="{{ asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH" class="h-8 w-8 shrink-0 object-contain sm:h-9 sm:w-9">
            <div class="min-w-0 leading-tight">
                <p class="truncate text-sm font-semibold text-navy-900 sm:text-base">@yield('title', 'Dashboard')</p>
                <p class="hidden truncate text-xs text-slate-500 sm:block">{{ config('pokjar.tagline') }}</p>
            </div>
        </div>

        <div class="ml-auto flex items-center gap-2" x-data="{ menu: false }" @click.outside="menu = false">
            <span class="hidden text-xs text-slate-500 md:block">{{ now()->translatedFormat('l, d F Y') }}</span>
            <div class="relative">
                <button type="button" class="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-slate-100" @click="menu = !menu" :aria-expanded="menu">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-navy-800 text-sm font-bold text-white">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <span class="hidden text-left leading-tight sm:block">
                        <span class="block max-w-[10rem] truncate text-sm font-medium text-slate-800">{{ $user->name }}</span>
                        <span class="block text-xs text-slate-500">{{ $user->role_label }}</span>
                    </span>
                    <x-icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                </button>
                <div x-cloak x-show="menu" x-transition class="absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-slate-700 hover:bg-slate-50"><x-icon name="key" class="h-4 w-4" /> Ubah password</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-red-600 hover:bg-red-50"><x-icon name="logout" class="h-4 w-4" /> Keluar</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-[90rem] px-4 py-6 sm:px-6">
        @yield('content')
    </main>

    <footer class="px-6 pb-6 text-center text-xs text-slate-400">
        &copy; {{ now()->year }} {{ config('pokjar.name') }} — {{ config('pokjar.tagline') }}
    </footer>
</div>

@include('layouts.partials.overlays')
@stack('scripts')
</body>
</html>