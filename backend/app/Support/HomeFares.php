<?php

namespace App\Support;

use App\DTO\SearchQuery;
use App\Services\Search\SearchService;
use App\Services\Tools\CurrencyService;
use Illuminate\Support\Facades\Cache;

/**
 * Fares for popular routes (from connected fare APIs, e.g. Travelpayouts) and
 * reference exchange rates, for the home page and the app. Nothing is invented:
 * routes without fares are returned empty and hidden by the clients.
 */
class HomeFares
{
    public function __construct(
        private readonly SearchService $search,
        private readonly CurrencyService $fx,
    ) {}

    /**
     * Never blocks a page on slow partner APIs: returns the cached result, and if
     * nothing is cached yet, refreshes it after the response is sent.
     */
    public function get(): array
    {
        $cached = Cache::get('home:fares');
        if (is_array($cached)) {
            return $cached;
        }
        if (Cache::add('home:fares:refreshing', 1, 120)) {
            dispatch(function () {
                app(self::class)->refresh();
                Cache::forget('home:fares:refreshing');
            })->afterResponse();
        }

        return ['routes' => [], 'fx' => null];
    }

    /** Recompute fares + rates (scheduler every 30 min, or after a cache miss). */
    public function refresh(): array
    {
        $routes = [];
        foreach ((array) config('places.home_routes', []) as [$from, $to]) {
            try {
                $offers = $this->search->search(SearchQuery::fromArray([
                    'category' => 'flights', 'origin' => $from, 'destination' => $to,
                    'sort' => 'lowest_price', 'limit' => 4,
                ]), withPartners: false)['offers'];
            } catch (\Throwable) {
                $offers = [];
            }
            $routes[] = ['origin' => $from, 'destination' => $to, 'label' => "{$from} → {$to}", 'offers' => $offers];
        }

        $fx = null;
        try {
            $r = $this->fx->rates('INR');
            $fx = ['base' => 'INR', 'date' => $r['date'], 'source' => $r['source'],
                'rates' => array_intersect_key($r['rates'], array_flip(['USD', 'EUR', 'GBP', 'AED', 'THB', 'SGD']))];
        } catch (\Throwable) {
            $fx = null;
        }

        $data = ['routes' => $routes, 'fx' => $fx];
        Cache::put('home:fares', $data, now()->addMinutes(45));

        return $data;
    }
}
