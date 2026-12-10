<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\Wallet\WalletService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WithdrawalController extends Controller
{
    public function __construct(private readonly WalletService $wallet) {}

    public function index(Request $request): View
    {
        return view('dashboard.withdrawals', [
            'wallet' => $this->wallet->walletFor($request->user()),
            'withdrawals' => $request->user()->withdrawals()->latest()->paginate(15),
            'min' => (float) config('tripcash.cashback.min_withdrawal', 500),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $min = (float) config('tripcash.cashback.min_withdrawal', 500);
        $data = $request->validate([
            'amount' => ['required', 'numeric', "min:{$min}"],
            'method' => ['required', 'in:upi,bank,paypal,voucher'],
            // Only the fields for the chosen method are rendered (x-if), so a voucher
            // request sends no payout_details at all.
            'payout_details' => ['nullable', 'array'],
            'payout_details.upi' => ['required_if:method,upi', 'nullable', 'string', 'max:100', 'regex:/^[\w.\-]{2,}@[a-zA-Z]{2,}$/'],
            'payout_details.account' => ['required_if:method,bank', 'nullable', 'string', 'max:34'],
            'payout_details.ifsc' => ['required_if:method,bank', 'nullable', 'string', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'payout_details.email' => ['required_if:method,paypal', 'nullable', 'email', 'max:190'],
        ]);

        $user = $request->user();

        if (! $user->isKycApproved()) {
            return back()->withErrors(['amount' => 'Complete your KYC verification before withdrawing.']);
        }

        // Keep only the validated fields of the chosen method.
        $fields = ['upi' => ['upi'], 'bank' => ['account', 'ifsc'], 'paypal' => ['email'], 'voucher' => []][$data['method']];
        $details = array_filter(array_intersect_key((array) ($data['payout_details'] ?? []), array_flip($fields)));

        // Debit (held) and create the request atomically; admin then approves/pays out.
        DB::transaction(function () use ($user, $data, $details) {
            $wallet = $this->wallet->walletFor($user);
            if ((float) $wallet->balance < (float) $data['amount']) {
                throw ValidationException::withMessages(['amount' => 'Amount exceeds your withdrawable balance.']);
            }

            $this->wallet->debit(
                user: $user,
                amount: (float) $data['amount'],
                type: 'withdrawal_debit',
                description: 'Withdrawal request',
            );

            $user->withdrawals()->create([
                'amount' => $data['amount'],
                'currency' => $wallet->currency,
                'method' => $data['method'],
                'payout_details' => $details,
                'status' => Withdrawal::REQUESTED,
            ]);
        });

        return back()->with('status', 'Withdrawal requested. We will process it shortly.');
    }
}
