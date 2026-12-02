<x-app-layout :title="$invoice->exists ? 'Editar factura' : 'Nueva factura'">
    <x-slot name="header"><x-page-title :back="$invoice->exists ? route('invoices.show', $invoice) : route('invoices.index')" sub="Borrador: el número correlativo se asigna al emitir.">{{ $invoice->exists ? 'Editar factura (borrador)' : 'Nueva factura' }}</x-page-title></x-slot>

    <form method="POST" action="{{ $invoice->exists ? route('invoices.update', $invoice) : route('invoices.store') }}" class="space-y-6"
          x-data="{ terms: @js($clients->pluck('payment_terms_days', 'id')), setDue(e) { const d = this.terms[e.target.value]; if (d === undefined) return; const f = document.getElementById('f_issue_date').value; if (!f) return; const dt = new Date(f); dt.setDate(dt.getDate() + d); document.getElementById('f_due_date').value = dt.toISOString().slice(0, 10); } }">
        @csrf @if ($invoice->exists) @method('PUT') @endif

        <div class="card card-pad grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-field name="title" label="Concepto" :value="$invoice->title" required class="sm:col-span-2" />
            <x-select name="client_id" label="Cliente" :options="$clients->pluck('name', 'id')" :value="$invoice->client_id" required placeholder="Selecciona…" @change="setDue($event)" />
            <x-field name="client_reference" label="Ref. cliente / nº pedido / expediente" :value="$invoice->client_reference" />
            <x-field name="issue_date" type="date" label="Fecha de emisión" :value="$invoice->issue_date?->format('Y-m-d')" required />
            <x-field name="due_date" type="date" label="Vencimiento" :value="$invoice->due_date?->format('Y-m-d')" />
            <x-field name="notes" type="textarea" rows="2" label="Observaciones (aparecen en el PDF)" :value="$invoice->notes" class="sm:col-span-2" />
        </div>

        @include('partials.items-editor', ['items' => $items, 'discount' => old('discount_pct', $invoice->discount_pct), 'tax' => old('tax_rate', $invoice->tax_rate), 'withholding' => old('withholding_pct', $invoice->withholding_pct ?? 0)])

        <div class="flex gap-2">
            <button class="btn-primary">Guardar borrador</button>
            <a href="{{ url()->previous() }}" class="btn-ghost">Cancelar</a>
        </div>
    </form>
</x-app-layout>
