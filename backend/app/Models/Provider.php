<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Provider extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'affiliate_network_id', 'name', 'slug', 'logo_url', 'adapter',
        'categories', 'is_active', 'priority', 'commission_percent',
        'tracking_template', 'link_mode', 'cashback_eligible', 'cashback_note',
        'website_url', 'search_url_templates',
    ];

    /** Display modes, see migration 2026_12_09_000100. */
    public const MODES = ['api', 'affiliate', 'link'];

    protected function casts(): array
    {
        return [
            'categories' => 'array',
            'is_active' => 'boolean',
            'commission_percent' => 'decimal:2',
            'cashback_eligible' => 'boolean',
            'search_url_templates' => 'array',
        ];
    }

    public function network(): BelongsTo
    {
        return $this->belongsTo(AffiliateNetwork::class, 'affiliate_network_id');
    }

    public function configurations(): HasMany
    {
        return $this->hasMany(ProviderConfiguration::class);
    }

    public function activeConfiguration(): HasOne
    {
        return $this->hasOne(ProviderConfiguration::class)
            ->where('environment', app()->environment('production') ? 'production' : 'sandbox')
            ->where('is_active', true);
    }

    public function cashbackRules(): HasMany
    {
        return $this->hasMany(CashbackRule::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeForCategory(Builder $q, string $category): Builder
    {
        return $q->whereJsonContains('categories', $category);
    }

    public function supports(string $category): bool
    {
        return in_array($category, $this->categories ?? [], true);
    }

    /**
     * Demo mode flag from the active configuration, resilient to decryption
     * failures (e.g. APP_KEY changed after the config was encrypted) so the
     * admin providers list never 500s — it just falls back to "demo".
     */
    public function isDemoMode(): bool
    {
        try {
            return (bool) ($this->activeConfiguration?->config['demo_mode'] ?? true);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /** True only when an admin chose "api" mode AND live credentials exist. */
    public function hasLiveApi(): bool
    {
        if ($this->link_mode !== 'api') {
            return false;
        }
        try {
            return filled($this->activeConfiguration?->config['base_url'] ?? null);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Cashback is shown only when the admin confirmed tracking + permission and the
     * provider is reached through a tracked (affiliate/api) link.
     */
    public function offersCashback(): bool
    {
        return $this->cashback_eligible && in_array($this->link_mode, ['api', 'affiliate'], true);
    }

    public function searchTemplateFor(string $category): ?string
    {
        $tpl = ($this->search_url_templates ?? [])[$category] ?? null;

        return filled($tpl) ? (string) $tpl : null;
    }
}
