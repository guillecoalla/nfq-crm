@php use App\Support\Catalog; @endphp
<x-app-layout title="Oportunidades">
    <x-slot name="header"><x-page-title sub="Arrastra las tarjetas para cambiar de etapa. Las cerradas se muestran 30 días.">Oportunidades</x-page-title></x-slot>
    <x-slot name="actions"><a href="{{ route('opportunities.create') }}" class="btn-primary">+ Nueva oportunidad</a></x-slot>

    @include('opportunities._toolbar', ['view' => 'kanban'])

    <div x-data="kanban('{{ url('opportunities') }}')" class="flex gap-4 overflow-x-auto pb-4 -mx-4 px-4 sm:mx-0 sm:px-0">
        @foreach (Catalog::STAGES as $stage => $label)
            @php $items = $columns[$stage] ?? collect(); @endphp
            <div class="flex-1 min-w-[230px] flex flex-col rounded-xl bg-ink-900 border border-white/10"
                 @dragover.prevent="over='{{ $stage }}'" @dragleave="over=null" @drop.prevent="drop('{{ $stage }}', $event)"
                 :class="over==='{{ $stage }}' && 'ring-2 ring-violet/50'">
                <div class="px-3 py-3 flex items-center justify-between border-b border-white/5">
                    <div class="flex items-center gap-2"><x-badge :status="$stage">{{ $label }}</x-badge><span class="text-xs text-ink-400" data-count>{{ $items->count() }}</span></div>
                    <span class="text-xs tabular-nums text-ink-300">{{ money($items->sum('estimated_value')) }}</span>
                </div>
                <div class="p-2 space-y-2 min-h-[120px] flex-1" data-stage="{{ $stage }}">
                    @foreach ($items as $o)
                        <a href="{{ route('opportunities.show', $o) }}" draggable="true" data-id="{{ $o->id }}"
                           @dragstart="drag({{ $o->id }}, $event)"
                           class="block rounded-lg bg-ink-850 border border-white/10 p-3 hover:border-white/25 cursor-grab active:cursor-grabbing {{ in_array($stage, ['ganado','perdido']) ? 'opacity-70' : '' }}">
                            <div class="flex items-start gap-2">
                                <div class="text-sm font-medium leading-snug flex-1">{{ $o->title }}</div>
                                @if ($o->source === 'web')<x-badge color="violet">Web</x-badge>@endif
                            </div>
                            <div class="text-xs text-ink-400 mt-1 truncate">{{ $o->displayName() }}</div>
                            <div class="flex items-center gap-2 mt-2 text-xs">
                                <span class="text-ink-300 truncate flex-1">{{ Catalog::SERVICE_TYPES[$o->service_type] ?? '' }}</span>
                                @if ($o->event_date)<span class="{{ $o->event_date->isPast() && $o->isOpen() ? 'text-coral' : 'text-ink-400' }}">{{ $o->event_date->format('d/m') }}</span>@endif
                            </div>
                            @if ($o->estimated_value)<div class="mt-1 text-sm tabular-nums font-medium">{{ money($o->estimated_value) }}</div>@endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    @push('scripts')
    <script>
        function kanban(base) {
            return {
                over: null, dragId: null,
                drag(id, e) { this.dragId = id; e.dataTransfer.effectAllowed = 'move'; },
                async drop(stage, e) {
                    this.over = null;
                    const card = document.querySelector(`[data-id="${this.dragId}"]`);
                    const target = e.currentTarget.querySelector('[data-stage]');
                    if (!card || card.parentElement === target) return;
                    let lost_reason = null;
                    if (stage === 'perdido') {
                        lost_reason = prompt('Motivo de la pérdida (precio, fecha, otra productora…)');
                        if (lost_reason === null) return;
                    }
                    const res = await fetch(`${base}/${this.dragId}/stage`, {
                        method: 'PATCH',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                                   'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({ stage, lost_reason }),
                    });
                    if (res.ok) { window.location.reload(); } else { alert('No se pudo mover la tarjeta.'); }
                },
            };
        }
    </script>
    @endpush
</x-app-layout>
