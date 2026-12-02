@php use App\Support\Catalog; @endphp
<x-app-layout :title="$client->exists ? $client->name : 'Nuevo cliente'">
    <x-slot name="header"><x-page-title :back="$client->exists ? route('clients.show', $client) : route('clients.index')">{{ $client->exists ? 'Editar cliente' : 'Nuevo cliente' }}</x-page-title></x-slot>

    <form method="POST" action="{{ $client->exists ? route('clients.update', $client) : route('clients.store') }}" class="space-y-6 max-w-4xl">
        @csrf @if ($client->exists) @method('PUT') @endif
        <div class="card card-pad grid sm:grid-cols-2 gap-4">
            <x-field name="name" label="Nombre comercial" :value="$client->name" required class="sm:col-span-2" />
            <x-select name="type" label="Tipo de cliente" :options="Catalog::CLIENT_TYPES" :value="$client->type" required />
            <x-field name="legal_name" label="Razón social" :value="$client->legal_name" />
            <x-field name="tax_id" label="CIF / NIF" :value="$client->tax_id" />
            <x-field name="payment_terms_days" type="number" min="0" label="Plazo de pago (días)" :value="$client->payment_terms_days" required />
            <x-field name="email" type="email" label="Email general / facturación" :value="$client->email" />
            <x-field name="phone" label="Teléfono" :value="$client->phone" />
            <x-field name="website" label="Web" :value="$client->website" />
            <x-field name="dir3_code" label="Códigos DIR3 (FACe)" :value="$client->dir3_code" help="Sólo administraciones públicas: oficina contable / órgano gestor / unidad tramitadora." />
        </div>
        <div class="card card-pad grid sm:grid-cols-4 gap-4">
            <x-field name="address" label="Dirección" :value="$client->address" class="sm:col-span-4" />
            <x-field name="postal_code" label="C.P." :value="$client->postal_code" />
            <x-field name="city" label="Localidad" :value="$client->city" />
            <x-field name="province" label="Provincia" :value="$client->province" />
            <x-field name="country" label="País (ISO)" :value="$client->country" maxlength="2" />
        </div>
        @unless ($client->exists)
            <div class="card card-pad grid sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2 card-title mb-0">Contacto principal (opcional)</div>
                <x-field name="contact_name" label="Nombre" />
                <x-field name="contact_position" label="Cargo" />
                <x-field name="contact_email" type="email" label="Email" />
                <x-field name="contact_phone" label="Teléfono" />
            </div>
        @endunless
        <div class="card card-pad">
            <x-field name="notes" type="textarea" label="Notas internas" :value="$client->notes" />
        </div>
        <div class="flex gap-2">
            <button class="btn-primary">Guardar</button>
            <a href="{{ url()->previous() }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</x-app-layout>
