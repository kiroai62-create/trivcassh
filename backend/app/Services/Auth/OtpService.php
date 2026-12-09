<?php

namespace App\Services\Auth;

use App\Services\Messaging\MessagingService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * One-time codes for email or phone (SMS/WhatsApp) login & verification.
 *
 *  - codes are stored hashed, 10 minute expiry that is NOT extended by failed tries
 *  - max 5 verify attempts per code, 60s resend cooldown, 6 sends per hour per identifier
 *  - responses never reveal whether an account exists
 */
class OtpService
{
    public function __construct(private readonly MessagingService $messaging) {}

    /** Normalise and validate an identifier; returns [channel, identifier]. */
    public function normalise(string $channel, string $identifier): array
    {
        $identifier = trim($identifier);
        if ($channel === 'email') {
            $email = mb_strtolower($identifier);
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['identifier' => 'Enter a valid email address.']);
            }

            return ['email', $email];
        }

        $phone = preg_replace('/[\s\-()]/', '', $identifier);
        if (preg_match('/^[6-9]\d{9}$/', $phone)) {
            $phone = '+91'.$phone; // Indian mobile without country code
        }
        if (! preg_match('/^\+[1-9]\d{7,14}$/', $phone)) {
            throw ValidationException::withMessages(['identifier' => 'Enter a valid mobile number with country code, e.g. +919876543210.']);
        }

        return ['phone', $phone];
    }

    /**
     * @return array{sent: bool, channel: string, expires_in: int, resend_in: int, debug_code?: string}
     */
    public function send(string $channel, string $identifier, string $purpose = 'login'): array
    {
        [$channel, $identifier] = $this->normalise($channel, $identifier);
        $cfg = config('tripcash.auth');
        $ttl = (int) $cfg['otp_ttl_minutes'] * 60;
        $cooldown = (int) $cfg['otp_resend_seconds'];

        $cooldownKey = $this->key('cooldown', $channel, $identifier);
        if (Cache::has($cooldownKey)) {
            throw ValidationException::withMessages(['identifier' => "Please wait {$cooldown} seconds before requesting another code."]);
        }

        $hourKey = $this->key('hour', $channel, $identifier);
        Cache::add($hourKey, 0, 3600);
        if ((int) Cache::increment($hourKey) > (int) $cfg['otp_max_per_hour']) {
            throw ValidationException::withMessages(['identifier' => 'Too many codes requested. Try again in an hour.']);
        }

        $code = (string) random_int(100000, 999999);
        Cache::put($this->key('code', $channel, $identifier), [
            'hash' => Hash::make($code),
            'tries' => 0,
            'purpose' => $purpose,
            'expires_at' => now()->addSeconds($ttl)->getTimestamp(),
        ], $ttl);
        Cache::put($cooldownKey, 1, $cooldown);

        $site = config('tripcash.brand', 'TrivCash');
        $message = "Your {$site} code is {$code}. It expires in {$cfg['otp_ttl_minutes']} minutes. Never share this code.";
        $delivery = $channel === 'email'
            ? $this->messaging->channel('email')->send($identifier, $message, ['subject' => "Your {$site} sign-in code"])
            : $this->messaging->sendToPhone($identifier, $message);

        Log::info('OTP issued', [
            'channel' => $channel,
            'identifier_hash' => substr(hash('sha256', $identifier), 0, 16),
            'delivered' => $delivery['ok'] ?? false,
        ]);

        if (! ($delivery['ok'] ?? false) && app()->environment('production')) {
            Cache::forget($this->key('code', $channel, $identifier));
            throw ValidationException::withMessages(['identifier' => 'We could not send the code right now. Please try again or use another method.']);
        }

        $out = ['sent' => true, 'channel' => $channel, 'expires_in' => $ttl, 'resend_in' => $cooldown];
        if (! app()->environment('production')) {
            $out['debug_code'] = $code;
        }

        return $out;
    }

    /** Verifies and consumes the code. Returns the normalised [channel, identifier]. */
    public function verify(string $channel, string $identifier, string $code): array
    {
        [$channel, $identifier] = $this->normalise($channel, $identifier);
        $key = $this->key('code', $channel, $identifier);
        $entry = Cache::get($key);

        if (! is_array($entry) || $entry['tries'] >= 5 || ! Hash::check(trim($code), $entry['hash'])) {
            if (is_array($entry)) {
                $entry['tries']++;
                $remaining = max(1, (int) $entry['expires_at'] - now()->getTimestamp());
                Cache::put($key, $entry, $remaining); // keep the ORIGINAL expiry
            }
            throw ValidationException::withMessages(['code' => 'Invalid or expired code.']);
        }

        Cache::forget($key);

        return [$channel, $identifier];
    }

    private function key(string $kind, string $channel, string $identifier): string
    {
        return "otp:{$kind}:{$channel}:".hash('sha256', $identifier);
    }
}
