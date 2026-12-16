<?php

namespace App\Services\Tools;

use Illuminate\Validation\ValidationException;

/**
 * Deterministic calculators: trip budget, expense split (in paise) and cab fare estimate.
 * Rates for the cab estimate are admin-editable settings; results are always estimates.
 */
class TripCalculators
{
    public function __construct(private readonly Places $places) {}

    public function budget(array $in): array
    {
        $n = fn (string $k) => max(0.0, (float) ($in[$k] ?? 0));
        $days = max(1, (int) ($in['days'] ?? 1));
        $nights = max(0, (int) ($in['nights'] ?? max(0, $days - 1)));
        $pax = max(1, (int) ($in['travellers'] ?? 1));
        $rooms = max(1, (int) ($in['rooms'] ?? (int) ceil($pax / 2)));

        $lines = [
            ['key' => 'flights', 'label' => 'Flights / main travel', 'amount' => $n('flight_per_person') * $pax],
            ['key' => 'stay', 'label' => "Stay ({$rooms} room × {$nights} night)", 'amount' => $n('stay_per_night') * $rooms * $nights],
            ['key' => 'food', 'label' => 'Food', 'amount' => $n('food_per_person_per_day') * $pax * $days],
            ['key' => 'local_transport', 'label' => 'Local transport', 'amount' => $n('local_transport_per_day') * $days],
            ['key' => 'activities', 'label' => 'Activities & tickets', 'amount' => $n('activities_total')],
            ['key' => 'visa', 'label' => 'Visa', 'amount' => $n('visa_per_person') * $pax],
            ['key' => 'insurance', 'label' => 'Travel insurance', 'amount' => $n('insurance_per_person') * $pax],
            ['key' => 'esim', 'label' => 'eSIM / roaming', 'amount' => $n('esim_total')],
            ['key' => 'shopping', 'label' => 'Shopping & extras', 'amount' => $n('shopping_total')],
        ];
        $subtotal = array_sum(array_column($lines, 'amount'));
        $pct = min(100.0, $n('contingency_percent'));
        if ($pct > 0) {
            $lines[] = ['key' => 'contingency', 'label' => "Buffer ({$pct}%)", 'amount' => $subtotal * $pct / 100];
        }
        $lines = array_map(fn ($l) => ['key' => $l['key'], 'label' => $l['label'], 'amount' => round($l['amount'], 2)], array_values(array_filter($lines, fn ($l) => $l['amount'] > 0)));
        $total = round(array_sum(array_column($lines, 'amount')), 2);

        return [
            'currency' => strtoupper((string) ($in['currency'] ?? 'INR')),
            'lines' => $lines,
            'total' => $total,
            'per_person' => round($total / $pax, 2),
            'per_day' => round($total / $days, 2),
            'assumptions' => [
                "{$pax} traveller(s), {$rooms} room(s), {$days} day(s), {$nights} night(s).",
                'Room cost is per room per night; food is per person per day; local transport is per day for the group.',
                'This is an estimate from your inputs, not a quote.',
            ],
        ];
    }

    /**
     * Equal splits in paise. net = paid − owed (sums to zero). Settlement pairs the
     * largest debtor with the largest creditor until all balances are zero.
     */
    public function split(array $in): array
    {
        $members = array_values(array_unique(array_filter(array_map(fn ($m) => trim((string) $m), (array) ($in['members'] ?? [])))));
        if (count($members) < 2) {
            throw ValidationException::withMessages(['members' => 'Add at least two people.']);
        }
        $paid = array_fill_keys($members, 0);
        $owed = array_fill_keys($members, 0);
        $total = 0;

        foreach ((array) ($in['expenses'] ?? []) as $i => $e) {
            $amount = (int) round(((float) ($e['amount'] ?? 0)) * 100);
            $payer = trim((string) ($e['paid_by'] ?? ''));
            if ($amount <= 0 || ! array_key_exists($payer, $paid)) {
                throw ValidationException::withMessages(["expenses.{$i}" => 'Each expense needs an amount and a payer from the group.']);
            }
            $between = array_values(array_intersect(array_map('trim', (array) ($e['split_between'] ?? [])), $members)) ?: $members;
            $share = intdiv($amount, count($between));
            $remainder = $amount - $share * count($between);
            foreach ($between as $m) {
                $owed[$m] += $share;
            }
            // Rounding remainder stays with the payer so totals match exactly.
            $owed[in_array($payer, $between, true) ? $payer : $between[0]] += $remainder;
            $paid[$payer] += $amount;
            $total += $amount;
        }

        $net = [];
        foreach ($members as $m) {
            $net[$m] = $paid[$m] - $owed[$m];
        }

        $debtors = array_filter($net, fn ($v) => $v < 0);
        $creditors = array_filter($net, fn ($v) => $v > 0);
        $settlements = [];
        while ($debtors && $creditors) {
            arsort($creditors);
            asort($debtors);
            $c = array_key_first($creditors);
            $d = array_key_first($debtors);
            $x = min($creditors[$c], -$debtors[$d]);
            $settlements[] = ['from' => $d, 'to' => $c, 'amount' => $x / 100];
            $creditors[$c] -= $x;
            $debtors[$d] += $x;
            if ($creditors[$c] === 0) {
                unset($creditors[$c]);
            }
            if ($debtors[$d] === 0) {
                unset($debtors[$d]);
            }
        }

        return [
            'currency' => strtoupper((string) ($in['currency'] ?? 'INR')),
            'members' => array_map(fn ($m) => ['name' => $m, 'paid' => $paid[$m] / 100, 'owed' => $owed[$m] / 100, 'net' => $net[$m] / 100], $members),
            'settlements' => $settlements,
            'total' => $total / 100,
        ];
    }

