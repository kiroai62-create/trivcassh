<?php

use App\Http\Controllers\Api\AccountApiController;
use App\Http\Controllers\Api\AiController;
use App\Http\Controllers\Api\AppConfigController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CityController;
use App\Http\Controllers\Api\ContentApiController;
use App\Http\Controllers\Api\PaymentWebhookController;
use App\Http\Controllers\Api\PlannerApiController;
use App\Http\Controllers\Api\PostbackController;
use App\Http\Controllers\Api\SearchApiController;
use App\Http\Controllers\Api\SupportApiController;
use App\Http\Controllers\Api\ToolApiController;
use App\Http\Controllers\Api\TripApiController;
use App\Http\Controllers\Api\WalletApiController;
use Illuminate\Support\Facades\Route;

/*
| TrivCash REST API v1 — consumed by the Flutter Android app and integrations.
| Contract: docs/04-MOBILE-API.md. Envelope: {data, meta} / {error:{code,message,request_id}}.
*/
Route::prefix('v1')->group(function () {
    // --- App bootstrap ---
    Route::get('app/config', AppConfigController::class);

    // --- Auth (Sanctum bearer tokens, device-named, expiring) ---
    Route::post('auth/otp/send', [AuthController::class, 'otpSend'])->middleware('throttle:6,1,api-auth-otp-send');
    Route::post('auth/otp/verify', [AuthController::class, 'otpVerify'])->middleware('throttle:10,1,api-auth-otp-verify');
    Route::post('auth/google', [AuthController::class, 'google'])->middleware('throttle:10,1,api-auth-google');
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1,api-auth-register');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1,api-auth-login');

    // --- Public content & search ---
    Route::get('search', [SearchApiController::class, 'search'])->middleware('throttle:120,1,api-search');
    Route::get('categories', [SearchApiController::class, 'categories']);
    Route::get('cities', [CityController::class, 'search'])->middleware('throttle:240,1,api-cities');
    Route::get('destinations', [ContentApiController::class, 'destinations']);
    Route::get('guides', [ContentApiController::class, 'guides']);
    Route::get('guides/{slug}', [ContentApiController::class, 'guide']);
    Route::get('legal/{slug}', [ContentApiController::class, 'legal']);
    Route::get('sponsored', [ContentApiController::class, 'sponsored'])->middleware('throttle:120,1,api-sponsored');

    // --- Free travel tools (docs/09-TOOLS-API.md) ---
    Route::get('home/fares', [ToolApiController::class, 'homeFares'])->middleware('throttle:60,1,api-home-fares');
    Route::get('tools', [ToolApiController::class, 'index']);
    Route::get('tools/currency/rates', [ToolApiController::class, 'rates'])->middleware('throttle:60,1,api-tools-rates');
    Route::get('tools/currency/convert', [ToolApiController::class, 'convert'])->middleware('throttle:60,1,api-tools-convert');
    Route::post('tools/budget', [ToolApiController::class, 'budget'])->middleware('throttle:60,1,api-tools-budget');
    Route::post('tools/split', [ToolApiController::class, 'split'])->middleware('throttle:60,1,api-tools-split');
    Route::post('tools/packing', [ToolApiController::class, 'packing'])->middleware('throttle:30,1,api-tools-packing');
    Route::post('tools/cab-fare', [ToolApiController::class, 'cabFare'])->middleware('throttle:60,1,api-tools-cab');
    Route::post('tools/concierge', [ToolApiController::class, 'concierge'])->middleware('throttle:5,10,api-tools-concierge');
    Route::middleware(['auth:sanctum', 'user.area'])->group(function () {
        Route::get('tools/price-alerts', [ToolApiController::class, 'alerts']);
        Route::post('tools/price-alerts', [ToolApiController::class, 'storeAlert'])->middleware('throttle:10,1,api-tools-alerts');
        Route::delete('tools/price-alerts/{id}', [ToolApiController::class, 'destroyAlert'])->whereNumber('id');
    });
    Route::get('tools/{slug}', [ToolApiController::class, 'show'])->where('slug', '[a-z0-9\-]+');
    Route::post('tools/{slug}/partners', [ToolApiController::class, 'partners'])->where('slug', '[a-z0-9\-]+')->middleware('throttle:60,1,api-tools-partners');
    Route::get('tools/{slug}/data', [ToolApiController::class, 'data'])->where('slug', '[a-z0-9\-]+')->middleware('throttle:60,1,api-tools-data');

    // --- AI (rate limited; planner also has a daily quota) ---
    Route::post('ai/assistant', [AiController::class, 'assistant'])->middleware('throttle:30,1,api-ai-assistant');
    Route::post('planner/generate', [PlannerApiController::class, 'generate'])->middleware('throttle:10,1,api-planner-generate');

    // --- Server-to-server callbacks (signature verified, no auth) ---
    Route::post('postback/{network:slug}', [PostbackController::class, 'handle']);
    Route::post('payments/razorpay/webhook', [PaymentWebhookController::class, 'razorpay'])->middleware('throttle:120,1,api-payments-razorpay-webhook');

    // --- Authenticated ---
    Route::middleware(['auth:sanctum', 'user.area'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::put('auth/me', [AuthController::class, 'updateMe']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/refresh', [AuthController::class, 'refresh']);
        Route::post('devices', [AccountApiController::class, 'registerDevice']);

        Route::get('trips', [TripApiController::class, 'index']);
        Route::post('trips', [TripApiController::class, 'store'])->middleware('throttle:30,1,api-trips');
        Route::get('trips/{id}', [TripApiController::class, 'show']);
        Route::put('trips/{id}', [TripApiController::class, 'update']);
        Route::delete('trips/{id}', [TripApiController::class, 'destroy']);
        Route::post('trips/{id}/items', [TripApiController::class, 'storeItem']);
        Route::put('trips/{id}/items/{itemId}', [TripApiController::class, 'updateItem'])->whereNumber('itemId');
        Route::delete('trips/{id}/items/{itemId}', [TripApiController::class, 'destroyItem'])->whereNumber('itemId');
        Route::post('trips/{id}/expenses', [TripApiController::class, 'storeExpense']);
        Route::delete('trips/{id}/expenses/{expenseId}', [TripApiController::class, 'destroyExpense'])->whereNumber('expenseId');
        Route::post('trips/{id}/checklist', [TripApiController::class, 'storeChecklist']);
        Route::put('trips/{id}/checklist/{itemId}', [TripApiController::class, 'updateChecklist'])->whereNumber('itemId');
        Route::delete('trips/{id}/checklist/{itemId}', [TripApiController::class, 'destroyChecklist'])->whereNumber('itemId');
        Route::post('trips/{id}/share', [TripApiController::class, 'share']);
        Route::get('trips/{id}/pdf', [TripApiController::class, 'pdf'])->middleware('throttle:20,1,api-trips-id-pdf');

        Route::get('wallet', [WalletApiController::class, 'show']);
        Route::get('wallet/transactions', [WalletApiController::class, 'transactions']);
        Route::get('cashback', [WalletApiController::class, 'cashback']);
        Route::get('bookings', [AccountApiController::class, 'bookings']);
        Route::get('withdrawals', [AccountApiController::class, 'withdrawals']);
        Route::post('withdrawals', [AccountApiController::class, 'requestWithdrawal'])->middleware('throttle:4,1,api-withdrawals');
        Route::get('referrals', [AccountApiController::class, 'referrals']);

        Route::get('support/tickets', [SupportApiController::class, 'index']);
        Route::post('support/tickets', [SupportApiController::class, 'store'])->middleware('throttle:10,1,api-support-tickets');
        Route::get('support/tickets/{id}', [SupportApiController::class, 'show'])->whereNumber('id');
        Route::post('support/tickets/{id}/reply', [SupportApiController::class, 'reply'])->whereNumber('id')->middleware('throttle:20,1,api-support-tickets-id-reply');
    });
});
