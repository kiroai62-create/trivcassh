<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * An OpenAI-compatible chat-completions endpoint (base URL + API key + model).
 */
class AiProvider extends Model
{
    protected $fillable = [
        'name', 'slug', 'base_url', 'api_key', 'model', 'extra_headers', 'priority', 'is_active',
        'supports_json_mode', 'timeout_seconds', 'max_output_tokens', 'daily_token_limit', 'notes',
        'last_success_at', 'last_failure_at', 'last_error',
    ];

    protected $hidden = ['api_key', 'extra_headers'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'extra_headers' => 'encrypted:array',
            'is_active' => 'boolean',
            'supports_json_mode' => 'boolean',
            'priority' => 'integer',
            'timeout_seconds' => 'integer',
            'max_output_tokens' => 'integer',
            'daily_token_limit' => 'integer',
            'last_success_at' => 'datetime',
            'last_failure_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (AiProvider $p) {
            $p->slug = $p->slug ?: Str::slug($p->name);
        });
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(AiUsageLog::class);
    }

    public function hasKey(): bool
    {
        return filled($this->api_key);
    }

    /** Tokens used today (prompt + completion), for the daily budget guard. */
    public function tokensUsedToday(): int
    {
        return (int) $this->usageLogs()
            ->where('created_at', '>=', now()->startOfDay())
            ->selectRaw('COALESCE(SUM(prompt_tokens + completion_tokens), 0) as t')
            ->value('t');
    }

    public function chatCompletionsUrl(): string
    {
        $base = rtrim($this->base_url, '/');

        return str_ends_with($base, '/chat/completions') ? $base : $base.'/chat/completions';
    }
}
