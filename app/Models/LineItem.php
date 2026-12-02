<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class LineItem extends Model
{
    protected $fillable = ['position', 'category', 'description', 'quantity', 'unit', 'unit_price', 'amount'];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'amount' => 'decimal:2',
    ];

    public function document(): MorphTo
    {
        return $this->morphTo();
    }
}
