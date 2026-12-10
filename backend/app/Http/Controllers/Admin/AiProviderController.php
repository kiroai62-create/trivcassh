<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Models\AiUsageLog;
use App\Services\Ai\AiGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin → AI Providers. Any OpenAI-compatible service is added with a base URL,
 * API key and model. Providers are tried by priority with automatic fallback.
 */
class AiProviderController extends Controller
{
    public const PRESETS = [
        'groq' => ['Groq', 'https://api.groq.com/openai/v1', 'llama-3.3-70b-versatile'],
        'gemini' => ['Google Gemini (OpenAI-compatible)', 'https://generativelanguage.googleapis.com/v1beta/openai', 'gemini-2.0-flash'],
        'openai' => ['OpenAI', 'https://api.openai.com/v1', 'gpt-4o-mini'],
        'openrouter' => ['OpenRouter', 'https://openrouter.ai/api/v1', 'meta-llama/llama-3.3-70b-instruct'],
        'together' => ['Together AI', 'https://api.together.xyz/v1', 'meta-llama/Llama-3.3-70B-Instruct-Turbo'],
        'mistral' => ['Mistral', 'https://api.mistral.ai/v1', 'mistral-small-latest'],
        'deepseek' => ['DeepSeek', 'https://api.deepseek.com/v1', 'deepseek-chat'],
        'custom' => ['Custom (any OpenAI-compatible base URL)', '', ''],
    ];

    public function index(): View
    {
        $since = now()->subDays(7);
        $usage = AiUsageLog::query()
            ->where('created_at', '>=', $since)
            ->selectRaw('ai_provider_id, feature, status, COUNT(*) as calls, SUM(prompt_tokens + completion_tokens) as tokens, AVG(latency_ms) as avg_ms')
            ->groupBy('ai_provider_id', 'feature', 'status')
            ->get();

        return view('admin.ai-providers.index', [
            'providers' => AiProvider::orderBy('priority')->orderBy('id')->get(),
            'usage' => $usage,
            'today' => AiUsageLog::where('created_at', '>=', now()->startOfDay())
                ->selectRaw("ai_provider_id, SUM(prompt_tokens + completion_tokens) as tokens, SUM(CASE WHEN status = 'error' THEN 1 ELSE 0 END) as errors, COUNT(*) as calls")
                ->groupBy('ai_provider_id')->get()->keyBy('ai_provider_id'),
            'recentErrors' => AiUsageLog::with('provider:id,name')->where('status', 'error')->latest('created_at')->limit(15)->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $preset = self::PRESETS[$request->query('preset', 'custom')] ?? self::PRESETS['custom'];

        return view('admin.ai-providers.form', [
            'provider' => new AiProvider([
                'name' => $preset[0] === self::PRESETS['custom'][0] ? '' : $preset[0],
                'base_url' => $preset[1], 'model' => $preset[2], 'priority' => (AiProvider::max('priority') ?? 0) + 10,
                'is_active' => true, 'supports_json_mode' => true, 'timeout_seconds' => 30, 'max_output_tokens' => 2048,
            ]),
            'presets' => self::PRESETS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $provider = AiProvider::create($data);

        return redirect()->route('admin.ai-providers.index')->with('status', "AI provider {$provider->name} added.");
    }

    public function edit(AiProvider $aiProvider): View
    {
        return view('admin.ai-providers.form', ['provider' => $aiProvider, 'presets' => self::PRESETS]);
    }

    public function update(Request $request, AiProvider $aiProvider): RedirectResponse
    {
        $data = $this->validated($request, $aiProvider);
        // Blank secret fields keep the stored value.
        if (blank($data['api_key'] ?? null)) {
            unset($data['api_key']);
        }
        if ($request->boolean('clear_api_key')) {
            $data['api_key'] = null;
        }
        // A saved key is only ever sent to the host it was entered for. Pointing the
        // provider at a different host requires re-entering the key.
        $oldHost = strtolower((string) parse_url((string) $aiProvider->base_url, PHP_URL_HOST));
        $newHost = strtolower((string) parse_url((string) $data['base_url'], PHP_URL_HOST));
        if ($oldHost !== $newHost && ! array_key_exists('api_key', $data) && $aiProvider->hasKey()) {
            return back()->withInput()->withErrors(['api_key' => 'The base URL host changed. Re-enter the API key for the new host (or tick "Remove the saved API key").']);
        }
        $aiProvider->update($data);

        return redirect()->route('admin.ai-providers.index')->with('status', 'AI provider updated.');
    }

    public function destroy(AiProvider $aiProvider): RedirectResponse
    {
        $aiProvider->delete();

        return back()->with('status', 'AI provider removed.');
    }

    public function toggle(AiProvider $aiProvider): RedirectResponse
    {
        $aiProvider->update(['is_active' => ! $aiProvider->is_active]);

        return back()->with('status', $aiProvider->name.' '.($aiProvider->is_active ? 'enabled' : 'disabled').'.');
    }

    public function test(AiProvider $aiProvider, AiGateway $gateway): RedirectResponse
    {
        try {
            $r = $gateway->chat([
                ['role' => 'system', 'content' => 'Reply with a short JSON object.'],
                ['role' => 'user', 'content' => 'Return {"ok": true, "city": "Goa"}'],
            ], ['feature' => 'test', 'json' => true, 'max_tokens' => 50, 'only_provider_id' => $aiProvider->id, 'user_id' => auth()->id()]);

            return back()->with('status', "✓ {$aiProvider->name} answered in {$r->latencyMs} ms using {$r->model}: ".mb_substr($r->content, 0, 120));
        } catch (\Throwable $e) {
            return back()->withErrors(['test' => "{$aiProvider->name} failed: ".mb_substr($e->getMessage(), 0, 300)]);
        }
    }

    private function validated(Request $request, ?AiProvider $existing): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'alpha_dash', 'max:120', Rule::unique('ai_providers', 'slug')->ignore($existing?->id)],
            'base_url' => ['required', 'url:http,https', 'max:512'],
            'api_key' => ['nullable', 'string', 'max:2000'],
            'model' => ['required', 'string', 'max:190'],
            'priority' => ['required', 'integer', 'min:1', 'max:100000'],
            'timeout_seconds' => ['required', 'integer', 'min:5', 'max:180'],
            'max_output_tokens' => ['required', 'integer', 'min:256', 'max:32000'],
            'daily_token_limit' => ['nullable', 'integer', 'min:1000'],
            'extra_headers' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['supports_json_mode'] = $request->boolean('supports_json_mode');

        // Optional extra headers, one "Header-Name: value" per line (e.g. OpenRouter's HTTP-Referer).
        $headers = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) ($data['extra_headers'] ?? '')) as $line) {
            if (str_contains($line, ':')) {
                [$k, $v] = array_map('trim', explode(':', $line, 2));
                if ($k !== '' && preg_match('/^[A-Za-z0-9\-]+$/', $k) && ! in_array(strtolower($k), ['authorization', 'host', 'content-length'], true)) {
                    $headers[$k] = $v;
                }
            }
        }
        $data['extra_headers'] = $headers ?: null;

        return $data;
    }
}
