@extends('layouts.app')

@section('content')
@php $cur = $trip['currency'] === 'INR' ? '₹' : $trip['currency'].' '; @endphp
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
    <span class="pill pill-brand"><i data-lucide="share-2" class="w-3.5 h-3.5"></i> Shared trip plan</span>
    <h1 class="mt-3 font-display text-3xl font-extrabold">{{ $trip['title'] }}</h1>
    <p class="text-muted mt-1">{{ $trip['destination'] }} · {{ $trip['days_count'] }} days · {{ $trip['travellers'] }} travellers
        @if ($trip['start_date']) · from {{ \Illuminate\Support\Carbon::parse($trip['start_date'])->format('d M Y') }}@endif</p>
    <div class="mt-4 flex flex-wrap gap-2">
        <a href="{{ route('trips.public.pdf', $slug) }}" class="btn btn-primary text-sm"><i data-lucide="file-down" class="w-4 h-4"></i> Download PDF</a>
        <a href="{{ route('planner', ['destination' => $trip['destination']]) }}" class="btn btn-ghost text-sm border border-slate-200"><i data-lucide="sparkles" class="w-4 h-4"></i> Plan your own trip free</a>
    </div>

    <div class="mt-6 space-y-4">
        @foreach ($trip['days'] as $day)
            <section class="card p-5">
                <h2 class="font-display font-bold">Day {{ $day['day'] }} · {{ $day['title'] }}</h2>
                <ol class="mt-3 space-y-3">
                    @forelse ($day['items'] as $item)
                        <li class="flex gap-3">
                            @include('planner._item-icon', ['type' => $item['type']])
                            <div>
                                <p class="font-semibold">@if ($item['time'])<span class="text-muted font-normal mr-1">{{ $item['time'] }}</span>@endif{{ $item['title'] }}</p>
                                @if ($item['location'])<p class="text-xs text-muted">{{ $item['location'] }}</p>@endif
                                @if ($item['notes'])<p class="text-sm text-muted">{{ $item['notes'] }}</p>@endif
                                @if ($item['est_cost'] !== null)<p class="text-xs"><span class="text-muted">Estimated</span> {{ $cur }}{{ number_format($item['est_cost']) }}</p>@endif
                                @if ($item['options_url'])<a href="{{ $item['options_url'] }}" class="text-xs text-primary font-semibold">Compare options</a>@endif
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-muted">Free day.</li>
                    @endforelse
                </ol>
            </section>
        @endforeach
    </div>
    <p class="mt-6 text-xs text-muted">Costs are estimates. Made with the free {{ config('tripcash.brand') }} trip planner. {{ config('tripcash.brand') }} does not sell travel; bookings happen on partner sites.</p>
</div>
@endsection
