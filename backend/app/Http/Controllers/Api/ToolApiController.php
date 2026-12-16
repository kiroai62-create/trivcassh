<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\PriceAlert;
use App\Services\Analytics\AnalyticsService;
use App\Services\Tools\CurrencyService;
use App\Services\Tools\PackingListGenerator;
use App\Services\Tools\PriceAlertService;
use App\Services\Tools\ToolActions;
use App\Services\Tools\ToolDataService;
use App\Services\Tools\ToolRegistry;
use App\Services\Tools\TripCalculators;
use App\Support\HomeFares;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Free travel tools API (contract: docs/09-TOOLS-API.md). */
class ToolApiController extends Controller
{
    use ApiResponses;

    public function __construct(
        private readonly ToolRegistry $tools,
        private readonly ToolActions $actions,
        private readonly AnalyticsService $analytics,
    ) {}

    private function tool(string $slug, ?string $kind = null): array
    {
        $t = $this->tools->get($slug);
        abort_if(! $t || ($kind && $t['kind'] !== $kind), 404, 'Tool not found.');

        return $t;
    }

    public function index(): JsonResponse
    {
        return $this->ok(
            array_values(array_map(fn ($s) => $this->tools->summary($s), array_keys($this->tools->all()))),
            200,
            ['groups' => collect($this->tools->groups())->map(fn ($g, $k) => ['key' => $k] + $g)->values()]
        );
    }

    public function show(string $slug): JsonResponse
    {
        $this->tool($slug);

        return $this->ok($this->tools->detail($slug));
    }

    public function partners(Request $request, string $slug): JsonResponse
    {
        $tool = $this->tool($slug);
        abort_unless($tool['partner_category'], 404, 'This tool has no partner links.');
        $vars = $request->validate($this->actions->rules($tool, 'vars.'))['vars'] ?? [];
        $this->analytics->track('tool_use', ['tool' => $slug], $request, 'android');

        return $this->ok($this->actions->partners($tool, $vars));
    }

    public function data(Request $request, string $slug, ToolDataService $data): JsonResponse
    {
        $tool = $this->tool($slug, 'data');
        $filters = $request->only((array) $tool['filters']);

        return $this->ok([
            'fields' => $tool['data_fields'],
            'entries' => $data->lookup($tool, $filters)->map->toPublicArray()->values(),
        ]);
    }

    public function rates(Request $request, CurrencyService $fx): JsonResponse
    {
        $data = $request->validate(['base' => ['nullable', 'regex:/^[A-Za-z]{3}$/']]);
        try {
            return $this->ok($fx->rates($data['base'] ?? 'INR'));
        } catch (\RuntimeException $e) {
            return $this->unavailable($e->getMessage());
        }
    }

    public function convert(Request $request, CurrencyService $fx): JsonResponse
    {
        $d = $request->validate([
            'from' => ['required', 'regex:/^[A-Za-z]{3}$/'],
            'to' => ['required', 'regex:/^[A-Za-z]{3}$/'],
            'amount' => ['required', 'numeric', 'min:0', 'max:1000000000'],
        ]);
        try {
            return $this->ok($fx->convert((float) $d['amount'], $d['from'], $d['to']));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['error' => ['code' => 'validation_failed', 'message' => $e->getMessage(), 'fields' => ['to' => [$e->getMessage()]], 'request_id' => \App\Support\RequestContext::id()]], 422);
        } catch (\RuntimeException $e) {
            return $this->unavailable($e->getMessage());
        }
    }

    public function budget(Request $request, TripCalculators $calc): JsonResponse
    {
        $rules = ['currency' => ['nullable', 'in:INR,USD,EUR,GBP,AED']];
        foreach (['days', 'nights', 'travellers', 'rooms'] as $k) {
            $rules[$k] = ['nullable', 'integer', 'min:0', 'max:365'];
        }
        foreach (['flight_per_person', 'stay_per_night', 'food_per_person_per_day', 'local_transport_per_day', 'activities_total', 'visa_per_person', 'insurance_per_person', 'esim_total', 'shopping_total'] as $k) {
            $rules[$k] = ['nullable', 'numeric', 'min:0', 'max:100000000'];
        }
        $rules['contingency_percent'] = ['nullable', 'numeric', 'min:0', 'max:100'];

        return $this->ok($calc->budget($request->validate($rules)));
    }

    public function split(Request $request, TripCalculators $calc): JsonResponse
    {
        $d = $request->validate([
            'currency' => ['nullable', 'in:INR,USD,EUR,GBP,AED'],
            'members' => ['required', 'array', 'min:2', 'max:30'],
            'members.*' => ['required', 'string', 'max:60'],
            'expenses' => ['required', 'array', 'min:1', 'max:300'],
            'expenses.*.title' => ['nullable', 'string', 'max:120'],
            'expenses.*.amount' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
            'expenses.*.paid_by' => ['required', 'string', 'max:60'],
            'expenses.*.split_between' => ['nullable', 'array', 'max:30'],
            'expenses.*.split_between.*' => ['string', 'max:60'],
        ]);

        return $this->ok($calc->split($d));
    }

    public function packing(Request $request, PackingListGenerator $packing): JsonResponse
    {
        $d = $request->validate([
            'destination' => ['required', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'days' => ['required', 'integer', 'min:1', 'max:60'],
            'activities' => ['nullable', 'array', 'max:10'],
            'activities.*' => ['in:beach,trekking,business,winter,religious,family_kids'],
            'laundry_every_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'travellers' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return $this->ok($packing->generate($d));
    }

    public function cabFare(Request $request, TripCalculators $calc): JsonResponse
    {
        $d = $request->validate([
            'origin' => ['nullable', 'string', 'max:120'],
            'destination' => ['nullable', 'string', 'max:120'],
            'distance_km' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'trip' => ['nullable', 'in:one_way,round_trip'],
            'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            'night' => ['nullable'],
        ]);

        return $this->ok($calc->cabFare($d));
    }

    public function alerts(Request $request): JsonResponse
    {
        return $this->ok($request->user()->priceAlerts()->latest()->get()->map->toPublicArray()->values());
    }

    public function storeAlert(Request $request, PriceAlertService $service): JsonResponse
    {
        abort_unless($this->tools->liveReady($this->tool('flight-price-alerts')), 503, 'Price alerts start when a flight fare data source is connected.');
        $d = $request->validate([
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'depart_month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/', function ($attr, $value, $fail) {
                if (is_string($value) && strcmp($value, now()->format('Y-m')) < 0) {
                    $fail('Choose this month or a later one.');
                }
            }],
            'target_price' => ['required', 'numeric', 'min:100', 'max:10000000'],
        ]);

        return $this->ok($service->create($request->user(), $d)->toPublicArray(), 201);
    }

    public function destroyAlert(Request $request, int $id): JsonResponse
    {
        $request->user()->priceAlerts()->findOrFail($id)->delete();

        return $this->ok(['ok' => true]);
    }

    public function concierge(Request $request): JsonResponse
    {
        $ref = $this->actions->concierge($request->validate($this->actions->conciergeRules()), $request);

        return $this->ok(['ok' => true, 'reference' => $ref], 201);
    }

    public function homeFares(HomeFares $fares): JsonResponse
    {
        return $this->ok($fares->get());
    }

    private function unavailable(string $msg): JsonResponse
    {
        return response()->json(['error' => ['code' => 'service_unavailable', 'message' => $msg, 'request_id' => \App\Support\RequestContext::id()]], 503);
    }
}
