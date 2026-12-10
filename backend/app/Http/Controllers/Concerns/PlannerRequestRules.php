<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait PlannerRequestRules
{
    protected function plannerRules(): array
    {
        return [
            'destination' => ['required', 'string', 'min:2', 'max:120'],
            'origin' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date', 'after_or_equal:today'],
            'days' => ['required', 'integer', 'min:1', 'max:'.(int) config('tripcash.planner.max_days', 14)],
            'travellers' => ['required', 'integer', 'min:1', 'max:20'],
            'budget' => ['required', 'numeric', 'min:500', 'max:10000000'],
            'currency' => ['nullable', 'in:INR,USD,EUR,GBP,AED'],
            'interests' => ['nullable', 'array', 'max:10'],
            'interests.*' => ['string', 'max:40'],
            'pace' => ['nullable', 'in:relaxed,balanced,packed'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** Daily per-user / per-visitor quota protects the AI budget from abuse. */
    protected function enforcePlannerQuota(Request $request): void
    {
        $user = $request->user();
        $key = 'planner:'.($user ? 'u'.$user->id : 'ip'.sha1((string) $request->ip()));
        $max = $user ? (int) config('tripcash.planner.user_daily_limit', 30) : (int) config('tripcash.planner.guest_daily_limit', 5);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages([
                'destination' => $user
                    ? 'You have reached today\'s AI planning limit. Please try again tomorrow.'
                    : 'Free AI plans for today are used up. Sign in for more plans.',
            ]);
        }
        RateLimiter::hit($key, 86400);
    }
}
