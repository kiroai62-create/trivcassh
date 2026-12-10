<?php

namespace App\Services\Ai;

use App\Models\AiProvider;
use App\Models\AiUsageLog;
use App\Support\RequestContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Single entry point for all LLM calls. Every provider is an OpenAI-compatible
 * "base URL + API key + model" row managed in Admin → AI Providers, so any vendor
 * exposing /chat/completions (Groq, Gemini OpenAI endpoint, OpenAI, OpenRouter,
 * Together, DeepInfra, Mistral, self-hosted vLLM/Ollama, aggregator platforms...)
 * can be added without code.
 *
 * Behaviour:
 *  - tries active providers in priority order, falls back on any failure
 *  - skips providers over their daily token budget
 *  - circuit breaker: 3 consecutive failures => provider skipped for 2 minutes
 *  - logs every attempt (tokens, latency, status, request id) to ai_usage_logs
 *  - never logs prompt/response content
 */
class AiGateway
{
    private const BREAKER_THRESHOLD = 3;

    private const BREAKER_COOLDOWN_SECONDS = 120;

    /**
     * @param  array<int, array{role:string, content:string}>  $messages
     * @param  array{json?:bool, max_tokens?:int, temperature?:float, feature?:string, user_id?:?int, only_provider_id?:?int}  $options
     */
    public function chat(array $messages, array $options = []): AiResult
    {
        $feature = (string) ($options['feature'] ?? 'assistant');
        $providers = $this->candidates($options['only_provider_id'] ?? null);

        if ($providers->isEmpty()) {
            throw new AiUnavailableException('No active AI provider is configured.');
        }

        $errors = [];
        foreach ($providers as $provider) {
            if ($this->breakerOpen($provider) && empty($options['only_provider_id'])) {
                $errors[] = "{$provider->name}: temporarily skipped after repeated failures";

                continue;
            }
            if ($provider->daily_token_limit && $provider->tokensUsedToday() >= $provider->daily_token_limit) {
                $this->log($provider, $feature, 'skipped', 0, 0, 0, 'daily token limit reached', $options['user_id'] ?? null);
                $errors[] = "{$provider->name}: daily token limit reached";

                continue;
            }

            try {
                $result = $this->call($provider, $messages, $options);
                $this->recordSuccess($provider);
                $this->log($provider, $feature, 'success', $result->promptTokens, $result->completionTokens, $result->latencyMs, null, $options['user_id'] ?? null);

                return $result;
            } catch (Throwable $e) {
                $msg = mb_substr($e->getMessage(), 0, 480);
                $this->recordFailure($provider, $msg);
                $this->log($provider, $feature, 'error', 0, 0, 0, $msg, $options['user_id'] ?? null);
                Log::warning('AI provider failed', ['provider' => $provider->slug, 'feature' => $feature, 'error' => $msg]);
                $errors[] = "{$provider->name}: {$msg}";
            }
        }

        throw new AiUnavailableException('All AI providers failed. '.implode(' | ', $errors));
    }

    /** @return Collection<int, AiProvider> */
    public function candidates(?int $onlyId = null): Collection
    {
        return AiProvider::query()
            ->when($onlyId, fn ($q) => $q->whereKey($onlyId), fn ($q) => $q->where('is_active', true))
            ->orderBy('priority')
            ->orderBy('id')
            ->get()
            ->filter(fn (AiProvider $p) => $p->hasKey() || $this->isKeylessLocal($p->base_url))
            ->values();
    }

    public function hasActiveProvider(): bool
    {
        return $this->candidates()->isNotEmpty();
    }

