<?php

namespace App\Support;

use App\Models\Cashback;
use App\Models\Provider;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Real, database-backed numbers for marketing pages. Nothing is hard-coded:
 * a metric is only shown once it is large enough to be meaningful.
 */
final class PlatformStats
{
    public static function get(): array
    {
        return Cache::remember('platform:stats', 600, function () {
            $partners = Provider::active()->orderBy('priority')->pluck('name');
            $reviews = Review::approved()->reviews();

            return [
                'providers' => $partners->count(),
                'partner_names' => $partners->take(12)->values()->all(),
                'cashback_paid' => (float) Cashback::where('status', 'paid')->sum('amount'),
                'travellers' => User::whereDoesntHave('roles', fn ($q) => $q->where('name', '!=', 'user'))->count(),
                'trips_planned' => Trip::count(),
                'rating' => $reviews->count() >= 20 ? round((float) $reviews->avg('rating'), 1) : null,
                'rating_count' => $reviews->count(),
            ];
        });
    }

    /** @return array<int, array{value:string,label:string,desc:string}> */
    public static function cards(): array
    {
        $s = self::get();
        $cards = [['value' => (string) $s['providers'], 'label' => 'Partner sites compared', 'desc' => 'Hotels, flights, trains, buses, cabs']];
        if ($s['trips_planned'] >= 100) {
            $cards[] = ['value' => number_format($s['trips_planned']), 'label' => 'Trips planned', 'desc' => 'With the free AI planner'];
        }
        if ($s['travellers'] >= 1000) {
            $cards[] = ['value' => number_format($s['travellers']), 'label' => 'Registered travellers', 'desc' => 'Counted live'];
        }
        if ($s['cashback_paid'] >= 10000) {
            $cards[] = ['value' => '₹'.number_format($s['cashback_paid']), 'label' => 'Cashback paid out', 'desc' => 'Confirmed and withdrawn'];
        }
        if ($s['rating']) {
            $cards[] = ['value' => $s['rating'].'/5', 'label' => 'Average review', 'desc' => 'From '.number_format($s['rating_count']).' verified reviews'];
        }
        $cards[] = ['value' => '₹0', 'label' => 'Booking fee', 'desc' => 'You pay the partner\'s price'];

        return array_slice($cards, 0, 4);
    }
}
