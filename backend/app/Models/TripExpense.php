<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripExpense extends Model
{
    public const CATEGORIES = ['stay', 'transport', 'food', 'activities', 'shopping', 'other'];

    protected $fillable = ['trip_id', 'title', 'category', 'amount', 'spent_on'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'spent_on' => 'date'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
