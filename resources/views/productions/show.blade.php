@php use App\Support\Catalog; $p = $production; @endphp
<x-app-layout :title="$p->title">
    <x-slot name="header">
        <x-page-title :back="route('productions.index', ['month' => $p->starts_at->format('Y-m')])">{{ $p->title }}</x-page-title>
        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-ink-300">
            <x-badge :status="$p->status">{{ Catalog::PRODUCTION_STATUSES[$p->status] }}</x-badge>
            <span>{{ Catalog::label(Catalog::SERVICE_TYPES, $p->service_type) }}</span>
            @if ($p->client)<span>· <a href="{{ route('clients.show', $p->client) }}" class="hover:text-coral">{{ $p->client->name }}</a></span>@endif
        </div>
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('productions.callsheet', $p) }}" target="_blank" class="btn-secondary">Hoja de servicio</a>
        <a href="{{ route('productions.edit', $p) }}" class="btn-primary">Editar / asignar equipo</a>
    </x-slot>

    @if ($conflicts->isNotEmpty())
        <div class="mb-6 rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
            <div class="font-semibold mb-1">Solapes detectados</div>
            <ul class="list-disc pl-5 space-y-0.5">@foreach ($conflicts as $c)<li>{{ $c }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <div class="card card-pad">
                <div class="card-title">Horario y lugar</div>
                <dl class="dl">
                    <dt>Inicio</dt><dd>{{ ucfirst($p->starts_at->translatedFormat('l j \d\e F Y · H:i')) }}</dd>
                    <dt>Fin</dt><dd>{{ ucfirst($p->ends_at->translatedFormat($p->ends_at->isSameDay($p->starts_at) ? 'H:i' : 'l j \d\e F Y · H:i')) }}</dd>
                    @if ($p->call_time)<dt>Citación equipo</dt><dd class="text-coral font-medium">{{ $p->call_time->format('d/m H:i') }}</dd>@endif
                    <dt>Lugar</dt><dd>{{ $p->location ?: '—' }}@if ($p->location) · <a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($p->location) }}" class="text-coral text-xs">mapa</a>@endif</dd>
                    <dt>Contacto en recinto</dt><dd>{{ $p->venue_contact ?: '—' }}</dd>
                    <dt>Entrega / señal</dt><dd>{{ $p->delivery ?: '—' }}</dd>
                </dl>
            </div>
            <div class="card card-pad">
                <div class="card-title">Vinculado</div>
                <dl class="dl">
                    <dt>Presupuesto</dt><dd>@if ($p->quote)<a href="{{ route('quotes.show', $p->quote) }}" class="text-coral">{{ $p->quote->number }}</a> · {{ money($p->quote->subtotal) }}@else — @endif</dd>
                    <dt>Oportunidad</dt><dd>@if ($p->opportunity)<a href="{{ route('opportunities.show', $p->opportunity) }}" class="text-coral">{{ $p->opportunity->title }}</a>@else — @endif</dd>
                    <dt>Coste de personal (cachés)</dt><dd>{{ money($crewCost) }}@if ($p->quote && $p->quote->subtotal > 0) <span class="text-xs text-ink-400">· {{ round($crewCost / $p->quote->subtotal * 100) }}% del presupuesto</span>@endif</dd>
                </dl>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div class="grid md:grid-cols-2 gap-6">
                <div class="card">
                    <div class="px-5 pt-5 card-title mb-0">Equipo humano ({{ $p->crew->count() }})</div>
                    <div class="divide-y divide-white/5 mt-2">
                        @forelse ($p->crew as $c)
                            <div class="px-5 py-2.5 text-sm flex items-center gap-2">
                                <div class="flex-1 min-w-0">
                                    <a href="{{ route('crew.show', $c) }}" class="link">{{ $c->name }}</a>
                                    <div class="text-xs text-ink-400">{{ $c->pivot->role ?: Catalog::label(Catalog::CREW_SPECIALITIES, $c->speciality) }}</div>
                                </div>
                                @if ($c->phone)<a href="tel:{{ $c->phone }}" class="text-xs text-ink-400 hover:text-white">{{ $c->phone }}</a>@endif
                                @if ($c->pivot->fee)<span class="text-xs tabular-nums">{{ money($c->pivot->fee) }}</span>@endif
                            </div>
                        @empty
                            <x-empty>Sin técnicos asignados.</x-empty>
                        @endforelse
                    </div>
                </div>
                <div class="card">
                    <div class="px-5 pt-5 card-title mb-0">Material</div>
                    <div class="divide-y divide-white/5 mt-2">
                        @forelse ($p->equipment as $e)
                            <div class="px-5 py-2.5 text-sm flex items-center gap-2">
                                <span class="flex-1">{{ $e->name }}</span>
                                <span class="text-xs text-ink-400">{{ Catalog::label(Catalog::EQUIPMENT_CATEGORIES, $e->category) }}</span>
                                <span class="text-xs tabular-nums">×{{ $e->pivot->quantity }}</span>
                            </div>
                        @empty
                            <x-empty>Sin material reservado.</x-empty>
                        @endforelse
                    </div>
                </div>
            </div>
            @if ($p->notes)
                <div class="card card-pad"><div class="card-title">Notas técnicas</div><div class="text-sm whitespace-pre-line">{{ $p->notes }}</div></div>
            @endif
            <x-activity-feed :subject="$p" type="production" />
            <form method="POST" action="{{ route('productions.destroy', $p) }}" onsubmit="return confirm('¿Eliminar esta producción?')" class="text-right">@csrf @method('DELETE')
                <button class="text-xs text-ink-500 hover:text-coral">Eliminar producción</button>
            </form>
        </div>
    </div>
</x-app-layout>
