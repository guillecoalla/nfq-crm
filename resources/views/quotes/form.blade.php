@php use App\Support\Catalog; @endphp
<x-app-layout :title="$quote->exists ? $quote->number : 'Nuevo presupuesto'">
    <x-slot name="header"><x-page-title :back="$quote->exists ? route('quotes.show', $quote) : route('quotes.index')">{{ $quote->exists ? 'Editar presupuesto '.$quote->number : 'Nuevo presupuesto' }}</x-page-title></x-slot>

    <form method="POST" action="{{ $quote->exists ? route('quotes.update', $quote) : route('quotes.store') }}" class="space-y-6">
        @csrf @if ($quote->exists) @method('PUT') @endif

        <div class="card card-pad grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="title" label="Título" :value="$quote->title" required class="sm:col-span-2" placeholder="p. ej. Producción multicámara · Jornada 12 LaLiga Hypermotion" />
            <x-select name="client_id" label="Cliente" :options="$clients->pluck('name', 'id')" :value="$quote->client_id" required placeholder="Selecciona…" />
            <x-select name="service_type" label="Tipo de servicio" :options="Catalog::SERVICE_TYPES" :value="$quote->service_type" required />
            <x-select name="opportunity_id" label="Oportunidad vinculada" :options="$opportunities->pluck('title', 'id')->when($quote->opportunity_id && ! $opportunities->contains('id', $quote->opportunity_id), fn ($c) => $c->put($quote->opportunity_id, $quote->opportunity?->title))" :value="$quote->opportunity_id" placeholder="—" class="sm:col-span-2" />
            <x-field name="issue_date" type="date" label="Fecha" :value="$quote->issue_date?->format('Y-m-d')" required />
            <x-field name="valid_until" type="date" label="Válido hasta" :value="$quote->valid_until?->format('Y-m-d')" />
            <x-field name="event_date" type="date" label="Fecha del evento" :value="$quote->event_date?->format('Y-m-d')" />
            <x-field name="event_end_date" type="date" label="Hasta (si son varios días)" :value="$quote->event_end_date?->format('Y-m-d')" />
            <x-field name="location" label="Lugar" :value="$quote->location" class="sm:col-span-2" />
            <x-field name="intro" type="textarea" rows="3" label="Descripción del servicio (aparece en el PDF)" :value="$quote->intro" class="sm:col-span-2 lg:col-span-4"
                     placeholder="Producción y realización multicámara del encuentro con 6 cámaras, repeticiones, grafismo y entrega de señal…" />
        </div>

        @include('partials.items-editor', ['items' => $items, 'discount' => old('discount_pct', $quote->discount_pct), 'tax' => old('tax_rate', $quote->tax_rate), 'withholding' => null])

        <div class="card card-pad">
            <x-field name="conditions" type="textarea" rows="6" label="Condiciones" :value="$quote->conditions" />
        </div>

        <div class="flex gap-2">
            <button class="btn-primary">Guardar presupuesto</button>
            <a href="{{ url()->previous() }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</x-app-layout>
