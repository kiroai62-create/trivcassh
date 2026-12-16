@extends('layouts.app')

@section('content')
<section class="hero-aurora">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-8 pb-4">
        <nav class="text-xs text-muted" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Home</a> / <a href="{{ route('tools.index') }}">Free travel tools</a>@if ($group) / {{ $group['label'] }}@endif
        </nav>
        <div class="mt-3 flex items-start gap-4">
            <span class="w-12 h-12 rounded-2xl grid place-items-center text-white shrink-0" style="background:linear-gradient(150deg,#0F62FE,#00B8A9)"><i data-lucide="{{ $tool['icon'] }}" class="w-6 h-6"></i></span>
            <div>
                <h1 class="font-display text-2xl sm:text-4xl font-extrabold tracking-tight">{{ $tool['h1'] }}</h1>
                <p class="text-muted mt-1">{{ $tool['summary'] }} <span class="pill pill-cashback ml-1">Free</span></p>
            </div>
        </div>
    </div>
</section>

<div class="max-w-5xl mx-auto px-4 sm:px-6 pb-16 grid lg:grid-cols-[1fr_18rem] gap-6">
    <div class="min-w-0 space-y-6">
        @if (session('status'))
            <div class="rounded-xl bg-success/10 text-success text-sm p-3 flex gap-2"><i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i> {{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl bg-danger/10 text-danger text-sm p-3">{{ $errors->first() }}</div>
        @endif

        {{-- The working tool --}}
        <div class="card p-5 sm:p-6">
            @switch($tool['kind'])
                @case('partner')
                @case('data')
                    @include('tools.kinds.lookup')
                    @break
                @case('search')
                @case('packages')
                    @include('tools.kinds.search')
                    @break
                @case('calculator')
                    @include('tools.kinds.'.$tool['engine'])
                    @break
                @case('alerts')
                    @include('tools.kinds.alerts')
                    @break
                @case('photo')
                    @include('tools.kinds.photo')
                    @break
                @case('concierge')
                    @include('tools.kinds.concierge')
                    @break
                @case('planner')
                    <h2 class="font-display font-bold text-lg">Plan your trip with AI</h2>
                    <form method="GET" action="{{ route('planner') }}" class="mt-4 grid sm:grid-cols-[1fr_auto] gap-3">
                        <input name="destination" required maxlength="120" class="input" placeholder="Where to? e.g. Manali">
                        <button class="btn btn-primary justify-center"><i data-lucide="sparkles" class="w-4 h-4"></i> Start planning</button>
                    </form>
                    <p class="text-xs text-muted mt-3">Day-by-day plan, budget split and packing list. Save, edit, share and download as PDF — free.</p>
                    @break
                @case('organizer')
                    <h2 class="font-display font-bold text-lg">Keep every booking in one trip</h2>
                    <p class="text-sm text-muted mt-1">Add PNRs, flight and hotel booking numbers, expenses and checklists to a trip. We store text references only, never ticket or passport files.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('dashboard.trips.index') }}" class="btn btn-primary"><i data-lucide="folder-open" class="w-4 h-4"></i> Open my trips</a>
                        <a href="{{ route('planner') }}" class="btn btn-ghost border border-slate-200">Plan a new trip</a>
                    </div>
                    @break
                @default
                    <p class="text-muted">This tool is coming soon.</p>
            @endswitch
        </div>

        {{-- Quick answer (AEO) --}}
        <section class="card p-5 border-l-4" style="border-left-color:#00B8A9">
            <p class="text-[11px] font-bold uppercase tracking-wide text-brand">Quick answer</p>
            <p class="mt-1 leading-relaxed">{{ $tool['answer'] }}</p>
        </section>

        <section>
            <h2 class="font-display text-xl font-bold">How to use it</h2>
            <ol class="mt-3 space-y-2">
                @foreach ($tool['how_to'] as $i => $step)
                    <li class="flex gap-3"><span class="w-6 h-6 rounded-full bg-primary text-white text-xs font-bold grid place-items-center shrink-0">{{ $i + 1 }}</span><span>{{ $step }}</span></li>
                @endforeach
            </ol>
        </section>

        <section>
            <h2 class="font-display text-xl font-bold">Frequently asked questions</h2>
            <div class="mt-3 space-y-3">
                @foreach ($tool['faqs'] as $f)
                    <details class="card p-4">
                        <summary class="font-semibold cursor-pointer">{{ $f['q'] }}</summary>
                        <p class="text-muted text-sm mt-2">{{ $f['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <p class="text-xs text-muted flex gap-2"><i data-lucide="info" class="w-4 h-4 shrink-0"></i> {{ $tool['disclaimer'] }}</p>
    </div>

    <aside class="space-y-5 lg:sticky lg:top-20 self-start">
        @if (count($tool['official_sources']))
            <div class="card p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Official sources</p>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($tool['official_sources'] as $src)
                        <li><a href="{{ $src['url'] }}" target="_blank" rel="noopener nofollow" class="text-primary font-semibold inline-flex items-center gap-1">{{ $src['label'] }} <i data-lucide="external-link" class="w-3 h-3"></i></a></li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if (count($related))
            <div class="card p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-muted">Related tools</p>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($related as $r)
                        <li><a href="{{ route('tools.show', $r['slug']) }}" class="flex items-center gap-2 hover:text-primary"><i data-lucide="{{ $r['icon'] }}" class="w-4 h-4 text-brand"></i> {{ $r['name'] }}</a></li>
                    @endforeach
                </ul>
                <a href="{{ route('tools.index') }}" class="text-xs text-primary font-semibold mt-3 inline-block">All free tools →</a>
            </div>
        @endif
        <div class="card p-4" style="background:linear-gradient(120deg,rgba(15,98,254,.06),rgba(0,184,169,.08))">
            <p class="font-semibold">Planning a trip?</p>
            <p class="text-sm text-muted">Get a free day-by-day plan with budget and packing list.</p>
            <a href="{{ route('planner') }}" class="btn btn-primary text-sm mt-3 w-full justify-center"><i data-lucide="sparkles" class="w-4 h-4"></i> AI trip planner</a>
        </div>
    </aside>
</div>

@push('scripts')
<script>
    // Small JSON helper for the calculators (same API the mobile app uses).
    window.tcApi = async function (path, method = 'GET', body = null) {
        const opts = { method, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } };
        if (body) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
        const res = await fetch(@json(url('/api/v1')) + path, opts);
        const json = await res.json().catch(() => ({}));
        if (!res.ok) { throw new Error(json?.error?.message || 'Something went wrong. Please try again.'); }
        return json.data;
    };
    window.tcMoney = (n, cur = 'INR') => {
        try { return new Intl.NumberFormat('en-IN', { style: 'currency', currency: cur, maximumFractionDigits: 2 }).format(n); }
        catch (e) { return cur + ' ' + Number(n).toLocaleString('en-IN'); }
    };
</script>
@endpush
@endsection
