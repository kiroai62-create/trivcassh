<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceAlert extends Model
{
    public const MAX_PER_USER = 10;

    protected $fillable = [
        'user_id', 'origin', 'destination', 'origin_code', 'destination_code', 'depart_month', 'target_price',
        'currency', 'last_price', 'last_checked_at', 'last_notified_price', 'last_notified_at', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'target_price' => 'decimal:2', 'last_price' => 'decimal:2', 'last_notified_price' => 'decimal:2',
            'last_checked_at' => 'datetime', 'last_notified_at' => 'datetime', 'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'origin' => $this->origin,
            'destination' => $this->destination,
            'depart_month' => $this->depart_month,
            'target_price' => (float) $this->target_price,
            'currency' => $this->currency,
            'last_price' => $this->last_price !== null ? (float) $this->last_price : null,
            'last_checked_at' => $this->last_checked_at?->toIso8601String(),
            'last_notified_at' => $this->last_notified_at?->toIso8601String(),
            'is_active' => $this->is_active,
        ];
    }
}
