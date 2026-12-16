<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\PublicTripController;
use App\Http\Controllers\RedirectController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\SponsoredClickController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\User\DashboardController;
use App\Http\Controllers\User\KycController;
use App\Http\Controllers\User\SavedItemController;
use App\Http\Controllers\User\SupportController;
use App\Http\Controllers\User\TripController;
use App\Http\Controllers\User\WalletController;
use App\Http\Controllers\User\WithdrawalController;
use Illuminate\Support\Facades\Route;

// --- Public ---
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [SearchController::class, 'index'])->name('search');

// Dynamic PWA manifest (reflects admin-uploaded branding/icon).
Route::get('/app.webmanifest', \App\Http\Controllers\ManifestController::class)->name('pwa.manifest');

// AI travel assistant (chat UI)
Route::get('/assistant', [\App\Http\Controllers\AssistantController::class, 'show'])->name('assistant');

// Trending destinations (full premium grid — used by mobile "See all")
Route::get('/destinations', [\App\Http\Controllers\DestinationController::class, 'index'])->name('destinations');

// --- SEO / AEO / GEO ---
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('seo.llms');
Route::get('/llms-full.txt', [SeoController::class, 'llmsFull'])->name('seo.llms_full');

// --- Free AI trip planner + shared trips ---
Route::get('/planner', [PlannerController::class, 'show'])->name('planner');
Route::post('/planner', [PlannerController::class, 'generate'])->middleware('throttle:10,1,web-planner-generate')->name('planner.generate');
Route::get('/planner/draft', [PlannerController::class, 'draft'])->name('planner.draft');
Route::post('/planner/save', [PlannerController::class, 'save'])->middleware('throttle:20,1,web-planner-save')->name('planner.save');
Route::get('/t/{slug}', [PublicTripController::class, 'show'])->where('slug', '[a-z0-9]{16}')->name('trips.public');
Route::get('/t/{slug}/pdf', [PublicTripController::class, 'pdf'])->where('slug', '[a-z0-9]{16}')->middleware('throttle:20,1,web-trips-public-pdf')->name('trips.public.pdf');

// --- Free travel tools (30) ---
Route::get('/tools', [ToolController::class, 'index'])->name('tools.index');
Route::post('/tools/travel-concierge', [ToolController::class, 'concierge'])->middleware('throttle:5,10,web-tools-concierge')->name('tools.concierge');
Route::middleware(['auth', 'user.area'])->group(function () {
    Route::post('/tools/flight-price-alerts', [ToolController::class, 'storeAlert'])->middleware('throttle:10,1,web-tools-alerts')->name('tools.alerts.store');
    Route::delete('/tools/flight-price-alerts/{id}', [ToolController::class, 'destroyAlert'])->whereNumber('id')->name('tools.alerts.destroy');
});
Route::get('/tools/{slug}', [ToolController::class, 'show'])->where('slug', '[a-z0-9\-]+')->middleware('throttle:120,1,web-tools-show')->name('tools.show');

// --- Travel guides (SEO content) ---
Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{page:slug}', [GuideController::class, 'show'])->name('guides.show');

// --- Partners & sponsors (paid application review) ---
Route::prefix('partners')->name('partners.')->group(function () {
    Route::get('/', [PartnerController::class, 'index'])->name('index');
    Route::get('/apply', [PartnerController::class, 'create'])->name('apply');
    Route::post('/apply', [PartnerController::class, 'store'])->middleware('throttle:5,10,web-store')->name('store');
    Route::get('/pay/{application}', [PartnerController::class, 'pay'])->name('pay');
    Route::post('/pay/{application}', [PartnerController::class, 'startPayment'])->middleware('throttle:10,10,web-pay-start')->name('pay.start');
    Route::post('/pay/razorpay/{payment}/verify', [PartnerController::class, 'razorpayVerify'])->middleware('throttle:20,10,web-pay-razorpay-verify')->name('pay.razorpay.verify');
    Route::get('/pay/paypal/{payment}/return', [PartnerController::class, 'paypalReturn'])->middleware('throttle:20,10,web-pay-paypal-return')->name('pay.paypal.return');
    Route::get('/pay/paypal/{payment}/cancel', [PartnerController::class, 'paypalCancel'])->name('pay.paypal.cancel');
    Route::get('/status/{application}', [PartnerController::class, 'status'])->name('status');
});
Route::get('/s/{slug}', SponsoredClickController::class)->middleware('throttle:60,1,web-sponsored-click')->name('sponsored.click');

