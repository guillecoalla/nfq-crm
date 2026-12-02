@props(['subject', 'type'])
<div class="card card-pad">
    <div class="card-title">Historial y notas</div>
    <form method="POST" action="{{ route('activities.store') }}" class="mb-4 space-y-2" x-data="{ t: 'nota' }">
        @csrf
        <input type="hidden" name="subject_type" value="{{ $type }}">
        <input type="hidden" name="subject_id" value="{{ $subject->id }}">
        <input type="hidden" name="type" :value="t">
        <div class="flex gap-1 text-xs">
            @foreach (['nota' => 'Nota', 'llamada' => 'Llamada', 'email' => 'Email', 'reunion' => 'Reunión'] as $k => $l)
                <button type="button" @click="t='{{ $k }}'" :class="t==='{{ $k }}' ? 'bg-ink-600 text-white' : 'text-ink-400 hover:text-white'" class="px-2 py-1 rounded">{{ $l }}</button>
            @endforeach
        </div>
        <textarea name="body" rows="2" required class="input" placeholder="¿Qué ha pasado? Llamada, acuerdo, cambio de fecha…"></textarea>
        <div class="text-right"><button class="btn-secondary btn-sm">Añadir</button></div>
    </form>
    <ol class="space-y-3">
        @forelse ($subject->activities as $a)
            <li class="flex gap-3 text-sm group">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $a->type === 'sistema' ? 'bg-ink-500' : 'bg-coral' }}"></span>
                <div class="min-w-0 flex-1">
                    <div class="whitespace-pre-line {{ $a->type === 'sistema' ? 'text-ink-300' : '' }}">@if ($a->type !== 'sistema' && $a->type !== 'nota')<span class="text-xs font-semibold text-violet-300 uppercase mr-1">{{ \App\Support\Catalog::ACTIVITY_TYPES[$a->type] }}</span>@endif{{ $a->body }}</div>
                    <div class="text-xs text-ink-500 mt-0.5">{{ $a->user?->name ?? 'Sistema' }} · {{ $a->created_at->format('d/m/Y H:i') }}</div>
                </div>
                @if ($a->type !== 'sistema' && ($a->user_id === auth()->id() || auth()->user()->isAdmin()))
                    <form method="POST" action="{{ route('activities.destroy', $a) }}" class="opacity-0 group-hover:opacity-100" onsubmit="return confirm('¿Borrar esta nota?')">@csrf @method('DELETE')
                        <button class="text-ink-500 hover:text-coral text-xs">✕</button>
                    </form>
                @endif
            </li>
        @empty
            <li class="text-sm text-ink-400">Sin actividad todavía.</li>
        @endforelse
    </ol>
</div>
