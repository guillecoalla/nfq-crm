<?php

namespace App\Models\Concerns;

use App\Models\LineItem;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Documentos con partidas (presupuestos y facturas). Los importes se recalculan
 * siempre en servidor a partir de cantidad × precio.
 */
trait HasLineItems
{
    public function items(): MorphMany
    {
        return $this->morphMany(LineItem::class, 'document')->orderBy('position');
    }

    /** @param array<int, array<string, mixed>> $rows */
    public function syncItems(array $rows): void
    {
        $this->items()->delete();
        $position = 0;
        foreach ($rows as $row) {
            if (trim((string) ($row['description'] ?? '')) === '') {
                continue;
            }
            $qty = round((float) ($row['quantity'] ?? 1), 2);
            $price = round((float) ($row['unit_price'] ?? 0), 2);
            $this->items()->create([
                'position' => $position++,
                'category' => $row['category'] ?? 'otros',
                'description' => $row['description'],
                'quantity' => $qty,
                'unit' => $row['unit'] ?? 'unidad',
                'unit_price' => $price,
                'amount' => round($qty * $price, 2),
            ]);
        }
        $this->recalculate();
    }

    public function recalculate(): void
    {
        $gross = (float) $this->items()->sum('amount');
        $this->subtotal = round($gross * (1 - (float) $this->discount_pct / 100), 2);
        $this->total = round($this->subtotal + $this->taxAmount() - $this->withholdingAmount(), 2);
        $this->saveQuietly();
    }

    public function grossAmount(): float
    {
        return (float) $this->items->sum('amount');
    }

    public function discountAmount(): float
    {
        return round($this->grossAmount() - (float) $this->subtotal, 2);
    }

    public function taxAmount(): float
    {
        return round((float) $this->subtotal * (float) $this->tax_rate / 100, 2);
    }

    public function withholdingAmount(): float
    {
        return round((float) $this->subtotal * (float) ($this->withholding_pct ?? 0) / 100, 2);
    }

    /** Totales agrupados por categoría de partida, para el resumen del PDF. */
    public function totalsByCategory(): array
    {
        return $this->items->groupBy('category')->map(fn ($g) => (float) $g->sum('amount'))->all();
    }
}
