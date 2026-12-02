@php use App\Support\Catalog; $q = $quote; @endphp
<x-app-layout :title="$q->number">
    <x-slot name="header">
        <x-page-title :back="route('quotes.index')">{{ $q->title }}</x-page-title>
        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-ink-300">
            <span class="font-mono">{{ $q->number }}</span>
            @if ($q->isExpired())<x-badge color="red">Caducado</x-badge>@else<x-badge :status="$q->status">{{ Catalog::QUOTE_STATUSES[$q->status] }}</x-badge>@endif
            <span>· <a href="{{ route('clients.show', $q->client) }}" class="hover:text-coral">{{ $q->client->name }}</a></span>
        </div>
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('quotes.pdf', $q) }}" target="_blank" class="btn-primary">Ver PDF</a>
        <a href="{{ route('quotes.edit', $q) }}" class="btn-secondary">Editar</a>
        <form method="POST" action="{{ route('quotes.duplicate', $q) }}">@csrf<button class="btn-secondary">Duplicar</button></form>
    </x-slot>

    <div class="card p-4 mb-6 flex flex-wrap items-center gap-2">
        <span class="text-sm text-ink-300 mr-2">Estado:</span>
        @foreach (['enviado' => 'Marcar enviado', 'aceptado' => 'Aceptado', 'rechazado' => 'Rechazado'] as $s => $l)
            @if ($q->status !== $s)
                <form method="POST" action="{{ route('quotes.status', $q) }}">@csrf @method('PATCH')
                    <input type="hidden" name="status" value="{{ $s }}">
                    <button class="{{ $s === 'aceptado' ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $l }}</button>
                </form>
            @endif
        @endforeach
        @if ($q->status === 'aceptado')
            <span class="mx-2 h-5 w-px bg-white/10"></span>
            <form method="POST" action="{{ route('quotes.production', $q) }}">@csrf<button class="btn-secondary btn-sm">→ Crear producción en calendario</button></form>
            <form method="POST" action="{{ route('quotes.invoice', $q) }}">@csrf<button class="btn-secondary btn-sm">→ Generar factura</button></form>
        @endif
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6 min-w-0">
            @if ($q->intro)<div class="card card-pad text-sm whitespace-pre-line leading-relaxed">{{ $q->intro }}</div>@endif
            <div class="card overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Concepto</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-right">Importe</th></tr></thead>
                    <tbody>
                    @foreach ($q->items->groupBy('category') as $cat => $rows)
                        <tr><td colspan="4" class="text-xs uppercase tracking-wider text-violet-300 pt-4 pb-1">{{ Catalog::label(Catalog::ITEM_CATEGORIES, $cat) }}</td></tr>
                        @foreach ($rows as $it)
                            <tr>
                                <td>{{ $it->description }}</td>
                                <td class="text-right tabular-nums text-ink-300 whitespace-nowrap">{{ rtrim(rtrim(number_format($it->quantity, 2, ',', '.'), '0'), ',') }} {{ Catalog::label(Catalog::UNITS, $it->unit) }}</td>
                                <td class="text-right tabular-nums text-ink-300">{{ money($it->unit_price) }}</td>
                                <td class="text-right tabular-nums">{{ money($it->amount) }}</td>
                            </tr>
                        @endforeach
                    @endforeach
                    </tbody>
                </table>
                <div class="p-5 border-t border-white/10 ml-auto max-w-sm space-y-1 text-sm">
                    @if ($q->discount_pct > 0)
                        <div class="flex justify-between text-ink-300"><span>Suma partidas</span><span class="tabular-nums">{{ money($q->grossAmount()) }}</span></div>
                        <div class="flex justify-between text-ink-300"><span>Descuento {{ (float) $q->discount_pct }}%</span><span class="tabular-nums">−{{ money($q->discountAmount()) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span>Base imponible</span><span class="tabular-nums">{{ money($q->subtotal) }}</span></div>
                    <div class="flex justify-between text-ink-300"><span>IVA {{ (float) $q->tax_rate }}%</span><span class="tabular-nums">{{ money($q->taxAmount()) }}</span></div>
                    <div class="flex justify-between text-lg font-semibold pt-2 border-t border-white/10"><span>Total</span><span class="tabular-nums">{{ money($q->total) }}</span></div>
                </div>
            </div>
            <x-activity-feed :subject="$q" type="quote" />
        </div>

        <div class="space-y-6">
            <div class="card card-pad">
                <div class="card-title">Datos</div>
                <dl class="dl">
                    <dt>Servicio</dt><dd>{{ Catalog::label(Catalog::SERVICE_TYPES, $q->service_type) }}</dd>
                    <dt>Fecha / validez</dt><dd>{{ $q->issue_date->format('d/m/Y') }} → {{ $q->valid_until?->format('d/m/Y') ?? '—' }}</dd>
                    <dt>Evento</dt><dd>{{ $q->event_date?->format('d/m/Y') ?? '—' }}@if ($q->event_end_date && ! $q->event_end_date->eq($q->event_date)) – {{ $q->event_end_date->format('d/m/Y') }}@endif</dd>
                    <dt>Lugar</dt><dd>{{ $q->location ?: '—' }}</dd>
                    @if ($q->opportunity)<dt>Oportunidad</dt><dd><a href="{{ route('opportunities.show', $q->opportunity) }}" class="text-coral">{{ $q->opportunity->title }}</a></dd>@endif
                    <dt>Preparado por</dt><dd>{{ $q->user?->name ?? '—' }}</dd>
                    @if ($q->sent_at)<dt>Enviado</dt><dd>{{ $q->sent_at->format('d/m/Y') }}</dd>@endif
                    @if ($q->accepted_at)<dt>Aceptado</dt><dd>{{ $q->accepted_at->format('d/m/Y') }}</dd>@endif
                </dl>
            </div>
            @if ($q->productions->isNotEmpty() || $q->invoices->isNotEmpty())
                <div class="card card-pad space-y-2 text-sm">
                    <div class="card-title">Vinculado</div>
                    @foreach ($q->productions as $p)<a href="{{ route('productions.show', $p) }}" class="flex justify-between hover:text-coral"><span>🎬 {{ $p->title }}</span><span class="text-ink-400">{{ $p->starts_at->format('d/m') }}</span></a>@endforeach
                    @foreach ($q->invoices as $i)<a href="{{ route('invoices.show', $i) }}" class="flex justify-between hover:text-coral"><span>Factura {{ $i->status === 'borrador' ? '(borrador)' : $i->number }}</span><span class="tabular-nums">{{ money($i->total) }}</span></a>@endforeach
                </div>
            @endif
            @if ($q->conditions)
                <div class="card card-pad">
                    <div class="card-title">Condiciones</div>
                    <div class="text-xs text-ink-300 whitespace-pre-line leading-relaxed">{{ $q->conditions }}</div>
                </div>
            @endif
            <form method="POST" action="{{ route('quotes.destroy', $q) }}" onsubmit="return confirm('¿Eliminar este presupuesto?')" class="text-right">
                @csrf @method('DELETE')
                <button class="text-xs text-ink-500 hover:text-coral">Eliminar presupuesto</button>
            </form>
        </div>
    </div>
</x-app-layout>
