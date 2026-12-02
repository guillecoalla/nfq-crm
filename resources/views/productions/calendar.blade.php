@php use App\Support\Catalog; @endphp
<x-app-layout title="Producciones">
    <x-slot name="header"><x-page-title>Producciones</x-page-title></x-slot>
    <x-slot name="actions">
        <div class="tabs flex gap-1 p-1 rounded-lg bg-ink-850 border border-white/10">
            <a href="{{ route('productions.index') }}" class="active">Calendario</a>
            <a href="{{ route('productions.index', ['view' => 'list']) }}">Lista</a>
        </div>
        <a href="{{ route('productions.create') }}" class="btn-primary">+ Nueva producción</a>
    </x-slot>

    <div class="flex items-center gap-3 mb-4">
        <a href="{{ route('productions.index', ['month' => $month->copy()->subMonth()->format('Y-m')]) }}" class="btn-secondary btn-sm">←</a>
        <h2 class="text-lg font-semibold w-44 text-center whitespace-nowrap">{{ ucfirst($month->translatedFormat('F Y')) }}</h2>
        <a href="{{ route('productions.index', ['month' => $month->copy()->addMonth()->format('Y-m')]) }}" class="btn-secondary btn-sm">→</a>
        <a href="{{ route('productions.index') }}" class="btn-ghost btn-sm">Hoy</a>
        <div class="hidden xl:flex flex-wrap gap-3 ml-auto text-xs text-ink-300">
            @foreach ($colors as $k => $c)
                @if ($k !== 'otro')<span class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full" style="background: {{ $c }}"></span>{{ Catalog::SERVICE_TYPES[$k] }}</span>@endif
            @endforeach
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="grid grid-cols-7 border-b border-white/10 text-xs uppercase tracking-wider text-ink-400">
            @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d)<div class="px-2 py-2">{{ $d }}</div>@endforeach
        </div>
        <div class="grid grid-cols-7">
            @foreach ($days as $day)
                @php $isToday = $day['date']->isToday(); @endphp
                <div class="min-h-[110px] border-b border-r border-white/5 p-1.5 {{ $day['inMonth'] ? '' : 'bg-black/30' }} group relative">
                    <div class="flex items-center justify-between mb-1">
                        <span class="text-xs {{ $isToday ? 'h-6 w-6 rounded-full bg-coral text-white flex items-center justify-center font-semibold' : ($day['inMonth'] ? 'text-ink-300' : 'text-ink-500') }}">{{ $day['date']->day }}</span>
                        <a href="{{ route('productions.create', ['date' => $day['date']->format('Y-m-d')]) }}" class="opacity-0 group-hover:opacity-100 text-ink-400 hover:text-white text-sm px-1" title="Nueva producción">+</a>
                    </div>
                    <div class="space-y-1">
                        @foreach ($day['items'] as $p)
                            <a href="{{ route('productions.show', $p) }}" title="{{ $p->title }} · {{ $p->location }}"
                               class="block rounded px-1.5 py-1 text-[11px] leading-tight truncate hover:brightness-125 {{ $p->status === 'cancelada' ? 'line-through opacity-50' : '' }} {{ $p->status === 'planificada' ? 'border border-dashed' : '' }}"
                               style="background: {{ $colors[$p->service_type] ?? '#64748b' }}22; border-color: {{ $colors[$p->service_type] ?? '#64748b' }}; border-left: 3px solid {{ $colors[$p->service_type] ?? '#64748b' }};">
                                @if ($p->starts_at->isSameDay($day['date']))<span class="text-ink-300">{{ $p->starts_at->format('H:i') }}</span>@endif
                                {{ $p->title }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
    <p class="text-xs text-ink-400 mt-2">Borde discontinuo = planificada (sin confirmar). Tachado = cancelada.</p>
</x-app-layout>
