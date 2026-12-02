@php use App\Support\Catalog; @endphp
<x-app-layout title="Presupuestos">
    <x-slot name="header"><x-page-title>Presupuestos</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('quotes.create') }}" class="btn-primary">+ Nuevo presupuesto</a></x-slot>

    <form class="flex flex-wrap gap-2 mb-4">
        <input name="q" value="{{ request('q') }}" placeholder="Número, título o cliente…" class="input max-w-xs">
        <select name="status" class="input max-w-[180px]" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            @foreach (Catalog::QUOTE_STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach
        </select>
        <button class="btn-secondary">Filtrar</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Número</th><th>Fecha</th><th>Cliente</th><th>Título</th><th>Evento</th><th class="text-right">Total</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($quotes as $q)
                <tr>
                    <td><a href="{{ route('quotes.show', $q) }}" class="link font-mono text-xs">{{ $q->number }}</a></td>
                    <td class="text-ink-300">{{ $q->issue_date->format('d/m/Y') }}</td>
                    <td>{{ $q->client->name }}</td>
                    <td><a href="{{ route('quotes.show', $q) }}" class="link">{{ $q->title }}</a><div class="text-xs text-ink-400">{{ Catalog::label(Catalog::SERVICE_TYPES, $q->service_type) }}</div></td>
                    <td class="text-ink-300">{{ $q->event_date?->format('d/m/Y') ?? '—' }}</td>
                    <td class="text-right tabular-nums">{{ money($q->total) }}</td>
                    <td>@if ($q->isExpired())<x-badge color="red">Caducado</x-badge>@else<x-badge :status="$q->status">{{ Catalog::QUOTE_STATUSES[$q->status] }}</x-badge>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7"><x-empty>No hay presupuestos.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $quotes->links() }}
</x-app-layout>
