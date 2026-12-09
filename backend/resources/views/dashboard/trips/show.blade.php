@extends('layouts.dashboard')
@section('title', $data['title'])
@section('heading', 'Trip')

@section('content')
@php
    $cur = $data['currency'] === 'INR' ? '₹' : $data['currency'].' ';
    $types = ['activity' => 'Activity', 'stay' => 'Stay', 'transport' => 'Transport', 'food' => 'Food', 'note' => 'Note'];
    $statuses = ['none' => 'Not booked', 'planned' => 'Planned', 'booked' => 'Booked', 'cancelled' => 'Cancelled'];
    $categories = config('tripcash.categories');
    $bookedItems = collect($data['days'])->flatMap(fn ($d) => $d['items'])->filter(fn ($i) => $i['booking_ref'] || in_array($i['booking_status'], ['planned', 'booked', 'cancelled'], true));
@endphp

@if ($errors->any())
    <div class="mb-4 rounded-xl bg-danger/10 text-danger text-sm p-3">{{ $errors->first() }}</div>
@endif

{{-- Header --}}
<div class="card p-5 sm:p-6">
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('dashboard.trips.index') }}" class="text-xs text-muted inline-flex items-center gap-1"><i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> All trips</a>
            <h1 class="mt-1 font-display text-2xl font-extrabold">{{ $data['title'] }}</h1>
            <p class="text-sm text-muted mt-1">
                {{ $data['destination'] ?: 'No destination' }}@if ($data['origin']) · from {{ $data['origin'] }}@endif
                · {{ $data['days_count'] }} {{ \Illuminate\Support\Str::plural('day', $data['days_count']) }}
                · {{ $data['travellers'] }} {{ \Illuminate\Support\Str::plural('traveller', $data['travellers']) }}
                @if ($data['start_date']) · {{ \Illuminate\Support\Carbon::parse($data['start_date'])->format('d M Y') }}@endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('dashboard.trips.pdf', $trip) }}" class="btn btn-primary text-sm"><i data-lucide="file-down" class="w-4 h-4"></i> PDF (free)</a>
            <form method="POST" action="{{ route('dashboard.trips.share', $trip) }}">
                @csrf <input type="hidden" name="enabled" value="{{ $data['share_url'] ? 0 : 1 }}">
                <button class="btn btn-ghost text-sm border border-slate-200"><i data-lucide="{{ $data['share_url'] ? 'link-2-off' : 'share-2' }}" class="w-4 h-4"></i> {{ $data['share_url'] ? 'Stop sharing' : 'Share link' }}</button>
            </form>
            <button type="button" class="btn btn-ghost text-sm border border-slate-200" onclick="document.getElementById('edit-trip').showModal()"><i data-lucide="pencil" class="w-4 h-4"></i> Edit</button>
            <form method="POST" action="{{ route('dashboard.trips.destroy', $trip) }}" onsubmit="return confirm('Delete this trip permanently?')">
                @csrf @method('DELETE')
                <button class="btn btn-ghost text-sm text-danger"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
            </form>
        </div>
    </div>
    @if ($data['share_url'])
        <div class="mt-4 flex items-center gap-2 rounded-xl bg-slate-50 p-3 text-sm" x-data="{ copied: false }">
            <i data-lucide="link" class="w-4 h-4 text-brand"></i>
            <input readonly value="{{ $data['share_url'] }}" class="flex-1 bg-transparent outline-none text-xs sm:text-sm" aria-label="Share link">
            <button type="button" class="text-primary font-semibold text-xs" @click="navigator.clipboard.writeText('{{ $data['share_url'] }}'); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy'"></button>
        </div>
    @endif

    <div class="mt-5 grid grid-cols-3 gap-3 text-center">
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-muted">Budget</p><p class="font-display font-bold">{{ $data['budget'] !== null ? $cur.number_format($data['budget']) : '—' }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-muted">Estimated</p><p class="font-display font-bold">{{ $cur }}{{ number_format($data['totals']['estimated']) }}</p></div>
        <div class="rounded-xl bg-slate-50 p-3"><p class="text-xs text-muted">Spent</p><p class="font-display font-bold">{{ $cur }}{{ number_format($data['totals']['spent']) }}</p></div>
    </div>
