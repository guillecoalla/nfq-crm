@php use App\Support\Catalog; $p = $production; @endphp
<x-app-layout :title="$p->exists ? $p->title : 'Nueva producción'">
    <x-slot name="header"><x-page-title :back="$p->exists ? route('productions.show', $p) : route('productions.index')">{{ $p->exists ? 'Editar producción' : 'Nueva producción' }}</x-page-title></x-slot>

    <form method="POST" action="{{ $p->exists ? route('productions.update', $p) : route('productions.store') }}" class="space-y-6"
          x-data="{ crew: @js(array_values($selectedCrew)), equipment: @js(array_values($selectedEquipment)), rates: @js($crewMembers->pluck('day_rate', 'id')), specs: @js($crewMembers->mapWithKeys(fn ($c) => [$c->id => Catalog::CREW_SPECIALITIES[$c->speciality] ?? ''])) }">
        @csrf @if ($p->exists) @method('PUT') @endif

        <div class="card card-pad grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="title" label="Título" :value="$p->title" required class="sm:col-span-2" placeholder="p. ej. Sporting – Racing · J18 · El Molinón" />
            <x-select name="service_type" label="Tipo de servicio" :options="Catalog::SERVICE_TYPES" :value="$p->service_type" required />
            <x-select name="status" label="Estado" :options="Catalog::PRODUCTION_STATUSES" :value="$p->status" required />
            <x-select name="client_id" label="Cliente" :options="$clients->pluck('name', 'id')" :value="$p->client_id" placeholder="—" />
            <x-select name="quote_id" label="Presupuesto" :options="$quotes->mapWithKeys(fn ($q) => [$q->id => $q->number.' · '.$q->title])" :value="$p->quote_id" placeholder="—" />
            <x-field name="location" label="Lugar" :value="$p->location" class="sm:col-span-2" placeholder="Estadio El Molinón, Gijón" />
            <x-field name="starts_at" type="datetime-local" label="Inicio" :value="$p->starts_at?->format('Y-m-d\TH:i')" required />
            <x-field name="ends_at" type="datetime-local" label="Fin" :value="$p->ends_at?->format('Y-m-d\TH:i')" required />
            <x-field name="call_time" type="datetime-local" label="Citación del equipo" :value="$p->call_time?->format('Y-m-d\TH:i')" />
            <x-field name="venue_contact" label="Contacto en el recinto" :value="$p->venue_contact" placeholder="Nombre y teléfono" />
            <x-field name="delivery" label="Entrega / señal" :value="$p->delivery" class="sm:col-span-2" placeholder="Fibra a RTPA, SRT a cliente, YouTube + web, entrega ISO en disco…" />
            <x-field name="notes" type="textarea" rows="3" label="Notas técnicas y logísticas" :value="$p->notes" class="sm:col-span-2" placeholder="Posiciones de cámara, acreditaciones, parking UM, catering…" />
        </div>

        <div class="grid lg:grid-cols-2 gap-6">
            <div class="card card-pad">
                <div class="flex items-center justify-between mb-3">
                    <div class="card-title mb-0">Equipo humano</div>
                    <button type="button" @click="crew.push({ id: '', role: '', fee: '' })" class="text-xs text-coral">+ Añadir técnico</button>
                </div>
                <div class="space-y-2">
                    <template x-for="(row, i) in crew" :key="i">
                        <div class="grid grid-cols-12 gap-2">
                            <select :name="`crew[${i}][id]`" x-model="row.id" @change="if (!row.fee && rates[row.id]) row.fee = rates[row.id]; if (!row.role) row.role = specs[row.id]" class="input col-span-5">
                                <option value="">Selecciona…</option>
                                @foreach ($crewMembers as $c)<option value="{{ $c->id }}">{{ $c->name }}{{ $c->is_freelance ? ' (freelance)' : '' }}</option>@endforeach
                            </select>
                            <input :name="`crew[${i}][role]`" x-model="row.role" placeholder="Función (Cám. 3, Realizador…)" class="input col-span-4">
                            <input :name="`crew[${i}][fee]`" x-model="row.fee" type="number" step="0.01" min="0" placeholder="Caché €" class="input col-span-2 text-right">
                            <button type="button" @click="crew.splice(i, 1)" class="text-ink-500 hover:text-coral col-span-1">✕</button>
                        </div>
                    </template>
                    <p x-show="crew.length === 0" class="text-sm text-ink-400">Sin técnicos asignados. @if ($crewMembers->isEmpty())<a href="{{ route('crew.create') }}" class="text-coral">Da de alta tu equipo técnico</a>.@endif</p>
                </div>
            </div>

            <div class="card card-pad">
                <div class="flex items-center justify-between mb-3">
                    <div class="card-title mb-0">Material reservado</div>
                    <button type="button" @click="equipment.push({ id: '', quantity: 1 })" class="text-xs text-coral">+ Añadir material</button>
                </div>
                <div class="space-y-2">
                    <template x-for="(row, i) in equipment" :key="i">
                        <div class="grid grid-cols-12 gap-2">
                            <select :name="`equipment[${i}][id]`" x-model="row.id" class="input col-span-9">
                                <option value="">Selecciona…</option>
                                @foreach ($equipmentList->groupBy('category') as $cat => $items)
                                    <optgroup label="{{ Catalog::label(Catalog::EQUIPMENT_CATEGORIES, $cat) }}">
                                        @foreach ($items as $e)<option value="{{ $e->id }}">{{ $e->name }}{{ $e->status === 'mantenimiento' ? ' (en mantenimiento)' : '' }}</option>@endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <input :name="`equipment[${i}][quantity]`" x-model="row.quantity" type="number" min="1" class="input col-span-2 text-right">
                            <button type="button" @click="equipment.splice(i, 1)" class="text-ink-500 hover:text-coral col-span-1">✕</button>
                        </div>
                    </template>
                    <p x-show="equipment.length === 0" class="text-sm text-ink-400">Sin material reservado. @if ($equipmentList->isEmpty())<a href="{{ route('equipment.create') }}" class="text-coral">Da de alta el inventario</a>.@endif</p>
                </div>
            </div>
        </div>
        <p class="text-xs text-ink-400">Al guardar se avisa si algún técnico o material ya está en otra producción en esas mismas horas.</p>

        <div class="flex gap-2">
            <button class="btn-primary">Guardar producción</button>
            <a href="{{ url()->previous() }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</x-app-layout>
