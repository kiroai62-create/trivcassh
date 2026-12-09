<?php

return [
    // Public brand + canonical domain
    'brand' => env('TC_BRAND_NAME', 'TrivCash'),
    'domain' => env('TC_DOMAIN', 'trivcash.com'),

    // Sample offers are a local-development aid only. Never enabled in production:
    // providers without a live API are shown as "check price on partner site".
    'allow_demo_offers' => (bool) env('TC_ALLOW_DEMO_OFFERS', false),

    'seo' => [
        // Keep staging/preview hosts out of search indexes.
        'noindex_non_production' => (bool) env('TC_NOINDEX_NON_PRODUCTION', true),
    ],

    'planner' => [
        'max_days' => 14,
        'guest_daily_limit' => (int) env('TC_PLANNER_GUEST_DAILY_LIMIT', 5),
        'user_daily_limit' => (int) env('TC_PLANNER_USER_DAILY_LIMIT', 30),
    ],

    'auth' => [
        'otp_ttl_minutes' => 10,
        'otp_resend_seconds' => 60,
        'otp_max_per_hour' => 6,
        'token_days' => (int) env('TC_API_TOKEN_DAYS', 60),
    ],

    // Default fiat currency for display + ledger
    'currency' => env('TC_DEFAULT_CURRENCY', 'INR'),

    // Supported search verticals. Adding a vertical here surfaces it across
    // search, cashback rules and admin without touching code elsewhere.
    'categories' => [
        'flights'   => ['label' => 'Flights',   'icon' => 'plane'],
        'hotels'    => ['label' => 'Hotels',    'icon' => 'bed'],
        'trains'    => ['label' => 'Trains',    'icon' => 'train-front'],
        'cabs'      => ['label' => 'Cabs',       'icon' => 'car-taxi-front'],
        'packages'  => ['label' => 'Packages',  'icon' => 'palmtree'],
        'guides'    => ['label' => 'Guides',     'icon' => 'compass'],
        'activities'=> ['label' => 'Activities', 'icon' => 'ticket'],
        'transfers' => ['label' => 'Airport Transfers', 'icon' => 'luggage'],
        'buses'     => ['label' => 'Buses',      'icon' => 'bus'],
    ],

    'cashback' => [
        // % of our commission shared back to the user when no specific rule matches
        'default_share_percent' => (float) env('TC_DEFAULT_CASHBACK_PERCENT', 40),
        // Days a confirmed cashback is held before it becomes withdrawable
        'hold_days' => (int) env('TC_CASHBACK_HOLD_DAYS', 30),
        'min_withdrawal' => (float) env('TC_MIN_WITHDRAWAL', 500),
        'states' => ['pending', 'confirmed', 'withdrawable', 'rejected', 'paid'],
    ],

    'affiliate' => [
        'cookie_days' => (int) env('TC_AFFILIATE_COOKIE_DAYS', 30),
        // Click-out links are signed; postbacks are HMAC verified.
        'redirect_route' => 'go',
    ],

    'referral' => [
        'reward_amount' => (float) env('TC_REFERRAL_REWARD', 100),
        // Reward releases only after referee's first confirmed cashback (fraud guard)
        'require_confirmed_booking' => true,
        'max_referrals_per_day' => 20,
    ],

    'search' => [
        // Cache TTL (seconds) for normalized provider results
        'cache_ttl' => (int) env('TC_SEARCH_CACHE_TTL', 300),
        // Hard cap per provider per search to keep latency bounded
        'per_provider_limit' => 50,
    ],
];
