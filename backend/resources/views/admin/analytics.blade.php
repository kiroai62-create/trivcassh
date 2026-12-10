@extends('layouts.admin')
@section('title', 'Analytics')
@section('heading', 'Analytics')

@section('content')
@php
    $categories = config('tripcash.categories', []);
    $catLabel = fn ($c) => $c ? ($categories[$c]['label'] ?? ucfirst((string) $c)) : 'Unknown';

    // One entry per calendar day in the range, oldest first.
    $dates = collect(range($days, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
    $series = [
        ['label' => 'Page views', 'color' => 'bg-primary/80', 'values' => $dates->mapWithKeys(fn ($d) => [$d => (int) (optional($daily->get($d))->get('page_view') ?? 0)])],
        ['label' => 'Searches', 'color' => 'bg-brand/80', 'values' => $dates->mapWithKeys(fn ($d) => [$d => (int) (optional($daily->get($d))->get('search') ?? 0)])],
        ['label' => 'Partner clicks', 'color' => 'bg-deal/80', 'values' => $dates->mapWithKeys(fn ($d) => [$d => (int) ($clicksDaily->get($d) ?? 0)])],
        ['label' => 'AI plans generated', 'color' => 'bg-success/80', 'values' => $dates->mapWithKeys(fn ($d) => [$d => (int) (optional($daily->get($d))->get('planner_generate') ?? 0)])],
    ];
    $labelEvery = max(1, (int) ceil($dates->count() / 8));

    $funnelFirst = (int) ($funnel[0][1] ?? 0);

    $lists = [
        ['title' => 'Traffic sources', 'icon' => 'compass', 'data' => $sources, 'empty' => 'No page views yet.', 'highlight' => 'ai', 'hint' => '“ai” = visitors referred by AI assistants such as ChatGPT, Perplexity or Gemini.'],
        ['title' => 'AI assistant referrers', 'icon' => 'sparkles', 'data' => $aiReferrers, 'empty' => 'No visits from AI assistants yet.', 'highlight' => null, 'hint' => null],
        ['title' => 'AI & search crawler hits', 'icon' => 'bot', 'data' => $bots, 'empty' => 'No crawler hits recorded.', 'highlight' => null, 'hint' => 'Bots are excluded from every other number on this page.'],
        ['title' => 'Devices', 'icon' => 'smartphone', 'data' => $devices, 'empty' => 'No device data yet.', 'highlight' => null, 'hint' => null],
    ];
@endphp

<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5">
    <nav class="flex gap-1 card p-1 w-fit" aria-label="Date range">
        @foreach ([7, 30, 90] as $d)
            <a href="{{ route('admin.analytics', ['days' => $d]) }}"
               class="px-3 py-1.5 rounded-lg text-sm font-semibold {{ $days === $d ? 'bg-primary text-white' : 'text-muted hover:bg-slate-50' }}"
               @if ($days === $d) aria-current="page" @endif>{{ $d }} days</a>
        @endforeach
    </nav>
    <a href="{{ route('admin.analytics.export', ['days' => $days]) }}" class="btn btn-ghost border border-slate-200 text-sm"><i data-lucide="download" class="w-4 h-4"></i> Export raw events (CSV)</a>
</div>

{{-- KPIs --}}
<div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3 mb-5">
    @foreach ($kpis as $label => $value)
        <div class="card p-4">
            <p class="text-xs text-muted">{{ $label }}</p>
            <p class="font-display text-2xl font-bold mt-1">{{ number_format((float) $value, 0) }}</p>
        </div>
    @endforeach
</div>

<div class="grid gap-5 lg:grid-cols-2 mb-5">
    {{-- Funnel --}}
    <div class="card p-5">
        <h2 class="font-display font-bold mb-1">Funnel</h2>
        <p class="text-xs text-muted mb-4">Each step as a share of visitors. Clicks and bookings are counted as events, so a visitor can count more than once.</p>
        @if ($funnelFirst > 0 || collect($funnel)->sum(fn ($s) => $s[1]) > 0)
            <ol class="space-y-3">
                @foreach ($funnel as [$label, $count])
                    @php $pct = $funnelFirst > 0 ? $count / $funnelFirst * 100 : 0; @endphp
                    <li>
                        <div class="flex justify-between text-sm mb-1">
                            <span>{{ $label }}</span>
                            <span><strong>{{ number_format($count) }}</strong> <span class="text-muted">· {{ $funnelFirst > 0 ? number_format($pct, 1).'%' : '—' }}</span></span>
                        </div>
                        <div class="h-2.5 rounded-full bg-slate-100" role="presentation"><div class="h-2.5 rounded-full bg-gradient-to-r from-primary to-brand" style="width: {{ min(100, max($count > 0 ? 1 : 0, $pct)) }}%"></div></div>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="text-sm text-muted">No visitors in this period yet.</p>
        @endif
    </div>

    {{-- Search demand with no live prices --}}
    <div class="card p-5">
        <h2 class="font-display font-bold mb-1">Searches with no live prices</h2>
        <p class="text-xs text-muted mb-4">Searches that returned zero live results, by category. High numbers show where adding an API provider would help most.</p>
        @php $nlpMax = max(1, (int) ($noLivePrices->max() ?? 1)); @endphp
        <div class="space-y-3">
            @forelse ($noLivePrices as $cat => $count)
                <div>
                    <div class="flex justify-between text-sm mb-1"><span>{{ $catLabel($cat) }}</span><span class="text-muted">{{ number_format($count) }}</span></div>
                    <div class="h-2 rounded-full bg-slate-100"><div class="h-2 rounded-full bg-deal" style="width: {{ $count / $nlpMax * 100 }}%"></div></div>
                </div>
            @empty
                <p class="text-sm text-muted">Every search returned live prices, or there were no searches.</p>
            @endforelse
        </div>
        @if ($noLivePrices->isNotEmpty() && auth()->user()->hasPermission('providers.manage'))
            <a href="{{ route('admin.providers.index') }}" class="text-sm text-primary hover:underline inline-block mt-4">Manage providers →</a>
        @endif
    </div>
</div>

{{-- Daily charts --}}
<div class="grid gap-5 lg:grid-cols-2 mb-5">
    @foreach ($series as $s)
        @php $sMax = max(1, $s['values']->max()); $sTotal = $s['values']->sum(); @endphp
        <div class="card p-5">
            <div class="flex justify-between items-baseline mb-4">
                <h2 class="font-display font-bold">{{ $s['label'] }} per day</h2>
                <span class="text-sm text-muted">{{ number_format($sTotal) }} total</span>
            </div>
            @if ($sTotal > 0)
                <div class="flex items-end gap-px h-36" role="img" aria-label="{{ $s['label'] }} per day, {{ number_format($sTotal) }} in total">
                    @foreach ($s['values'] as $day => $count)
                        <div class="flex-1 min-w-0 flex flex-col items-center justify-end group relative h-full" title="{{ \Illuminate\Support\Carbon::parse($day)->format('d M') }}: {{ number_format($count) }}">
                            <div class="w-full rounded-t {{ $s['color'] }} group-hover:opacity-100 opacity-90 transition" style="height: {{ $count > 0 ? max(3, $count / $sMax * 100) : 0 }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="flex gap-px mt-1" aria-hidden="true">
                    @foreach ($s['values'] as $day => $count)
                        <span class="flex-1 min-w-0 text-[9px] text-muted text-center overflow-visible whitespace-nowrap">{{ $loop->index % $labelEvery === 0 ? \Illuminate\Support\Carbon::parse($day)->format('d/m') : '' }}</span>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-muted py-8 text-center">No data in this period.</p>
            @endif
        </div>
    @endforeach
</div>

{{-- Traffic lists --}}
<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4 mb-5">
    @foreach ($lists as $list)
        @php $lMax = max(1, (int) ($list['data']->max() ?? 1)); @endphp
        <div class="card p-5">
            <h2 class="font-display font-bold mb-3 flex items-center gap-2"><i data-lucide="{{ $list['icon'] }}" class="w-4 h-4 text-brand"></i> {{ $list['title'] }}</h2>
            <div class="space-y-2.5">
                @forelse ($list['data'] as $key => $count)
                    @php $isHi = $list['highlight'] !== null && (string) $key === $list['highlight']; @endphp
                    <div class="{{ $isHi ? 'rounded-lg bg-brand/10 -mx-2 px-2 py-1' : '' }}">
                        <div class="flex justify-between gap-2 text-sm mb-1">
                            <span class="truncate {{ $isHi ? 'font-semibold text-brand-700' : '' }}" title="{{ $key }}">{{ $key !== '' && $key !== null ? $key : 'Direct / unknown' }}</span>
                            <span class="text-muted shrink-0">{{ number_format($count) }}</span>
                        </div>
                        <div class="h-1.5 rounded-full bg-slate-100"><div class="h-1.5 rounded-full {{ $isHi ? 'bg-brand' : 'bg-primary/70' }}" style="width: {{ $count / $lMax * 100 }}%"></div></div>
                    </div>
                @empty
                    <p class="text-sm text-muted">{{ $list['empty'] }}</p>
                @endforelse
            </div>
            @if ($list['hint'])<p class="text-[11px] text-muted mt-3">{{ $list['hint'] }}</p>@endif
        </div>
    @endforeach
</div>

<div class="grid gap-5 lg:grid-cols-2 mb-5">
    <div class="card p-5">
        <h2 class="font-display font-bold mb-3">Top pages</h2>
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100"><tr><th class="py-2 font-semibold">Path</th><th class="py-2 font-semibold text-right">Views</th></tr></thead>
            <tbody>
                @forelse ($topPages as $path => $count)
                    <tr class="border-b border-slate-50"><td class="py-2 pr-3 font-mono text-xs break-all">{{ $path ?: '/' }}</td><td class="py-2 text-right">{{ number_format($count) }}</td></tr>
                @empty
                    <tr><td colspan="2" class="py-6 text-center text-muted">No page views yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card p-5">
        <h2 class="font-display font-bold mb-3">Top searched destinations</h2>
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100"><tr><th class="py-2 font-semibold">Destination</th><th class="py-2 font-semibold">Category</th><th class="py-2 font-semibold text-right">Searches</th></tr></thead>
            <tbody>
                @forelse ($topDestinations as $row)
                    <tr class="border-b border-slate-50"><td class="py-2 pr-3">{{ $row->destination }}</td><td class="py-2 pr-3 text-muted">{{ $catLabel($row->category) }}</td><td class="py-2 text-right">{{ number_format((int) $row->c) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="py-6 text-center text-muted">No searches yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card p-5 mb-5">
    <h2 class="font-display font-bold mb-1">Provider performance</h2>
    <p class="text-xs text-muted mb-3">Margin = commission earned − cashback owed to users (excluding rejected cashback). Amounts in ₹.</p>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100">
                <tr>
                    <th class="py-2 pr-3 font-semibold">Provider</th>
                    <th class="py-2 pr-3 font-semibold">Cashback</th>
                    <th class="py-2 pr-3 font-semibold text-right">Clicks</th>
                    <th class="py-2 pr-3 font-semibold text-right">Conversions</th>
                    <th class="py-2 pr-3 font-semibold text-right">Conv. %</th>
                    <th class="py-2 pr-3 font-semibold text-right">Commission</th>
                    <th class="py-2 pr-3 font-semibold text-right">Cashback</th>
                    <th class="py-2 font-semibold text-right">Margin</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($providers as $row)
                    @php
                        $pc = (int) $row->clicks;
                        $conv = (int) $row->conversions;
                        $margin = (float) $row->commission - (float) $row->cashback;
                    @endphp
                    <tr class="border-b border-slate-50">
                        <td class="py-2 pr-3 font-medium">{{ $row->name ?? 'Unknown / deleted provider' }}</td>
                        <td class="py-2 pr-3">@if ($row->cashback_eligible)<span class="pill pill-cashback">Eligible</span>@else<span class="pill pill-muted">No</span>@endif</td>
                        <td class="py-2 pr-3 text-right">{{ number_format($pc) }}</td>
                        <td class="py-2 pr-3 text-right">{{ number_format($conv) }}</td>
                        <td class="py-2 pr-3 text-right">{{ $pc > 0 ? number_format($conv / $pc * 100, 1).'%' : '—' }}</td>
                        <td class="py-2 pr-3 text-right">{{ number_format((float) $row->commission, 0) }}</td>
                        <td class="py-2 pr-3 text-right">{{ number_format((float) $row->cashback, 0) }}</td>
                        <td class="py-2 text-right font-semibold {{ $margin < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($margin, 0) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-6 text-center text-muted">No partner clicks in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card p-5 mb-5">
    <div class="flex justify-between items-center mb-3">
        <h2 class="font-display font-bold">Sponsored listings (all time)</h2>
        @if (auth()->user()->hasPermission('sponsors.manage'))
            <a href="{{ route('admin.sponsors.listings') }}" class="text-sm text-primary hover:underline">Manage</a>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100">
                <tr><th class="py-2 pr-3 font-semibold">Listing</th><th class="py-2 pr-3 font-semibold">Status</th><th class="py-2 pr-3 font-semibold text-right">Impressions</th><th class="py-2 pr-3 font-semibold text-right">Clicks</th><th class="py-2 font-semibold text-right">CTR</th></tr>
            </thead>
            <tbody>
                @forelse ($sponsored as $l)
                    @php $imp = (int) $l->impressions; $clk = (int) $l->clicks; @endphp
                    <tr class="border-b border-slate-50">
                        <td class="py-2 pr-3">{{ $l->title }}</td>
                        <td class="py-2 pr-3"><span class="pill {{ $l->is_active ? 'pill-cashback' : 'pill-muted' }}">{{ $l->is_active ? 'Active' : 'Paused' }}</span></td>
                        <td class="py-2 pr-3 text-right">{{ number_format($imp) }}</td>
                        <td class="py-2 pr-3 text-right">{{ number_format($clk) }}</td>
                        <td class="py-2 text-right">{{ $imp > 0 ? number_format($clk / $imp * 100, 2).'%' : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-muted">No sponsored listings yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card p-5">
    <h2 class="font-display font-bold mb-3">Reports & exports</h2>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.analytics.export', ['days' => $days]) }}" class="btn btn-ghost text-sm"><i data-lucide="download" class="w-4 h-4"></i> Raw events CSV ({{ $days }} days)</a>
        <a href="{{ route('admin.reports.users') }}" class="btn btn-ghost text-sm"><i data-lucide="download" class="w-4 h-4"></i> Users CSV</a>
        <a href="{{ route('admin.reports.cashbacks') }}" class="btn btn-ghost text-sm"><i data-lucide="download" class="w-4 h-4"></i> Cashbacks CSV</a>
        <a href="{{ route('admin.reports.withdrawals') }}" class="btn btn-ghost text-sm"><i data-lucide="download" class="w-4 h-4"></i> Withdrawals CSV</a>
    </div>
</div>
@endsection
