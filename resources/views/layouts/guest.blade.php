<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Enfoque CRM</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-v-white.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
<div class="min-h-screen flex flex-col items-center justify-center px-4 relative overflow-hidden">
    <div class="absolute -top-40 -right-40 h-96 w-96 rounded-full bg-violet/20 blur-3xl"></div>
    <div class="absolute -bottom-40 -left-40 h-96 w-96 rounded-full bg-coral/20 blur-3xl"></div>
    <div class="relative w-full max-w-sm">
        <div class="flex flex-col items-center mb-8">
            <img src="{{ asset('img/logo-white.png') }}" alt="Enfoque Visual" class="h-8">
            <span class="mt-3 text-[10px] font-semibold tracking-[.3em] text-ink-400 uppercase">CRM · Producción</span>
        </div>
        <div class="card p-6">
            {{ $slot }}
        </div>
    </div>
</div>
</body>
</html>