</div>

{{-- Tabs --}}
<nav class="mt-5 flex gap-1 overflow-x-auto no-scrollbar" aria-label="Trip sections">
    @foreach (['itinerary' => ['Itinerary', 'list-ordered'], 'budget' => ['Budget', 'wallet'], 'checklist' => ['Checklist', 'check-square'], 'bookings' => ['Bookings', 'ticket']] as $key => [$label, $icon])
        <a href="{{ route('dashboard.trips.show', [$trip, 'tab' => $key]) }}"
           class="px-4 py-2.5 rounded-xl text-sm font-semibold flex items-center gap-2 whitespace-nowrap {{ $tab === $key ? 'bg-ink text-white' : 'text-muted hover:bg-slate-100' }}">
            <i data-lucide="{{ $icon }}" class="w-4 h-4"></i> {{ $label }}
        </a>
    @endforeach
</nav>

<div class="mt-4">
@if ($tab === 'itinerary')
    @foreach ($data['days'] as $day)
        <section class="card p-5 mb-4">
            <div class="flex items-baseline justify-between gap-2">
                <h2 class="font-display font-bold">Day {{ $day['day'] }} · {{ $day['title'] }}</h2>
                @if ($day['date'])<span class="text-xs text-muted">{{ \Illuminate\Support\Carbon::parse($day['date'])->format('D, d M') }}</span>@endif
            </div>

            <ol class="mt-3 divide-y divide-slate-100">
                @forelse ($day['items'] as $item)
                    <li class="py-3">
                        <details>
                            <summary class="flex gap-3 cursor-pointer list-none">
                                @include('planner._item-icon', ['type' => $item['type']])
                                <span class="min-w-0 flex-1">
                                    <span class="block font-semibold">@if ($item['time'])<span class="text-muted font-normal mr-1">{{ $item['time'] }}</span>@endif{{ $item['title'] }}</span>
                                    @if ($item['location'])<span class="block text-xs text-muted">{{ $item['location'] }}</span>@endif
                                    <span class="flex flex-wrap gap-1.5 mt-1">
                                        @if ($item['est_cost'] !== null)<span class="pill pill-muted">Est. {{ $cur }}{{ number_format($item['est_cost']) }}</span>@endif
                                        @if ($item['booking_status'] !== 'none')<span class="pill {{ $item['booking_status'] === 'booked' ? 'pill-cashback' : 'pill-muted' }}">{{ $statuses[$item['booking_status']] }}</span>@endif
                                        @if ($item['options_url'])<a href="{{ $item['options_url'] }}" class="pill pill-brand" onclick="event.stopPropagation()">Compare options</a>@endif
                                    </span>
                                </span>
                                <i data-lucide="chevron-down" class="w-4 h-4 text-muted shrink-0"></i>
                            </summary>
                            @if ($item['notes'])<p class="text-sm text-muted mt-2 ml-12">{{ $item['notes'] }}</p>@endif
                            @include('dashboard.trips._item-form', ['action' => route('dashboard.trips.items.update', [$trip, $item['id']]), 'method' => 'PUT', 'item' => $item, 'day' => $day['day']])
                            <form method="POST" action="{{ route('dashboard.trips.items.destroy', [$trip, $item['id']]) }}" class="ml-12 mt-2" onsubmit="return confirm('Remove this item?')">
                                @csrf @method('DELETE')
                                <button class="text-xs text-danger font-semibold">Remove item</button>
                            </form>
                        </details>
                    </li>
                @empty
                    <li class="py-3 text-sm text-muted">Nothing planned for this day yet.</li>
                @endforelse
            </ol>

            <details class="mt-3">
                <summary class="text-sm font-semibold text-primary cursor-pointer">+ Add to day {{ $day['day'] }}</summary>
                @include('dashboard.trips._item-form', ['action' => route('dashboard.trips.items.store', $trip), 'method' => 'POST', 'item' => null, 'day' => $day['day']])
            </details>
        </section>
    @endforeach

    @if (! empty($data['tips']))
        <section class="card p-5">
            <h2 class="font-display font-bold">Tips</h2>
            <ul class="mt-2 list-disc pl-5 text-sm text-muted space-y-1">@foreach ($data['tips'] as $t)<li>{{ $t }}</li>@endforeach</ul>
        </section>
    @endif

