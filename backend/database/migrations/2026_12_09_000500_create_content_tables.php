<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEO/AEO/GEO content (travel guides with a short direct answer + FAQs) and
 * admin-editable, versioned legal pages. Bodies are Markdown.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 190)->unique();
            $table->string('type', 30)->default('guide');   // guide | city_hotels | route | trip_plan
            $table->string('title', 190);                   // <title>
            $table->string('h1', 190);
            $table->string('meta_description', 300);
            $table->text('answer');                         // 2-4 sentence direct answer (AEO / featured snippet)
            $table->longText('body');                       // markdown
            $table->json('faqs')->nullable();               // [{q, a}]
            $table->string('city', 120)->nullable()->index();
            $table->string('origin', 120)->nullable();
            $table->string('destination', 120)->nullable();
            $table->string('category', 30)->nullable();
            $table->string('image_url', 1024)->nullable();
            $table->string('author_name', 120)->nullable();
            $table->string('status', 20)->default('draft'); // draft | published
            $table->boolean('noindex')->default(false);
            $table->boolean('ai_generated')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
        });

        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 160);
            $table->string('summary', 300)->nullable();
            $table->longText('body');                       // markdown
            $table->string('version', 20)->default('1.0');
            $table->date('effective_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
        Schema::dropIfExists('seo_pages');
    }
};
