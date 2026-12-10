<?php

namespace App\Services\Auth;

use App\Models\Role;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\Referral\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Finds or creates customer accounts for passwordless sign-in and issues
 * device-scoped API tokens with an expiry.
 */
class AccountService
{
    /** @return array{0: User, 1: bool} [user, isNew] */
    public function findOrCreateByIdentifier(string $channel, string $identifier, ?string $name = null, ?string $referralCode = null): array
    {
        $column = $channel === 'email' ? 'email' : 'phone';
        $user = User::where($column, $identifier)->first();

        if ($user) {
            $this->assertCustomerCanSignIn($user);
            $verified = $channel === 'email' ? 'email_verified_at' : 'phone_verified_at';
            if ($user->{$verified}) {
                return [$user, false];
            }

            // The identifier sits UNVERIFIED on an existing account, so whoever put it
            // there never proved they own it; the caller just did (OTP / Google).
            $otherColumn = $channel === 'email' ? 'phone' : 'email';
            if (filled($user->{$otherColumn}) && $user->{$otherColumn.'_verified_at'}) {
                // The account belongs to someone who verified a different identifier.
                // Detach the unproven identifier and give its real owner a fresh account
                // instead of signing them into a stranger's account.
                $user->forceFill([$column => null])->save();
            } else {
                // Nobody has proven ownership of this account yet (e.g. password sign-up
                // with an unverified email). Take it over for the verified owner and drop
                // credentials/sessions a squatter could have set (pre-hijack defence).
                $user->forceFill([$verified => now(), 'password' => null, 'remember_token' => null])->save();
                $user->tokens()->delete();

                return [$user, false];
            }
        }

        $user = DB::transaction(function () use ($channel, $column, $identifier, $name) {
            $user = User::create([
                'name' => $name ? mb_substr(trim($name), 0, 120) : ($channel === 'email' ? ucfirst(strtok($identifier, '@')) : 'Traveller'),
                $column => $identifier,
                'status' => 'active',
            ]);
            $user->forceFill([$channel === 'email' ? 'email_verified_at' : 'phone_verified_at' => now()])->save();
            if ($roleId = Role::where('name', 'user')->value('id')) {
                $user->roles()->attach($roleId);
            }

            return $user;
        });

        if ($referralCode) {
            try {
                app(ReferralService::class)->attachReferral($user, $referralCode, request());
            } catch (\Throwable) {
                // an invalid referral code must not block sign-up
            }
        }

        return [$user, true];
    }

    public function assertCustomerCanSignIn(User $user): void
    {
        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['identifier' => 'This account is not active. Please contact support.']);
        }
        if ($user->hasPermission('admin.access')) {
            // Staff accounts must use the separate admin login.
            throw ValidationException::withMessages(['identifier' => 'Please use the staff sign-in page.']);
        }
    }

    /** @return array{token: string, token_type: string, expires_at: string} */
    public function issueToken(User $user, ?string $deviceName): array
    {
        $days = (int) config('tripcash.auth.token_days', 60);
        $expires = now()->addDays($days);
        $name = mb_substr(trim((string) $deviceName) ?: 'mobile', 0, 80);
        $token = $user->createToken($name, ['*'], $expires)->plainTextToken;

        return ['token' => $token, 'token_type' => 'Bearer', 'expires_at' => $expires->toIso8601String()];
    }

    public function recordLogin(User $user, Request $request, ?string $platform = null): void
    {
        $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->save();
        UserDevice::updateOrCreate(
            ['user_id' => $user->id, 'device_hash' => hash('sha256', $request->ip().'|'.$request->userAgent())],
            ['device_name' => mb_substr((string) $request->userAgent(), 0, 120), 'platform' => $platform, 'ip_address' => $request->ip(), 'last_used_at' => now()]
        );
    }
}
