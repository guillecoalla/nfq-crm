{{-- Editor de partidas compartido por presupuestos y facturas.
     Variables: $items (array), $discount, $tax, $withholding (null = sin IRPF) --}}
@php
    use App\Support\Catalog;
    $presets = [
        ['personal', 'Realizador/a', 'jornada'],
        ['personal', 'Productor/a', 'jornada'],
        ['personal', 'Operador/a de cámara', 'jornada'],
        ['personal', 'Técnico/a de sonido', 'jornada'],
        ['personal', 'Control de cámaras (CCU)', 'jornada'],
        ['camaras', 'Cámara de estudio/EFP con óptica', 'jornada'],
        ['camaras', 'Kit ENG (cámara, trípode, iluminación, micro)', 'jornada'],
        ['realizacion', 'Control de realización (mezclador, multiview, intercom)', 'jornada'],
        ['unidad_movil', 'Unidad móvil / flight-pack', 'jornada'],
        ['grafismo', 'Grafismo en directo (marcador, rótulos)', 'evento'],
        ['grafismo', 'Sistema de repeticiones con operador', 'jornada'],
        ['streaming', 'Emisión streaming multiplataforma', 'evento'],
        ['streaming', 'Conectividad bonding 4G/5G', 'jornada'],
        ['postproduccion', 'Edición de vídeo resumen', 'unidad'],
        ['postproduccion', 'Clips para redes sociales', 'unidad'],
        ['desplazamiento', 'Kilometraje', 'km'],
        ['desplazamiento', 'Dietas equipo técnico', 'jornada'],
    ];
