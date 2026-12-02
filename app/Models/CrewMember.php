<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CrewMember extends Model
{
    protected $fillable = ['name', 'speciality', 'is_freelance', 'email', 'phone', 'day_rate', 'active', 'notes'];

    protected $casts = ['is_freelance' => 'boolean', 'active' => 'boolean'];

    public function productions(): BelongsToMany
    {
        return $this->belongsToMany(Production::class)->withPivot(['role', 'fee'])->withTimestamps();
    }
}
