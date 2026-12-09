@extends('layouts.dashboard')
@section('title', 'My trips')
@section('heading', 'My trips')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
    <p class="text-sm text-muted">Plans, budgets, checklists and booking references in one place. Free.</p>
    <div class="flex gap-2">
        <a href="{{ route('planner') }}" class="btn btn-primary text-sm"><i data-lucide="sparkles" class="w-4 h-4"></i> Plan with AI</a>
        <button type="button" class="btn btn-ghost text-sm border border-slate-200" onclick="document.getElementById('new-trip').showModal()"><i data-lucide="plus" class="w-4 h-4"></i> Blank trip</button>
    </div>
</div>

@if ($trips->count())
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($trips as $t)
            <a href="{{ route('dashboard.trips.show', $t) }}" class="card card-hover p-5 block">
                <div class="flex items-center justify-between gap-2">
                    <span class="pill {{ $t->source === 'ai' ? 'pill-brand' : 'pill-muted' }}">{{ $t->source === 'ai' ? 'AI plan' : 'Manual' }}</span>
                    @if ($t->share_slug)<span class="pill pill-muted"><i data-lucide="link" class="w-3 h-3"></i> Shared</span>@endif
                </div>
                <h3 class="mt-3 font-display font-bold text-lg leading-snug">{{ $t->title }}</h3>
                <p class="text-sm text-muted mt-1">
                    {{ $t->destination ?: 'No destination' }} · {{ $t->days_count }} {{ \Illuminate\Support\Str::plural('day', $t->days_count) }} · {{ $t->travellers }} {{ \Illuminate\Support\Str::plural('traveller', $t->travellers) }}
                </p>
                <p class="text-xs text-muted mt-2">
                    @if ($t->start_date){{ $t->start_date->format('d M Y') }} · @endif{{ $t->items_count }} items · updated {{ $t->updated_at->diffForHumans() }}
                </p>
            </a>
        @endforeach
    </div>
    <div class="mt-6">{{ $trips->links() }}</div>
@else
    <div class="card p-10 text-center">
        <div class="mx-auto w-14 h-14 grid place-items-center rounded-2xl bg-slate-100 text-muted mb-4"><i data-lucide="map" class="w-7 h-7"></i></div>
        <h3 class="font-display font-bold text-lg">No trips yet</h3>
        <p class="text-muted mt-1">Create a plan with the free AI planner or start a blank trip.</p>
        <a href="{{ route('planner') }}" class="btn btn-primary mt-4">Plan my first trip</a>
    </div>
@endif

<dialog id="new-trip" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-black/40">
    <form method="POST" action="{{ route('dashboard.trips.store') }}" class="p-6 space-y-4">
        @csrf
        <h2 class="font-display font-bold text-lg">New trip</h2>
        <div><label class="text-sm font-semibold">Title</label><input name="title" required maxlength="160" class="input mt-1" placeholder="Goa with friends"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="text-sm font-semibold">Destination</label><input name="destination" maxlength="120" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">From</label><input name="origin" maxlength="120" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">Start</label><input type="date" name="start_date" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">End</label><input type="date" name="end_date" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">Travellers</label><input type="number" name="travellers" min="1" max="50" value="1" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">Budget (₹)</label><input type="number" name="budget" min="0" class="input mt-1"></div>
        </div>
        <div class="flex justify-end gap-2">
            <button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="btn btn-primary">Create trip</button>
        </div>
    </form>
</dialog>
@endsection
