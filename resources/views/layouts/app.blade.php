<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Enfoque CRM</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo-v-white.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans">
@php
    $nav = [
        ['dashboard', 'Panel', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
        ['opportunities.*', 'Oportunidades', 'M3 4h18l-7 9v6l-4 2v-8L3 4z', 'opportunities.index'],
        ['clients.*', 'Clientes', 'M17 20h5v-2a4 4 0 00-5-3.9M9 20H2v-2a4 4 0 014-4h3a4 4 0 014 4v2zm3-13a4 4 0 11-8 0 4 4 0 018 0zm7 1a3 3 0 11-6 0 3 3 0 016 0z', 'clients.index'],
        ['quotes.*', 'Presupuestos', 'M9 12h6m-6 4h6M7 3h7l5 5v12a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z', 'quotes.index'],
        ['invoices.*', 'Facturas', 'M9 14l2 2 4-4M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2V3z', 'invoices.index'],
        ['productions.*', 'Producciones', 'M8 7V3m8 4V3M4 11h16M5 5h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V6a1 1 0 011-1z', 'productions.index'],
        ['crew.*', 'Equipo técnico', 'M15 10l4.55-2.28A1 1 0 0121 8.62v6.76a1 1 0 01-1.45.9L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z', 'crew.index'],
        ['equipment.*', 'Material', 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'equipment.index'],
    ];
    if (auth()->user()->isAdmin()) {
        $nav[] = ['users.*', 'Usuarios', 'M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-3a7.4 7.4 0 00-.1-1.2l2-1.6-2-3.4-2.4 1a7.4 7.4 0 00-2-1.2L14.5 3h-5l-.4 2.6a7.4 7.4 0 00-2 1.2l-2.4-1-2 3.4 2 1.6a7.4 7.4 0 000 2.4l-2 1.6 2 3.4 2.4-1a7.4 7.4 0 002 1.2l.4 2.6h5l.4-2.6a7.4 7.4 0 002-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z', 'users.index'];
    }
@endphp
<div x-data="{ open: false }" class="min-h-screen lg:flex">
    {{-- Sidebar --}}
    <aside :class="open && '!translate-x-0'"
           class="fixed inset-y-0 left-0 z-40 w-64 bg-ink-900 border-r border-white/10 flex flex-col transition-transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen">
        <div class="px-5 h-16 flex items-center border-b border-white/10">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <img src="{{ asset('img/logo-white.png') }}" alt="Enfoque Visual" class="h-6 w-auto">
                <span class="text-[10px] font-semibold tracking-[.2em] text-ink-400 uppercase mt-0.5">CRM</span>
            </a>
        </div>
        <nav class="flex-1 overflow-y-auto p-3 space-y-0.5">
            @foreach ($nav as $item)
                <a href="{{ route($item[3] ?? $item[0]) }}" class="nav-item {{ request()->routeIs($item[0]) ? 'active' : '' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item[2] }}"/></svg>
                    {{ $item[1] }}
                </a>
            @endforeach
        </nav>
        <div class="p-3 border-t border-white/10">
            <div class="flex items-center gap-3 px-3 py-2">
                <div class="h-8 w-8 rounded-full bg-brand flex items-center justify-center text-xs font-bold">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                <div class="min-w-0 flex-1">
                    <a href="{{ route('profile.edit') }}" class="block text-sm truncate hover:text-coral">{{ auth()->user()->name }}</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="text-xs text-ink-400 hover:text-white">Cerrar sesión</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>
    <div x-show="open" x-cloak @click="open=false" class="fixed inset-0 z-30 bg-black/60 lg:hidden"></div>

    {{-- Main --}}
    <div class="flex-1 min-w-0">
        <header class="lg:hidden sticky top-0 z-20 h-14 flex items-center justify-between px-4 bg-ink-900/90 backdrop-blur border-b border-white/10">
            <button @click="open=true" class="p-2 -ml-2 text-ink-300" aria-label="Menú">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <img src="{{ asset('img/logo-white.png') }}" alt="Enfoque Visual" class="h-5">
            <span class="w-6"></span>
        </header>

        <main class="px-4 sm:px-6 lg:px-8 py-6 max-w-[1500px] mx-auto">
            @isset($header)
                <div class="flex flex-wrap items-start justify-between gap-4 mb-6">
                    <div class="min-w-0">{{ $header }}</div>
                    @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
                </div>
            @endisset

            @if (session('status'))
                <div x-data="{ s: true }" x-show="s" x-init="setTimeout(() => s = false, 5000)" class="mb-4 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-lg border border-coral/40 bg-coral/10 px-4 py-3 text-sm text-coral">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-coral/40 bg-coral/10 px-4 py-3 text-sm text-coral">
                    Revisa el formulario: {{ $errors->first() }}@if ($errors->count() > 1) (y {{ $errors->count() - 1 }} error(es) más)@endif
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