// Static / legal pages (legal text is admin-editable and versioned)
Route::get('/about', [\App\Http\Controllers\PageController::class, 'about'])->name('about');
Route::get('/legal/{slug}', [LegalController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('legal.show');
foreach (['privacy', 'terms', 'refund', 'cookies', 'disclaimer', 'affiliate-disclosure', 'cashback-terms', 'sponsor-terms', 'grievance'] as $legalSlug) {
    Route::get('/'.$legalSlug, [LegalController::class, 'show'])->defaults('slug', $legalSlug)->name($legalSlug);
}
Route::get('/contact', [\App\Http\Controllers\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactController::class, 'store'])->middleware('throttle:5,1,web-contact-store')->name('contact.store');

// Public reviews & suggestions (moderated before display)
Route::post('/reviews', [\App\Http\Controllers\ReviewController::class, 'store'])->middleware('throttle:5,1,web-reviews-store')->name('reviews.store');

// Affiliate click-out -> provider deep-link (signed).
Route::get('/go/{provider:slug}', [RedirectController::class, 'out'])
    ->middleware('signed')
    ->name('go');

// --- Guest auth ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:6,1,web-login');

    // Passwordless OTP sign-in / sign-up (email or mobile)
    Route::get('/login/otp', [OtpController::class, 'showRequest'])->name('login.otp');
    Route::post('/login/otp', [OtpController::class, 'send'])->middleware('throttle:6,1,web-login-otp-send')->name('login.otp.send');
    Route::get('/login/otp/verify', [OtpController::class, 'showVerify'])->name('login.otp.verify.show');
    Route::post('/login/otp/verify', [OtpController::class, 'verify'])->middleware('throttle:10,1,web-login-otp-verify')->name('login.otp.verify');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->middleware('throttle:6,1,web-register');

    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback']);
});

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// --- Authenticated user dashboard (regular users only — admins redirected to /admin) ---
Route::middleware(['auth', 'user.area'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet');
    Route::get('/cashback', [WalletController::class, 'cashback'])->name('cashback');
    Route::get('/bookings', [DashboardController::class, 'bookings'])->name('bookings');
    Route::get('/saved', [SavedItemController::class, 'index'])->name('saved');
    Route::post('/saved', [SavedItemController::class, 'store'])->name('saved.store');
    Route::delete('/saved/{savedItem}', [SavedItemController::class, 'destroy'])->name('saved.destroy');
    Route::get('/referrals', [DashboardController::class, 'referrals'])->name('referrals');
    Route::get('/notifications', [DashboardController::class, 'notifications'])->name('notifications');
    Route::get('/profile', [DashboardController::class, 'profile'])->name('profile');
    Route::put('/profile', [DashboardController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/avatar', [DashboardController::class, 'updateAvatar'])->middleware('throttle:10,1,web-profile-avatar')->name('profile.avatar');

    Route::get('/withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals');
    Route::post('/withdrawals', [WithdrawalController::class, 'store'])->middleware('throttle:4,1,web-withdrawals-store')->name('withdrawals.store');

    Route::get('/kyc', [KycController::class, 'show'])->name('kyc');
    Route::post('/kyc', [KycController::class, 'submit'])->middleware('throttle:6,1,web-kyc-submit')->name('kyc.submit');

    Route::get('/support', [SupportController::class, 'index'])->name('support');
    Route::post('/support', [SupportController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [SupportController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [SupportController::class, 'reply'])->name('support.reply');

    // Trip organiser (free)
    Route::get('/trips', [TripController::class, 'index'])->name('trips.index');
    Route::post('/trips', [TripController::class, 'store'])->middleware('throttle:30,1,web-trips-store')->name('trips.store');
    Route::get('/trips/{trip}', [TripController::class, 'show'])->name('trips.show');
    Route::put('/trips/{trip}', [TripController::class, 'update'])->name('trips.update');
    Route::delete('/trips/{trip}', [TripController::class, 'destroy'])->name('trips.destroy');
    Route::post('/trips/{trip}/share', [TripController::class, 'share'])->name('trips.share');
    Route::get('/trips/{trip}/pdf', [TripController::class, 'pdf'])->middleware('throttle:20,1,web-trips-pdf')->name('trips.pdf');
    Route::post('/trips/{trip}/items', [TripController::class, 'storeItem'])->name('trips.items.store');
    Route::put('/trips/{trip}/items/{item}', [TripController::class, 'updateItem'])->name('trips.items.update');
    Route::delete('/trips/{trip}/items/{item}', [TripController::class, 'destroyItem'])->name('trips.items.destroy');
    Route::post('/trips/{trip}/expenses', [TripController::class, 'storeExpense'])->name('trips.expenses.store');
    Route::delete('/trips/{trip}/expenses/{expense}', [TripController::class, 'destroyExpense'])->name('trips.expenses.destroy');
    Route::post('/trips/{trip}/checklist', [TripController::class, 'storeChecklist'])->name('trips.checklist.store');
    Route::put('/trips/{trip}/checklist/{item}', [TripController::class, 'toggleChecklist'])->name('trips.checklist.toggle');
    Route::delete('/trips/{trip}/checklist/{item}', [TripController::class, 'destroyChecklist'])->name('trips.checklist.destroy');
});

// --- Admin control center ---
require __DIR__.'/admin.php';
