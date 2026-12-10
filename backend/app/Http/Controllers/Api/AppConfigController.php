<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Ai\AiGateway;
use App\Services\Messaging\MessagingService;
use Illuminate\Http\JsonResponse;

class AppConfigController extends Controller
{
    use ApiResponses;

    public function __invoke(AiGateway $ai, MessagingService $messaging): JsonResponse
    {
        $status = $messaging->status();
        $phoneOtp = ($status['sms']['configured'] && $status['sms']['enabled']) || ($status['whatsapp']['configured'] && $status['whatsapp']['enabled']);
        $legal = ['privacy', 'terms', 'refund', 'cookies', 'disclaimer', 'affiliate-disclosure', 'cashback-terms', 'sponsor-terms', 'grievance'];

        return $this->ok([
            'name' => (string) (Setting::get('site.name') ?: config('tripcash.brand')),
            'tagline' => (string) Setting::get('site.tagline', 'Compare. Plan free. Earn cashback.'),
            'domain' => (string) (Setting::get('site.domain') ?: config('tripcash.domain')),
            'support_email' => (string) (Setting::get('site.support_email') ?: 'support@trivcash.com'),
            'currency' => config('tripcash.currency', 'INR'),
            'categories' => collect(config('tripcash.categories'))->map(fn ($c, $k) => ['key' => $k, 'label' => $c['label'], 'icon' => $c['icon']])->values(),
            'features' => [
                'planner' => $ai->hasActiveProvider(),
                'cashback' => true,
                'sponsors' => true,
                'google_login' => filled(config('services.google.client_id')),
                'email_otp' => true,
                'phone_otp' => $phoneOtp,
            ],
            'links' => collect($legal)->mapWithKeys(fn ($s) => [str_replace('-', '_', $s) => route('legal.show', $s)])->all()
                + ['partner_apply' => route('partners.index')],
            'min_app_version' => (string) Setting::get('app.min_version', '1.0.0'),
            'latest_app_version' => (string) Setting::get('app.latest_version', '1.0.0'),
        ]);
    }
}
