@php
    use App\Support\Catalog;
    $contactsByClient = $clients->mapWithKeys(fn ($c) => [$c->id => $c->contacts->map->only(['id', 'name'])->values()]);
@endphp
<x-app-layout :title="$opportunity->exists ? $opportunity->title : 'Nueva oportunidad'">
    <x-slot name="header"><x-page-title :back="$opportunity->exists ? route('opportunities.show', $opportunity) : route('opportunities.index')">{{ $opportunity->exists ? 'Editar oportunidad' : 'Nueva oportunidad' }}</x-page-title></x-slot>

    <form method="POST" action="{{ $opportunity->exists ? route('opportunities.update', $opportunity) : route('opportunities.store') }}" class="space-y-6 max-w-4xl"
          x-data="{ client: '{{ old('client_id', $opportunity->client_id) }}', contacts: @js($contactsByClient), stage: '{{ old('stage', $opportunity->stage) }}' }">
        @csrf @if ($opportunity->exists) @method('PUT') @endif

        <div class="card card-pad grid sm:grid-cols-2 gap-4">
            <x-field name="title" label="Título" :value="$opportunity->title" required class="sm:col-span-2" placeholder="p. ej. Retransmisión Copa del Rey · Sporting – Oviedo" />
            <div>
                <label class="label">Cliente</label>
                <select name="client_id" x-model="client" class="input">
                    <option value="">— Sin cliente (lead) —</option>
                    @foreach ($clients as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                </select>
                @error('client_id')<p class="input-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Contacto</label>
                <select name="contact_id" class="input" :disabled="!client">
                    <option value="">—</option>
                    <template x-for="c in (contacts[client] || [])" :key="c.id">
                        <option :value="c.id" x-text="c.name" :selected="c.id == {{ (int) old('contact_id', $opportunity->contact_id) }}"></option>
                    </template>
                </select>
            </div>
            <x-select name="service_type" label="Tipo de servicio" :options="Catalog::SERVICE_TYPES" :value="$opportunity->service_type" required />
            <x-select name="source" label="Origen" :options="Catalog::SOURCES" :value="$opportunity->source" required />
            <div>
                <label class="label">Etapa <span class="text-coral">*</span></label>
                <select name="stage" x-model="stage" class="input">
                    @foreach (Catalog::STAGES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            <x-select name="user_id" label="Responsable" :options="$users->pluck('name', 'id')" :value="$opportunity->user_id" placeholder="—" />
            <div x-show="stage === 'perdido'" x-cloak class="sm:col-span-2">
                <x-field name="lost_reason" label="Motivo de pérdida" :value="$opportunity->lost_reason" placeholder="Precio, fecha ocupada, otra productora, cancelado…" />
            </div>
        </div>

        <div class="card card-pad grid sm:grid-cols-3 gap-4">
            <x-field name="event_date" type="date" label="Fecha del evento" :value="$opportunity->event_date?->format('Y-m-d')" />
            <x-field name="location" label="Lugar" :value="$opportunity->location" placeholder="Estadio, recinto, ciudad…" />
            <x-field name="estimated_value" type="number" step="0.01" min="0" label="Valor estimado (€, sin IVA)" :value="$opportunity->estimated_value" />
            <x-field name="expected_close_date" type="date" label="Cierre previsto" :value="$opportunity->expected_close_date?->format('Y-m-d')" />
            <x-field name="description" type="textarea" rows="5" label="Necesidades / descripción" :value="$opportunity->description" class="sm:col-span-3"
                     placeholder="Nº de cámaras, realización, grafismo, señal a entregar, streaming, plazos…" />
        </div>

        <div class="card card-pad grid sm:grid-cols-2 gap-4" x-show="!client">
            <div class="sm:col-span-2 card-title mb-0">Datos del lead (si aún no es cliente)</div>
            <x-field name="lead_name" label="Nombre" :value="$opportunity->lead_name" />
            <x-field name="lead_company" label="Empresa / Organización" :value="$opportunity->lead_company" />
            <x-field name="lead_email" type="email" label="Email" :value="$opportunity->lead_email" />
            <x-field name="lead_phone" label="Teléfono" :value="$opportunity->lead_phone" />
        </div>

        <div class="flex gap-2">
            <button class="btn-primary">Guardar</button>
            <a href="{{ url()->previous() }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</x-app-layout>
