@extends('layouts.app')

@section('content')
@php
    $v = fn ($k, $d = null) => old($k, $old[$k] ?? request($k, $d));
    $interests = ['Beaches', 'Culture & history', 'Food', 'Nature & hikes', 'Adventure', 'Nightlife', 'Shopping', 'Family & kids', 'Temples & spiritual', 'Photography', 'Relaxation', 'Budget travel'];
    $chosen = (array) $v('interests', []);
@endphp
<section class="hero-aurora">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 pb-6 text-center">
        <span class="pill pill-brand fade-up"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i> Free · No sign-up needed to try</span>
        <h1 class="fade-up-2 mt-4 font-display text-3xl sm:text-5xl font-extrabold tracking-tight">Free AI trip planner</h1>
        <p class="fade-up-3 mt-3 text-muted text-lg max-w-2xl mx-auto">Tell us where, how long and your budget. Get a day-by-day plan, a budget split and a packing list — then book each part on the partner site you choose.</p>
    </div>
</section>

<div class="max-w-5xl mx-auto px-4 sm:px-6 pb-16 -mt-2">
    <form method="POST" action="{{ route('planner.generate') }}" class="card p-5 sm:p-7 space-y-5"
          x-data="{ loading: false }" @submit="loading = true">
        @csrf
        @if ($errors->any())
            <div class="rounded-xl bg-danger/10 text-danger text-sm p-3">{{ $errors->first() }}</div>
        @endif

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="text-sm font-semibold" for="destination">Where are you going?</label>
                @include('partials.city-input', ['name' => 'destination', 'placeholder' => 'e.g. Goa, Manali, Jaipur', 'icon' => 'map-pin', 'value' => $v('destination')])
            </div>
            <div>
                <label class="text-sm font-semibold" for="origin">Starting from <span class="text-muted font-normal">(optional)</span></label>
                @include('partials.city-input', ['name' => 'origin', 'placeholder' => 'e.g. Delhi', 'icon' => 'home', 'value' => $v('origin')])
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <label class="text-sm font-semibold" for="start_date">Start date</label>
                <input id="start_date" type="date" name="start_date" min="{{ now()->toDateString() }}" value="{{ $v('start_date') }}" class="input mt-1">
            </div>
            <div>
                <label class="text-sm font-semibold" for="days">Days</label>
                <input id="days" type="number" name="days" min="1" max="{{ config('tripcash.planner.max_days', 14) }}" value="{{ $v('days', 3) }}" class="input mt-1" required>
            </div>
            <div>
                <label class="text-sm font-semibold" for="travellers">Travellers</label>
                <input id="travellers" type="number" name="travellers" min="1" max="20" value="{{ $v('travellers', 2) }}" class="input mt-1" required>
            </div>
            <div>
                <label class="text-sm font-semibold" for="budget">Total budget (₹)</label>
                <input id="budget" type="number" name="budget" min="500" step="500" value="{{ $v('budget', 30000) }}" class="input mt-1" required>
                <input type="hidden" name="currency" value="INR">
            </div>
        </div>

        <div>
            <p class="text-sm font-semibold">What do you enjoy?</p>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($interests as $i)
                    <label class="cursor-pointer">
                        <input type="checkbox" name="interests[]" value="{{ $i }}" class="peer sr-only" @checked(in_array($i, $chosen, true))>
                        <span class="pill pill-muted peer-checked:bg-primary peer-checked:text-white transition">{{ $i }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <p class="text-sm font-semibold">Pace</p>
                <div class="segmented mt-2 flex gap-2">
                    @foreach (['relaxed' => 'Relaxed', 'balanced' => 'Balanced', 'packed' => 'Packed'] as $k => $label)
                        <label class="flex-1 cursor-pointer">
                            <input type="radio" name="pace" value="{{ $k }}" class="peer sr-only" @checked($v('pace', 'balanced') === $k)>
                            <span class="block text-center rounded-xl border border-slate-200 py-2 text-sm font-semibold peer-checked:border-primary peer-checked:text-primary peer-checked:bg-primary/5">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="text-sm font-semibold" for="notes">Anything else? <span class="text-muted font-normal">(optional)</span></label>
                <input id="notes" name="notes" maxlength="500" value="{{ $v('notes') }}" class="input mt-1" placeholder="Vegetarian food, elderly parents, no long drives…">
            </div>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3 pt-1">
            <button class="btn btn-primary text-base px-7 py-3 justify-center" :disabled="loading">
                <template x-if="!loading"><span class="inline-flex items-center gap-2"><i data-lucide="sparkles" class="w-4 h-4"></i> Create my plan</span></template>
                <template x-if="loading"><span>Planning your trip… (up to 30 seconds)</span></template>
            </button>
            <p class="text-xs text-muted">AI suggestions with estimated costs. You check prices and book on partner sites.</p>
        </div>
    </form>

    <section class="mt-12">
        <h2 class="font-display text-2xl font-extrabold">Questions about the trip planner</h2>
        <div class="mt-4 space-y-3">
            @foreach ($faqs as $f)
                <details class="card p-4 group">
                    <summary class="font-semibold cursor-pointer list-none flex justify-between items-center">{{ $f['q'] }} <i data-lucide="chevron-down" class="w-4 h-4 text-muted"></i></summary>
                    <p class="text-muted text-sm mt-2">{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
</div>
@endsection
