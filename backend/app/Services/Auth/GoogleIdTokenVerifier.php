<?php

namespace App\Services\Auth;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

/**
 * Verifies a Google Sign-In ID token from the mobile app using Google's tokeninfo
 * endpoint and checks the audience against the configured web + Android client ids.
 */
class GoogleIdTokenVerifier
{
    /** @return array{email: string, name: ?string, picture: ?string, sub: string} */
    public function verify(string $idToken): array
    {
        $response = Http::timeout(8)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        if ($response->failed()) {
            throw ValidationException::withMessages(['id_token' => 'Google sign-in could not be verified.']);
        }
        $claims = $response->json();

        $audiences = array_filter([
            config('services.google.client_id'),
            Setting::get('auth.google_android_client_id') ?: config('services.google.android_client_id'),
        ]);
        $issuerOk = in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true);
        $emailVerified = in_array($claims['email_verified'] ?? false, [true, 'true'], true);

        if (! $issuerOk || ! in_array($claims['aud'] ?? '', $audiences, true) || ! $emailVerified
            || (int) ($claims['exp'] ?? 0) < time() || empty($claims['email']) || empty($claims['sub'])) {
            throw ValidationException::withMessages(['id_token' => 'Google sign-in could not be verified.']);
        }

        return [
            'email' => mb_strtolower($claims['email']),
            'name' => $claims['name'] ?? null,
            'picture' => $claims['picture'] ?? null,
            'sub' => (string) $claims['sub'],
        ];
    }
}
