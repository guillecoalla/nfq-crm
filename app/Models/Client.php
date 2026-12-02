<?php

namespace App\Models;

use App\Models\Concerns\HasActivities;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasActivities, SoftDeletes;

    protected $fillable = [
        'name', 'legal_name', 'type', 'tax_id', 'email', 'phone', 'website', 'address',
        'postal_code', 'city', 'province', 'country', 'payment_terms_days', 'dir3_code', 'notes',
    ];

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderByDesc('is_primary')->orderBy('name');
    }

    public function primaryContact(): HasOne
    {
        return $this->hasOne(Contact::class)->where('is_primary', true);
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(Opportunity::class)->latest();
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->latest('issue_date');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('issue_date');
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class)->latest('starts_at');
    }

    public function fullAddress(): string
    {
        return collect([$this->address, trim($this->postal_code.' '.$this->city), $this->province])
            ->filter()->implode(', ');
    }
}
