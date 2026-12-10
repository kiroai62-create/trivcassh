<?php

namespace Database\Seeders;

use App\Models\AiProvider;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Creates inactive, key-less AI provider rows for common OpenAI-compatible APIs so
 * an admin only pastes a key and switches them on. Keys previously stored in the
 * old ai.*_key settings are migrated once.
 */
class AiProviderSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['groq', 'Groq', 'https://api.groq.com/openai/v1', 'llama-3.3-70b-versatile', 10, 'ai.groq_key'],
            ['gemini', 'Google Gemini', 'https://generativelanguage.googleapis.com/v1beta/openai', 'gemini-2.0-flash', 20, 'ai.gemini_key'],
            ['openai', 'OpenAI', 'https://api.openai.com/v1', 'gpt-4o-mini', 30, 'ai.openai_key'],
            ['openrouter', 'OpenRouter', 'https://openrouter.ai/api/v1', 'meta-llama/llama-3.3-70b-instruct', 40, null],
        ];

        foreach ($defaults as [$slug, $name, $base, $model, $priority, $legacyKey]) {
            if (AiProvider::where('slug', $slug)->exists()) {
                continue;
            }
            $key = $legacyKey ? (string) Setting::get($legacyKey, '') : '';
            AiProvider::create([
                'slug' => $slug,
                'name' => $name,
                'base_url' => $base,
                'model' => $model,
                'api_key' => $key !== '' ? $key : null,
                'priority' => $priority,
                'is_active' => $key !== '',
                'supports_json_mode' => true,
                'timeout_seconds' => 30,
                'max_output_tokens' => 4096,
                'notes' => 'Check the model name against the provider\'s current model list.',
            ]);
        }
    }
}
