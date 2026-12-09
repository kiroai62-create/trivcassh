<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin-managed, OpenAI-compatible AI providers (Groq, Gemini's OpenAI endpoint,
 * OpenAI, OpenRouter, Together, self-hosted vLLM/Ollama, any "base URL + key"
 * service). Tried in priority order with automatic fallback.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_providers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->string('base_url', 512);              // e.g. https://api.groq.com/openai/v1
            $table->text('api_key')->nullable();          // encrypted cast
            $table->string('model', 190);
            $table->json('extra_headers')->nullable();    // encrypted:array cast
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('is_active')->default(false);
            $table->boolean('supports_json_mode')->default(true);
            $table->unsignedSmallInteger('timeout_seconds')->default(30);
            $table->unsignedInteger('max_output_tokens')->default(2048);
            $table->unsignedBigInteger('daily_token_limit')->nullable(); // null = unlimited
            $table->string('notes', 500)->nullable();
            $table->timestamp('last_success_at')->nullable();
            $table->timestamp('last_failure_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();

            $table->index(['is_active', 'priority']);
        });

        Schema::create('ai_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_provider_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('feature', 40);                // assistant | planner | seo_draft | test
            $table->string('model', 190)->nullable();
            $table->string('status', 20);                 // success | error | skipped
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('latency_ms')->default(0);
            $table->string('error', 500)->nullable();
            $table->string('request_id', 64)->nullable()->index();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['ai_provider_id', 'created_at']);
            $table->index(['feature', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage_logs');
        Schema::dropIfExists('ai_providers');
    }
};
