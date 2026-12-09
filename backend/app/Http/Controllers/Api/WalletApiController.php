<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletApiController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly WalletService $wallet) {}

    public function show(Request $request): JsonResponse
    {
        $w = $this->wallet->walletFor($request->user());

        return $this->ok([
            'currency' => $w->currency,
            'balance' => (float) $w->balance,
            'pending_balance' => (float) $w->pending_balance,
            'lifetime_earned' => (float) $w->lifetime_earned,
            'lifetime_withdrawn' => (float) $w->lifetime_withdrawn,
            'min_withdrawal' => (float) config('tripcash.cashback.min_withdrawal', 500),
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        return $this->paginated($request->user()->walletTransactions()->latest()->paginate(20), fn ($t) => [
            'id' => $t->id, 'type' => $t->type, 'direction' => $t->direction, 'amount' => (float) $t->amount,
            'currency' => $t->currency, 'balance_after' => (float) $t->balance_after,
            'description' => $t->description, 'created_at' => $t->created_at?->toIso8601String(),
        ]);
    }

    public function cashback(Request $request): JsonResponse
    {
        return $this->paginated($request->user()->cashbacks()->with('provider:id,name')->latest()->paginate(20), fn ($c) => [
            'id' => $c->id, 'provider_name' => $c->provider?->name, 'category' => $c->category,
            'booking_amount' => (float) $c->booking_amount, 'amount' => (float) $c->amount, 'currency' => $c->currency,
            'status' => $c->status, 'matures_at' => $c->matures_at?->toIso8601String(), 'created_at' => $c->created_at?->toIso8601String(),
        ]);
    }
}
