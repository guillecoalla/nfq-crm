@php use App\Support\Catalog; $o = $opportunity; @endphp
<x-app-layout :title="$o->title">
    <x-slot name="header">
        <x-page-title :back="route('opportunities.index')">{{ $o->title }}</x-page-title>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <x-badge :status="$o->stage">{{ Catalog::STAGES[$o->stage] }}</x-badge>
            <span class="text-sm text-ink-300">{{ Catalog::label(Catalog::SERVICE_TYPES, $o->service_type) }} · {{ Catalog::label(Catalog::SOURCES, $o->source) }}</span>
        </div>
    </x-slot>
    <x-slot name="actions">
        @if ($o->client_id)
            <a href="{{ route('quotes.create', ['opportunity_id' => $o->id]) }}" class="btn-primary">+ Presupuesto</a>
        @else
            <form method="POST" action="{{ route('opportunities.convert', $o) }}">@csrf<button class="btn-primary">Convertir en cliente</button></form>
        @endif
        <a href="{{ route('opportunities.edit', $o) }}" class="btn-secondary">Editar</a>
    </x-slot>

    {{-- Etapas rápidas --}}
    <div class="card p-1.5 mb-6 flex flex-wrap gap-1">
        @foreach (Catalog::STAGES as $k => $l)
            <form method="POST" action="{{ route('opportunities.stage', $o) }}" class="flex-1 min-w-[110px]"
                  @if ($k === 'perdido') onsubmit="const r = prompt('Motivo de la pérdida'); if (r === null) return false; this.lost_reason.value = r;" @endif>
                @csrf @method('PATCH')
                <input type="hidden" name="stage" value="{{ $k }}"><input type="hidden" name="lost_reason">
                <button class="w-full rounded-lg px-3 py-2 text-sm {{ $o->stage === $k ? ($k === 'perdido' ? 'bg-ink-600 text-white' : 'bg-brand text-white font-medium') : 'text-ink-300 hover:bg-white/5' }}">{{ $l }}</button>
            </form>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <div class="card card-pad">
                <div class="card-title">Detalles</div>
                <dl class="dl">
                    <dt>Cliente</dt>
                    <dd>@if ($o->client)<a href="{{ route('clients.show', $o->client) }}" class="text-coral">{{ $o->client->name }}</a>@else<span class="text-ink-400">Lead sin convertir</span>@endif</dd>
                    @if ($o->contact)<dt>Contacto</dt><dd>{{ $o->contact->name }} @if ($o->contact->email)· <a href="mailto:{{ $o->contact->email }}" class="text-coral">{{ $o->contact->email }}</a>@endif</dd>@endif
                    <dt>Fecha del evento</dt><dd>{{ $o->event_date ? ucfirst($o->event_date->translatedFormat('l j \d\e F Y')) : '—' }}</dd>
                    <dt>Lugar</dt><dd>{{ $o->location ?: '—' }}</dd>
                    <dt>Valor estimado</dt><dd>{{ $o->estimated_value ? money($o->estimated_value) : '—' }}</dd>
                    <dt>Cierre previsto</dt><dd>{{ $o->expected_close_date?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>Responsable</dt><dd>{{ $o->user?->name ?? '—' }}</dd>
                    @if ($o->stage === 'perdido' && $o->lost_reason)<dt>Motivo de pérdida</dt><dd>{{ $o->lost_reason }}</dd>@endif
                    <dt>Creada</dt><dd>{{ $o->created_at->format('d/m/Y H:i') }}</dd>
                </dl>
            </div>
            @if ($o->lead_name || $o->lead_email)
                <div class="card card-pad">
                    <div class="card-title">Datos de la solicitud</div>
                    <dl class="dl">
                        <dt>Nombre</dt><dd>{{ $o->lead_name ?: '—' }}</dd>
                        <dt>Empresa</dt><dd>{{ $o->lead_company ?: '—' }}</dd>
                        <dt>Email</dt><dd>@if ($o->lead_email)<a href="mailto:{{ $o->lead_email }}" class="text-coral">{{ $o->lead_email }}</a>@else — @endif</dd>
                        <dt>Teléfono</dt><dd>@if ($o->lead_phone)<a href="tel:{{ $o->lead_phone }}" class="text-coral">{{ $o->lead_phone }}</a>@else — @endif</dd>
                    </dl>
                </div>
            @endif
        </div>

        <div class="lg:col-span-2 space-y-6 min-w-0">
            @if ($o->description)
                <div class="card card-pad">
                    <div class="card-title">Necesidades</div>
                    <div class="text-sm whitespace-pre-line leading-relaxed">{{ $o->description }}</div>
                </div>
            @endif

            <div class="card">
                <div class="px-5 pt-5 card-title mb-0">Presupuestos</div>
                <div class="divide-y divide-white/5 mt-2">
                    @forelse ($o->quotes as $q)
                        <a href="{{ route('quotes.show', $q) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-white/[.02] text-sm">
                            <span class="font-mono text-xs text-ink-400">{{ $q->number }}</span>
                            <span class="flex-1 truncate">{{ $q->title }}</span>
                            <span class="tabular-nums">{{ money($q->total) }}</span>
                            <x-badge :status="$q->status">{{ Catalog::QUOTE_STATUSES[$q->status] }}</x-badge>
                        </a>
                    @empty
                        <x-empty>Aún no hay presupuestos.@if ($o->client_id) <a href="{{ route('quotes.create', ['opportunity_id' => $o->id]) }}" class="text-coral">Crear uno</a>.@endif</x-empty>
                    @endforelse
                </div>
            </div>

            <x-activity-feed :subject="$o" type="opportunity" />

            <form method="POST" action="{{ route('opportunities.destroy', $o) }}" onsubmit="return confirm('¿Eliminar esta oportunidad?')" class="text-right">
                @csrf @method('DELETE')
                <button class="text-xs text-ink-500 hover:text-coral">Eliminar oportunidad</button>
            </form>
        </div>
    </div>
</x-app-layout>
