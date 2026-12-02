<?php

namespace App\Models;

use App\Models\Concerns\HasActivities;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Production extends Model
{
    use HasActivities, SoftDeletes;

    protected $fillable = [
        'title', 'client_id', 'quote_id', 'opportunity_id', 'service_type', 'status', 'starts_at',
        'ends_at', 'call_time', 'location', 'venue_contact', 'delivery', 'notes',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'call_time' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class)->withTrashed();
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function crew(): BelongsToMany
    {
        return $this->belongsToMany(CrewMember::class)->withPivot(['role', 'fee'])->withTimestamps();
    }

    public function equipment(): BelongsToMany
    {
        return $this->belongsToMany(Equipment::class)->withPivot('quantity')->withTimestamps();
    }

    /** Producciones activas que se solapan con el intervalo dado. */
    public function scopeOverlapping(Builder $q, $start, $end): Builder
    {
        return $q->where('status', '!=', 'cancelada')
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start);
    }

    /**
     * Conflictos de equipo humano y material con otras producciones en las mismas fechas.
     *
     * @return Collection<int, string>
     */
    public function conflicts(): Collection
    {
        $others = static::query()->overlapping($this->starts_at, $this->ends_at)
            ->whereKeyNot($this->id)
            ->with(['crew:id,name', 'equipment:id,name'])
            ->get();

        $crewIds = $this->crew->pluck('id');
        $equipIds = $this->equipment->pluck('id');
        $messages = collect();
        foreach ($others as $other) {
            foreach ($other->crew->whereIn('id', $crewIds) as $c) {
                $messages->push("{$c->name} también está en «{$other->title}» ({$other->starts_at->format('d/m H:i')})");
            }
            foreach ($other->equipment->whereIn('id', $equipIds) as $e) {
                $messages->push("{$e->name} también está reservado en «{$other->title}» ({$other->starts_at->format('d/m H:i')})");
            }
        }

        return $messages;
    }
}
