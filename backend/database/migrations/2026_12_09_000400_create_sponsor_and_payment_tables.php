<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner/sponsor applications (paid review fee, admin-configurable, default $9),
 * the approved sponsored listings they produce, and a generic payments ledger for
 * money collected by TrivCash (never for travel bookings — those are paid on partner sites).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sponsor_applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);                    // listing | sponsorship
            $table->string('category', 30)->nullable();    // hotels, activities, guides, packages, transfers...
            $table->string('business_name', 160);
            $table->string('contact_name', 120);
            $table->string('email', 190)->index();
            $table->string('phone', 32)->nullable();
            $table->string('website', 512)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('country', 80)->nullable();
            $table->text('description');
            $table->json('details')->nullable();           // type/category specific answers (API, booking engine, placements...)
            $table->decimal('fee_amount', 10, 2)->default(0);
            $table->string('fee_currency', 8)->default('USD');
            $table->string('payment_status', 20)->default('unpaid'); // unpaid|pending|paid|failed|refunded|waived
            $table->string('status', 20)->default('draft');          // draft|submitted|under_review|approved|rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->boolean('accepted_terms')->default(false);
            $table->string('terms_version', 20)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });

        Schema::create('sponsored_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sponsor_application_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->string('slug', 190)->unique();
            $table->string('category', 30)->nullable();
            $table->string('city', 120)->nullable()->index();
            $table->string('description', 600)->nullable();
            $table->string('image_url', 1024)->nullable();
            $table->string('target_url', 1024);
            $table->string('cta_label', 40)->default('View details');
            $table->string('placement', 30)->default('search');   // search | planner | guides | home | all
            $table->unsignedInteger('priority')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedBigInteger('impressions')->default(0);
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'category', 'priority']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->nullableMorphs('payable');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('gateway', 20);                    // razorpay | paypal | manual
            $table->string('gateway_order_id', 190)->nullable()->index();
            $table->string('gateway_payment_id', 190)->nullable()->index();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 8);
            $table->string('status', 20)->default('created');   // created|pending|paid|failed|refunded
            $table->string('purpose', 60);                      // sponsor_application_fee
            $table->json('gateway_response')->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_order_id']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_id', 190);                    // provider event id or payload hash
            $table->string('event_type', 80)->nullable();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('sponsored_listings');
        Schema::dropIfExists('sponsor_applications');
    }
};
