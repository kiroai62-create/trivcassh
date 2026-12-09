<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsEvent;
use App\Models\Booking;
use App\Models\BookingClick;
use App\Models\Cashback;
use App\Models\SearchLog;
use App\Models\SponsoredListing;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Business analytics: traffic (incl. AI assistants and AI crawlers), the
 * search → partner click → booking → confirmed funnel, provider performance,
 * planner usage, sponsored performance and retention.
 */
class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $from = now()->subDays($days)->startOfDay();

        $humans = fn () => AnalyticsEvent::query()->where('created_at', '>=', $from)->whereNull('bot_name');

        $visitors = (int) $humans()->where('event', 'page_view')->distinct()->count('visitor_id');
        $searchers = (int) $humans()->where('event', 'search')->distinct()->count('visitor_id');
        $clicks = BookingClick::where('created_at', '>=', $from)->count();
        $bookings = Booking::where('created_at', '>=', $from)->count();
        $confirmed = Booking::where('created_at', '>=', $from)->whereIn('status', ['confirmed', 'completed'])->count();

        $daily = $humans()->whereIn('event', ['page_view', 'search', 'planner_generate'])
            ->select(DB::raw('DATE(created_at) as d'), 'event', DB::raw('COUNT(*) as c'))
            ->groupBy('d', 'event')->orderBy('d')->get()
            ->groupBy('d')->map(fn ($rows) => $rows->pluck('c', 'event'));
        $clicksDaily = BookingClick::where('created_at', '>=', $from)
            ->select(DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as c'))->groupBy('d')->pluck('c', 'd');

        $returning = (int) DB::query()->fromSub(
            $humans()->where('event', 'page_view')->whereNotNull('visitor_id')
                ->select('visitor_id', DB::raw('COUNT(DISTINCT DATE(created_at)) as days_seen'))->groupBy('visitor_id'),
            'v'
        )->where('days_seen', '>=', 2)->count();

        return view('admin.analytics', [
            'days' => $days,
            'kpis' => [
                'Visitors' => $visitors,
                'Page views' => (int) $humans()->where('event', 'page_view')->count(),
                'Searches' => SearchLog::where('created_at', '>=', $from)->count(),
                'Partner clicks' => $clicks,
                'Tracked bookings' => $bookings,
                'Commission (₹)' => (float) Booking::where('created_at', '>=', $from)->sum('commission_amount'),
                'Cashback confirmed (₹)' => (float) Cashback::where('created_at', '>=', $from)->whereIn('status', ['confirmed', 'withdrawable', 'paid'])->sum('amount'),
                'AI plans generated' => (int) $humans()->where('event', 'planner_generate')->count(),
                'Trips saved' => Trip::where('created_at', '>=', $from)->count(),
                'New sign-ups' => User::where('created_at', '>=', $from)->count(),
                'Returning visitors' => $returning,
                'Partner applications' => (int) $humans()->where('event', 'partner_apply')->count(),
            ],
            'funnel' => [
                ['Visitors', $visitors],
                ['Searched', $searchers],
                ['Clicked a partner', $clicks],
                ['Booking tracked', $bookings],
                ['Booking confirmed', $confirmed],
            ],
            'daily' => $daily,
            'clicksDaily' => $clicksDaily,
            'sources' => $humans()->where('event', 'page_view')->select('source', DB::raw('COUNT(*) as c'))->groupBy('source')->orderByDesc('c')->pluck('c', 'source'),
            'aiReferrers' => $humans()->where('event', 'page_view')->where('source', 'ai')
                ->select('referrer_host', DB::raw('COUNT(*) as c'))->groupBy('referrer_host')->orderByDesc('c')->limit(10)->pluck('c', 'referrer_host'),
            'bots' => AnalyticsEvent::where('created_at', '>=', $from)->whereNotNull('bot_name')
                ->select('bot_name', DB::raw('COUNT(*) as c'))->groupBy('bot_name')->orderByDesc('c')->limit(15)->pluck('c', 'bot_name'),
            'devices' => $humans()->where('event', 'page_view')->select('device', DB::raw('COUNT(*) as c'))->groupBy('device')->pluck('c', 'device'),
            'topPages' => $humans()->where('event', 'page_view')->select('path', DB::raw('COUNT(*) as c'))->groupBy('path')->orderByDesc('c')->limit(15)->pluck('c', 'path'),
            'topDestinations' => SearchLog::where('created_at', '>=', $from)->whereNotNull('destination')
                ->select('destination', 'category', DB::raw('COUNT(*) as c'))->groupBy('destination', 'category')->orderByDesc('c')->limit(15)->get(),
            'noLivePrices' => SearchLog::where('created_at', '>=', $from)->where('result_count', 0)->whereNotNull('destination')
                ->select('category', DB::raw('COUNT(*) as c'))->groupBy('category')->orderByDesc('c')->pluck('c', 'category'),
            'providers' => BookingClick::query()->where('booking_clicks.created_at', '>=', $from)
                ->leftJoin('providers', 'providers.id', '=', 'booking_clicks.provider_id')
                ->select('providers.name', 'providers.cashback_eligible', 'booking_clicks.provider_id',
                    DB::raw('COUNT(*) as clicks'), DB::raw("SUM(CASE WHEN booking_clicks.status = 'converted' THEN 1 ELSE 0 END) as conversions"))
                ->groupBy('booking_clicks.provider_id', 'providers.name', 'providers.cashback_eligible')->orderByDesc('clicks')->get()
                ->map(function ($row) use ($from) {
                    $row->commission = (float) Booking::where('provider_id', $row->provider_id)->where('created_at', '>=', $from)->sum('commission_amount');
                    $row->cashback = (float) Cashback::where('provider_id', $row->provider_id)->where('created_at', '>=', $from)->whereNotIn('status', ['rejected'])->sum('amount');

                    return $row;
                }),
            'sponsored' => SponsoredListing::orderByDesc('impressions')->limit(10)->get(['id', 'title', 'impressions', 'clicks', 'is_active']),
        ]);
    }

    /** Raw event export for deeper analysis (BI / spreadsheets). */
    public function export(Request $request): StreamedResponse
    {
        $days = min(365, max(1, (int) $request->query('days', 30)));

        return response()->streamDownload(function () use ($days) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['time', 'event', 'source', 'referrer_host', 'path', 'device', 'bot', 'platform', 'utm_source', 'utm_medium', 'utm_campaign', 'user_id', 'properties']);
            AnalyticsEvent::where('created_at', '>=', now()->subDays($days))->orderBy('id')->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $e) {
                    fputcsv($out, [$e->created_at, $e->event, $e->source, $e->referrer_host, $e->path, $e->device, $e->bot_name, $e->platform,
                        $e->utm_source, $e->utm_medium, $e->utm_campaign, $e->user_id, json_encode($e->properties)]);
                }
            });
            fclose($out);
        }, "analytics-{$days}d.csv", ['Content-Type' => 'text/csv']);
    }
}
