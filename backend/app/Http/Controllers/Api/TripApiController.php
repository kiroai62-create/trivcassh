<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\TripChecklistItem;
use App\Models\TripExpense;
use App\Models\TripItem;
use App\Services\Planner\TripPdf;
use App\Services\Planner\TripService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class TripApiController extends Controller
{
    use ApiResponses;

    public function __construct(private readonly TripService $trips) {}

    private function find(Request $request, string $id): Trip
    {
        return $request->user()->trips()->where('uuid', $id)->firstOrFail();
    }

    public function index(Request $request): JsonResponse
    {
        return $this->paginated(
            $request->user()->trips()->latest()->paginate(20),
            fn (Trip $t) => $this->trips->present($t, false)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'destination' => ['nullable', 'string', 'max:120'],
            'origin' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_count' => ['nullable', 'integer', 'min:1', 'max:60'],
            'travellers' => ['nullable', 'integer', 'min:1', 'max:50'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'currency' => ['nullable', 'in:INR,USD,EUR,GBP,AED'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'source' => ['nullable', 'in:ai,manual'],
            'tips' => ['nullable', 'array', 'max:10'],
            'tips.*' => ['string', 'max:200'],
            'days' => ['nullable', 'array', 'max:60'],
            'days.*.day' => ['required_with:days', 'integer', 'min:1', 'max:60'],
            'days.*.title' => ['nullable', 'string', 'max:120'],
            'days.*.items' => ['nullable', 'array', 'max:30'],
            'days.*.items.*.title' => ['required', 'string', 'max:200'],
            'checklist' => ['nullable', 'array', 'max:200'],
            'checklist.*.title' => ['required', 'string', 'max:200'],
            'checklist.*.kind' => ['nullable', 'in:packing,essential'],
        ]);
        // Item fields are sanitised by TripService::itemAttributes.
        $data['days'] = $request->input('days', []);
        $data['checklist'] = $request->input('checklist', []);

        return $this->ok($this->trips->present($this->trips->create($request->user(), $data)), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->ok($this->trips->present($this->find($request, $id)));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $trip = $this->find($request, $id);
        $trip->update($request->validate([
            'title' => ['sometimes', 'string', 'max:160'],
            'destination' => ['sometimes', 'nullable', 'string', 'max:120'],
            'origin' => ['sometimes', 'nullable', 'string', 'max:120'],
            'start_date' => ['sometimes', 'nullable', 'date'],
            'end_date' => ['sometimes', 'nullable', 'date'],
            'days_count' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'travellers' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'budget' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'currency' => ['sometimes', 'in:INR,USD,EUR,GBP,AED'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]));

        return $this->ok($this->trips->present($trip->fresh()));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->find($request, $id)->delete();

        return $this->ok(['ok' => true]);
    }

    public function storeItem(Request $request, string $id): JsonResponse
    {
        $trip = $this->find($request, $id);
        abort_if($trip->items()->count() >= TripService::LIMITS['items'], 422, 'Item limit reached for this trip.');
        $item = $trip->items()->create($this->trips->itemAttributes($request->validate($this->itemRules())));
        $trip->touch();

        return $this->ok($this->trips->presentItem($item, $trip), 201);
    }

    public function updateItem(Request $request, string $id, int $itemId): JsonResponse
    {
        $trip = $this->find($request, $id);
        /** @var TripItem $item */
        $item = $trip->items()->whereKey($itemId)->firstOrFail();
        $item->update($this->trips->itemAttributes(array_merge($item->toArray(), $request->validate($this->itemRules(true)))));
        $trip->touch();

        return $this->ok($this->trips->presentItem($item->fresh(), $trip));
    }

    public function destroyItem(Request $request, string $id, int $itemId): JsonResponse
    {
        $this->find($request, $id)->items()->whereKey($itemId)->firstOrFail()->delete();

        return $this->ok(['ok' => true]);
    }

    public function storeExpense(Request $request, string $id): JsonResponse
    {
        $trip = $this->find($request, $id);
        abort_if($trip->expenses()->count() >= TripService::LIMITS['expenses'], 422, 'Expense limit reached.');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'in:'.implode(',', TripExpense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'spent_on' => ['nullable', 'date'],
        ]);
        $e = $trip->expenses()->create($data + ['category' => $data['category'] ?? 'other']);

        return $this->ok(['id' => $e->id, 'title' => $e->title, 'category' => $e->category, 'amount' => (float) $e->amount, 'spent_on' => $e->spent_on?->toDateString()], 201);
    }

    public function destroyExpense(Request $request, string $id, int $expenseId): JsonResponse
    {
        $this->find($request, $id)->expenses()->whereKey($expenseId)->firstOrFail()->delete();

        return $this->ok(['ok' => true]);
    }

    public function storeChecklist(Request $request, string $id): JsonResponse
    {
        $trip = $this->find($request, $id);
        abort_if($trip->checklist()->count() >= TripService::LIMITS['checklist'], 422, 'Checklist limit reached.');
        $c = $trip->checklist()->create($request->validate([
            'kind' => ['required', 'in:'.implode(',', TripChecklistItem::KINDS)],
            'title' => ['required', 'string', 'max:200'],
        ]));

        return $this->ok(['id' => $c->id, 'kind' => $c->kind, 'title' => $c->title, 'checked' => (bool) $c->checked], 201);
    }

    public function updateChecklist(Request $request, string $id, int $itemId): JsonResponse
    {
        $c = $this->find($request, $id)->checklist()->whereKey($itemId)->firstOrFail();
        $c->update($request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'checked' => ['sometimes', 'boolean'],
        ]));

        return $this->ok(['id' => $c->id, 'kind' => $c->kind, 'title' => $c->title, 'checked' => (bool) $c->checked]);
    }

    public function destroyChecklist(Request $request, string $id, int $itemId): JsonResponse
    {
        $this->find($request, $id)->checklist()->whereKey($itemId)->firstOrFail()->delete();

        return $this->ok(['ok' => true]);
    }

    public function share(Request $request, string $id): JsonResponse
    {
        $trip = $this->trips->enableShare($this->find($request, $id), $request->boolean('enabled'));

        return $this->ok(['share_url' => $trip->shareUrl()]);
    }

    public function pdf(Request $request, string $id, TripPdf $pdf): Response
    {
        $trip = $this->find($request, $id);

        return response($pdf->render($trip), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($trip->title ?: 'trip').'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function itemRules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'day' => [$req, 'integer', 'min:1', 'max:60'],
            'time' => ['nullable', 'regex:/^\d{1,2}:\d{2}$/'],
            'type' => [$req, 'in:'.implode(',', TripItem::TYPES)],
            'title' => [$req, 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'est_cost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'category' => ['nullable', 'in:'.implode(',', array_keys(config('tripcash.categories')))],
            'booking_ref' => ['nullable', 'string', 'max:120'],
            'booking_provider' => ['nullable', 'string', 'max:120'],
            'booking_status' => ['nullable', 'in:'.implode(',', TripItem::BOOKING_STATUSES)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
