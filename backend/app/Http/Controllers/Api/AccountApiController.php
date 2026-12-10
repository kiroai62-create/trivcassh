<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use App\Models\Withdrawal;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountApiController extends Controller
{
    use ApiResponses;

    public function bookings(Request $request): JsonResponse
    {
        return $this->paginated($request->user()->bookings()->with('provider:id,name')->latest()->paginate(20), fn ($b) => [
            'id' => $b->id, 'provider_name' => $b->provider?->name, 'category' => $b->category, 'title' => $b->title,
            'amount' => (float) $b->amount, 'currency' => $b->currency, 'status' => $b->status,
            'booked_at' => $b->booked_at?->toIso8601String(), 'travel_date' => $b->travel_date?->toIso8601String(),
        ]);
    }

    public function withdrawals(Request $request): JsonResponse
    {
        return $this->paginated($request->user()->withdrawals()->latest()->paginate(20), fn ($w) => [
            'id' => $w->id, 'amount' => (float) $w->amount, 'currency' => $w->currency, 'method' => $w->method,
            'status' => $w->status, 'created_at' => $w->created_at?->toIso8601String(),
        ]);
    }

    public function requestWithdrawal(Request $request, WalletService $wallet): JsonResponse
    {
        $min = (float) config('tripcash.cashback.min_withdrawal', 500);
        $data = $request->validate([
            'amount' => ['required', 'numeric', "min:{$min}"],
            'method' => ['required', 'in:upi,bank,paypal'],
            'payout_details' => ['required', 'array'],
            'payout_details.upi_id' => ['required_if:method,upi', 'nullable', 'string', 'max:100', 'regex:/^[\w.\-]{2,}@[a-zA-Z]{2,}$/'],
            'payout_details.account_name' => ['required_if:method,bank', 'nullable', 'string', 'max:120'],
            'payout_details.account_number' => ['required_if:method,bank', 'nullable', 'string', 'max:34'],
            'payout_details.ifsc' => ['required_if:method,bank', 'nullable', 'string', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/'],
            'payout_details.paypal_email' => ['required_if:method,paypal', 'nullable', 'email', 'max:190'],
        ]);

        $user = $request->user();
        if (! $user->isKycApproved()) {
            throw ValidationException::withMessages(['kyc' => 'Complete KYC verification on the website before withdrawing.']);
        }

        // Store the payout details under the keys the payout gateways and the web form
        // use (upi / account / ifsc / name / email), keeping only the chosen method's fields.
        $p = $data['payout_details'];
        $details = array_filter(match ($data['method']) {
            'upi' => ['upi' => $p['upi_id'] ?? null],
            'bank' => ['name' => $p['account_name'] ?? null, 'account' => $p['account_number'] ?? null, 'ifsc' => $p['ifsc'] ?? null],
            'paypal' => ['email' => $p['paypal_email'] ?? null],
        });

        $withdrawal = DB::transaction(function () use ($user, $data, $wallet, $details) {
            $w = $wallet->walletFor($user);
            if ((float) $w->balance < (float) $data['amount']) {
                throw ValidationException::withMessages(['amount' => 'Amount exceeds your withdrawable balance.']);
            }
            $wallet->debit(user: $user, amount: (float) $data['amount'], type: 'withdrawal_debit', description: 'Withdrawal request');

            return $user->withdrawals()->create([
                'amount' => $data['amount'],
                'currency' => $w->currency,
                'method' => $data['method'],
                'payout_details' => $details,
                'status' => Withdrawal::REQUESTED,
            ]);
        });

        return $this->ok([
            'id' => $withdrawal->id, 'amount' => (float) $withdrawal->amount, 'currency' => $withdrawal->currency,
            'method' => $withdrawal->method, 'status' => $withdrawal->status, 'created_at' => $withdrawal->created_at?->toIso8601String(),
        ], 201);
    }

    public function referrals(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->ok([
            'referral_code' => $user->referral_code,
            'share_url' => route('register', ['ref' => $user->referral_code]),
            'referrals' => $user->referralsMade()->with('referee:id,name')->latest()->limit(100)->get()->map(fn ($r) => [
                'name' => $r->referee?->name, 'status' => $r->status, 'reward' => (float) $r->reward_amount,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'in:android,ios,web'],
            'push_token' => ['required', 'string', 'max:512'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        UserDevice::updateOrCreate(
            ['user_id' => $request->user()->id, 'device_hash' => hash('sha256', 'push|'.$data['push_token'])],
            ['device_name' => $data['device_name'] ?? null, 'platform' => $data['platform'], 'push_token' => $data['push_token'], 'ip_address' => $request->ip(), 'last_used_at' => now()]
        );

        return $this->ok(['ok' => true]);
    }
}
