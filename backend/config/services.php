<?php

return [
    // Laravel Scout / Meilisearch
    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://meilisearch:7700'),
        'key' => env('MEILISEARCH_KEY'),
    ],

    // Google OAuth (Socialite)
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        // OAuth client id of the Android app (mobile Google Sign-In ID tokens use it as audience)
        'android_client_id' => env('GOOGLE_ANDROID_CLIENT_ID'),
    ],

    // AI sidecar (FastAPI)
    'ai' => [
        'base_url' => env('AI_SERVICE_URL', 'http://ai:8001'),
        'timeout' => (int) env('AI_SERVICE_TIMEOUT', 30),
        // Hostnames of self-hosted, key-less model servers (e.g. "ollama,vllm") that may
        // be called over plain HTTP on the private network. Everything else needs HTTPS.
        'local_hosts' => env('AI_LOCAL_HOSTS', ''),
    ],

    // Razorpay Payouts (UPI/Bank — India)
    'razorpay' => [
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
        'account_number' => env('RAZORPAY_ACCOUNT_NUMBER'),
        // Webhook secret for payment collection (partner application fee)
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    // PayPal Payouts
    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'secret' => env('PAYPAL_SECRET'),
    ],

    // Web Push (VAPID) — browser push notifications
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@trivcash.test'),
    ],

    // Twilio — SMS + WhatsApp (env fallback; admin can override in Integrations)
    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_TOKEN'),
        'from' => env('TWILIO_FROM'),                       // SMS sender number
        'whatsapp_from' => env('TWILIO_WHATSAPP_FROM'),     // e.g. whatsapp:+14155238886
    ],

    // WhatsApp Business Cloud API (Meta)
    'whatsapp' => [
        'token' => env('WHATSAPP_TOKEN'),
        'phone_id' => env('WHATSAPP_PHONE_ID'),
    ],
];
