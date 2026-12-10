<?php

namespace App\Services\Planner;

use App\Models\Trip;
use App\Models\TripChecklistItem;
use App\Models\TripItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates trips (from an AI draft or manually) and presents them in the single
 * shape used by the web views, the PDF and the mobile API.
 */
class TripService
{
    public const LIMITS = ['items' => 400, 'expenses' => 500, 'checklist' => 200];

    public function create(User $user, array $data): Trip
    {
        return DB::transaction(function () use ($user, $data) {
            $start = ! empty($data['start_date']) ? Carbon::parse($data['start_date']) : null;
            $end = ! empty($data['end_date']) ? Carbon::parse($data['end_date']) : null;
            $daysCount = (int) ($data['days_count'] ?? 0)
                ?: ($start && $end ? $start->diffInDays($end) + 1 : max(1, count($data['days'] ?? []) ?: 1));

            $dayTitles = [];
            foreach ((array) ($data['days'] ?? []) as $d) {
                if (! empty($d['day']) && filled($d['title'] ?? null)) {
                    $dayTitles[(string) (int) $d['day']] = mb_substr((string) $d['title'], 0, 120);
                }
            }

            $trip = $user->trips()->create([
                'title' => mb_substr((string) ($data['title'] ?? 'My trip'), 0, 160),
                'destination' => $data['destination'] ?? null,
                'origin' => $data['origin'] ?? null,
                'start_date' => $start?->toDateString(),
                'end_date' => $end?->toDateString() ?? $start?->copy()->addDays($daysCount - 1)->toDateString(),
                'days_count' => min(max(1, $daysCount), 60),
                'travellers' => max(1, (int) ($data['travellers'] ?? 1)),
                'budget' => isset($data['budget']) && is_numeric($data['budget']) ? $data['budget'] : null,
                'currency' => strtoupper($data['currency'] ?? 'INR'),
                'notes' => $data['notes'] ?? null,
                'day_titles' => $dayTitles ?: null,
                'tips' => array_values(array_slice((array) ($data['tips'] ?? []), 0, 10)) ?: null,
                'source' => ($data['source'] ?? 'manual') === 'ai' ? 'ai' : 'manual',
                'ai_meta' => $data['ai_meta'] ?? null,
            ]);

            $count = 0;
            foreach ((array) ($data['days'] ?? []) as $d) {
                foreach ((array) ($d['items'] ?? []) as $i => $it) {
                    if (++$count > self::LIMITS['items'] || blank($it['title'] ?? null)) {
                        continue;
                    }
                    $trip->items()->create($this->itemAttributes($it + ['day' => $d['day'] ?? 1, 'sort_order' => $i]));
                }
            }
            foreach (array_slice((array) ($data['checklist'] ?? []), 0, self::LIMITS['checklist']) as $i => $c) {
                if (blank($c['title'] ?? null)) {
                    continue;
                }
                $trip->checklist()->create([
                    'kind' => in_array($c['kind'] ?? '', TripChecklistItem::KINDS, true) ? $c['kind'] : 'packing',
                    'title' => mb_substr((string) $c['title'], 0, 200),
                    'checked' => (bool) ($c['checked'] ?? false),
                    'sort_order' => $i,
                ]);
            }

            return $trip;
        });
    }

    public function itemAttributes(array $it): array
    {
        return [
            'day' => max(1, min(60, (int) ($it['day'] ?? 1))),
            'sort_order' => (int) ($it['sort_order'] ?? 0),
            'time' => isset($it['time']) && preg_match('/^\d{1,2}:\d{2}$/', (string) $it['time']) ? $it['time'] : null,
            'type' => in_array($it['type'] ?? '', TripItem::TYPES, true) ? $it['type'] : 'activity',
            'title' => mb_substr((string) $it['title'], 0, 200),
            'location' => isset($it['location']) ? mb_substr((string) $it['location'], 0, 200) : null,
            'notes' => isset($it['notes']) ? mb_substr((string) $it['notes'], 0, 2000) : null,
            'est_cost' => isset($it['est_cost']) && is_numeric($it['est_cost']) ? max(0, (float) $it['est_cost']) : null,
            'category' => in_array($it['category'] ?? null, array_keys(config('tripcash.categories')), true) ? $it['category'] : null,
            'booking_ref' => isset($it['booking_ref']) ? mb_substr((string) $it['booking_ref'], 0, 120) : null,
            'booking_provider' => isset($it['booking_provider']) ? mb_substr((string) $it['booking_provider'], 0, 120) : null,
            'booking_status' => in_array($it['booking_status'] ?? 'none', TripItem::BOOKING_STATUSES, true) ? ($it['booking_status'] ?? 'none') : 'none',
        ];
    }

