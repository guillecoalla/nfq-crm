@php use App\Support\Catalog; @endphp
<x-app-layout title="Material">
    <x-slot name="header"><x-page-title sub="Inventario técnico y sus próximas reservas">Material</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('equipment.create') }}" class="btn-primary">+ Añadir material</a></x-slot>
    <form class="mb-4">
        <select name="category" class="input max-w-[240px]" onchange="this.form.submit()">
            <option value="">Todas las categorías</option>
            @foreach (Catalog::EQUIPMENT_CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $l }}</option>@endforeach
        </select>
    </form>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Material</th><th>Categoría</th><th>Nº serie</th><th>Estado</th><th>Próxima reserva</th><th class="text-right">Tarifa/jornada</th></tr></thead>
            <tbody>
            @forelse ($equipment as $e)
                @php $next = $e->productions->first(); @endphp
                <tr>
                    <td><a href="{{ route('equipment.edit', $e) }}" class="link font-medium">{{ $e->name }}</a></td>
                    <td class="text-ink-300">{{ Catalog::label(Catalog::EQUIPMENT_CATEGORIES, $e->category) }}</td>
                    <td class="text-ink-300 font-mono text-xs">{{ $e->serial_number ?: '—' }}</td>
                    <td><x-badge :status="$e->status">{{ Catalog::EQUIPMENT_STATUSES[$e->status] }}</x-badge></td>
                    <td class="text-xs">@if ($next)<a href="{{ route('productions.show', $next) }}" class="hover:text-coral">{{ $next->starts_at->format('d/m') }} · {{ \Illuminate\Support\Str::limit($next->title, 40) }}</a>@if ($e->productions->count() > 1)<span class="text-ink-400"> (+{{ $e->productions->count() - 1 }})</span>@endif @else<span class="text-ink-500">Libre</span>@endif</td>
                    <td class="text-right tabular-nums">{{ $e->day_rate ? money($e->day_rate) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>Inventario vacío.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
