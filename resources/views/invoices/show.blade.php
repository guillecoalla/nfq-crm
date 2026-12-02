@php use App\Support\Catalog; $i = $invoice; @endphp
<x-app-layout :title="$i->status === 'borrador' ? 'Factura (borrador)' : $i->number">
    <x-slot name="header">
        <x-page-title :back="route('invoices.index')">{{ $i->title }}</x-page-title>
        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-ink-300">
            <span class="font-mono">{{ $i->status === 'borrador' ? 'Sin número (borrador)' : $i->number }}</span>
            <x-badge :status="$i->isOverdue() ? 'vencida' : $i->status">{{ $i->isOverdue() ? 'Vencida' : Catalog::INVOICE_STATUSES[$i->status] }}</x-badge>
            <span>· <a href="{{ route('clients.show', $i->client) }}" class="hover:text-coral">{{ $i->client->name }}</a></span>
        </div>
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('invoices.pdf', $i) }}" target="_blank" class="btn-secondary">{{ $i->status === 'borrador' ? 'Vista previa PDF' : 'Ver PDF' }}</a>
        @if ($i->isEditable())
            <a href="{{ route('invoices.edit', $i) }}" class="btn-secondary">Editar</a>
            <form method="POST" action="{{ route('invoices.issue', $i) }}" onsubmit="return confirm('Al emitir se asigna el número definitivo y la factura ya no se podrá editar. ¿Continuar?')">@csrf
                <button class="btn-primary">Emitir factura</button>
            </form>
        @endif
        @if ($i->status === 'emitida')
            <form method="POST" action="{{ route('invoices.paid', $i) }}" class="flex gap-2">@csrf
                <input type="date" name="paid_at" value="{{ today()->format('Y-m-d') }}" class="input w-40">
                <button class="btn-primary">Marcar cobrada</button>
            </form>
        @endif
    </x-slot>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div class="card overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Concepto</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-right">Importe</th></tr></thead>
                    <tbody>
                    @foreach ($i->items as $it)
                        <tr>
                            <td>{{ $it->description }}<div class="text-xs text-ink-500">{{ Catalog::label(Catalog::ITEM_CATEGORIES, $it->category) }}</div></td>
                            <td class="text-right tabular-nums text-ink-300 whitespace-nowrap">{{ rtrim(rtrim(number_format($it->quantity, 2, ',', '.'), '0'), ',') }} {{ Catalog::label(Catalog::UNITS, $it->unit) }}</td>
                            <td class="text-right tabular-nums text-ink-300">{{ money($it->unit_price) }}</td>
                            <td class="text-right tabular-nums">{{ money($it->amount) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                <div class="p-5 border-t border-white/10 ml-auto max-w-sm space-y-1 text-sm">
                    @if ($i->discount_pct > 0)
                        <div class="flex justify-between text-ink-300"><span>Descuento {{ (float) $i->discount_pct }}%</span><span class="tabular-nums">−{{ money($i->discountAmount()) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span>Base imponible</span><span class="tabular-nums">{{ money($i->subtotal) }}</span></div>
                    <div class="flex justify-between text-ink-300"><span>IVA {{ (float) $i->tax_rate }}%</span><span class="tabular-nums">{{ money($i->taxAmount()) }}</span></div>
                    @if ($i->withholding_pct > 0)
                        <div class="flex justify-between text-ink-300"><span>Retención IRPF {{ (float) $i->withholding_pct }}%</span><span class="tabular-nums">−{{ money($i->withholdingAmount()) }}</span></div>
                    @endif
                    <div class="flex justify-between text-lg font-semibold pt-2 border-t border-white/10"><span>Total</span><span class="tabular-nums">{{ money($i->total) }}</span></div>
                </div>
            </div>
            <div class="card card-pad">
                <div class="card-title">Historial</div>
                <ul class="space-y-2 text-sm">
                    @forelse ($i->activities as $a)
                        <li class="flex gap-3"><span class="text-xs text-ink-500 w-32 shrink-0">{{ $a->created_at->format('d/m/Y H:i') }}</span><span>{{ $a->body }}</span><span class="text-xs text-ink-500 ml-auto">{{ $a->user?->name }}</span></li>
                    @empty
                        <li class="text-ink-400">Sin movimientos.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        <div class="space-y-6">
            <div class="card card-pad">
                <div class="card-title">Datos</div>
                <dl class="dl">
                    <dt>Emisión</dt><dd>{{ $i->issue_date->format('d/m/Y') }}</dd>
                    <dt>Vencimiento</dt><dd class="{{ $i->isOverdue() ? 'text-coral' : '' }}">{{ $i->due_date?->format('d/m/Y') ?? '—' }}</dd>
                    @if ($i->paid_at)<dt>Cobrada</dt><dd>{{ $i->paid_at->format('d/m/Y') }}</dd>@endif
                    @if ($i->client_reference)<dt>Ref. cliente</dt><dd>{{ $i->client_reference }}</dd>@endif
                    @if ($i->quote)<dt>Presupuesto</dt><dd><a href="{{ route('quotes.show', $i->quote) }}" class="text-coral">{{ $i->quote->number }}</a></dd>@endif
                    @if ($i->client->dir3_code)<dt>DIR3 (FACe)</dt><dd>{{ $i->client->dir3_code }}</dd>@endif
                </dl>
                @if ($i->notes)<div class="text-sm text-ink-300 whitespace-pre-line border-t border-white/10 pt-3">{{ $i->notes }}</div>@endif
            </div>
            @if ($i->isEditable())
                <form method="POST" action="{{ route('invoices.destroy', $i) }}" onsubmit="return confirm('¿Eliminar este borrador?')" class="text-right">@csrf @method('DELETE')
                    <button class="text-xs text-ink-500 hover:text-coral">Eliminar borrador</button>
                </form>
            @elseif (in_array($i->status, ['emitida', 'cobrada']))
                <form method="POST" action="{{ route('invoices.void', $i) }}" onsubmit="return confirm('¿Anular esta factura? El número se conserva en la serie.')" class="text-right">@csrf
                    <button class="text-xs text-ink-500 hover:text-coral">Anular factura</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
