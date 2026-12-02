@php use App\Support\Catalog; @endphp
<x-app-layout title="Clientes">
    <x-slot name="header"><x-page-title>Clientes</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('clients.create') }}" class="btn-primary">+ Nuevo cliente</a></x-slot>

    <form class="flex flex-wrap gap-2 mb-4">
        <input name="q" value="{{ request('q') }}" placeholder="Buscar por nombre, CIF o ciudad…" class="input max-w-xs">
        <select name="type" class="input max-w-[220px]" onchange="this.form.submit()">
            <option value="">Todos los tipos</option>
            @foreach (Catalog::CLIENT_TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach
        </select>
        <button class="btn-secondary">Filtrar</button>
    </form>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Cliente</th><th>Tipo</th><th>Contacto principal</th><th>Ciudad</th><th class="text-right">Opor. abiertas</th><th class="text-right">Facturado</th></tr></thead>
            <tbody>
            @forelse ($clients as $c)
                <tr>
                    <td><a href="{{ route('clients.show', $c) }}" class="link font-medium">{{ $c->name }}</a>@if ($c->tax_id)<div class="text-xs text-ink-400">{{ $c->tax_id }}</div>@endif</td>
                    <td class="text-ink-300">{{ Catalog::label(Catalog::CLIENT_TYPES, $c->type) }}</td>
                    <td>@if ($c->primaryContact){{ $c->primaryContact->name }}<div class="text-xs text-ink-400">{{ $c->primaryContact->email }}</div>@else<span class="text-ink-500">—</span>@endif</td>
                    <td class="text-ink-300">{{ $c->city ?: '—' }}</td>
                    <td class="text-right tabular-nums">{{ $c->open_opportunities_count ?: '—' }}</td>
                    <td class="text-right tabular-nums">{{ $c->billed ? money($c->billed) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>No hay clientes. <a href="{{ route('clients.create') }}" class="text-coral">Crea el primero</a>.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $clients->links() }}
</x-app-layout>
