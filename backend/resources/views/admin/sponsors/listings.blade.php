@extends('layouts.admin')
@section('title', 'Sponsored listings')
@section('heading', 'Sponsored listings')

@section('content')
@php
    $categories = config('tripcash.categories', []);
    $dt = fn ($d) => $d ? $d->format('Y-m-d\TH:i') : '';
@endphp

<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5">
    <p class="text-muted text-sm max-w-2xl">Listings are created when you approve a partner application. They are always labelled “Sponsored” on the site. Lower priority numbers show first.</p>
    <a href="{{ route('admin.sponsors.index') }}" class="btn btn-ghost text-sm border border-slate-200"><i data-lucide="handshake" class="w-4 h-4"></i> Partner applications</a>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100">
                <tr>
                    <th class="p-4 font-semibold">Listing</th>
                    <th class="p-4 font-semibold">Placement</th>
                    <th class="p-4 font-semibold">Schedule</th>
                    <th class="p-4 font-semibold text-right">Impressions</th>
                    <th class="p-4 font-semibold text-right">Clicks</th>
                    <th class="p-4 font-semibold text-right">CTR</th>
                    <th class="p-4 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($listings as $l)
                    @php
                        $imp = (int) $l->impressions;
                        $clk = (int) $l->clicks;
                        $ctr = $imp > 0 ? round($clk / $imp * 100, 2) : null;
                        $phase = $l->starts_at && $l->starts_at->isFuture() ? 'Scheduled' : ($l->ends_at && $l->ends_at->isPast() ? 'Ended' : 'Running');
                    @endphp
                    <tr class="border-t border-slate-100 hover:bg-slate-50 align-top">
                        <td class="p-4">
                            <p class="font-medium">{{ $l->title }}</p>
                            <p class="text-xs text-muted">
                                {{ $l->category ? ($categories[$l->category]['label'] ?? ucfirst($l->category)) : 'Any category' }} · {{ $l->city ?: 'Any city' }} · priority {{ $l->priority }}
                            </p>
                            @if ($l->application)
                                <a href="{{ route('admin.sponsors.show', $l->application) }}" class="text-xs text-primary hover:underline">{{ $l->application->business_name }}</a>
                            @endif
                        </td>
                        <td class="p-4"><span class="pill pill-muted">{{ ucfirst($l->placement) }}</span></td>
                        <td class="p-4 text-xs whitespace-nowrap">
                            <p>{{ $l->starts_at?->format('d M Y, H:i') ?? 'Now' }} → {{ $l->ends_at?->format('d M Y, H:i') ?? 'No end' }}</p>
                            <p class="{{ $phase === 'Ended' ? 'text-danger' : ($phase === 'Scheduled' ? 'text-warning' : 'text-success') }} font-semibold">{{ $phase }}</p>
                        </td>
                        <td class="p-4 text-right">{{ number_format($imp) }}</td>
                        <td class="p-4 text-right">{{ number_format($clk) }}</td>
                        <td class="p-4 text-right">{{ $ctr === null ? '—' : number_format($ctr, 2).'%' }}</td>
                        <td class="p-4">
                            <form method="POST" action="{{ route('admin.sponsors.listings.toggle', $l) }}">@csrf @method('PUT')
                                <button class="pill {{ $l->is_active ? 'pill-cashback' : 'pill-muted' }}" title="{{ $l->is_active ? 'Click to pause' : 'Click to activate' }}">{{ $l->is_active ? 'Active' : 'Paused' }}</button>
                            </form>
                        </td>
                    </tr>
                    <tr class="hover:bg-slate-50">
                        <td colspan="7" class="px-4 pb-4">
                            <details class="group">
                                <summary class="cursor-pointer text-xs font-semibold text-primary inline-flex items-center gap-1 select-none">
                                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit listing
                                </summary>
                                <form method="POST" action="{{ route('admin.sponsors.listings.update', $l) }}" class="mt-3 grid sm:grid-cols-2 lg:grid-cols-3 gap-3 rounded-xl bg-slate-50 p-4">
                                    @csrf @method('PUT')
                                    <div class="lg:col-span-2">
                                        <label for="l{{ $l->id }}-title" class="text-xs font-semibold">Title</label>
                                        <input id="l{{ $l->id }}-title" name="title" value="{{ $l->title }}" maxlength="160" class="input mt-1" required>
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-cta" class="text-xs font-semibold">Button label</label>
                                        <input id="l{{ $l->id }}-cta" name="cta_label" value="{{ $l->cta_label }}" maxlength="40" class="input mt-1">
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-cat" class="text-xs font-semibold">Category</label>
                                        <select id="l{{ $l->id }}-cat" name="category" class="input mt-1">
                                            <option value="">Any</option>
                                            @foreach ($categories as $key => $cat)
                                                <option value="{{ $key }}" @selected($l->category === $key)>{{ $cat['label'] }}</option>
                                            @endforeach
                                            @if ($l->category && ! array_key_exists($l->category, $categories))
                                                <option value="{{ $l->category }}" selected>{{ ucfirst($l->category) }}</option>
                                            @endif
                                        </select>
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-city" class="text-xs font-semibold">City</label>
                                        <input id="l{{ $l->id }}-city" name="city" value="{{ $l->city }}" maxlength="120" class="input mt-1" placeholder="Any city">
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-placement" class="text-xs font-semibold">Placement</label>
                                        <select id="l{{ $l->id }}-placement" name="placement" class="input mt-1" required>
                                            @foreach (\App\Models\SponsoredListing::PLACEMENTS as $pl)
                                                <option value="{{ $pl }}" @selected($l->placement === $pl)>{{ ucfirst($pl) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-3">
                                        <label for="l{{ $l->id }}-desc" class="text-xs font-semibold">Description</label>
                                        <textarea id="l{{ $l->id }}-desc" name="description" rows="2" maxlength="600" class="input mt-1">{{ $l->description }}</textarea>
                                    </div>
                                    <div class="lg:col-span-2">
                                        <label for="l{{ $l->id }}-target" class="text-xs font-semibold">Target URL</label>
                                        <input id="l{{ $l->id }}-target" type="url" name="target_url" value="{{ $l->target_url }}" maxlength="1024" class="input mt-1" required>
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-image" class="text-xs font-semibold">Image URL</label>
                                        <input id="l{{ $l->id }}-image" type="url" name="image_url" value="{{ $l->image_url }}" maxlength="1024" class="input mt-1">
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-priority" class="text-xs font-semibold">Priority</label>
                                        <input id="l{{ $l->id }}-priority" type="number" min="1" max="10000" name="priority" value="{{ $l->priority }}" class="input mt-1" required>
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-start" class="text-xs font-semibold">Starts</label>
                                        <input id="l{{ $l->id }}-start" type="datetime-local" name="starts_at" value="{{ $dt($l->starts_at) }}" class="input mt-1">
                                    </div>
                                    <div>
                                        <label for="l{{ $l->id }}-end" class="text-xs font-semibold">Ends</label>
                                        <input id="l{{ $l->id }}-end" type="datetime-local" name="ends_at" value="{{ $dt($l->ends_at) }}" class="input mt-1">
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-3 flex gap-2">
                                        <button class="btn btn-primary text-sm">Save listing</button>
                                    </div>
                                </form>
                            </details>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7"><x-empty-state icon="megaphone" text="No sponsored listings yet. Approve a partner application to create one." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $listings->links() }}</div>
</div>
@endsection
