<?php

namespace App\Services\Tools;

use App\DTO\SearchQuery;
use App\Models\PriceAlert;
use App\Models\User;
use App\Services\Messaging\MessagingService;
use App\Services\Search\SearchService;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Flight price-drop alerts. Prices come from the connected flight fare APIs
 * (e.g. Travelpayouts Data API). A user is emailed when the cheapest fare for the
 * month is at or below their target, at most once per 24 h per alert, and only
 * again when the price drops further.
 */
class PriceAlertService
{
    public function __construct(
        private readonly Places $places,
        private readonly SearchService $search,
        private readonly MessagingService $messaging,
    ) {}

    public function create(User $user, array $data): PriceAlert
    {
        $o = $this->places->find($data['origin']);
        $d = $this->places->find($data['destination']);
        if (! $o || ! $d || $o['iata'] === $d['iata']) {
            throw ValidationException::withMessages(['destination' => 'Choose two different cities with an airport from the list.']);
        }
        if ($user->priceAlerts()->where('is_active', true)->count() >= PriceAlert::MAX_PER_USER) {
            throw ValidationException::withMessages(['origin' => 'You can keep up to '.PriceAlert::MAX_PER_USER.' active alerts.']);
        }

        return $user->priceAlerts()->create([
            'origin' => $o['name'], 'destination' => $d['name'], 'origin_code' => $o['iata'], 'destination_code' => $d['iata'],
            'depart_month' => $data['depart_month'], 'target_price' => $data['target_price'], 'currency' => 'INR', 'is_active' => true,
        ]);
    }

    public function cheapest(PriceAlert $alert): ?float
    {
        $result = $this->search->search(SearchQuery::fromArray([
            'category' => 'flights', 'origin' => $alert->origin_code, 'destination' => $alert->destination_code,
            'depart_date' => $alert->depart_month, 'currency' => $alert->currency, 'sort' => 'lowest_price', 'limit' => 5,
        ]), withPartners: false);
        $prices = array_filter(array_column($result['offers'], 'price'));

        return $prices ? (float) min($prices) : null;
    }

    /** Called by the scheduler. Returns number of notifications sent. */
    public function checkDue(int $limit = 200): int
    {
        $sent = 0;
        $alerts = PriceAlert::with('user')->where('is_active', true)
            ->where('depart_month', '>=', now()->format('Y-m'))
            ->where(fn ($q) => $q->whereNull('last_checked_at')->orWhere('last_checked_at', '<', now()->subHours(6)))
            ->orderBy('last_checked_at')->limit($limit)->get();

        foreach ($alerts as $alert) {
            try {
                $price = $this->cheapest($alert);
                $alert->forceFill(['last_price' => $price, 'last_checked_at' => now()])->save();
                if ($price === null || $price > (float) $alert->target_price || ! $alert->user) {
                    continue;
                }
                $lastNotified = $alert->last_notified_price !== null ? (float) $alert->last_notified_price : null;
                $recently = $alert->last_notified_at && $alert->last_notified_at->gt(now()->subDay());
                if ($recently || ($lastNotified !== null && $price >= $lastNotified)) {
                    continue;
                }
                $url = route('search', ['category' => 'flights', 'origin' => $alert->origin, 'destination' => $alert->destination]);
                $this->messaging->sendToUser($alert->user,
                    "Fare alert: {$alert->origin} → {$alert->destination} ({$alert->depart_month}) has a recent fare of ₹".number_format($price)
                    .' (your target ₹'.number_format((float) $alert->target_price).'). Fares change quickly; check the live price: '.$url,
                    'email', 'TrivCash fare alert: '.$alert->origin.' → '.$alert->destination);
                $alert->forceFill(['last_notified_price' => $price, 'last_notified_at' => now()])->save();
                $sent++;
            } catch (\Throwable $e) {
                Log::warning('Price alert check failed', ['alert' => $alert->id, 'error' => $e->getMessage()]);
            }
        }
        // Expire alerts for months that have passed.
        PriceAlert::where('is_active', true)->where('depart_month', '<', now()->format('Y-m'))->update(['is_active' => false]);

        return $sent;
    }
}
