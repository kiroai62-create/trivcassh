<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(AccountService $accounts): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in failed.']);
        }

        $email = mb_strtolower((string) $googleUser->getEmail());
        $emailVerified = in_array($googleUser->user['email_verified'] ?? $googleUser->user['verified_email'] ?? true, [true, 'true', 1, '1'], true);
        if ($email === '' || ! $emailVerified) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in failed.']);
        }

        // Same account rules as OTP / mobile Google sign-in: staff and suspended
        // accounts are refused, and an UNVERIFIED email on an existing account is
        // never trusted (pre-hijack protection lives in AccountService).
        try {
            [$user] = $accounts->findOrCreateByIdentifier('email', $email, $googleUser->getName() ?: null);
        } catch (ValidationException) {
            return redirect()->route('login')->withErrors(['email' => 'This account cannot sign in with Google here.']);
        }

        $user->forceFill([
            'provider_name' => 'google',
            'provider_id' => $googleUser->getId(),
            'avatar_url' => $user->avatar_url ?: $googleUser->getAvatar(),
        ])->save();
        $accounts->recordLogin($user, request(), 'web');

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard.index'));
    }
}
