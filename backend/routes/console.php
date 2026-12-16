<?php

use App\Services\Cashback\CashbackService;
use Illuminate\Support\Facades\Schedule;

// Mature confirmed cashback whose hold period has elapsed (pending -> withdrawable).
Schedule::call(function (CashbackService $cashback) {
    $cashback->matureDue();
})->hourly()->name('cashback:mature')->withoutOverlapping();

// Keep the Meilisearch offers index warm / prune expired cached offers daily.
Schedule::command('tc:prune-offers')->dailyAt('03:00')->name('offers:prune');

// Heartbeat read by Admin → Operations to prove the scheduler is running.
Schedule::call(function () {
    \Illuminate\Support\Facades\Cache::put('ops:scheduler:heartbeat', now()->toIso8601String(), 3600);
})->everyFiveMinutes()->name('ops:heartbeat');

// Data retention: analytics 13 months, AI usage 6 months, provider call logs 30 days,
// processed payment webhooks 1 year. Business records (payments, cashback) are kept.
Schedule::call(function () {
    \App\Models\AnalyticsEvent::where('created_at', '<', now()->subMonths(13))->limit(50000)->delete();
    \App\Models\AiUsageLog::where('created_at', '<', now()->subMonths(6))->limit(50000)->delete();
    \App\Models\ProviderCallLog::where('created_at', '<', now()->subDays(30))->limit(50000)->delete();
    \App\Models\PaymentWebhookEvent::whereNotNull('processed_at')->where('created_at', '<', now()->subYear())->limit(10000)->delete();
})->dailyAt('03:30')->name('retention:prune')->withoutOverlapping();

// Flight price-drop alerts (needs a connected fare API, e.g. Travelpayouts).
Schedule::call(function () {
    app(\App\Services\Tools\PriceAlertService::class)->checkDue();
})->everyThreeHours()->name('tools:price-alerts')->withoutOverlapping();

// Keep home-page fares and exchange rates warm (pages never wait on partner APIs).
Schedule::call(function () {
    app(\App\Support\HomeFares::class)->refresh();
})->everyThirtyMinutes()->name('home:fares')->withoutOverlapping();