    /** Vehicle rate cards (₹). Admin can override with setting tools.cab_rates (JSON). */
    public function cabRates(): array
    {
        $custom = json_decode((string) \App\Models\Setting::get('tools.cab_rates', ''), true);

        return is_array($custom) && $custom ? $custom : [
            ['vehicle' => 'hatchback', 'label' => 'Hatchback', 'seats' => 4, 'base' => 0, 'per_km_low' => 11, 'per_km_high' => 14, 'min_km_per_day' => 250, 'driver_allowance_per_day' => 300],
            ['vehicle' => 'sedan', 'label' => 'Sedan', 'seats' => 4, 'base' => 0, 'per_km_low' => 12, 'per_km_high' => 16, 'min_km_per_day' => 250, 'driver_allowance_per_day' => 300],
            ['vehicle' => 'suv', 'label' => 'SUV (Ertiga / Innova class)', 'seats' => 6, 'base' => 0, 'per_km_low' => 16, 'per_km_high' => 22, 'min_km_per_day' => 250, 'driver_allowance_per_day' => 400],
            ['vehicle' => 'tempo', 'label' => 'Tempo Traveller', 'seats' => 12, 'base' => 0, 'per_km_low' => 22, 'per_km_high' => 30, 'min_km_per_day' => 250, 'driver_allowance_per_day' => 500],
        ];
    }

    public function cabFare(array $in): array
    {
        $roundTrip = ($in['trip'] ?? 'one_way') === 'round_trip';
        $days = max(1, min(30, (int) ($in['days'] ?? 1)));
        $night = filter_var($in['night'] ?? false, FILTER_VALIDATE_BOOLEAN) || ($in['night'] ?? '') === 'yes';
        $source = 'user';
        $distance = (float) ($in['distance_km'] ?? 0);

        if ($distance <= 0) {
            $a = $this->places->find($in['origin'] ?? null);
            $b = $this->places->find($in['destination'] ?? null);
            if (! $a || ! $b) {
                throw ValidationException::withMessages(['distance_km' => 'We could not estimate the distance for these places. Enter the distance in km.']);
            }
            $distance = round($this->places->distanceKm($a, $b) * (float) config('places.road_factor', 1.3));
            $source = 'estimated';
        }
        $tripKm = $roundTrip ? $distance * 2 : $distance;

        $estimates = [];
        foreach ($this->cabRates() as $r) {
            $billKm = $roundTrip ? max($tripKm, $r['min_km_per_day'] * $days) : $tripKm;
            $allowance = $r['driver_allowance_per_day'] * ($roundTrip ? $days : max(1, (int) ceil($tripKm / 400)));
            $nightAdd = $night ? 0.1 : 0;
            $low = ($r['base'] + $billKm * $r['per_km_low'] + $allowance) * (1 + $nightAdd);
            $high = ($r['base'] + $billKm * $r['per_km_high'] + $allowance) * (1 + $nightAdd);
            $estimates[] = [
                'vehicle' => $r['vehicle'], 'label' => $r['label'], 'seats' => $r['seats'],
                'low' => (int) (round($low / 50) * 50), 'high' => (int) (round($high / 50) * 50),
            ];
        }

        return [
            'distance_km' => (int) round($distance),
            'distance_source' => $source,
            'estimates' => $estimates,
            'notes' => array_values(array_filter([
                $source === 'estimated' ? 'Distance is estimated from city locations; real road distance can differ.' : null,
                $roundTrip ? 'Round trips usually bill a minimum distance per day plus driver allowance.' : null,
                'Tolls, parking, state permits and taxes are extra unless the operator includes them.',
                $night ? 'Night travel usually adds a night charge; about 10% is included here.' : null,
                'Estimate only. Confirm the final fare with the operator before you book.',
            ])),
        ];
    }
}
