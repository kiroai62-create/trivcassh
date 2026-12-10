@extends('layouts.app')

@section('content')
@php $cur = ($draft['currency'] ?? 'INR') === 'INR' ? '₹' : $draft['currency'].' '; @endphp
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
    <a href="{{ route('planner') }}" class="text-sm text-muted inline-flex items-center gap-1"><i data-lucide="arrow-left" class="w-4 h-4"></i> Change details</a>

    <div class="mt-3 flex flex-col lg:flex-row gap-6">
        <div class="flex-1 min-w-0">
            <span class="pill pill-brand"><i data-lucide="sparkles" class="w-3.5 h-3.5"></i> AI draft · not saved yet</span>
            <h1 class="mt-3 font-display text-3xl font-extrabold">{{ $draft['title'] }}</h1>
            @if (! empty($draft['summary']))<p class="mt-2 text-muted">{{ $draft['summary'] }}</p>@endif
            <p class="mt-3 text-xs text-muted flex gap-2 rounded-xl bg-warning/10 p-3"><i data-lucide="alert-triangle" class="w-4 h-4 text-warning shrink-0"></i> {{ $draft['disclaimer'] }}</p>

            <div class="mt-6 space-y-5">
                @foreach ($draft['days'] as $day)
                    <div class="card p-5">
                        <div class="flex items-baseline justify-between gap-3">
                            <h2 class="font-display font-bold text-lg">Day {{ $day['day'] }} · {{ $day['title'] }}</h2>
                            @if ($day['date'])<span class="text-xs text-muted">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, d M') }}</span>@endif
                        </div>
                        <ol class="mt-4 space-y-3">
                            @foreach ($day['items'] as $item)
                                <li class="flex gap-3">
                                    @include('planner._item-icon', ['type' => $item['type']])
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold">@if ($item['time'])<span class="text-muted font-normal mr-1">{{ $item['time'] }}</span>@endif{{ $item['title'] }}</p>
                                        @if ($item['location'])<p class="text-xs text-muted flex items-center gap-1"><i data-lucide="map-pin" class="w-3 h-3"></i> {{ $item['location'] }}</p>@endif
                                        @if ($item['notes'])<p class="text-sm text-muted mt-0.5">{{ $item['notes'] }}</p>@endif
                                        @if ($item['est_cost'] !== null)<p class="text-xs mt-0.5"><span class="text-muted">Estimated</span> {{ $cur }}{{ number_format($item['est_cost']) }}</p>@endif
                                        @if (! empty($item['options']['partners']))
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                @foreach ($item['options']['partners'] as $p)
                                                    <a href="{{ $p['go_url'] }}" target="_blank" rel="nofollow sponsored noopener" class="pill {{ $p['cashback_eligible'] ? 'pill-cashback' : 'pill-muted' }} hover:opacity-80">
                                                        {{ $p['provider_name'] }}@if ($p['cashback_eligible']) · cashback @endif <i data-lucide="arrow-up-right" class="w-3 h-3"></i>
                                                    </a>
                                                @endforeach
                                                @if (! empty($item['options_url']))<a href="{{ $item['options_url'] }}" class="pill pill-brand">Compare all</a>@endif
                                            </div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                @endforeach
            </div>
        </div>

        <aside class="lg:w-80 shrink-0 space-y-5">
            <div class="card p-5 lg:sticky lg:top-20">
                <h2 class="font-display font-bold">Budget</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Your budget</dt><dd class="font-semibold">{{ $cur }}{{ number_format($draft['budget']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Estimated plan cost</dt><dd class="font-semibold">{{ $cur }}{{ number_format($draft['totals']['estimated']) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Left over (est.)</dt><dd class="font-semibold {{ $draft['totals']['remaining'] < 0 ? 'text-danger' : 'text-success' }}">{{ $cur }}{{ number_format($draft['totals']['remaining']) }}</dd></div>
                </dl>
                @if (array_filter($draft['budget_breakdown'] ?? []))
                    <div class="mt-4 space-y-1.5 text-xs">
                        @foreach ($draft['budget_breakdown'] as $k => $amt)
                            @if ($amt > 0)<div class="flex justify-between"><span class="capitalize text-muted">{{ $k }}</span><span>{{ $cur }}{{ number_format($amt) }}</span></div>@endif
                        @endforeach
                    </div>
                @endif
                <form method="POST" action="{{ route('planner.save') }}" class="mt-5">
                    @csrf
                    <button class="btn btn-primary w-full justify-center"><i data-lucide="bookmark" class="w-4 h-4"></i> {{ auth()->check() ? 'Save trip' : 'Sign in free & save' }}</button>
                </form>
                <p class="text-xs text-muted mt-2">After saving you can edit every item, track expenses and download a free PDF.</p>
            </div>

            @if (! empty($draft['checklist']))
                <div class="card p-5">
                    <h2 class="font-display font-bold">Packing & essentials</h2>
                    <ul class="mt-3 space-y-1.5 text-sm">
                        @foreach ($draft['checklist'] as $c)
                            <li class="flex gap-2"><i data-lucide="{{ $c['kind'] === 'essential' ? 'shield-check' : 'check' }}" class="w-4 h-4 text-brand shrink-0 mt-0.5"></i> {{ $c['title'] }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if (! empty($draft['tips']))
                <div class="card p-5">
                    <h2 class="font-display font-bold">Tips</h2>
                    <ul class="mt-3 space-y-2 text-sm text-muted list-disc pl-4">
                        @foreach ($draft['tips'] as $t)<li>{{ $t }}</li>@endforeach
                    </ul>
                </div>
            @endif

            @foreach ($draft['sponsored'] ?? [] as $item)
                <x-sponsored-card :item="$item" />
            @endforeach
        </aside>
    </div>
</div>
@endsection
