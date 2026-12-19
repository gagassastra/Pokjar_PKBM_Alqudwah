<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} — {{ $title }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center p-6">
    <div class="card w-full max-w-md p-8 text-center">
        <img src="{{ asset(config('pokjar.logo')) }}" alt="Logo PKBM AL-QUDWAH" class="mx-auto h-24 w-24 object-contain">
        <p class="mt-4 text-5xl font-extrabold text-navy-800">{{ $code }}</p>
        <h1 class="mt-2 text-lg font-bold text-slate-900">{{ $title }}</h1>
        <p class="mt-2 text-sm text-slate-600">{{ isset($exception) && $code === '403' && $exception->getMessage()  ? $exception->getMessage() : $text }}</p>
        <div class="mt-6 flex flex-col gap-2 sm:flex-row sm:justify-center">
            <a href="javascript:history.back()" class="btn-secondary">Kembali</a>
            <a href="{{ auth()->check() ? route('dashboard') : route('home') }}" class="btn-primary">{{ auth()->check() ? 'Ke Dashboard' : 'Ke Halaman Utama' }}</a>
        </div>
    </div>
</body>
</html>