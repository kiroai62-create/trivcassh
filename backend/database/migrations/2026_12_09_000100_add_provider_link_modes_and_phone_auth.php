<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Provider display modes:
 *   api       -> live prices from the provider's official API (needs base_url + key)
 *   affiliate -> no live price; tracked affiliate deep link ("check price on partner site")
 *   link      -> no live price, no affiliate; plain deep link, never shows cashback
 *
 * cashback_eligible is an explicit admin confirmation that tracking works AND the
 * affiliate terms allow incentivised (cashback) traffic. Cashback is never shown
 * unless this is true.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->string('link_mode', 20)->default('link')->after('adapter');
            $table->boolean('cashback_eligible')->default(false)->after('link_mode');
            $table->string('website_url', 512)->nullable()->after('logo_url');
            $table->json('search_url_templates')->nullable()->after('tracking_template'); // {category: url template}
            $table->string('cashback_note', 255)->nullable()->after('cashback_eligible');
        });

        // Phone-OTP sign-up creates accounts without an email address.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->unique('phone', 'users_phone_unique');
        });

        // `platform` already exists on user_devices; only the push token is new.
        Schema::table('user_devices', function (Blueprint $table) {
            $table->string('push_token', 512)->nullable()->after('platform');
        });
    }

    public function down(): void
    {
        Schema::table('user_devices', function (Blueprint $table) {
            $table->dropColumn('push_token');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_phone_unique');
            $table->dropColumn('phone_verified_at');
        });
        Schema::table('providers', function (Blueprint $table) {
            $table->dropColumn(['link_mode', 'cashback_eligible', 'website_url', 'search_url_templates', 'cashback_note']);
        });
    }
};