    private function call(AiProvider $provider, array $messages, array $options): AiResult
    {
        $this->assertSafeUrl($provider->base_url);

        $payload = [
            'model' => $provider->model,
            'messages' => array_values($messages),
            'temperature' => (float) ($options['temperature'] ?? 0.4),
            'max_tokens' => min((int) ($options['max_tokens'] ?? $provider->max_output_tokens), max(256, $provider->max_output_tokens)),
        ];
        if (! empty($options['json']) && $provider->supports_json_mode) {
            $payload['response_format'] = ['type' => 'json_object'];
        }

        $headers = array_merge(
            ['Accept' => 'application/json', 'X-Request-Id' => (string) RequestContext::id()],
            is_array($provider->extra_headers) ? $provider->extra_headers : []
        );

        // No redirects: a 30x could bounce the request (and the API key) past assertSafeUrl().
        $http = Http::timeout(max(5, $provider->timeout_seconds))->connectTimeout(5)->withoutRedirecting()->withHeaders($headers);
        if ($provider->hasKey()) {
            $http = $http->withToken((string) $provider->api_key);
        }

        $start = microtime(true);
        $response = $http->post($provider->chatCompletionsUrl(), $payload);
        $latency = (int) round((microtime(true) - $start) * 1000);

        if ($response->failed()) {
            $detail = $response->json('error.message') ?? $response->json('message') ?? mb_substr($response->body(), 0, 200);
            throw new \RuntimeException('HTTP '.$response->status().': '.(is_string($detail) ? $detail : json_encode($detail)));
        }

        $content = $response->json('choices.0.message.content');
        if (is_array($content)) { // some providers return content parts
            $content = collect($content)->pluck('text')->filter()->implode('');
        }
        if (! is_string($content) || trim($content) === '') {
            throw new \RuntimeException('Empty completion returned');
        }

        return new AiResult(
            content: trim($content),
            provider: $provider->name,
            model: (string) ($response->json('model') ?? $provider->model),
            promptTokens: (int) $response->json('usage.prompt_tokens', 0),
            completionTokens: (int) $response->json('usage.completion_tokens', 0),
            latencyMs: $latency,
        );
    }

    /** Block SSRF into the private network unless it's an explicit local model host. */
    private function assertSafeUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        if (! in_array($scheme, ['https', 'http'], true) || $host === '') {
            throw new \RuntimeException('Invalid AI base URL');
        }
        if ($this->isKeylessLocal($url)) {
            return;
        }
        if ($scheme !== 'https') {
            throw new \RuntimeException('AI base URL must use HTTPS');
        }
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP) && ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new \RuntimeException('AI base URL resolves to a private address');
        }
    }

    /** Self-hosted models listed in AI_LOCAL_HOSTS (e.g. "ollama,vllm") may skip the key/HTTPS rule. */
    private function isKeylessLocal(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $allowed = array_filter(array_map('trim', explode(',', (string) config('services.ai.local_hosts', ''))));

        return $host !== '' && in_array($host, $allowed, true);
    }

    private function breakerOpen(AiProvider $p): bool
    {
        return (int) Cache::get("ai:breaker:{$p->id}", 0) >= self::BREAKER_THRESHOLD;
    }

    private function recordFailure(AiProvider $p, string $error): void
    {
        $key = "ai:breaker:{$p->id}";
        Cache::add($key, 0, self::BREAKER_COOLDOWN_SECONDS);
        Cache::increment($key);
        AiProvider::whereKey($p->id)->update(['last_failure_at' => now(), 'last_error' => mb_substr($error, 0, 480)]);
    }

    private function recordSuccess(AiProvider $p): void
    {
        Cache::forget("ai:breaker:{$p->id}");
        AiProvider::whereKey($p->id)->update(['last_success_at' => now()]);
    }

    private function log(AiProvider $p, string $feature, string $status, int $in, int $out, int $ms, ?string $error, ?int $userId): void
    {
        try {
            AiUsageLog::create([
                'ai_provider_id' => $p->id,
                'user_id' => $userId,
                'feature' => $feature,
                'model' => $p->model,
                'status' => $status,
                'prompt_tokens' => $in,
                'completion_tokens' => $out,
                'latency_ms' => $ms,
                'error' => $error,
                'request_id' => RequestContext::id(),
                'created_at' => now(),
            ]);
        } catch (Throwable) {
            // usage logging must never break a user request
        }
    }

    /** Extract a JSON object from a completion (handles ```json fences and leading prose). */
    public static function decodeJson(string $content): ?array
    {
        $text = trim($content);
        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $text, $m)) {
            $text = $m[1];
        } elseif (($start = strpos($text, '{')) !== false && ($end = strrpos($text, '}')) !== false) {
            $text = substr($text, $start, $end - $start + 1);
        }
        $data = json_decode($text, true);

        return is_array($data) ? $data : null;
    }
}
