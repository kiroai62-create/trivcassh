<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Models\Setting;
use App\Services\Ai\AiGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Assistant & planner behaviour (name, prompts, suggestions). Models, keys and
 * fallback order live in Admin → AI Providers.
 */
class AiController extends Controller
{
    public function index(): View
    {
        return view('admin.ai.index', [
            'get' => fn (string $k, $d = null) => Setting::get($k, $d),
            'providers' => AiProvider::orderBy('priority')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'assistant_name' => ['nullable', 'string', 'max:60'],
            'welcome_message' => ['nullable', 'string', 'max:500'],
            'system_prompt' => ['nullable', 'string', 'max:3000'],
            'planner_prompt' => ['nullable', 'string', 'max:3000'],
            'suggestions' => ['nullable', 'string', 'max:1200'],
        ]);

        $this->put('ai.enabled', (bool) ($data['enabled'] ?? false) ? '1' : '0', 'bool');
        foreach (['assistant_name', 'welcome_message', 'system_prompt', 'planner_prompt', 'suggestions'] as $k) {
            $this->put("ai.{$k}", $data[$k] ?? '', 'string');
        }

        return back()->with('status', 'AI assistant settings saved.');
    }

    public function test(Request $request, AiGateway $ai): RedirectResponse
    {
        try {
            $r = $ai->chat([
                ['role' => 'system', 'content' => (string) Setting::get('ai.system_prompt', '') ?: 'You are a helpful travel assistant.'],
                ['role' => 'user', 'content' => (string) $request->input('message', 'Suggest two areas to stay in North Goa for a family, in one sentence each.')],
            ], ['feature' => 'test', 'max_tokens' => 200, 'user_id' => $request->user()->id]);

            return back()->with('status', "AI replied via “{$r->provider}” ({$r->model}, {$r->latencyMs} ms): ".Str::limit($r->content, 180));
        } catch (\Throwable $e) {
            return back()->withErrors(['ai' => 'AI test failed: '.Str::limit($e->getMessage(), 300)]);
        }
    }

    private function put(string $key, string $value, string $type): void
    {
        Setting::updateOrCreate(['key' => $key], [
            'group' => 'ai',
            'value' => $value,
            'type' => $type,
            'is_public' => in_array($key, ['ai.enabled', 'ai.assistant_name', 'ai.welcome_message', 'ai.suggestions'], true),
        ]);
    }
}
