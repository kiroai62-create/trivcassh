<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripItem extends Model
{
    public const TYPES = ['activity', 'stay', 'transport', 'food', 'note'];

    public const BOOKING_STATUSES = ['none', 'planned', 'booked', 'cancelled'];

    protected $fillable = [
        'trip_id', 'day', 'sort_order', 'time', 'type', 'title', 'location', 'notes', 'est_cost',
        'category', 'booking_ref', 'booking_provider', 'booking_status',
    ];

    protected function casts(): array
    {
        return ['est_cost' => 'decimal:2', 'day' => 'integer', 'sort_order' => 'integer'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
