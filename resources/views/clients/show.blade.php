@php use App\Support\Catalog; @endphp
<x-app-layout :title="$client->name">
    <x-slot name="header">
        <x-page-title :back="route('clients.index')" :sub="Catalog::label(Catalog::CLIENT_TYPES, $client->type).($client->city ? ' · '.$client->city : '')">{{ $client->name }}</x-page-title>
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('opportunities.create', ['client_id' => $client->id]) }}" class="btn-secondary">+ Oportunidad</a>
        <a href="{{ route('quotes.create', ['client_id' => $client->id]) }}" class="btn-secondary">+ Presupuesto</a>
        <a href="{{ route('clients.edit', $client) }}" class="btn-secondary">Editar</a>
    </x-slot>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat label="Facturado (total)" :value="money($billed)" />
        <x-stat label="Pendiente de cobro" :value="money($outstanding)" />
        <x-stat label="Producciones" :value="$client->productions->count()" />
        <x-stat label="Oportunidades abiertas" :value="$client->opportunities->filter->isOpen()->count()" />
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="space-y-6">
            <div class="card card-pad">
                <div class="card-title">Datos fiscales</div>
                <dl class="dl">
                    <dt>Razón social</dt><dd>{{ $client->legal_name ?: $client->name }}</dd>
                    <dt>CIF / NIF</dt><dd>{{ $client->tax_id ?: '—' }}</dd>
                    <dt>Dirección</dt><dd>{{ $client->fullAddress() ?: '—' }}</dd>
                    <dt>Email / Teléfono</dt><dd>{{ $client->email ?: '—' }} · {{ $client->phone ?: '—' }}</dd>
                    <dt>Plazo de pago</dt><dd>{{ $client->payment_terms_days }} días</dd>
                    @if ($client->dir3_code)<dt>DIR3</dt><dd>{{ $client->dir3_code }}</dd>@endif
                    @if ($client->website)<dt>Web</dt><dd><a class="text-coral" target="_blank" rel="noopener" href="{{ str_starts_with($client->website, 'http') ? $client->website : 'https://'.$client->website }}">{{ $client->website }}</a></dd>@endif
                </dl>
                @if ($client->notes)<div class="mt-2 text-sm text-ink-300 whitespace-pre-line border-t border-white/10 pt-3">{{ $client->notes }}</div>@endif
            </div>

            <div class="card card-pad" x-data="{ adding: false, editing: null }">
                <div class="flex items-center justify-between mb-3">
                    <div class="card-title mb-0">Contactos</div>
                    <button @click="adding = !adding" class="text-xs text-coral">+ Añadir</button>
                </div>
                <form x-show="adding" x-cloak method="POST" action="{{ route('contacts.store', $client) }}" class="space-y-2 mb-4 p-3 rounded-lg bg-ink-900">
                    @csrf
                    <input name="name" required placeholder="Nombre" class="input">
                    <input name="position" placeholder="Cargo (p. ej. Jefe de prensa)" class="input">
                    <input name="email" type="email" placeholder="Email" class="input">
                    <input name="phone" placeholder="Teléfono" class="input">
                    <label class="flex items-center gap-2 text-xs text-ink-300"><input type="checkbox" name="is_primary" value="1" class="checkbox"> Contacto principal</label>
                    <button class="btn-secondary btn-sm">Guardar contacto</button>
                </form>
                <ul class="space-y-3">
                    @forelse ($client->contacts as $ct)
                        <li class="text-sm">
                            <div x-show="editing !== {{ $ct->id }}">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium">{{ $ct->name }}</span>
                                    @if ($ct->is_primary)<x-badge color="violet">Principal</x-badge>@endif
                                    <button @click="editing = {{ $ct->id }}" class="ml-auto text-xs text-ink-400 hover:text-white">Editar</button>
                                </div>
                                @if ($ct->position)<div class="text-xs text-ink-400">{{ $ct->position }}</div>@endif
                                <div class="text-xs text-ink-300 mt-0.5">
                                    @if ($ct->email)<a href="mailto:{{ $ct->email }}" class="hover:text-coral">{{ $ct->email }}</a>@endif
                                    @if ($ct->phone) · <a href="tel:{{ $ct->phone }}" class="hover:text-coral">{{ $ct->phone }}</a>@endif
                                </div>
                            </div>
                            <form x-show="editing === {{ $ct->id }}" x-cloak method="POST" action="{{ route('contacts.update', $ct) }}" class="space-y-2 p-3 rounded-lg bg-ink-900">
                                @csrf @method('PUT')
                                <input name="name" required value="{{ $ct->name }}" class="input">
                                <input name="position" value="{{ $ct->position }}" placeholder="Cargo" class="input">
                                <input name="email" type="email" value="{{ $ct->email }}" placeholder="Email" class="input">
                                <input name="phone" value="{{ $ct->phone }}" placeholder="Teléfono" class="input">
                                <label class="flex items-center gap-2 text-xs text-ink-300"><input type="checkbox" name="is_primary" value="1" class="checkbox" @checked($ct->is_primary)> Contacto principal</label>
                                <div class="flex gap-2">
                                    <button class="btn-secondary btn-sm">Guardar</button>
                                    <button type="button" @click="editing = null" class="btn-ghost btn-sm">Cancelar</button>
                                    <button form="del-contact-{{ $ct->id }}" class="btn-ghost btn-sm text-coral ml-auto">Eliminar</button>
                                </div>
                            </form>
                            <form id="del-contact-{{ $ct->id }}" method="POST" action="{{ route('contacts.destroy', $ct) }}" onsubmit="return confirm('¿Eliminar contacto?')">@csrf @method('DELETE')</form>
                        </li>
                    @empty
                        <li class="text-sm text-ink-400">Sin contactos.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="lg:col-span-2 space-y-6 min-w-0">
            <div class="card overflow-x-auto">
                <div class="px-5 pt-5 card-title mb-0">Oportunidades</div>
                <table class="table mt-2">
                    <tbody>
                    @forelse ($client->opportunities as $o)
                        <tr>
                            <td><a href="{{ route('opportunities.show', $o) }}" class="link">{{ $o->title }}</a><div class="text-xs text-ink-400">{{ Catalog::label(Catalog::SERVICE_TYPES, $o->service_type) }}</div></td>
                            <td class="text-ink-300 text-xs">{{ $o->event_date?->format('d/m/Y') }}</td>
                            <td class="text-right tabular-nums">{{ $o->estimated_value ? money($o->estimated_value) : '' }}</td>
                            <td class="text-right"><x-badge :status="$o->stage">{{ Catalog::STAGES[$o->stage] }}</x-badge></td>
                        </tr>
                    @empty
                        <tr><td><x-empty>Sin oportunidades.</x-empty></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <div class="card">
                    <div class="px-5 pt-5 card-title mb-0">Presupuestos</div>
                    <div class="divide-y divide-white/5 mt-2">
                        @forelse ($client->quotes as $q)
                            <a href="{{ route('quotes.show', $q) }}" class="flex items-center gap-2 px-5 py-2.5 hover:bg-white/[.02] text-sm">
                                <span class="font-mono text-xs text-ink-400">{{ $q->number }}</span>
                                <span class="truncate flex-1">{{ $q->title }}</span>
                                <span class="tabular-nums">{{ money($q->total) }}</span>
                                <x-badge :status="$q->status">{{ Catalog::QUOTE_STATUSES[$q->status] }}</x-badge>
                            </a>
                        @empty
                            <x-empty>Sin presupuestos.</x-empty>
                        @endforelse
                    </div>
                </div>
                <div class="card">
                    <div class="px-5 pt-5 card-title mb-0">Facturas</div>
                    <div class="divide-y divide-white/5 mt-2">
                        @forelse ($client->invoices as $i)
                            <a href="{{ route('invoices.show', $i) }}" class="flex items-center gap-2 px-5 py-2.5 hover:bg-white/[.02] text-sm">
                                <span class="font-mono text-xs text-ink-400">{{ $i->status === 'borrador' ? 'Borrador' : $i->number }}</span>
                                <span class="truncate flex-1">{{ $i->title }}</span>
                                <span class="tabular-nums">{{ money($i->total) }}</span>
                                <x-badge :status="$i->isOverdue() ? 'vencida' : $i->status">{{ $i->isOverdue() ? 'Vencida' : Catalog::INVOICE_STATUSES[$i->status] }}</x-badge>
                            </a>
                        @empty
                            <x-empty>Sin facturas.</x-empty>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="px-5 pt-5 card-title mb-0">Producciones</div>
                <div class="divide-y divide-white/5 mt-2">
                    @forelse ($client->productions as $p)
                        <a href="{{ route('productions.show', $p) }}" class="flex items-center gap-3 px-5 py-2.5 hover:bg-white/[.02] text-sm">
                            <span class="text-xs text-ink-400 w-20">{{ $p->starts_at->format('d/m/Y') }}</span>
                            <span class="truncate flex-1">{{ $p->title }}</span>
                            <span class="text-xs text-ink-400 hidden sm:inline">{{ $p->location }}</span>
                            <x-badge :status="$p->status">{{ Catalog::PRODUCTION_STATUSES[$p->status] }}</x-badge>
                        </a>
                    @empty
                        <x-empty>Sin producciones.</x-empty>
                    @endforelse
                </div>
            </div>

            <x-activity-feed :subject="$client" type="client" />

            <form method="POST" action="{{ route('clients.destroy', $client) }}" onsubmit="return confirm('¿Eliminar este cliente?')" class="text-right">
                @csrf @method('DELETE')
                <button class="text-xs text-ink-500 hover:text-coral">Eliminar cliente</button>
            </form>
        </div>
    </div>
</x-app-layout>
