@php use App\Support\Catalog; @endphp
<x-app-layout title="Producciones">
    <x-slot name="header"><x-page-title>Producciones</x-page-title></x-slot>
    <x-slot name="actions">
        <div class="tabs flex gap-1 p-1 rounded-lg bg-ink-850 border border-white/10">
            <a href="{{ route('productions.index') }}">Calendario</a>
            <a href="{{ route('productions.index', ['view' => 'list']) }}" class="active">Lista</a>
        </div>
        <a href="{{ route('productions.create') }}" class="btn-primary">+ Nueva producción</a>
    </x-slot>

    <form class="flex flex-wrap gap-2 mb-4">
        <input type="hidden" name="view" value="list">
        <select name="status" class="input max-w-[180px]" onchange="this.form.submit()">
            <option value="">Todos los estados</option>
            @foreach (Catalog::PRODUCTION_STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 text-sm text-ink-300"><input type="checkbox" name="past" value="1" class="checkbox" @checked(request('past')) onchange="this.form.submit()"> Incluir pasadas</label>
    </form>

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Fecha</th><th>Producción</th><th>Cliente</th><th>Lugar</th><th>Equipo</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($productions as $p)
                <tr>
                    <td class="whitespace-nowrap">{{ $p->starts_at->translatedFormat('D d/m/Y') }}<div class="text-xs text-ink-400">{{ $p->starts_at->format('H:i') }}–{{ $p->ends_at->format('H:i') }}</div></td>
                    <td><a href="{{ route('productions.show', $p) }}" class="link font-medium">{{ $p->title }}</a><div class="text-xs text-ink-400">{{ Catalog::label(Catalog::SERVICE_TYPES, $p->service_type) }}</div></td>
                    <td class="text-ink-300">{{ $p->client?->name ?? '—' }}</td>
                    <td class="text-ink-300">{{ $p->location ?: '—' }}</td>
                    <td class="text-ink-300 text-xs">{{ $p->crew->pluck('name')->implode(', ') ?: '—' }}</td>
                    <td><x-badge :status="$p->status">{{ Catalog::PRODUCTION_STATUSES[$p->status] }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>No hay producciones.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $productions->links() }}
</x-app-layout>
