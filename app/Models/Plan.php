<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'price_cents',
        'duration_days',
        'is_active',
        'features',
    ];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'duration_days' => 'integer',
            'is_active' => 'boolean',
            'features' => 'array',
        ];
    }

    /** Price in rupees (cents / 100) for display code that wants a number. */
    public function getPriceAttribute(): float
    {
        return \App\Support\Money::fromCents((int) $this->price_cents);
    }

    public function formattedPrice(): string
    {
        return \App\Support\Money::format((int) $this->price_cents);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}