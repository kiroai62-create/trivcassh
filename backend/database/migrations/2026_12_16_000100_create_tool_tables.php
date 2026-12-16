<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free travel tools: admin-verified reference entries for "data" tools (visa rules,
 * document checklists, lounges, roaming packs, baggage rules) and flight price alerts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tool_entries', function (Blueprint $table) {
            $table->id();
            $table->string('tool_slug', 80)->index();
            $table->string('title', 190);
            $table->json('data');                       // values keyed by the tool's data_fields
            $table->json('search_keys')->nullable();    // normalised filter values for lookup
            $table->string('source_url', 1024)->nullable();
            $table->date('verified_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(100);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['tool_slug', 'is_active', 'sort_order']);
        });

        Schema::create('price_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('origin', 120);
            $table->string('destination', 120);
            $table->char('origin_code', 3);
            $table->char('destination_code', 3);
            $table->char('depart_month', 7);            // YYYY-MM
            $table->decimal('target_price', 12, 2);
            $table->string('currency', 8)->default('INR');
            $table->decimal('last_price', 12, 2)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->decimal('last_notified_price', 12, 2)->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'last_checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_alerts');
        Schema::dropIfExists('tool_entries');
    }
};
