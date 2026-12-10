<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use App\Models\TripChecklistItem;
use App\Models\TripExpense;
use App\Models\TripItem;
use App\Services\Planner\TripPdf;
use App\Services\Planner\TripService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * Trip organiser (web). Every action is scoped to the signed-in owner.
 */
class TripController extends Controller
{
    public function __construct(private readonly TripService $trips) {}

    private function own(Request $request, Trip $trip): Trip
    {
        abort_unless($trip->user_id === $request->user()->id, 404);

        return $trip;
    }

    public function index(Request $request): View
    {
        return view('dashboard.trips.index', [
            'trips' => $request->user()->trips()->withCount('items')->latest()->paginate(12),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->tripRules(true));
        $trip = $this->trips->create($request->user(), $data + ['source' => 'manual']);

        return redirect()->route('dashboard.trips.show', $trip)->with('status', 'Trip created.');
    }

    public function show(Request $request, Trip $trip): View
    {
        $this->own($request, $trip);

        return view('dashboard.trips.show', [
            'trip' => $trip,
            'data' => $this->trips->present($trip),
            'tab' => in_array($request->query('tab'), ['itinerary', 'budget', 'checklist', 'bookings'], true) ? $request->query('tab') : 'itinerary',
        ]);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $this->own($request, $trip);
        $trip->update($request->validate($this->tripRules(false)));

        return back()->with('status', 'Trip details saved.');
    }

    public function destroy(Request $request, Trip $trip): RedirectResponse
    {
        $this->own($request, $trip)->delete();

        return redirect()->route('dashboard.trips.index')->with('status', 'Trip deleted.');
    }

    public function share(Request $request, Trip $trip): RedirectResponse
    {
        $this->own($request, $trip);
        $this->trips->enableShare($trip, $request->boolean('enabled'));

        return back()->with('status', $trip->share_slug ? 'Share link is on. Anyone with the link can view the plan (booking references stay private).' : 'Share link turned off.');
    }

    public function pdf(Request $request, Trip $trip, TripPdf $pdf): Response
    {
        $this->own($request, $trip);

        return response($pdf->render($trip), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.Str::slug($trip->title ?: 'trip').'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // ---- Items ----
    public function storeItem(Request $request, Trip $trip): RedirectResponse
    {
        $this->own($request, $trip);
        abort_if($trip->items()->count() >= TripService::LIMITS['items'], 422, 'Item limit reached for this trip.');
        $trip->items()->create($this->trips->itemAttributes($request->validate($this->itemRules())));
        $trip->touch();

        return back()->with('status', 'Added to your itinerary.');
    }

    public function updateItem(Request $request, Trip $trip, TripItem $item): RedirectResponse
    {
        $this->own($request, $trip);
        abort_unless($item->trip_id === $trip->id, 404);
        $item->update($this->trips->itemAttributes($request->validate($this->itemRules())));
        $trip->touch();

        return back()->with('status', 'Item updated.');
    }

    public function destroyItem(Request $request, Trip $trip, TripItem $item): RedirectResponse
    {
        $this->own($request, $trip);
        abort_unless($item->trip_id === $trip->id, 404);
        $item->delete();

        return back()->with('status', 'Item removed.');
    }

    // ---- Expenses ----
    public function storeExpense(Request $request, Trip $trip): RedirectResponse
    {
        $this->own($request, $trip);
        abort_if($trip->expenses()->count() >= TripService::LIMITS['expenses'], 422, 'Expense limit reached.');
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'in:'.implode(',', TripExpense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'spent_on' => ['nullable', 'date'],
        ]);
        $trip->expenses()->create($data + ['category' => $data['category'] ?? 'other']);

        return redirect()->route('dashboard.trips.show', [$trip, 'tab' => 'budget'])->with('status', 'Expense added.');
    }

    public function destroyExpense(Request $request, Trip $trip, TripExpense $expense): RedirectResponse
    {
        $this->own($request, $trip);
        abort_unless($expense->trip_id === $trip->id, 404);
        $expense->delete();

        return redirect()->route('dashboard.trips.show', [$trip, 'tab' => 'budget'])->with('status', 'Expense removed.');
    }

    // ---- Checklist ----
    public function storeChecklist(Request $request, Trip $trip): RedirectResponse
    {
        $this->own($request, $trip);
        abort_if($trip->checklist()->count() >= TripService::LIMITS['checklist'], 422, 'Checklist limit reached.');
        $data = $request->validate([
            'kind' => ['required', 'in:'.implode(',', TripChecklistItem::KINDS)],
            'title' => ['required', 'string', 'max:200'],
        ]);
        $trip->checklist()->create($data);

        return redirect()->route('dashboard.trips.show', [$trip, 'tab' => 'checklist']);
    }

    public function toggleChecklist(Request $request, Trip $trip, TripChecklistItem $item): RedirectResponse
    {
        $this->own($request, $trip);
        abort_unless($item->trip_id === $trip->id, 404);
        $item->update(['checked' => ! $item->checked]);

        return redirect()->route('dashboard.trips.show', [$trip, 'tab' => 'checklist']);
    }

    public function destroyChecklist(Request $request, Trip $trip, TripChecklistItem $item): RedirectResponse
    {
        $this->own($request, $trip);
        abort_unless($item->trip_id === $trip->id, 404);
        $item->delete();

        return redirect()->route('dashboard.trips.show', [$trip, 'tab' => 'checklist']);
    }

    private function tripRules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'title' => [$req, 'string', 'max:160'],
            'destination' => ['nullable', 'string', 'max:120'],
            'origin' => ['nullable', 'string', 'max:120'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'days_count' => ['nullable', 'integer', 'min:1', 'max:60'],
            'travellers' => ['nullable', 'integer', 'min:1', 'max:50'],
            'budget' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'currency' => ['nullable', 'in:INR,USD,EUR,GBP,AED'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function itemRules(): array
    {
        return [
            'day' => ['required', 'integer', 'min:1', 'max:60'],
            'time' => ['nullable', 'regex:/^\d{1,2}:\d{2}$/'],
            'type' => ['required', 'in:'.implode(',', TripItem::TYPES)],
            'title' => ['required', 'string', 'max:200'],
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
