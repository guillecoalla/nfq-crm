@php use App\Support\Catalog; @endphp
<x-app-layout :title="$member->name">
    <x-slot name="header"><x-page-title :back="route('crew.index')" :sub="Catalog::label(Catalog::CREW_SPECIALITIES, $member->speciality).' · '.($member->is_freelance ? 'Freelance' : 'Plantilla')">{{ $member->name }}</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('crew.edit', $member) }}" class="btn-secondary">Editar</a></x-slot>
    <div class="grid lg:grid-cols-3 gap-6">
        <div class="card card-pad">
            <dl class="dl">
                <dt>Teléfono</dt><dd>{{ $member->phone ?: '—' }}</dd>
                <dt>Email</dt><dd>{{ $member->email ?: '—' }}</dd>
                <dt>Tarifa por jornada</dt><dd>{{ $member->day_rate ? money($member->day_rate) : '—' }}</dd>
            </dl>
            @if ($member->notes)<div class="text-sm text-ink-300 whitespace-pre-line border-t border-white/10 pt-3">{{ $member->notes }}</div>@endif
        </div>
        <div class="lg:col-span-2 card">
            <div class="px-5 pt-5 card-title mb-0">Producciones</div>
            <div class="divide-y divide-white/5 mt-2">
                @forelse ($member->productions as $p)
                    <a href="{{ route('productions.show', $p) }}" class="flex items-center gap-3 px-5 py-2.5 hover:bg-white/[.02] text-sm {{ $p->ends_at->isPast() ? 'opacity-60' : '' }}">
                        <span class="text-xs text-ink-400 w-24">{{ $p->starts_at->format('d/m/Y') }}</span>
                        <span class="flex-1 truncate">{{ $p->title }}</span>
                        <span class="text-xs text-ink-400">{{ $p->pivot->role }}</span>
                        @if ($p->pivot->fee)<span class="text-xs tabular-nums">{{ money($p->pivot->fee) }}</span>@endif
                        <x-badge :status="$p->status">{{ Catalog::PRODUCTION_STATUSES[$p->status] }}</x-badge>
                    </a>
                @empty
                    <x-empty>Sin producciones asignadas.</x-empty>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
