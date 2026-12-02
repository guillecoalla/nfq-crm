<?php

namespace App\Models;

use App\Models\Concerns\HasActivities;
use App\Models\Concerns\HasLineItems;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use HasActivities, HasLineItems;

    protected $fillable = [
        'number', 'client_id', 'quote_id', 'title', 'status', 'issue_date', 'due_date', 'paid_at',
        'client_reference', 'notes', 'discount_pct', 'tax_rate', 'withholding_pct',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'paid_at' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'emitida' && $this->due_date && $this->due_date->isPast();
    }

    public function scopeOutstanding(Builder $q): Builder
    {
        return $q->where('status', 'emitida');
    }

    /** Una factura emitida no se edita: se anula y se emite otra. */
    public function isEditable(): bool
    {
        return $this->status === 'borrador';
    }
}
