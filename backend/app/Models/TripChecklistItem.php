<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripChecklistItem extends Model
{
    public const KINDS = ['packing', 'essential'];

    protected $fillable = ['trip_id', 'kind', 'title', 'checked', 'sort_order'];

    protected function casts(): array
    {
        return ['checked' => 'boolean', 'sort_order' => 'integer'];
    }

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}
