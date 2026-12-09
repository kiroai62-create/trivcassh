<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observability: grouped application errors (an "incident inbox" the team works),
 * first-party analytics events (incl. AI-referral and AI-crawler traffic), and
 * per-provider API call health.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_errors', function (Blueprint $table) {
            $table->id();
            $table->string('fingerprint', 64)->unique();      // sha256(class|file|line|message-shape)
            $table->string('level', 20)->default('error');
            $table->string('exception_class', 255);
            $table->text('message');
            $table->string('file', 500)->nullable();
            $table->unsignedInteger('line')->nullable();
            $table->text('trace_excerpt')->nullable();
            $table->string('last_url', 1024)->nullable();
            $table->string('last_method', 10)->nullable();
            $table->string('last_request_id', 64)->nullable();
            $table->foreignId('last_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('occurrences')->default(1);
            $table->string('status', 20)->default('open');    // open | investigating | resolved | ignored
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('resolution_note')->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at')->index();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_seen_at']);
        });

        Schema::create('analytics_events', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60);                       // page_view, search, partner_click, planner_generate, ...
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('visitor_id', 64)->nullable()->index(); // first-party cookie, no PII
            $table->string('session_id', 100)->nullable();
            $table->string('path', 512)->nullable();
            $table->string('referrer_host', 190)->nullable();
            $table->string('source', 40)->nullable();          // direct|search|social|ai|referral|email|paid|internal
            $table->string('utm_source', 120)->nullable();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 120)->nullable();
            $table->string('device', 20)->nullable();          // mobile|desktop|tablet|bot
            $table->string('bot_name', 60)->nullable();        // GPTBot, PerplexityBot, Googlebot...
            $table->string('platform', 20)->default('web');    // web | android | api
            $table->json('properties')->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['event', 'created_at']);
            $table->index(['source', 'created_at']);
        });

        Schema::create('provider_call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained()->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('status', 20);                      // success | error | empty
            $table->unsignedInteger('latency_ms')->default(0);
            $table->unsignedInteger('result_count')->default(0);
            $table->string('error', 500)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['provider_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_call_logs');
        Schema::dropIfExists('analytics_events');
        Schema::dropIfExists('system_errors');
    }
};
