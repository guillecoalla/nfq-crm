<?php

namespace App\Models;

use App\Models\Concerns\HasActivities;
use App\Support\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Opportunity extends Model
{
    use HasActivities, SoftDeletes;

    protected $fillable = [
        'title', 'client_id', 'contact_id', 'user_id', 'service_type', 'stage', 'source',
        'estimated_value', 'event_date', 'location', 'expected_close_date', 'description',
        'lost_reason', 'lead_name', 'lead_company', 'lead_email', 'lead_phone', 'closed_at',
    ];

    protected $casts = [
        'event_date' => 'date',
        'expected_close_date' => 'date',
        'closed_at' => 'datetime',
        'estimated_value' => 'decimal:2',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->latest();
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('stage', Catalog::OPEN_STAGES);
    }

    public function isOpen(): bool
    {
        return in_array($this->stage, Catalog::OPEN_STAGES, true);
    }

    /** Nombre a mostrar: cliente si existe, si no los datos del lead. */
    public function displayName(): string
    {
        return $this->client?->name ?? ($this->lead_company ?: ($this->lead_name ?: 'Sin cliente'));
    }

    public function setStage(string $stage, ?string $lostReason = null): void
    {
        if ($stage === $this->stage) {
            return;
        }
        $from = Catalog::label(Catalog::STAGES, $this->stage);
        $this->stage = $stage;
        $this->closed_at = in_array($stage, ['ganado', 'perdido'], true) ? now() : null;
        if ($stage === 'perdido') {
            $this->lost_reason = $lostReason ?: $this->lost_reason;
        }
        $this->save();
        $this->log("Etapa: {$from} → ".Catalog::label(Catalog::STAGES, $stage).($stage === 'perdido' && $lostReason ? " ({$lostReason})" : ''));
    }
}
