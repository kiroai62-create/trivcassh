<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AffiliateNetworkController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CashbackController;
use App\Http\Controllers\Admin\CashbackRuleController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\KycController as AdminKycController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OfferController;
use App\Http\Controllers\Admin\ProviderController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WithdrawalController;
use Illuminate\Support\Facades\Route;

// --- Dedicated admin authentication (separate from user login) ---
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthController::class, 'show'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:6,1,admin-login-attempt')->name('login.attempt');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');
});

// --- Admin control center (admin middleware = auth + active + admin.access) ---
Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/guide', [\App\Http\Controllers\Admin\GuideController::class, 'index'])->name('guide.index');
    Route::get('/analytics', [\App\Http\Controllers\Admin\AnalyticsController::class, 'index'])->middleware('permission:analytics.view')->name('analytics');
    Route::get('/analytics/export.csv', [\App\Http\Controllers\Admin\AnalyticsController::class, 'export'])->middleware('permission:analytics.view')->name('analytics.export');

    // AI providers (any OpenAI-compatible base URL + key), tried in priority order
    Route::middleware('permission:settings.manage')->group(function () {
        Route::resource('ai-providers', \App\Http\Controllers\Admin\AiProviderController::class)->except(['show']);
        Route::put('ai-providers/{aiProvider}/toggle', [\App\Http\Controllers\Admin\AiProviderController::class, 'toggle'])->name('ai-providers.toggle');
        Route::post('ai-providers/{aiProvider}/test', [\App\Http\Controllers\Admin\AiProviderController::class, 'test'])->middleware('throttle:10,1,admin-ai-providers-test')->name('ai-providers.test');

        Route::get('legal-pages', [\App\Http\Controllers\Admin\LegalPageController::class, 'index'])->name('legal-pages.index');
        Route::get('legal-pages/{legalPage}/edit', [\App\Http\Controllers\Admin\LegalPageController::class, 'edit'])->name('legal-pages.edit');
        Route::put('legal-pages/{legalPage}', [\App\Http\Controllers\Admin\LegalPageController::class, 'update'])->name('legal-pages.update');
    });

    // Partner / sponsor applications and sponsored listings
    Route::middleware('permission:sponsors.manage')->prefix('sponsors')->name('sponsors.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\SponsorController::class, 'index'])->name('index');
        Route::get('/listings', [\App\Http\Controllers\Admin\SponsorController::class, 'listings'])->name('listings');
        Route::put('/listings/{listing}', [\App\Http\Controllers\Admin\SponsorController::class, 'updateListing'])->name('listings.update');
        Route::put('/listings/{listing}/toggle', [\App\Http\Controllers\Admin\SponsorController::class, 'toggleListing'])->name('listings.toggle');
        Route::get('/{application}', [\App\Http\Controllers\Admin\SponsorController::class, 'show'])->name('show');
        Route::put('/{application}/review', [\App\Http\Controllers\Admin\SponsorController::class, 'review'])->name('review');
        Route::put('/{application}/approve', [\App\Http\Controllers\Admin\SponsorController::class, 'approve'])->name('approve');
        Route::put('/{application}/reject', [\App\Http\Controllers\Admin\SponsorController::class, 'reject'])->name('reject');
        Route::put('/{application}/payment', [\App\Http\Controllers\Admin\SponsorController::class, 'markPaid'])->name('payment');
    });

    // Verified reference data for the free tools (visa rules, baggage, lounges, roaming)
    Route::middleware('permission:cms.manage')->group(function () {
        Route::resource('tool-entries', \App\Http\Controllers\Admin\ToolEntryController::class)->except(['show']);
    });

    // SEO / AEO / GEO content
    Route::middleware('permission:cms.manage')->group(function () {
        Route::resource('seo-pages', \App\Http\Controllers\Admin\SeoPageController::class)->except(['show']);
        Route::post('seo-pages/generate', [\App\Http\Controllers\Admin\SeoPageController::class, 'generate'])->middleware('throttle:10,1,admin-seo-pages-generate')->name('seo-pages.generate');
    });

    // Operations centre: health, incidents, provider/AI health
    Route::middleware('permission:ops.view')->prefix('ops')->name('ops.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\OpsController::class, 'index'])->name('index');
        Route::get('/errors', [\App\Http\Controllers\Admin\OpsController::class, 'errors'])->name('errors.index');
        Route::get('/errors/{error}', [\App\Http\Controllers\Admin\OpsController::class, 'showError'])->name('errors.show');
        Route::put('/errors/{error}', [\App\Http\Controllers\Admin\OpsController::class, 'updateError'])->name('errors.update');
    });

    // Providers + encrypted API keys (active instantly on save)
    Route::middleware('permission:providers.manage')->group(function () {
        Route::resource('providers', ProviderController::class)->except(['show']);
        Route::put('providers/{provider}/toggle', [ProviderController::class, 'toggle'])->name('providers.toggle');
        Route::put('providers/{provider}/config', [ProviderController::class, 'updateConfig'])->name('providers.config');
    });

    // Cashback rules
    Route::middleware('permission:cashback.manage')->group(function () {
        Route::resource('cashback-rules', CashbackRuleController::class)->except(['show']);
        // Cashback transactions ledger control
        Route::get('cashbacks', [CashbackController::class, 'index'])->name('cashbacks.index');
        Route::put('cashbacks/{cashback}/confirm', [CashbackController::class, 'confirm'])->name('cashbacks.confirm');
        Route::put('cashbacks/{cashback}/mature', [CashbackController::class, 'mature'])->name('cashbacks.mature');
        Route::put('cashbacks/{cashback}/reject', [CashbackController::class, 'reject'])->name('cashbacks.reject');
    });

    // Bookings monitor
    Route::middleware('permission:analytics.view')->group(function () {
        Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
        // Changing a booking is a write: needs the cashback/ledger permission, not just analytics.view.
        Route::put('bookings/{booking}/status', [BookingController::class, 'updateStatus'])->middleware('permission:cashback.manage')->name('bookings.status');
    });

    // Users
    Route::middleware('permission:users.view')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    });
    Route::middleware('permission:users.manage')->group(function () {
        Route::put('users/{user}/status', [UserController::class, 'updateStatus'])->name('users.status');
        Route::put('users/{user}/adjust', [UserController::class, 'adjustWallet'])->name('users.adjust');
        Route::post('users/{user}/contact', [UserController::class, 'contact'])->name('users.contact');
    });

    // Withdrawals
    Route::middleware('permission:withdrawals.approve')->group(function () {
        Route::get('withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::put('withdrawals/{withdrawal}/process', [WithdrawalController::class, 'process'])->name('withdrawals.process');
        Route::put('withdrawals/{withdrawal}/approve', [WithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::put('withdrawals/{withdrawal}/reject', [WithdrawalController::class, 'reject'])->name('withdrawals.reject');
    });

    // KYC review
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('kyc', [AdminKycController::class, 'index'])->name('kyc.index');
        Route::put('kyc/{user}/approve', [AdminKycController::class, 'approve'])->name('kyc.approve');
        Route::put('kyc/{user}/reject', [AdminKycController::class, 'reject'])->name('kyc.reject');
    });

    // Admin push / broadcast notifications
    Route::middleware('permission:cms.manage')->group(function () {
        Route::get('notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications', [AdminNotificationController::class, 'send'])->name('notifications.send');
    });

    // Audit logs
    Route::middleware('permission:audit.view')->group(function () {
        Route::get('audit', [AuditLogController::class, 'index'])->name('audit.index');
    });

    // Settings
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::delete('settings/branding', [SettingController::class, 'removeBranding'])->name('settings.branding.remove');
        // Communication channels (Email / SMS / WhatsApp) + OTP delivery
        Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');
        Route::put('integrations', [IntegrationController::class, 'update'])->name('integrations.update');
        Route::post('integrations/test', [IntegrationController::class, 'test'])->name('integrations.test');

        // AI travel assistant control
        Route::get('ai', [\App\Http\Controllers\Admin\AiController::class, 'index'])->name('ai.index');
        Route::put('ai', [\App\Http\Controllers\Admin\AiController::class, 'update'])->name('ai.update');
        Route::post('ai/test', [\App\Http\Controllers\Admin\AiController::class, 'test'])->name('ai.test');
    });

    // Offers / Deals catalog
    Route::middleware('permission:cms.manage')->group(function () {
        Route::resource('offers', OfferController::class)->except(['show']);
        Route::put('offers/{offer}/toggle', [OfferController::class, 'toggle'])->name('offers.toggle');
    });

    // Homepage content: trending destinations + user reviews/suggestions
    Route::middleware('permission:cms.manage')->group(function () {
        Route::get('destinations', [\App\Http\Controllers\Admin\DestinationController::class, 'index'])->name('destinations.index');
        Route::post('destinations', [\App\Http\Controllers\Admin\DestinationController::class, 'store'])->name('destinations.store');
        Route::put('destinations/{destination}', [\App\Http\Controllers\Admin\DestinationController::class, 'update'])->name('destinations.update');
        Route::put('destinations/{destination}/toggle', [\App\Http\Controllers\Admin\DestinationController::class, 'toggle'])->name('destinations.toggle');
        Route::delete('destinations/{destination}', [\App\Http\Controllers\Admin\DestinationController::class, 'destroy'])->name('destinations.destroy');

        Route::get('reviews', [\App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
        Route::put('reviews/{review}/approve', [\App\Http\Controllers\Admin\ReviewController::class, 'approve'])->name('reviews.approve');
        Route::put('reviews/{review}/reject', [\App\Http\Controllers\Admin\ReviewController::class, 'reject'])->name('reviews.reject');
        Route::put('reviews/{review}/feature', [\App\Http\Controllers\Admin\ReviewController::class, 'feature'])->name('reviews.feature');
        Route::delete('reviews/{review}', [\App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    // Affiliate networks
    Route::middleware('permission:providers.manage')->group(function () {
        Route::get('networks', [AffiliateNetworkController::class, 'index'])->name('networks.index');
        Route::post('networks', [AffiliateNetworkController::class, 'store'])->name('networks.store');
        Route::put('networks/{network}', [AffiliateNetworkController::class, 'update'])->name('networks.update');
        Route::put('networks/{network}/toggle', [AffiliateNetworkController::class, 'toggle'])->name('networks.toggle');
        Route::put('networks/{network}/secret', [AffiliateNetworkController::class, 'regenerateSecret'])->name('networks.secret');
    });

    // Support tickets
    Route::middleware('permission:support.handle')->group(function () {
        Route::get('support', [AdminSupportController::class, 'index'])->name('support.index');
        Route::get('support/{ticket}', [AdminSupportController::class, 'show'])->name('support.show');
        Route::post('support/{ticket}/reply', [AdminSupportController::class, 'reply'])->name('support.reply');
        Route::put('support/{ticket}/status', [AdminSupportController::class, 'updateStatus'])->name('support.status');

        // Contact form messages
        Route::get('contact', [\App\Http\Controllers\Admin\ContactController::class, 'index'])->name('contact.index');
        Route::get('contact/{contact}', [\App\Http\Controllers\Admin\ContactController::class, 'show'])->name('contact.show');
        Route::post('contact/{contact}/reply', [\App\Http\Controllers\Admin\ContactController::class, 'reply'])->name('contact.reply');
        Route::put('contact/{contact}/status', [\App\Http\Controllers\Admin\ContactController::class, 'updateStatus'])->name('contact.status');
    });

    // Staff & roles
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('staff/{user}/roles', [StaffController::class, 'updateRoles'])->name('staff.roles');
    });

    // Reports / CSV exports
    Route::middleware('permission:analytics.view')->group(function () {
        Route::get('reports/users.csv', [ReportController::class, 'users'])->name('reports.users');
        Route::get('reports/cashbacks.csv', [ReportController::class, 'cashbacks'])->name('reports.cashbacks');
        Route::get('reports/withdrawals.csv', [ReportController::class, 'withdrawals'])->name('reports.withdrawals');
    });
});
