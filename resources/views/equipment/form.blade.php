@php use App\Support\Catalog; @endphp
<x-app-layout :title="$item->exists ? $item->name : 'Nuevo material'">
    <x-slot name="header"><x-page-title :back="route('equipment.index')">{{ $item->exists ? 'Editar material' : 'Nuevo material' }}</x-page-title></x-slot>
    <form method="POST" action="{{ $item->exists ? route('equipment.update', $item) : route('equipment.store') }}" class="max-w-2xl space-y-6">
        @csrf @if ($item->exists) @method('PUT') @endif
        <div class="card card-pad grid sm:grid-cols-2 gap-4">
            <x-field name="name" label="Nombre" :value="$item->name" required class="sm:col-span-2" placeholder="p. ej. Sony PXW-Z750 #2" />
            <x-select name="category" label="Categoría" :options="Catalog::EQUIPMENT_CATEGORIES" :value="$item->category" required />
            <x-select name="status" label="Estado" :options="Catalog::EQUIPMENT_STATUSES" :value="$item->status" required />
            <x-field name="serial_number" label="Nº de serie" :value="$item->serial_number" />
            <x-field name="day_rate" type="number" step="0.01" min="0" label="Tarifa de alquiler por jornada (€)" :value="$item->day_rate" />
            <x-field name="notes" type="textarea" rows="3" label="Notas" :value="$item->notes" class="sm:col-span-2" />
        </div>
        <div class="flex gap-2"><button class="btn-primary">Guardar</button><a href="{{ route('equipment.index') }}" class="btn-ghost">Cancelar</a></div>
    </form>
    @if ($item->exists)
        <form method="POST" action="{{ route('equipment.destroy', $item) }}" onsubmit="return confirm('¿Eliminar del inventario? Mejor márcalo como «De baja» para conservar el historial.')" class="mt-6">@csrf @method('DELETE')
            <button class="text-xs text-ink-500 hover:text-coral">Eliminar material</button>
        </form>
    @endif
</x-app-layout>