@elseif ($tab === 'budget')
    <div class="grid lg:grid-cols-3 gap-4">
        <section class="card p-5 lg:col-span-2">
            <h2 class="font-display font-bold">Expenses</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @forelse ($data['expenses'] as $e)
                    <li class="py-2.5 flex items-center gap-3 text-sm">
                        <span class="pill pill-muted capitalize">{{ $e['category'] }}</span>
                        <span class="flex-1 min-w-0 truncate">{{ $e['title'] }}</span>
                        @if ($e['spent_on'])<span class="text-xs text-muted">{{ \Illuminate\Support\Carbon::parse($e['spent_on'])->format('d M') }}</span>@endif
                        <span class="font-semibold">{{ $cur }}{{ number_format($e['amount'], 2) }}</span>
                        <form method="POST" action="{{ route('dashboard.trips.expenses.destroy', [$trip, $e['id']]) }}">@csrf @method('DELETE')<button class="text-muted hover:text-danger" aria-label="Delete expense"><i data-lucide="x" class="w-4 h-4"></i></button></form>
                    </li>
                @empty
                    <li class="py-3 text-sm text-muted">No expenses yet. Add what you spend to stay on budget.</li>
                @endforelse
            </ul>
        </section>
        <section class="card p-5">
            <h2 class="font-display font-bold">Add expense</h2>
            <form method="POST" action="{{ route('dashboard.trips.expenses.store', $trip) }}" class="mt-3 space-y-3">
                @csrf
                <input name="title" required maxlength="160" class="input" placeholder="Dinner at the shack">
                <div class="grid grid-cols-2 gap-2">
                    <input type="number" name="amount" required min="0" step="0.01" class="input" placeholder="Amount">
                    <select name="category" class="input">
                        @foreach (\App\Models\TripExpense::CATEGORIES as $c)<option value="{{ $c }}">{{ ucfirst($c) }}</option>@endforeach
                    </select>
                </div>
                <input type="date" name="spent_on" class="input">
                <button class="btn btn-primary w-full justify-center">Add</button>
            </form>
            <dl class="mt-5 text-sm space-y-1.5">
                <div class="flex justify-between"><dt class="text-muted">Spent</dt><dd class="font-semibold">{{ $cur }}{{ number_format($data['totals']['spent'], 2) }}</dd></div>
                @if ($data['totals']['remaining'] !== null)
                    <div class="flex justify-between"><dt class="text-muted">Remaining</dt><dd class="font-semibold {{ $data['totals']['remaining'] < 0 ? 'text-danger' : 'text-success' }}">{{ $cur }}{{ number_format($data['totals']['remaining'], 2) }}</dd></div>
                @endif
            </dl>
        </section>
    </div>

@elseif ($tab === 'checklist')
    <div class="grid lg:grid-cols-2 gap-4">
        @foreach (['packing' => 'Packing list', 'essential' => 'Essentials & documents'] as $kind => $label)
            <section class="card p-5">
                <h2 class="font-display font-bold">{{ $label }}</h2>
                <ul class="mt-3 space-y-1">
                    @forelse (collect($data['checklist'])->where('kind', $kind) as $c)
                        <li class="flex items-center gap-3 text-sm">
                            <form method="POST" action="{{ route('dashboard.trips.checklist.toggle', [$trip, $c['id']]) }}">
                                @csrf @method('PUT')
                                <button class="w-5 h-5 rounded border grid place-items-center {{ $c['checked'] ? 'bg-brand border-brand text-white' : 'border-slate-300' }}" aria-label="Toggle {{ $c['title'] }}">@if ($c['checked'])<i data-lucide="check" class="w-3.5 h-3.5"></i>@endif</button>
                            </form>
                            <span class="flex-1 {{ $c['checked'] ? 'line-through text-muted' : '' }}">{{ $c['title'] }}</span>
                            <form method="POST" action="{{ route('dashboard.trips.checklist.destroy', [$trip, $c['id']]) }}">@csrf @method('DELETE')<button class="text-muted hover:text-danger" aria-label="Remove"><i data-lucide="x" class="w-4 h-4"></i></button></form>
                        </li>
                    @empty
                        <li class="text-sm text-muted">Nothing here yet.</li>
                    @endforelse
                </ul>
                <form method="POST" action="{{ route('dashboard.trips.checklist.store', $trip) }}" class="mt-3 flex gap-2">
                    @csrf <input type="hidden" name="kind" value="{{ $kind }}">
                    <input name="title" required maxlength="200" class="input" placeholder="{{ $kind === 'packing' ? 'Sunscreen' : 'ID proof for hotel check-in' }}">
                    <button class="btn btn-primary">Add</button>
                </form>
            </section>
        @endforeach
    </div>

