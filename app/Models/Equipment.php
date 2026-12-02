<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $fillable = ['name', 'category', 'serial_number', 'status', 'day_rate', 'notes'];

    public function productions(): BelongsToMany
    {
        return $this->belongsToMany(Production::class)->withPivot('quantity')->withTimestamps();
    }
}
