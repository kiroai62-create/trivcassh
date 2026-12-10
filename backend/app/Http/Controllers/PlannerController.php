<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PlannerRequestRules;
use App\Services\Ai\AiUnavailableException;
use App\Services\Analytics\AnalyticsService;
use App\Services\Planner\ItineraryPlanner;
use App\Services\Planner\TripService;
use App\Services\Seo\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PlannerController extends Controller
{
    use PlannerRequestRules;

    public function __construct(
        private readonly ItineraryPlanner $planner,
        private readonly TripService $trips,
        private readonly AnalyticsService $analytics,
    ) {}

    public function show(Seo $seo): View
    {
        $faqs = [
            ['q' => 'Is the TrivCash trip planner free?', 'a' => 'Yes. Planning, saving, editing, sharing and downloading your itinerary as a PDF are free.'],
            ['q' => 'Does TrivCash book my hotel or tickets?', 'a' => 'No. TrivCash plans the trip and shows partner options. You book and pay on the partner\'s own website, at the partner\'s price.'],
            ['q' => 'Are the costs in the plan exact?', 'a' => 'No. The costs are AI estimates to help you budget. Check the live price on the partner site before booking.'],
            ['q' => 'Can I earn cashback on my trip?', 'a' => 'Yes, on partners marked with a cashback badge. Cashback is credited after the partner confirms your booking.'],
        ];
        $seo->title('Free AI trip planner — day-by-day itinerary with budget')
            ->description('Plan any trip in India free: tell us your destination, days and budget and get a day-by-day itinerary, budget split, packing list and partner options. Save, edit and download as PDF.')
            ->breadcrumb('AI trip planner', route('planner'))
            ->faq($faqs);

        return view('planner.index', ['faqs' => $faqs, 'old' => session('planner.input', [])]);
    }

    public function generate(Request $request): RedirectResponse
    {
        $input = $request->validate($this->plannerRules());
        $this->enforcePlannerQuota($request);
        session(['planner.input' => $input]);

        try {
            $draft = $this->planner->draft($input, $request->user()?->id);
        } catch (AiUnavailableException) {
            return back()->withInput()->withErrors(['destination' => 'The AI planner is busy right now. Please try again in a minute.']);
        }

        session(['planner.draft' => $draft]);
        $this->analytics->track('planner_generate', ['destination' => $input['destination'], 'days' => (int) $input['days'], 'logged_in' => (bool) $request->user()]);

        return redirect()->route('planner.draft');
    }

    public function draft(Seo $seo): View|RedirectResponse
    {
        $draft = session('planner.draft');
        if (! $draft) {
            return redirect()->route('planner');
        }
        $seo->title($draft['title'])->noindex();

        return view('planner.draft', ['draft' => $draft]);
    }

    public function save(Request $request): RedirectResponse
    {
        $draft = session('planner.draft');
        if (! $draft) {
            return redirect()->route('planner');
        }
        if (! $request->user()) {
            session(['url.intended' => route('planner.draft')]);

            return redirect()->route('login.otp')->with('status', 'Sign in (free) to save your plan. It will be waiting for you.');
        }
        abort_if($request->user()->hasPermission('admin.access'), 403, 'Staff accounts cannot save trips.');

        $trip = $this->trips->create($request->user(), $draft);
        session()->forget('planner.draft');
        $this->analytics->track('trip_saved', ['source' => 'ai', 'destination' => $trip->destination]);

        return redirect()->route('dashboard.trips.show', $trip)->with('status', 'Trip saved. You can edit everything below.');
    }
}