@else
    <section class="card p-5">
        <h2 class="font-display font-bold">Bookings in this trip</h2>
        <p class="text-sm text-muted mt-1">Add the partner and booking reference (PNR / booking id) to any itinerary item. We never store ticket files.</p>
        <ul class="mt-4 divide-y divide-slate-100">
            @forelse ($bookedItems as $i)
                <li class="py-3 flex flex-wrap items-center gap-3 text-sm">
                    @include('planner._item-icon', ['type' => $i['type']])
                    <span class="flex-1 min-w-0"><span class="font-semibold">{{ $i['title'] }}</span> <span class="text-muted">· Day {{ $i['day'] }}</span></span>
                    @if ($i['booking_provider'])<span class="pill pill-muted">{{ $i['booking_provider'] }}</span>@endif
                    @if ($i['booking_ref'])<span class="font-mono text-xs bg-slate-100 rounded px-2 py-1">{{ $i['booking_ref'] }}</span>@endif
                    <span class="pill {{ $i['booking_status'] === 'booked' ? 'pill-cashback' : 'pill-muted' }}">{{ $statuses[$i['booking_status']] }}</span>
                </li>
            @empty
                <li class="py-3 text-sm text-muted">No bookings recorded yet. Open an itinerary item and add its booking details.</li>
            @endforelse
        </ul>
        <a href="{{ route('dashboard.bookings') }}" class="text-sm text-primary font-semibold inline-flex items-center gap-1 mt-4">Cashback-tracked bookings <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
    </section>
@endif
</div>

<dialog id="edit-trip" class="rounded-2xl p-0 w-full max-w-lg backdrop:bg-black/40">
    <form method="POST" action="{{ route('dashboard.trips.update', $trip) }}" class="p-6 space-y-3">
        @csrf @method('PUT')
        <h2 class="font-display font-bold text-lg">Edit trip</h2>
        <div><label class="text-sm font-semibold">Title</label><input name="title" required maxlength="160" value="{{ $data['title'] }}" class="input mt-1"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="text-sm font-semibold">Destination</label><input name="destination" maxlength="120" value="{{ $data['destination'] }}" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">From</label><input name="origin" maxlength="120" value="{{ $data['origin'] }}" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">Start</label><input type="date" name="start_date" value="{{ $data['start_date'] }}" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">End</label><input type="date" name="end_date" value="{{ $data['end_date'] }}" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">Days</label><input type="number" name="days_count" min="1" max="60" value="{{ $data['days_count'] }}" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">Travellers</label><input type="number" name="travellers" min="1" max="50" value="{{ $data['travellers'] }}" class="input mt-1"></div>
            <div class="col-span-2"><label class="text-sm font-semibold">Budget</label><input type="number" name="budget" min="0" value="{{ $data['budget'] }}" class="input mt-1"></div>
        </div>
        <div><label class="text-sm font-semibold">Private notes</label><textarea name="notes" rows="3" maxlength="5000" class="input mt-1">{{ $data['notes'] }}</textarea></div>
        <div class="flex justify-end gap-2">
            <button type="button" class="btn btn-ghost" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
</dialog>
@endsection
