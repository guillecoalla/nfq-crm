@php use App\Support\Catalog; @endphp
<x-app-layout title="Panel">
    <x-slot name="header">
        <x-page-title :sub="ucfirst(now()->translatedFormat('l, j \\d\\e F'))">Hola, {{ explode(' ', auth()->user()->name)[0] }}</x-page-title>
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('opportunities.create') }}" class="btn-secondary">+ Oportunidad</a>
        <a href="{{ route('quotes.create') }}" class="btn-primary">+ Presupuesto</a>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat label="Pipeline abierto" :value="money($pipelineTotal)" :hint="$pipeline->sum('n').' oportunidades'" :href="route('opportunities.index')" accent />
        <x-stat label="Facturado {{ now()->year }}" :value="money($invoicedYear)" hint="Base imponible" :href="route('invoices.index')" />
        <x-stat label="Pendiente de cobro" :value="money($outstanding)" :hint="$overdueCount ? trans_choice(':count vencida|:count vencidas', $overdueCount) : 'Nada vencido'" :href="route('invoices.index', ['status' => 'emitida'])" />
        <x-stat label="Ganadas / perdidas {{ now()->year }}" :value="$wonYear.' / '.$lostYear"
                :hint="($wonYear + $lostYear) ? 'Tasa de éxito '.round($wonYear / ($wonYear + $lostYear) * 100).'%' : '—'" />
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div class="card">
                <div class="flex items-center justify-between px-5 pt-5">
                    <div class="card-title mb-0">Próximas producciones · 21 días</div>
                    <a href="{{ route('productions.index') }}" class="text-xs text-ink-400 hover:text-white">Calendario →</a>
                </div>
                <div class="divide-y divide-white/5 mt-3">
                    @forelse ($upcoming as $p)
                        <a href="{{ route('productions.show', $p) }}" class="flex items-center gap-4 px-5 py-3 hover:bg-white/[.02]">
                            <div class="w-12 text-center shrink-0">
                                <div class="text-[10px] uppercase text-coral font-semibold">{{ $p->starts_at->translatedFormat('M') }}</div>
                                <div class="text-xl font-semibold leading-none">{{ $p->starts_at->format('d') }}</div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="font-medium truncate">{{ $p->title }}</div>
                                <div class="text-xs text-ink-400 truncate">{{ $p->starts_at->format('H:i') }} · {{ $p->location ?: 'Sin ubicación' }} · {{ $p->client?->name ?? '—' }}</div>
                            </div>
                            <div class="hidden md:block text-xs text-ink-400 whitespace-nowrap">{{ trans_choice(':count técnico|:count técnicos', $p->crew->count()) }}</div>
                            <x-badge :status="$p->status" class="hidden sm:inline-flex">{{ Catalog::PRODUCTION_STATUSES[$p->status] }}</x-badge>
                        </a>
                    @empty
                        <x-empty>No hay producciones en las próximas tres semanas.</x-empty>
                    @endforelse
                </div>
            </div>

            <div class="card card-pad">
                <div class="card-title">Embudo comercial</div>
                @php $max = max(1, $pipeline->max('value') ?? 1); @endphp
                <div class="space-y-3">
                    @foreach (Catalog::OPEN_STAGES as $s)
                        @php $row = $pipeline[$s] ?? null; @endphp
                        <a href="{{ route('opportunities.index', ['view' => 'list', 'stage' => $s]) }}" class="flex items-center gap-3 group">
                            <div class="w-28 text-sm text-ink-300 group-hover:text-white">{{ $stages[$s] }}</div>
                            <div class="flex-1 h-7 rounded bg-white/5 overflow-hidden">
                                <div class="h-full bg-brand opacity-80" style="width: {{ $row ? max(2, $row->value / $max * 100) : 0 }}%"></div>
                            </div>
                            <div class="w-32 text-right text-sm tabular-nums">{{ money($row->value ?? 0) }}</div>
                            <div class="w-8 text-right text-xs text-ink-400">{{ $row->n ?? 0 }}</div>
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($byService->isNotEmpty())
                <div class="card card-pad">
                    <div class="card-title">Facturación {{ now()->year }} por servicio</div>
                    @php $maxS = max(1, $byService->max('value')); @endphp
                    <div class="space-y-2">
                        @foreach ($byService as $row)
                            <div class="flex items-center gap-3">
                                <div class="w-48 text-sm text-ink-300 truncate">{{ Catalog::label(Catalog::SERVICE_TYPES, $row->service) }}</div>
                                <div class="flex-1 h-2 rounded-full bg-white/5"><div class="h-2 rounded-full bg-violet" style="width: {{ $row->value / $maxS * 100 }}%"></div></div>
                                <div class="w-28 text-right text-sm tabular-nums">{{ money($row->value) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="space-y-6">
            <div class="card">
                <div class="flex items-center justify-between px-5 pt-5">
                    <div class="card-title mb-0">Solicitudes nuevas</div>
                    <a href="{{ route('opportunities.index') }}" class="text-xs text-ink-400 hover:text-white">Ver todas →</a>
                </div>
                <div class="divide-y divide-white/5 mt-3">
                    @forelse ($newLeads as $o)
                        <a href="{{ route('opportunities.show', $o) }}" class="block px-5 py-3 hover:bg-white/[.02]">
                            <div class="flex items-center gap-2">
                                <span class="font-medium truncate flex-1">{{ $o->displayName() }}</span>
                                @if ($o->source === 'web')<x-badge color="violet">Web</x-badge>@endif
                            </div>
                            <div class="text-xs text-ink-400 truncate">{{ Catalog::SERVICE_TYPES[$o->service_type] ?? '' }} · {{ $o->created_at->diffForHumans() }}</div>
                        </a>
                    @empty
                        <x-empty>Sin solicitudes pendientes.</x-empty>
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="px-5 pt-5 card-title mb-0">Presupuestos esperando respuesta</div>
                <div class="divide-y divide-white/5 mt-3">
                    @forelse ($pendingQuotes as $q)
                        <a href="{{ route('quotes.show', $q) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-white/[.02]">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm truncate">{{ $q->client->name }}</div>
                                <div class="text-xs text-ink-400">{{ $q->number }} · {{ money($q->total) }}</div>
                            </div>
                            @if ($q->isExpired())
                                <x-badge color="red">Caducado</x-badge>
                            @elseif ($q->sent_at)
                                <span class="text-xs text-ink-400">hace {{ (int) $q->sent_at->diffInDays() }} d</span>
                            @endif
                        </a>
                    @empty
                        <x-empty>Ninguno pendiente.</x-empty>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
