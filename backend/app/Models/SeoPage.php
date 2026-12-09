<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class SeoPage extends Model
{
    public const TYPES = ['guide', 'city_hotels', 'route', 'trip_plan'];

    protected $fillable = [
        'slug', 'type', 'title', 'h1', 'meta_description', 'answer', 'body', 'faqs', 'city', 'origin',
        'destination', 'category', 'image_url', 'author_name', 'status', 'noindex', 'ai_generated',
        'reviewed_by', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'faqs' => 'array',
            'noindex' => 'boolean',
            'ai_generated' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function bodyHtml(): string
    {
        return Str::markdown($this->body ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** @return array<int, array{q:string,a:string}> */
    public function faqList(): array
    {
        return collect($this->faqs ?? [])
            ->filter(fn ($f) => filled($f['q'] ?? null) && filled($f['a'] ?? null))
            ->map(fn ($f) => ['q' => (string) $f['q'], 'a' => (string) $f['a']])
            ->values()->all();
    }
}
