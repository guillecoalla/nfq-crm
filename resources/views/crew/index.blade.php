@php use App\Support\Catalog; @endphp
<x-app-layout title="Equipo técnico">
    <x-slot name="header"><x-page-title sub="Plantilla y freelances que asignas a las producciones">Equipo técnico</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('crew.create') }}" class="btn-primary">+ Añadir técnico</a></x-slot>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Nombre</th><th>Especialidad</th><th>Tipo</th><th>Contacto</th><th class="text-right">Tarifa/jornada</th><th class="text-right">Próximas</th></tr></thead>
            <tbody>
            @forelse ($crew as $c)
                <tr class="{{ $c->active ? '' : 'opacity-50' }}">
                    <td><a href="{{ route('crew.show', $c) }}" class="link font-medium">{{ $c->name }}</a>@unless ($c->active) <x-badge>Inactivo</x-badge>@endunless</td>
                    <td class="text-ink-300">{{ Catalog::label(Catalog::CREW_SPECIALITIES, $c->speciality) }}</td>
                    <td>{!! $c->is_freelance ? '<span class="badge bg-violet/10 text-violet-300 border-violet/30">Freelance</span>' : '<span class="badge bg-white/5 text-ink-300 border-white/10">Plantilla</span>' !!}</td>
                    <td class="text-ink-300 text-xs">{{ $c->phone }}<div>{{ $c->email }}</div></td>
                    <td class="text-right tabular-nums">{{ $c->day_rate ? money($c->day_rate) : '—' }}</td>
                    <td class="text-right tabular-nums">{{ $c->upcoming_count ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty>Aún no has dado de alta a nadie.</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
