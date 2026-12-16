<?php

namespace App\Services\Tools;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Rule-based packing list. Weather is optional: when enabled in settings it uses the
 * Open-Meteo forecast API (needs a commercial plan/API key for commercial sites;
 * configure tools.weather_enabled + tools.open_meteo_api_key). Without weather the
 * list uses the activities chosen and says so.
 */
class PackingListGenerator
{
    public function __construct(private readonly Places $places) {}

    public function generate(array $in): array
    {
        $days = max(1, min(60, (int) ($in['days'] ?? 3)));
        $laundry = max(0, (int) ($in['laundry_every_days'] ?? 0));
        $acts = array_map('strval', (array) ($in['activities'] ?? []));
        $has = fn (string $a) => in_array($a, $acts, true);
        $clothesDays = $laundry > 0 ? min($days, $laundry + 1) : min($days, 7);

        $weather = $this->weather($in['destination'] ?? null, $in['start_date'] ?? null, $days);
        $rainy = $weather && collect($weather['days'])->max('rain_chance') >= 50;
        $cold = ($weather && collect($weather['days'])->min('t_min') < 12) || $has('winter') || $has('trekking');
        $hot = $weather && collect($weather['days'])->max('t_max') >= 32;

        $groups = [
            'documents' => ['Documents & money', [
                ['Government photo ID (Aadhaar / passport / driving licence)', null],
                ['Tickets and booking confirmations (saved offline)', null],
                ['Some cash plus a debit/credit card', null],
                ['Emergency contacts written down', null],
            ]],
            'clothes' => ['Clothes', [
                ['T-shirts / tops', $clothesDays],
                ['Trousers / bottoms', max(1, (int) ceil($clothesDays / 2))],
                ['Underwear', $clothesDays + 1],
                ['Socks (pairs)', $clothesDays],
                ['Sleepwear', 1],
                ['Comfortable walking shoes', 1],
            ]],
            'toiletries' => ['Toiletries & health', [
                ['Toothbrush and toothpaste', null],
                ['Personal medicines (with prescription)', null],
                ['Basic first-aid: band-aids, ORS, paracetamol', null],
                ['Hand sanitiser and tissues', null],
                ['Sunscreen', null],
            ]],
            'electronics' => ['Electronics', [
                ['Phone charger and cable', null],
                ['Power bank (carry in cabin bag)', null],
                ['Earphones', null],
            ]],
        ];

        $extra = [];
        if ($rainy) {
            $extra[] = ['Umbrella or rain jacket', null];
            $extra[] = ['Waterproof pouch for phone', null];
        }
        if ($cold) {
            $extra[] = ['Warm jacket', 1];
            $extra[] = ['Thermal inner wear', 2];
            $extra[] = ['Cap, gloves', null];
        }
        if ($hot) {
            $extra[] = ['Cap / hat and sunglasses', null];
            $extra[] = ['Refillable water bottle', null];
        }
        if ($has('beach')) {
            array_push($extra, ['Swimwear', 2], ['Flip-flops', 1], ['Quick-dry towel', 1]);
        }
        if ($has('trekking')) {
            array_push($extra, ['Trekking shoes', 1], ['Small backpack / daypack', 1], ['Torch / headlamp', 1]);
        }
        if ($has('business')) {
            array_push($extra, ['Formal outfit', min($days, 3)], ['Laptop and charger', null], ['Business cards', null]);
        }
        if ($has('religious')) {
            array_push($extra, ['Modest clothing that covers shoulders and knees', 2], ['Easy slip-on footwear', 1]);
        }
        if ($has('family_kids')) {
            array_push($extra, ['Snacks for children', null], ['Kids\' medicines and wipes', null], ['Entertainment for travel time', null]);
        }
        if ($extra) {
            $groups['extras'] = ['For this trip', $extra];
        }

        return [
            'weather' => $weather,
            'groups' => array_values(array_map(fn ($key, $g) => [
                'key' => $key,
                'label' => $g[0],
                'items' => array_map(fn ($i) => ['title' => $i[0], 'qty' => $i[1]], $g[1]),
            ], array_keys($groups), $groups)),
            'note' => $weather ? null : 'Weather forecast not used. Check the forecast for your dates before you pack.',
        ];
    }

    /** @return array{source:string,summary:string,days:array}|null */
    private function weather(?string $destination, ?string $start, int $days): ?array
    {
        if (! (bool) Setting::get('tools.weather_enabled', false) || ! $destination || ! $start) {
            return null;
        }
        $place = $this->places->find($destination);
        try {
            $from = Carbon::parse($start)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
        // Forecasts only cover roughly the next 16 days.
        if (! $place || $from->isPast() && ! $from->isToday() || $from->gt(now()->addDays(15))) {
            return null;
        }
        $to = $from->copy()->addDays(min($days, 16) - 1)->min(now()->addDays(15));
        $key = (string) Setting::get('tools.open_meteo_api_key', '');
        $base = $key !== '' ? 'https://customer-api.open-meteo.com/v1/forecast' : 'https://api.open-meteo.com/v1/forecast';

        $cacheKey = 'weather:'.md5($place['name'].$from->toDateString().$to->toDateString());

        return Cache::remember($cacheKey, 3 * 3600, function () use ($place, $from, $to, $key, $base) {
            try {
                $res = Http::timeout(8)->get($base, array_filter([
                    'latitude' => $place['lat'], 'longitude' => $place['lon'], 'timezone' => 'auto',
                    'daily' => 'temperature_2m_max,temperature_2m_min,precipitation_probability_max',
                    'start_date' => $from->toDateString(), 'end_date' => $to->toDateString(), 'apikey' => $key ?: null,
                ]));
                $d = $res->json('daily');
                if ($res->failed() || ! is_array($d) || empty($d['time'])) {
                    return null;
                }
                $out = [];
                foreach ($d['time'] as $i => $date) {
                    $out[] = [
                        'date' => $date,
                        't_min' => isset($d['temperature_2m_min'][$i]) ? round((float) $d['temperature_2m_min'][$i]) : null,
                        't_max' => isset($d['temperature_2m_max'][$i]) ? round((float) $d['temperature_2m_max'][$i]) : null,
                        'rain_chance' => (int) ($d['precipitation_probability_max'][$i] ?? 0),
                    ];
                }
                $min = collect($out)->min('t_min');
                $max = collect($out)->max('t_max');

                return [
                    'source' => 'Open-Meteo forecast',
                    'summary' => "{$place['name']}: {$min}°C to {$max}°C, rain chance up to ".collect($out)->max('rain_chance').'%.',
                    'days' => $out,
                ];
            } catch (\Throwable $e) {
                Log::info('Weather lookup failed', ['error' => $e->getMessage()]);

                return null;
            }
        });
    }
}
