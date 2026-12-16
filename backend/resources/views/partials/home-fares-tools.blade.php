{{-- Home: fares for popular routes (connected fare APIs only), reference FX rates, free tools. --}}
@php
    $fareRoutes = collect($homeFares['routes'] ?? [])->filter(fn ($r) => count($r['offers']));
    $fx = $homeFares['fx'] ?? null;
    $popularTools = collect(['pnr-status', 'live-train-status', 'flight-price-comparison', 'hotel-price-comparison', 'currency-converter', 'trip-budget-calculator', 'packing-checklist', 'travel-expense-splitter'])
        ->map(fn ($s) => app(\App\Services\Tools\ToolRegistry::class)->get($s))->filter();
@endphp

@if ($fareRoutes->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex items-end justify-between gap-3 mb-5">
        <div>
            <h2 class="font-display text-2xl sm:text-3xl font-extrabold">Fares right now</h2>
            <p class="text-muted mt-1 text-sm">Recent fares found on partner sites for popular routes. Prices change often — check the live price before booking.</p>
        </div>
        <a href="{{ route('tools.show', 'flight-price-comparison') }}" class="btn btn-ghost text-sm shrink-0">Compare flights <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
    </div>
    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($fareRoutes as $r)
            @php $best = collect($r['offers'])->sortBy('price')->first(); @endphp
            <a href="{{ $best['go_url'] }}" target="_blank" rel="nofollow sponsored noopener" class="card card-hover p-4 flex items-center gap-4">
                <span class="w-11 h-11 rounded-xl grid place-items-center text-primary shrink-0" style="background:rgba(15,98,254,.08)"><i data-lucide="plane" class="w-5 h-5"></i></span>
                <span class="flex-1 min-w-0">
                    <span class="block font-semibold">{{ $r['label'] }}</span>
                    <span class="block text-xs text-muted truncate">{{ $best['attributes']['depart_time'] ?? '' }} · {{ $best['provider_name'] }}{{ isset($best['stops']) ? ' · '.($best['stops'] == 0 ? 'Non-stop' : $best['stops'].' stop') : '' }}</span>
                </span>
                <span class="text-right">
                    <span class="block text-[11px] text-muted">{{ ($best['attributes']['price_type'] ?? '') === 'cached' ? 'Recent fare' : 'Live price' }}</span>
                    <span class="block font-display text-xl font-extrabold">₹{{ number_format($best['price']) }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
@endif

<section class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex items-end justify-between gap-3 mb-5">
        <div>
            <h2 class="font-display text-2xl sm:text-3xl font-extrabold">Free travel tools</h2>
            <p class="text-muted mt-1 text-sm">PNR, train status, visa, currency, budget, packing and more — free, no sign-up.</p>
        </div>
        <a href="{{ route('tools.index') }}" class="btn btn-ghost text-sm shrink-0">All {{ count(config('tools.tools', [])) }} tools <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
    </div>
    <div class="grid gap-3 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($popularTools as $t)<x-tool-card :tool="$t" />@endforeach
    </div>

    @if ($fx && ! empty($fx['rates']))
        <a href="{{ route('tools.show', 'currency-converter') }}" class="card card-hover p-4 mt-5 flex flex-wrap items-center gap-x-6 gap-y-2">
            <span class="font-semibold flex items-center gap-2"><i data-lucide="arrow-left-right" class="w-4 h-4 text-brand"></i> Exchange rates</span>
            @foreach ($fx['rates'] as $code => $rate)
                @if ($rate > 0)<span class="text-sm"><span class="text-muted">1 {{ $code }}</span> <b>₹{{ number_format(1 / $rate, 2) }}</b></span>@endif
            @endforeach
            <span class="text-[11px] text-muted ml-auto">Reference rates · {{ $fx['date'] }}</span>
        </a>
    @endif
</section>
