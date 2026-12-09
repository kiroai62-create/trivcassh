<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free trip planner / organiser (rewrite of the TripPack project in Laravel).
 * Trips are owned by a user; a public share link is opt-in (share_slug).
 * Ticket files are intentionally NOT stored: only text references (PNR, booking id)
 * so the platform never holds passports/tickets.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('destination', 120)->nullable();
            $table->string('origin', 120)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->unsignedSmallInteger('days_count')->default(1);
            $table->unsignedSmallInteger('travellers')->default(1);
            $table->decimal('budget', 15, 2)->nullable();
            $table->string('currency', 8)->default('INR');
            $table->text('notes')->nullable();
            $table->json('day_titles')->nullable();     // {"1": "Arrival & beaches"}
            $table->json('tips')->nullable();           // ["Carry cash for shacks", ...]
            $table->string('source', 20)->default('manual'); // ai | manual
            $table->json('ai_meta')->nullable();        // provider, model, request params
            $table->string('share_slug', 40)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('trip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('time', 10)->nullable();            // "09:30"
            $table->string('type', 20)->default('activity');   // activity|stay|transport|food|note
            $table->string('title', 200);
            $table->string('location', 200)->nullable();
            $table->text('notes')->nullable();
            $table->decimal('est_cost', 15, 2)->nullable();
            $table->string('category', 30)->nullable();        // search vertical (hotels, flights...)
            $table->string('booking_ref', 120)->nullable();    // PNR / booking id (text only)
            $table->string('booking_provider', 120)->nullable();
            $table->string('booking_status', 20)->default('none'); // none|planned|booked|cancelled
            $table->timestamps();

            $table->index(['trip_id', 'day', 'sort_order']);
        });

        Schema::create('trip_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('category', 30)->default('other');
            $table->decimal('amount', 15, 2);
            $table->date('spent_on')->nullable();
            $table->timestamps();
        });

        Schema::create('trip_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('packing'); // packing | essential
            $table->string('title', 200);
            $table->boolean('checked')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_checklist_items');
        Schema::dropIfExists('trip_expenses');
        Schema::dropIfExists('trip_items');
        Schema::dropIfExists('trips');
    }
};
