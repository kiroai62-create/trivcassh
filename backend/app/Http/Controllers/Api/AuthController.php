<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\Auth\AccountService;
use App\Services\Auth\GoogleIdTokenVerifier;
use App\Services\Auth\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Mobile/API authentication: email or phone OTP (sign-in = sign-up), Google ID
 * token, and email + password. Issues device-named Sanctum tokens with expiry.
 */
class AuthController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly AccountService $accounts,
        private readonly OtpService $otp,
    ) {}

    public function otpSend(Request $request): JsonResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:email,phone'],
            'identifier' => ['required', 'string', 'max:190'],
        ]);

        return $this->ok($this->otp->send($data['channel'], $data['identifier']));
    }

    public function otpVerify(Request $request): JsonResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:email,phone'],
            'identifier' => ['required', 'string', 'max:190'],
            'code' => ['required', 'string', 'size:6'],
            'device_name' => ['nullable', 'string', 'max:80'],
            'name' => ['nullable', 'string', 'max:120'],
            'referral_code' => ['nullable', 'string', 'max:12'],
        ]);

        [$channel, $identifier] = $this->otp->verify($data['channel'], $data['identifier'], $data['code']);
        [$user, $isNew] = $this->accounts->findOrCreateByIdentifier($channel, $identifier, $data['name'] ?? null, $data['referral_code'] ?? null);

        return $this->authResult($request, $user, $isNew, $data['device_name'] ?? null);
    }

    public function google(Request $request, GoogleIdTokenVerifier $verifier): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);
        $claims = $verifier->verify($data['id_token']);

        [$user, $isNew] = $this->accounts->findOrCreateByIdentifier('email', $claims['email'], $claims['name']);
        $user->forceFill([
            'provider_name' => 'google',
            'provider_id' => $claims['sub'],
            'avatar_url' => $user->avatar_url ?: $claims['picture'],
        ])->save();

        return $this->authResult($request, $user, $isNew, $data['device_name'] ?? null);
    }

    public function register(Request $request): JsonResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'device_name' => ['nullable', 'string', 'max:80'],
            'referral_code' => ['nullable', 'string', 'max:12'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'password' => $data['password'], // hashed by the model cast
        ]);
        if ($roleId = Role::where('name', 'user')->value('id')) {
            $user->roles()->attach($roleId);
        }
        if (! empty($data['referral_code'])) {
            try {
                app(\App\Services\Referral\ReferralService::class)->attachReferral($user, $data['referral_code'], $request);
            } catch (\Throwable) {
                // ignore invalid referral codes
            }
        }

        return $this->authResult($request, $user, true, $data['device_name'] ?? null, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::where('email', mb_strtolower($data['email']))->first();
        if (! $user || ! $user->password || ! Hash::check($data['password'], (string) $user->password)) {
            throw ValidationException::withMessages(['email' => ['Invalid email or password.']]);
        }
        $this->accounts->assertCustomerCanSignIn($user);

        return $this->authResult($request, $user, false, $data['device_name'] ?? null);
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok($this->userPayload($request->user()));
    }

    public function updateMe(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            // A NEW email/phone must be proven with a code sent via POST auth/otp/send.
            'email_code' => ['nullable', 'string', 'size:6'],
            'phone_code' => ['nullable', 'string', 'size:6'],
        ]);
        $codes = ['email' => $data['email_code'] ?? null, 'phone' => $data['phone_code'] ?? null];
        unset($data['email_code'], $data['phone_code']);

        $verifiedNow = [];
        foreach (['email', 'phone'] as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            $next = filled($data[$field]) ? $this->otp->normalise($field, (string) $data[$field])[1] : null;
            $data[$field] = $next;
            if ($next === $user->{$field} || $next === null) {
                continue; // unchanged, or removed
            }
            // Uniqueness on the normalised value (the rule above saw the raw input).
            if (User::where($field, $next)->whereKeyNot($user->id)->exists()) {
                throw ValidationException::withMessages([$field => "This {$field} is already used by another account."]);
            }
            // Never attach an identifier the caller has not proven they own; otherwise
            // its real owner signing in by OTP/Google would land in this account.
            if (blank($codes[$field])) {
                throw ValidationException::withMessages([
                    "{$field}_code" => "Verify the new {$field} first: request a code (auth/otp/send, channel={$field}) and send it as {$field}_code.",
                ]);
            }
            $this->otp->verify($field, $next, (string) $codes[$field]);
            $verifiedNow[] = $field;
        }

        $nextEmail = array_key_exists('email', $data) ? $data['email'] : $user->email;
        $nextPhone = array_key_exists('phone', $data) ? $data['phone'] : $user->phone;
        if (! $nextEmail && ! $nextPhone) {
            throw ValidationException::withMessages(['email' => 'Keep at least an email or a phone number on your account.']);
        }

        $user->fill($data);
        foreach (['email', 'phone'] as $field) {
            if (in_array($field, $verifiedNow, true)) {
                $user->{$field.'_verified_at'} = now();
            } elseif (array_key_exists($field, $data) && $data[$field] === null) {
                $user->{$field.'_verified_at'} = null;
            }
        }
        $user->save();

        return $this->ok($this->userPayload($user->fresh()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->ok(['ok' => true]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $device = $request->input('device_name') ?: $request->user()->currentAccessToken()?->name;
        $request->user()->currentAccessToken()?->delete();

        return $this->authResult($request, $request->user(), false, $device);
    }

    private function authResult(Request $request, User $user, bool $isNew, ?string $device, int $status = 200): JsonResponse
    {
        $this->accounts->recordLogin($user, $request, 'android');

        return $this->ok($this->accounts->issueToken($user, $device) + [
            'is_new_user' => $isNew,
            'user' => $this->userPayload($user->fresh()),
        ], $status);
    }
}
