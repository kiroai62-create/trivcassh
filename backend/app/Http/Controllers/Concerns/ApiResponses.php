<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

trait ApiResponses
{
    protected function ok(mixed $data, int $status = 200, array $meta = []): JsonResponse
    {
        return response()->json(array_filter(['data' => $data, 'meta' => $meta ?: null], fn ($v) => $v !== null), $status);
    }

    protected function paginated(LengthAwarePaginator $page, callable $map): JsonResponse
    {
        return response()->json([
            'data' => collect($page->items())->map($map)->values()->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    protected function userPayload(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'avatar_url' => $u->avatar_url,
            'referral_code' => $u->referral_code,
            'kyc_status' => $u->kyc_status ?? 'none',
            'email_verified' => (bool) $u->email_verified_at,
            'phone_verified' => (bool) $u->phone_verified_at,
            'created_at' => $u->created_at?->toIso8601String(),
        ];
    }
}
