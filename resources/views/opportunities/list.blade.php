@php use App\Support\Catalog; @endphp
<x-app-layout title="Oportunidades">
    <x-slot name="header"><x-page-title>Oportunidades</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('opportunities.create') }}" class="btn-primary">+ Nueva oportunidad</a></x-slot>

    @include('opportunities._toolbar', ['view' => 'list'])

    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Oportunidad</th><th>Cliente</th><th>Servicio</th><th>Fecha evento</th><th>Origen</th><th>Responsable</th><th class="text-right">Valor</th><th>Etapa</th></tr></thead>
            <tbody>
            @forelse ($opportunities as $o)
                <tr>
                    <td><a href="{{ route('opportunities.show', $o) }}" class="link font-medium">{{ $o->title }}</a></td>
                    <td class="text-ink-300">{{ $o->displayName() }}</td>
                    <td class="text-ink-300">{{ Catalog::label(Catalog::SERVICE_TYPES, $o->service_type) }}</td>
                    <td class="text-ink-300">{{ $o->event_date?->format('d/m/Y') ?? '—' }}</td>
                    <td class="text-ink-300">{{ Catalog::label(Catalog::SOURCES, $o->source) }}</td>
                    <td class="text-ink-300">{{ $o->user?->name ?? '—' }}</td>
                    <td class="text-right tabular-nums">{{ $o->estimated_value ? money($o->estimated_value) : '—' }}</td>
                    <td><x-badge :status="$o->stage">{{ Catalog::STAGES[$o->stage] }}</x-badge></td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty>No hay oportunidades con estos filtros.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $opportunities->links() }}
</x-app-layout>
