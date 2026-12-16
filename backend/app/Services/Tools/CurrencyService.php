<?php

namespace App\Services\Tools;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Reference exchange rates from Frankfurter (free, open source, central-bank data,
 * no API key). The base URL is configurable so the service can be self-hosted.
 * Rates are reference rates, not card or cash rates.
 */
class CurrencyService
{
    public const DISCLAIMER = 'Reference rate from central-bank data, for information only. Banks, cards and exchange counters add their own margin and fees.';

    private function baseUrl(): string
    {
        return rtrim((string) (Setting::get('tools.fx_base_url') ?: 'https://api.frankfurter.dev/v1'), '/');
    }

    /** @return array{base:string,date:string,source:string,rates:array<string,float>} */
    public function rates(string $base = 'INR'): array
    {
        $base = strtoupper($base);
        if (! preg_match('/^[A-Z]{3}$/', $base)) {
            throw new \InvalidArgumentException('Invalid currency code.');
        }

        $fresh = Cache::get("fx:{$base}");
        if ($fresh) {
            return $fresh;
        }

        try {
            $res = Http::timeout(8)->connectTimeout(4)->acceptJson()->get($this->baseUrl().'/latest', ['base' => $base]);
            if ($res->failed() || ! is_array($res->json('rates'))) {
                throw new RuntimeException('FX provider HTTP '.$res->status());
            }
            $data = [
                'base' => $base,
                'date' => (string) $res->json('date'),
                'source' => 'Frankfurter (central bank reference rates)',
                'rates' => array_map('floatval', $res->json('rates')) + [$base => 1.0],
            ];
            ksort($data['rates']);
            Cache::put("fx:{$base}", $data, now()->addHour());
            Cache::forever("fx:last:{$base}", $data); // fallback if the provider is down later

            return $data;
        } catch (\Throwable $e) {
            Log::warning('FX rates fetch failed', ['base' => $base, 'error' => $e->getMessage()]);
            $last = Cache::get("fx:last:{$base}");
            if ($last) {
                return $last + ['stale' => true];
            }
            throw new RuntimeException('Exchange rates are unavailable right now. Please try again later.');
        }
    }

    public function convert(float $amount, string $from, string $to): array
    {
        $from = strtoupper($from);
        $to = strtoupper($to);
        $rates = $this->rates($from);
        if (! isset($rates['rates'][$to])) {
            throw new \InvalidArgumentException("No reference rate available for {$from} to {$to}.");
        }
        $rate = $rates['rates'][$to];
        $decimals = in_array($to, ['JPY', 'KRW', 'VND', 'IDR', 'CLP', 'ISK', 'HUF'], true) ? 0 : 2;

        return [
            'from' => $from,
            'to' => $to,
            'amount' => round($amount, 2),
            'rate' => round($rate, 6),
            'result' => round($amount * $rate, $decimals),
            'date' => $rates['date'],
            'source' => $rates['source'],
            'stale' => (bool) ($rates['stale'] ?? false),
            'disclaimer' => self::DISCLAIMER,
        ];
    }
}
