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
        ]);

        if (array_key_exists('email', $data) && mb_strtolower((string) $data['email']) !== (string) $user->email) {
            $data['email'] = $data['email'] ? mb_strtolower($data['email']) : null;
            $user->email_verified_at = null; // re-verify via email OTP
        }
        if (array_key_exists('phone', $data) && $data['phone'] !== $user->phone) {
            if ($data['phone']) {
                [, $data['phone']] = $this->otp->normalise('phone', $data['phone']);
            }
            $user->phone_verified_at = null;
        }
        $nextEmail = array_key_exists('email', $data) ? $data['email'] : $user->email;
        $nextPhone = array_key_exists('phone', $data) ? $data['phone'] : $user->phone;
        if (! $nextEmail && ! $nextPhone) {
            throw ValidationException::withMessages(['email' => 'Keep at least an email or a phone number on your account.']);
        }

        $user->fill($data)->save();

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
