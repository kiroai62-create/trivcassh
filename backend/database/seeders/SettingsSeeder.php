<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'site.name', 'group' => 'general', 'value' => 'TrivCash', 'type' => 'string', 'is_public' => true],
            ['key' => 'site.tagline', 'group' => 'general', 'value' => 'Compare travel. Plan your trip free. Earn cashback where it applies.', 'type' => 'string', 'is_public' => true],
            ['key' => 'site.support_email', 'group' => 'general', 'value' => 'support@trivcash.com', 'type' => 'string', 'is_public' => true],
            ['key' => 'site.domain', 'group' => 'general', 'value' => 'trivcash.com', 'type' => 'string', 'is_public' => true],

            // Business identity (used in legal pages and the footer)
            ['key' => 'business.legal_name', 'group' => 'business', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'business.address', 'group' => 'business', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'business.gstin', 'group' => 'business', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'grievance.officer_name', 'group' => 'business', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'grievance.officer_email', 'group' => 'business', 'value' => 'grievance@trivcash.com', 'type' => 'string', 'is_public' => true],

            // Partner / sponsor applications (review fee; change any time)
            ['key' => 'sponsor.fee_enabled', 'group' => 'sponsors', 'value' => '1', 'type' => 'bool', 'is_public' => true],
            ['key' => 'sponsor.fee_amount', 'group' => 'sponsors', 'value' => '9', 'type' => 'float', 'is_public' => true],
            ['key' => 'sponsor.fee_currency', 'group' => 'sponsors', 'value' => 'USD', 'type' => 'string', 'is_public' => true],
            ['key' => 'sponsor.terms_version', 'group' => 'sponsors', 'value' => '1.0', 'type' => 'string', 'is_public' => false],

            // Payment collection (partner fee only — travel is always paid on partner sites)
            ['key' => 'payments.enabled_gateways', 'group' => 'payments', 'value' => 'razorpay,paypal', 'type' => 'string', 'is_public' => false],
            ['key' => 'payments.razorpay_key_id', 'group' => 'payments', 'value' => '', 'type' => 'string', 'is_public' => false],
            ['key' => 'payments.razorpay_secret', 'group' => 'payments', 'value' => '', 'type' => 'string', 'is_public' => false],
            ['key' => 'payments.razorpay_webhook_secret', 'group' => 'payments', 'value' => '', 'type' => 'string', 'is_public' => false],
            ['key' => 'payments.paypal_mode', 'group' => 'payments', 'value' => 'sandbox', 'type' => 'string', 'is_public' => false],
            ['key' => 'payments.paypal_client_id', 'group' => 'payments', 'value' => '', 'type' => 'string', 'is_public' => false],
            ['key' => 'payments.paypal_secret', 'group' => 'payments', 'value' => '', 'type' => 'string', 'is_public' => false],

            // Analytics (first-party analytics is always on; these add optional tools)
            ['key' => 'analytics.ga4_measurement_id', 'group' => 'analytics', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'analytics.umami_script_url', 'group' => 'analytics', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'analytics.umami_website_id', 'group' => 'analytics', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'seo.google_site_verification', 'group' => 'seo', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'seo.bing_site_verification', 'group' => 'seo', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'seo.same_as', 'group' => 'seo', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'seo.allow_ai_training_bots', 'group' => 'seo', 'value' => '1', 'type' => 'bool', 'is_public' => false],

            // Operations / alerting
            ['key' => 'ops.alert_email', 'group' => 'ops', 'value' => '', 'type' => 'string', 'is_public' => false],
            ['key' => 'ops.slack_webhook_secret', 'group' => 'ops', 'value' => '', 'type' => 'string', 'is_public' => false],

            // Mobile app
            ['key' => 'app.min_version', 'group' => 'mobile', 'value' => '1.0.0', 'type' => 'string', 'is_public' => true],
            ['key' => 'app.latest_version', 'group' => 'mobile', 'value' => '1.0.0', 'type' => 'string', 'is_public' => true],
            ['key' => 'auth.google_android_client_id', 'group' => 'mobile', 'value' => '', 'type' => 'string', 'is_public' => false],
            ['key' => 'site.logo', 'group' => 'branding', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'site.icon', 'group' => 'branding', 'value' => '', 'type' => 'string', 'is_public' => true],
            ['key' => 'cashback.default_share_percent', 'group' => 'cashback', 'value' => '40', 'type' => 'float', 'is_public' => true],
            ['key' => 'cashback.hold_days', 'group' => 'cashback', 'value' => '30', 'type' => 'int', 'is_public' => false],
            ['key' => 'cashback.min_withdrawal', 'group' => 'cashback', 'value' => '500', 'type' => 'float', 'is_public' => true],
            ['key' => 'referral.reward_amount', 'group' => 'referral', 'value' => '100', 'type' => 'float', 'is_public' => true],
            ['key' => 'seo.meta_description', 'group' => 'seo', 'value' => 'Compare hotels, flights, trains, buses and cabs across trusted travel sites, plan your trip free with AI, and earn cashback on eligible bookings.', 'type' => 'string', 'is_public' => true],

            // Homepage banner (admin-controlled promotional strip on the landing page)
            ['key' => 'home.banner_enabled', 'group' => 'homepage', 'value' => '0', 'type' => 'bool', 'is_public' => true],
            ['key' => 'home.banner_title', 'group' => 'homepage', 'value' => 'Plan your next trip free with AI', 'type' => 'string', 'is_public' => true],
            ['key' => 'home.banner_subtitle', 'group' => 'homepage', 'value' => 'Day-by-day plan, budget and packing list in seconds.', 'type' => 'string', 'is_public' => true],
            ['key' => 'home.banner_cta', 'group' => 'homepage', 'value' => 'Explore deals', 'type' => 'string', 'is_public' => true],
            ['key' => 'home.banner_link', 'group' => 'homepage', 'value' => '/search?category=hotels', 'type' => 'string', 'is_public' => true],
            ['key' => 'home.banner_image', 'group' => 'homepage', 'value' => '', 'type' => 'string', 'is_public' => true],

            // AI travel assistant (controlled from the admin panel)
            ['key' => 'ai.enabled', 'group' => 'ai', 'value' => '1', 'type' => 'bool', 'is_public' => true],
            ['key' => 'ai.assistant_name', 'group' => 'ai', 'value' => 'TrivCash AI', 'type' => 'string', 'is_public' => true],
            ['key' => 'ai.welcome_message', 'group' => 'ai', 'value' => "Hi! I'm the TrivCash travel assistant 🧭 Ask me where to stay, how to get around, or open the free trip planner for a full itinerary.", 'type' => 'string', 'is_public' => true],
            ['key' => 'ai.system_prompt', 'group' => 'ai', 'value' => '', 'type' => 'string', 'is_public' => false],
            ['key' => 'ai.suggestions', 'group' => 'ai', 'value' => "Best hotel in Goa under ₹5000\nCheapest flight from Delhi to Dubai\nBest Thailand family package\nPlan a 3-day North Goa itinerary", 'type' => 'string', 'is_public' => true],
            ['key' => 'ai.planner_prompt', 'group' => 'ai', 'value' => '', 'type' => 'string', 'is_public' => false],
        ];

        // Never overwrite values an admin already changed: only create missing keys
        // and keep group/type metadata current.
        foreach ($settings as $s) {
            $existing = Setting::where('key', $s['key'])->first();
            if ($existing) {
                $existing->update(['group' => $s['group'], 'type' => $s['type'], 'is_public' => $s['is_public']]);
            } else {
                Setting::create($s);
            }
        }
    }
}
