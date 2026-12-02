<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasActivities
{
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->latest();
    }

    public function log(string $body, string $type = 'sistema'): Activity
    {
        return $this->activities()->create([
            'body' => $body,
            'type' => $type,
            'user_id' => auth()->id(),
        ]);
    }
}
