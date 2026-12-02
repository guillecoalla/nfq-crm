@php use App\Support\Catalog; @endphp
<x-app-layout :title="$member->exists ? $member->name : 'Nuevo técnico'">
    <x-slot name="header"><x-page-title :back="route('crew.index')">{{ $member->exists ? 'Editar técnico' : 'Nuevo técnico' }}</x-page-title></x-slot>
    <form method="POST" action="{{ $member->exists ? route('crew.update', $member) : route('crew.store') }}" class="max-w-2xl space-y-6">
        @csrf @if ($member->exists) @method('PUT') @endif
        <div class="card card-pad grid sm:grid-cols-2 gap-4">
            <x-field name="name" label="Nombre" :value="$member->name" required class="sm:col-span-2" />
            <x-select name="speciality" label="Especialidad principal" :options="Catalog::CREW_SPECIALITIES" :value="$member->speciality" required />
            <x-field name="day_rate" type="number" step="0.01" min="0" label="Tarifa por jornada (€)" :value="$member->day_rate" />
            <x-field name="phone" label="Teléfono" :value="$member->phone" />
            <x-field name="email" type="email" label="Email" :value="$member->email" />
            <x-field name="notes" type="textarea" rows="3" label="Notas (otras especialidades, material propio, disponibilidad…)" :value="$member->notes" class="sm:col-span-2" />
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_freelance" value="0"><input type="checkbox" name="is_freelance" value="1" class="checkbox" @checked(old('is_freelance', $member->is_freelance))> Freelance / colaborador externo</label>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" class="checkbox" @checked(old('active', $member->active))> Activo</label>
        </div>
        <div class="flex gap-2"><button class="btn-primary">Guardar</button><a href="{{ url()->previous() }}" class="btn-ghost">Cancelar</a></div>
    </form>
    @if ($member->exists)
        <form method="POST" action="{{ route('crew.destroy', $member) }}" onsubmit="return confirm('¿Eliminar? Se quitará también de las producciones. Mejor márcalo como inactivo.')" class="mt-6">@csrf @method('DELETE')
            <button class="text-xs text-ink-500 hover:text-coral">Eliminar técnico</button>
        </form>
    @endif
</x-app-layout>
