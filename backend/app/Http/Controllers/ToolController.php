<?php

namespace App\Http\Controllers;

use App\Services\Analytics\AnalyticsService;
use App\Services\Seo\Seo;
use App\Services\Tools\PriceAlertService;
use App\Services\Tools\ToolActions;
use App\Services\Tools\ToolDataService;
use App\Services\Tools\ToolRegistry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Free travel tools (web). One page per tool: content for SEO/AEO/GEO + the working tool. */
class ToolController extends Controller
{
    public function __construct(
        private readonly ToolRegistry $tools,
        private readonly ToolActions $actions,
    ) {}

    public function index(Seo $seo): View
    {
        $count = count($this->tools->all());
        $seo->title("{$count} free travel tools for India — PNR, fares, visa, budget")
            ->description('Free travel tools in one place: PNR status, live train status, flight and hotel comparison, currency converter, visa checklist, packing list, budget calculator, expense splitter and more.')
            ->breadcrumb('Free travel tools', route('tools.index'))
            ->schema([
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'name' => 'Free travel tools',
                'itemListElement' => array_values(array_map(fn ($slug, $i) => [
                    '@type' => 'ListItem', 'position' => $i + 1, 'url' => route('tools.show', $slug), 'name' => $this->tools->get($slug)['name'],
                ], array_keys($this->tools->all()), range(0, $count - 1))),
            ]);

        return view('tools.index', ['grouped' => $this->tools->grouped(), 'groups' => $this->tools->groups(), 'count' => $count]);
    }

    public function show(Request $request, string $slug, Seo $seo, ToolDataService $data, AnalyticsService $analytics): View
    {
        $tool = $this->tools->get($slug);
        abort_unless($tool, 404);

        $result = null;
        $entries = null;
        $submitted = $request->boolean('go');
        $input = [];

        if ($submitted && in_array($tool['kind'], ['partner', 'data'], true)) {
            $input = $request->validate($this->actions->rules($tool));
            $analytics->track('tool_use', ['tool' => $slug]);
            if ($tool['kind'] === 'data') {
                $entries = $data->lookup($tool, $input);
            }
            if ($tool['partner_category']) {
                $result = $this->actions->partners($tool, $input);
            }
        }

        $liveReady = in_array($tool['kind'], ['search', 'alerts', 'packages'], true) ? $this->tools->liveReady($tool) : false;
        // Alerts without a fare source fall back to partner sites that offer their own alerts.
        if ($tool['kind'] === 'alerts' && ! $liveReady) {
            $result = $this->actions->partners($tool, []);
        }

        $seo->title($tool['seo_title'])
            ->description($tool['meta_description'])
            ->canonical(route('tools.show', $slug))
            ->noindex(count($request->query()) > 0) // result pages are per-user and thin
            ->breadcrumb('Free travel tools', route('tools.index'))
            ->breadcrumb($tool['name'], route('tools.show', $slug))
            ->faq($tool['faqs'])
            ->schema([
                '@context' => 'https://schema.org',
                '@type' => 'WebApplication',
                'name' => $tool['name'],
                'url' => route('tools.show', $slug),
                'description' => $tool['meta_description'],
                'applicationCategory' => 'TravelApplication',
                'operatingSystem' => 'Web, Android',
                'isAccessibleForFree' => true,
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR'],
                'publisher' => ['@id' => rtrim(config('app.url'), '/').'/#organization'],
            ])
            ->schema([
                '@context' => 'https://schema.org',
                '@type' => 'HowTo',
                'name' => $tool['h1'],
                'step' => array_map(fn ($s, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'text' => $s], $tool['how_to'], array_keys($tool['how_to'])),
            ]);

        return view('tools.show', [
            'tool' => $tool,
            'group' => $this->tools->groups()[$tool['group']] ?? null,
            'related' => array_values(array_filter(array_map(fn ($s) => $this->tools->get($s), $tool['related']))),
            'input' => $input ?: $request->query(),
            'result' => $result,
            'entries' => $entries,
            'submitted' => $submitted,
            'liveReady' => $liveReady,
            'alerts' => $tool['kind'] === 'alerts' && $request->user() ? $request->user()->priceAlerts()->latest()->get() : collect(),
        ]);
    }

    public function concierge(Request $request): RedirectResponse
    {
        $ref = $this->actions->concierge($request->validate($this->actions->conciergeRules()), $request);

        return redirect()->route('tools.show', 'travel-concierge')->with('status', "Thanks! Request {$ref} received. Our team will email you within 2 working days.");
    }

    public function storeAlert(Request $request, PriceAlertService $service): RedirectResponse
    {
        $tool = $this->tools->get('flight-price-alerts');
        abort_unless($this->tools->liveReady($tool), 503, 'Price alerts start when a flight fare data source is connected.');
        $d = $request->validate([
            'origin' => ['required', 'string', 'max:120'],
            'destination' => ['required', 'string', 'max:120'],
            'depart_month' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'target_price' => ['required', 'numeric', 'min:100', 'max:10000000'],
        ]);
        if (strcmp($d['depart_month'], now()->format('Y-m')) < 0) {
            return back()->withInput()->withErrors(['depart_month' => 'Choose this month or a later one.']);
        }
        $service->create($request->user(), $d);

        return back()->with('status', 'Alert created. We check fares a few times a day and email you when the fare is at or below your target.');
    }

    public function destroyAlert(Request $request, int $id): RedirectResponse
    {
        $request->user()->priceAlerts()->findOrFail($id)->delete();

        return back()->with('status', 'Alert removed.');
    }
}
