<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Trip extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'title', 'destination', 'origin', 'start_date', 'end_date', 'days_count',
        'travellers', 'budget', 'currency', 'notes', 'day_titles', 'tips', 'source', 'ai_meta', 'share_slug',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'budget' => 'decimal:2',
            'day_titles' => 'array',
            'tips' => 'array',
            'ai_meta' => 'array',
            'days_count' => 'integer',
            'travellers' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Trip $trip) {
            $trip->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TripItem::class)->orderBy('day')->orderBy('sort_order')->orderBy('id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(TripExpense::class)->latest('spent_on')->latest('id');
    }

    public function checklist(): HasMany
    {
        return $this->hasMany(TripChecklistItem::class)->orderBy('kind')->orderBy('sort_order')->orderBy('id');
    }

    public function shareUrl(): ?string
    {
        return $this->share_slug ? route('trips.public', $this->share_slug) : null;
    }
}
