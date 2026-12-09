@extends('layouts.app')

@section('content')
<div class="bg-white border-b border-slate-100">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-5">
        <x-search-widget :categories="$categories" :active="$query->category" />
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8"
     x-data="{ sort: '{{ $query->sort }}' }">
    <div class="flex flex-col lg:flex-row gap-6">

        {{-- ===== FILTERS ===== --}}
        <aside class="lg:w-72 shrink-0">
            <form method="GET" action="{{ route('search') }}" class="card p-5 space-y-5 lg:sticky lg:top-20">
                <input type="hidden" name="category" value="{{ $query->category }}">
                <input type="hidden" name="destination" value="{{ $query->destination }}">
                <input type="hidden" name="origin" value="{{ $query->origin }}">

                <div class="flex items-center justify-between">
                    <h3 class="font-display font-bold">Filters</h3>
                    <a href="{{ route('search', ['category' => $query->category]) }}" class="text-xs text-primary font-semibold">Clear</a>
                </div>

                <div>
                    <label class="text-sm font-semibold">Max price</label>
                    <input type="number" name="filters[price_max]" class="input mt-1" placeholder="e.g. 8000" value="{{ request('filters.price_max') }}">
                </div>

                <div>
                    <label class="text-sm font-semibold">Min rating</label>
                    <select name="filters[rating]" class="input mt-1">
                        <option value="">Any</option>
                        @foreach ([4.5, 4, 3.5, 3] as $r)
                            <option value="{{ $r }}" @selected(request('filters.rating') == $r)>{{ $r }}+</option>
                        @endforeach
                    </select>
                </div>

                @if ($query->category === 'flights')
                    <div>
                        <label class="text-sm font-semibold">Max stops</label>
                        <select name="filters[max_stops]" class="input mt-1">
                            <option value="">Any</option>
                            <option value="0" @selected(request('filters.max_stops')==='0')>Non-stop</option>
                            <option value="1" @selected(request('filters.max_stops')==='1')>1 stop</option>
                        </select>
                    </div>
                @endif

                <input type="hidden" name="sort" :value="sort">
                <button class="btn btn-primary w-full justify-center">Apply filters</button>
            </form>
        </aside>

        {{-- ===== RESULTS ===== --}}
        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <div>
                    <h1 class="font-display text-xl font-extrabold">
                        {{ $categories[$query->category]['label'] ?? 'Results' }}
                        @if ($query->destination) <span class="text-muted font-normal">in {{ $query->destination }}</span> @endif
                    </h1>
                    <p class="text-xs text-muted mt-0.5">
                        {{ $meta['count'] }} live {{ \Illuminate\Support\Str::plural('price', $meta['count']) }} · {{ $meta['partner_count'] ?? 0 }} partner {{ \Illuminate\Support\Str::plural('site', $meta['partner_count'] ?? 0) }}
                        @if (($meta['best_cashback'] ?? 0) > 0) · up to ₹{{ number_format($meta['best_cashback']) }} cashback @endif
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="text-sm text-muted">Sort</span>
                    <select x-model="sort" class="input py-2 w-44" data-sort-select>
                        <option value="best_value">Best value</option>
                        <option value="lowest_price">Lowest price</option>
                        <option value="highest_cashback">Highest cashback</option>
                        <option value="highest_rating">Highest rating</option>
                    </select>
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-100 p-3 text-xs text-muted flex gap-2 mb-5">
                <i data-lucide="info" class="w-4 h-4 shrink-0 text-primary"></i>
                <span>{{ $meta['disclaimer'] ?? '' }} <a href="{{ route('affiliate-disclosure') }}" class="text-primary font-semibold">How we earn</a></span>
            </div>

            @if (count($offers))
                <h2 class="font-display font-bold mb-3 flex items-center gap-2"><i data-lucide="zap" class="w-4 h-4 text-brand"></i> Live prices</h2>
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3 mb-8">
                    @foreach ($offers as $offer)
                        <x-offer-card :offer="$offer" />
                    @endforeach
                </div>
            @endif

            @if (count($sponsored))
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3 mb-8">
                    @foreach ($sponsored as $item)
                        <x-sponsored-card :item="$item" />
                    @endforeach
                </div>
            @endif

            @if (count($partners))
                <h2 class="font-display font-bold mb-1">Check price on partner sites</h2>
                <p class="text-sm text-muted mb-3">Opens the partner's own search{{ $query->destination ? ' for '.$query->destination : '' }}{{ $query->departDate ? ' on '.\Illuminate\Support\Carbon::parse($query->departDate)->format('d M') : '' }}. You book and pay there.</p>
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($partners as $link)
                        <x-partner-link-card :link="$link" />
                    @endforeach
                </div>
            @endif

            @if (! count($offers) && ! count($partners))
                <div class="card p-12 text-center">
                    <div class="mx-auto w-14 h-14 grid place-items-center rounded-2xl bg-slate-100 text-muted mb-4">
                        <i data-lucide="search-x" class="w-7 h-7"></i>
                    </div>
                    <h3 class="font-display font-bold text-lg">No partners for this search yet</h3>
                    <p class="text-muted mt-1">Try another category or destination, or <a href="{{ route('planner') }}" class="text-primary font-semibold">plan the trip with AI</a>.</p>
                </div>
            @endif

            <div class="card p-5 mt-8 flex flex-col sm:flex-row items-start sm:items-center gap-4" style="background:linear-gradient(120deg,rgba(15,98,254,.06),rgba(0,184,169,.08))">
                <span class="w-11 h-11 rounded-2xl grid place-items-center text-white shrink-0" style="background:linear-gradient(150deg,#0F62FE,#00B8A9)"><i data-lucide="sparkles" class="w-5 h-5"></i></span>
                <div class="flex-1">
                    <p class="font-semibold">Planning the whole trip{{ $query->destination ? ' to '.$query->destination : '' }}?</p>
                    <p class="text-sm text-muted">Get a free day-by-day plan with budget and packing list.</p>
                </div>
                <a href="{{ route('planner', array_filter(['destination' => $query->destination])) }}" class="btn btn-primary text-sm">Open trip planner</a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Preserve current query while changing sort.
    function updateSort(sort) {
        const u = new URL(window.location.href);
        u.searchParams.set('sort', sort);
        return u.toString();
    }
    document.querySelectorAll('[data-sort-select]').forEach(el => {
        el.addEventListener('change', () => window.location.assign(updateSort(el.value)));
    });
</script>
@endpush
@endsection
