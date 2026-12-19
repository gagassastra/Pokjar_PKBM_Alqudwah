<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') — {{ config('pokjar.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset(config('pokjar.logo')) }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    @yield('content')
    @include('layouts.partials.overlays')
</body>
</html>