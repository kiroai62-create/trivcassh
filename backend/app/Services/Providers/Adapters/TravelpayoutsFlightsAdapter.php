<?php

namespace App\Services\Providers\Adapters;

use App\DTO\NormalizedOffer;
use App\DTO\SearchQuery;
use App\Services\Providers\AbstractProviderAdapter;
use App\Services\Tools\Places;

/**
 * Aviasales / Travelpayouts Flights Data API (v3 prices_for_dates).
 *
 * These are fares that Aviasales users found in recent searches (cached up to ~7 days),
 * NOT a live availability check, so offers are marked price_type=cached and shown as
 * "Recent fare". Config (Admin → Providers): base_url https://api.travelpayouts.com,
 * api_key = Travelpayouts API token, affiliate_id = your Travelpayouts marker.
 */
class TravelpayoutsFlightsAdapter extends AbstractProviderAdapter
{
    protected function authHeaders(): array
    {
        return ['Accept' => 'application/json', 'X-Access-Token' => (string) ($this->config['api_key'] ?? '')];
    }

    protected function fetch(SearchQuery $query): array
    {
        $places = app(Places::class);
        $origin = $places->iata($query->origin);
        $destination = $places->iata($query->destination);
        if (! $origin || ! $destination || $origin === $destination) {
            return [];
        }

        $params = [
            'origin' => $origin,
            'destination' => $destination,
            // A full date narrows to that day; otherwise the cheapest fares of the next month.
            'departure_at' => $query->departDate ?: now()->addDays(7)->format('Y-m'),
            'one_way' => $query->returnDate ? 'false' : 'true',
            'currency' => strtolower($query->currency ?: 'INR'),
            'sorting' => 'price',
            'limit' => 12,
            'market' => 'in',
        ];
        if ($query->returnDate) {
            $params['return_at'] = $query->returnDate;
        }

        return $this->client()
            ->get(rtrim((string) $this->config['base_url'], '/').'/aviasales/v3/prices_for_dates', $params)
            ->throw()
            ->json() ?? [];
    }

    protected function normalize(array $raw, SearchQuery $query): array
    {
        if (empty($raw['success']) || ! is_array($raw['data'] ?? null)) {
            return [];
        }
        $currency = strtoupper((string) ($raw['currency'] ?? $query->currency ?? 'INR'));
        $offers = [];
        foreach ($raw['data'] as $row) {
            $price = (float) ($row['price'] ?? 0);
            if ($price <= 0 || empty($row['departure_at'])) {
                continue;
            }
            $depart = \Illuminate\Support\Carbon::parse($row['departure_at']);
            $link = (string) ($row['link'] ?? '');
            $offers[] = new NormalizedOffer(
                providerId: $this->provider->id,
                providerSlug: $this->provider->slug,
                providerName: $this->provider->name,
                category: 'flights',
                title: trim(($row['airline'] ?? '').' '.($row['flight_number'] ?? '')).' · '.($row['origin_airport'] ?? $row['origin'] ?? '').' → '.($row['destination_airport'] ?? $row['destination'] ?? ''),
                price: $price,
                currency: $currency,
                logoUrl: $this->provider->logo_url,
                origin: $query->origin,
                destination: $query->destination,
                stops: isset($row['transfers']) ? (int) $row['transfers'] : null,
                durationMinutes: isset($row['duration_to']) ? (int) $row['duration_to'] : (isset($row['duration']) ? (int) $row['duration'] : null),
                attributes: [
                    'airline' => $row['airline'] ?? null,
                    'depart_time' => $depart->format('d M, H:i'),
                    'arrive_time' => null,
                    'depart_date' => $depart->toDateString(),
                    'price_type' => 'cached',
                    'price_note' => 'Fare found recently by Aviasales users. Check the live price before booking.',
                ],
                offerRef: md5($link.$price),
                bookUrl: $link !== '' ? 'https://www.aviasales.com'.(str_starts_with($link, '/') ? $link : '/'.$link) : null,
            );
        }

        return $offers;
    }

    /** Add the affiliate marker with our click id as SubID (marker.subid). */
    public function buildBookUrl(NormalizedOffer $offer, string $clickId): string
    {
        $url = $offer->bookUrl ?: 'https://www.aviasales.com/';
        $marker = trim((string) ($this->config['affiliate_id'] ?? ''));
        if ($marker === '') {
            return $url;
        }
        $sub = str_replace('-', '', $clickId);

        return $url.(str_contains($url, '?') ? '&' : '?').'marker='.rawurlencode($marker.'.'.$sub);
    }
}