@endphp
<div x-data="itemsEditor(@js(array_values($items)), {{ (float) $discount }}, {{ (float) $tax }}, {{ $withholding === null ? 'null' : (float) $withholding }})" class="card">
    <div class="flex flex-wrap items-center justify-between gap-2 px-5 pt-5">
        <div class="card-title mb-0">Partidas</div>
        <div class="flex gap-2" x-data="{ menu: false }">
            <div class="relative">
                <button type="button" @click="menu = !menu" class="btn-secondary btn-sm">Añadir partida habitual ▾</button>
                <div x-show="menu" x-cloak @click.outside="menu = false" class="absolute right-0 z-20 mt-1 w-80 max-h-80 overflow-y-auto rounded-lg border border-white/10 bg-ink-800 shadow-xl py-1">
                    @foreach ($presets as $p)
                        <button type="button" @click="add(@js($p[0]), @js($p[1]), @js($p[2])); menu = false" class="block w-full text-left px-3 py-1.5 text-sm hover:bg-white/5">
                            {{ $p[1] }} <span class="text-xs text-ink-400">· {{ Catalog::ITEM_CATEGORIES[$p[0]] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            <button type="button" @click="add()" class="btn-secondary btn-sm">+ Línea vacía</button>
        </div>
    </div>

    <div class="overflow-x-auto mt-3">
        <table class="table min-w-[860px] [&_td]:align-middle">
            <thead><tr><th class="w-44">Categoría</th><th>Descripción</th><th class="w-24">Cant.</th><th class="w-36">Unidad</th><th class="w-32">Precio ud.</th><th class="w-28 text-right">Importe</th><th class="w-16"></th></tr></thead>
            <tbody>
                <template x-for="(row, i) in rows" :key="row.key">
                    <tr>
                        <td><select :name="`items[${i}][category]`" x-model="row.category" class="input text-xs">
                            @foreach (Catalog::ITEM_CATEGORIES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                        </select></td>
                        <td><input :name="`items[${i}][description]`" x-model="row.description" class="input" placeholder="Descripción de la partida"></td>
                        <td><input :name="`items[${i}][quantity]`" x-model.number="row.quantity" type="number" step="0.01" min="0" class="input text-right"></td>
                        <td><select :name="`items[${i}][unit]`" x-model="row.unit" class="input text-xs">
                            @foreach (Catalog::UNITS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                        </select></td>
                        <td><input :name="`items[${i}][unit_price]`" x-model.number="row.unit_price" type="number" step="0.01" class="input text-right"></td>
                        <td class="text-right tabular-nums" x-text="fmt(row.quantity * row.unit_price)"></td>
                        <td class="whitespace-nowrap">
                            <button type="button" @click="move(i, -1)" class="text-ink-500 hover:text-white px-0.5" title="Subir">↑</button>
                            <button type="button" @click="rows.splice(i, 1)" class="text-ink-500 hover:text-coral px-0.5" title="Quitar">✕</button>
                        </td>
                    </tr>
                </template>
                <tr x-show="rows.length === 0"><td colspan="7"><div class="text-center py-6 text-sm text-ink-400">Añade partidas: personal, cámaras, realización, streaming…</div></td></tr>
            </tbody>
        </table>
    </div>

    <div class="grid md:grid-cols-2 gap-6 p-5 border-t border-white/10">
        <div class="text-xs text-ink-400 space-y-1">
            <div class="card-title">Desglose por categoría</div>
            <template x-for="[cat, amount] in byCategory()" :key="cat">
                <div class="flex justify-between"><span x-text="categories[cat]"></span><span class="tabular-nums" x-text="fmt(amount)"></span></div>
            </template>
        </div>
        <div class="space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-ink-300">Suma partidas</span><span class="tabular-nums" x-text="fmt(gross())"></span></div>
            <div class="flex justify-between items-center gap-3">
                <span class="text-ink-300">Descuento %</span>
                <input name="discount_pct" x-model.number="discount" type="number" step="0.01" min="0" max="100" class="input w-24 text-right">
            </div>
            <div class="flex justify-between"><span class="text-ink-300">Base imponible</span><span class="tabular-nums font-medium" x-text="fmt(base())"></span></div>
            <div class="flex justify-between items-center gap-3">
                <span class="text-ink-300">IVA %</span>
                <input name="tax_rate" x-model.number="tax" type="number" step="0.01" min="0" class="input w-24 text-right">
            </div>
            <template x-if="withholding !== null">
                <div class="flex justify-between items-center gap-3">
                    <span class="text-ink-300">Retención IRPF %</span>
                    <input name="withholding_pct" x-model.number="withholding" type="number" step="0.01" min="0" class="input w-24 text-right">
                </div>
            </template>
            <div class="flex justify-between pt-2 border-t border-white/10 text-lg font-semibold"><span>Total</span><span class="tabular-nums" x-text="fmt(total())"></span></div>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    function itemsEditor(initial, discount, tax, withholding) {
        let k = 0;
        const blank = (category = 'personal', description = '', unit = 'jornada') => ({ key: ++k, category, description, quantity: 1, unit, unit_price: 0 });
        return {
            categories: @js(\App\Support\Catalog::ITEM_CATEGORIES),
            rows: initial.length ? initial.map(r => ({ key: ++k, ...r, quantity: +r.quantity, unit_price: +r.unit_price })) : [blank()],
            discount, tax, withholding,
            add(c, d, u) { this.rows.push(blank(c, d, u)); },
            move(i, d) { const j = i + d; if (j < 0 || j >= this.rows.length) return; [this.rows[i], this.rows[j]] = [this.rows[j], this.rows[i]]; },
            round(n) { return Math.round(n * 100) / 100; },
            gross() { return this.rows.reduce((s, r) => s + this.round((+r.quantity || 0) * (+r.unit_price || 0)), 0); },
            base() { return this.round(this.gross() * (1 - (+this.discount || 0) / 100)); },
            total() {
                const b = this.base();
                return this.round(b + this.round(b * (+this.tax || 0) / 100) - (this.withholding ? this.round(b * this.withholding / 100) : 0));
            },
            byCategory() {
                const m = {};
                this.rows.forEach(r => { m[r.category] = (m[r.category] || 0) + (+r.quantity || 0) * (+r.unit_price || 0); });
                return Object.entries(m).filter(([, v]) => v);
            },
            fmt(n) { return new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' }).format(n || 0); },
        };
    }
</script>
@endpush
@endonce