    public function enableShare(Trip $trip, bool $enabled): Trip
    {
        $trip->forceFill(['share_slug' => $enabled ? ($trip->share_slug ?: Str::lower(Str::random(16))) : null])->save();

        return $trip;
    }

    /** Full presentation used by API, web and PDF. */
    public function present(Trip $trip, bool $withChildren = true, bool $public = false): array
    {
        $base = [
            'id' => $trip->uuid,
            'title' => $trip->title,
            'destination' => $trip->destination,
            'origin' => $trip->origin,
            'start_date' => $trip->start_date?->toDateString(),
            'end_date' => $trip->end_date?->toDateString(),
            'days_count' => $trip->days_count,
            'travellers' => $trip->travellers,
            'budget' => $trip->budget !== null ? (float) $trip->budget : null,
            'currency' => $trip->currency,
            'notes' => $public ? null : $trip->notes,
            'source' => $trip->source,
            'share_url' => $trip->shareUrl(),
            'created_at' => $trip->created_at?->toIso8601String(),
            'updated_at' => $trip->updated_at?->toIso8601String(),
        ];
        if (! $withChildren) {
            return $base;
        }

        $trip->loadMissing('items', 'expenses', 'checklist');
        $titles = $trip->day_titles ?? [];
        $maxDay = max($trip->days_count, (int) $trip->items->max('day'));
        $days = [];
        for ($d = 1; $d <= $maxDay; $d++) {
            $days[] = [
                'day' => $d,
                'date' => $trip->start_date?->copy()->addDays($d - 1)->toDateString(),
                'title' => $titles[(string) $d] ?? "Day {$d}",
                'items' => $trip->items->where('day', $d)->values()->map(fn (TripItem $i) => $this->presentItem($i, $trip, $public))->all(),
            ];
        }

        $estimated = (float) $trip->items->sum('est_cost');
        $spent = (float) $trip->expenses->sum('amount');

        return $base + [
            'days' => $days,
            'expenses' => $public ? [] : $trip->expenses->map(fn ($e) => [
                'id' => $e->id, 'title' => $e->title, 'category' => $e->category,
                'amount' => (float) $e->amount, 'spent_on' => $e->spent_on?->toDateString(),
            ])->values()->all(),
            'checklist' => $trip->checklist->map(fn ($c) => [
                'id' => $c->id, 'kind' => $c->kind, 'title' => $c->title, 'checked' => $c->checked,
            ])->values()->all(),
            'tips' => $trip->tips ?? [],
            'totals' => [
                'estimated' => round($estimated, 2),
                'spent' => $public ? 0 : round($spent, 2),
                'remaining' => $trip->budget !== null ? round((float) $trip->budget - max($estimated, $public ? 0 : $spent), 2) : null,
            ],
        ];
    }

    public function presentItem(TripItem $i, Trip $trip, bool $public = false): array
    {
        return [
            'id' => $i->id,
            'day' => $i->day,
            'sort_order' => $i->sort_order,
            'time' => $i->time,
            'type' => $i->type,
            'title' => $i->title,
            'location' => $i->location,
            'notes' => $i->notes,
            'est_cost' => $i->est_cost !== null ? (float) $i->est_cost : null,
            'category' => $i->category,
            // Booking details are private; never exposed on a public share link / PDF.
            'booking_ref' => $public ? null : $i->booking_ref,
            'booking_provider' => $public ? null : $i->booking_provider,
            'booking_status' => $i->booking_status,
            'options_url' => $i->category ? route('search', array_filter([
                'category' => $i->category,
                'destination' => $trip->destination,
                'origin' => in_array($i->category, ['flights', 'trains', 'buses'], true) ? $trip->origin : null,
                'depart_date' => $trip->start_date?->copy()->addDays($i->day - 1)->toDateString(),
                'travellers' => $trip->travellers,
            ])) : null,
        ];
    }
}
