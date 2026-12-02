@php use App\Support\Catalog; @endphp
<x-app-layout title="Facturas">
    <x-slot name="header"><x-page-title>Facturas</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('invoices.create') }}" class="btn-primary">+ Nueva factura</a></x-slot>

    <div class="grid grid-cols-2 gap-4 mb-6 max-w-xl">
        <x-stat label="Pendiente de cobro" :value="money($outstanding)" :href="route('invoices.index', ['status' => 'emitida'])" />
        <x-stat label="Vencido" :value="money($overdue)" :href="route('invoices.index', ['status' => 'vencida'])" />
    </div>

    <form class="flex flex-wrap gap-2 mb-4">
        <input name="q" value="{{ request('q') }}" placeholder="Número, concepto o cliente…" class="input max-w-xs">
        <select name="status" class="input max-w-[180px]" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            @foreach (Catalog::INVOICE_STATUSES + ['vencida' => 'Vencida'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach
        </select>
        <button class="btn-secondary">Filtrar</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Número</th><th>Fecha</th><th>Cliente</th><th>Concepto</th><th>Vencimiento</th><th class="text-right">Base</th><th class="text-right">Total</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($invoices as $i)
                <tr>
                    <td><a href="{{ route('invoices.show', $i) }}" class="link font-mono text-xs">{{ $i->status === 'borrador' ? 'Borrador' : $i->number }}</a></td>
                    <td class="text-ink-300">{{ $i->issue_date->format('d/m/Y') }}</td>
                    <td>{{ $i->client->name }}</td>
                    <td><a href="{{ route('invoices.show', $i) }}" class="link">{{ $i->title }}</a></td>
                    <td class="{{ $i->isOverdue() ? 'text-coral' : 'text-ink-300' }}">{{ $i->due_date?->format('d/m/Y') ?? '—' }}</td>
                    <td class="text-right tabular-nums text-ink-300">{{ money($i->subtotal) }}</td>
                    <td class="text-right tabular-nums">{{ money($i->total) }}</td>
                    <td><x-badge :status="$i->isOverdue() ? 'vencida' : $i->status">{{ $i->isOverdue() ? 'Vencida' : Catalog::INVOICE_STATUSES[$i->status] }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty>No hay facturas.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $invoices->links() }}
</x-app-layout>
