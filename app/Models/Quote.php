<?php

namespace App\Models;

use App\Models\Concerns\HasActivities;
use App\Models\Concerns\HasLineItems;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quote extends Model
{
    use HasActivities, HasLineItems, SoftDeletes;

    protected $fillable = [
        'number', 'client_id', 'opportunity_id', 'user_id', 'title', 'service_type', 'status',
        'issue_date', 'valid_until', 'event_date', 'event_end_date', 'location', 'intro',
        'conditions', 'discount_pct', 'tax_rate', 'sent_at', 'accepted_at',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'valid_until' => 'date',
        'event_date' => 'date',
        'event_end_date' => 'date',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    /** Pasa a «caducado» los presupuestos enviados cuya validez ya ha vencido. Devuelve cuántos. */
    public static function expireOverdue(): int
    {
        return static::where('status', 'enviado')->whereDate('valid_until', '<', today())->update(['status' => 'caducado']);
    }

    public function isExpired(): bool
    {
        return $this->status === 'enviado' && $this->valid_until && $this->valid_until->isPast();
    }
}
