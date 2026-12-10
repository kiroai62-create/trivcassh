<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class SponsoredListing extends Model
{
    public const PLACEMENTS = ['all', 'search', 'planner', 'guides', 'home'];

    protected $fillable = [
        'sponsor_application_id', 'title', 'slug', 'category', 'city', 'description', 'image_url',
        'target_url', 'cta_label', 'placement', 'priority', 'is_active', 'starts_at', 'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'priority' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SponsoredListing $l) {
            $l->slug = $l->slug ?: Str::slug($l->title).'-'.Str::lower(Str::random(5));
        });
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(SponsorApplication::class, 'sponsor_application_id');
    }

    /** Active, inside its schedule window. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    public function scopeFor(Builder $q, ?string $placement, ?string $category = null, ?string $city = null): Builder
    {
        return $q->live()
            ->when($placement, fn ($w) => $w->whereIn('placement', [$placement, 'all']))
            ->when($category, fn ($w) => $w->where(fn ($c) => $c->whereNull('category')->orWhere('category', $category)))
            ->when($city, fn ($w) => $w->where(fn ($c) => $c->whereNull('city')->orWhere('city', $city)))
            ->orderBy('priority')
            ->orderByDesc('id');
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'city' => $this->city,
            'description' => $this->description,
            'image_url' => $this->image_url,
            'cta_label' => $this->cta_label,
            'click_url' => route('sponsored.click', $this->slug),
            'label' => 'Sponsored',
        ];
    }
}
