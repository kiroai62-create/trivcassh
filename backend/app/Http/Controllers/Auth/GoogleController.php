<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in failed.']);
        }

        $email = mb_strtolower((string) $googleUser->getEmail());
        $user = User::where('email', $email)->first();

        if ($user && ($user->status !== 'active' || $user->hasPermission('admin.access'))) {
            // Suspended accounts and staff (who must use the admin login) cannot sign in here.
            return redirect()->route('login')->withErrors(['email' => 'This account cannot sign in with Google here.']);
        }

        if (! $user) {
            $user = User::create([
                'name' => $googleUser->getName() ?: 'Traveller',
                'email' => $email,
                'avatar_url' => $googleUser->getAvatar(),
                'provider_name' => 'google',
                'provider_id' => $googleUser->getId(),
            ]);
            $user->roles()->attach(Role::where('name', 'user')->value('id'));
        }
        $user->forceFill([
            'provider_name' => 'google',
            'provider_id' => $googleUser->getId(),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'avatar_url' => $user->avatar_url ?: $googleUser->getAvatar(),
            'last_login_at' => now(),
            'last_login_ip' => request()->ip(),
        ])->save();

        Auth::login($user, true);

        return redirect()->intended(route('dashboard.index'));
    }
}
