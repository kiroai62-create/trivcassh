@extends('layouts.admin')
@section('title', 'Application · '.$application->business_name)
@section('heading', $application->business_name)

@section('content')
@php
    $a = $application;
    $statusPill = ['submitted' => 'pill-brand', 'under_review' => 'pill-deal', 'approved' => 'pill-cashback', 'rejected' => 'pill-muted', 'draft' => 'pill-muted'];
    $payPill = ['paid' => 'pill-cashback', 'waived' => 'pill-brand', 'pending' => 'pill-deal', 'failed' => 'pill-deal', 'refunded' => 'pill-muted', 'unpaid' => 'pill-muted'];
    $categories = config('tripcash.categories', []);
    $details = is_array($a->details) ? $a->details : [];
    $humanize = fn ($key) => \Illuminate\Support\Str::ucfirst(str_replace(['_', '-', '.'], ' ', (string) $key));
    $formatValue = function ($v) use (&$formatValue) {
        if (is_bool($v)) return $v ? 'Yes' : 'No';
        if ($v === null || $v === '') return '—';
        if (is_array($v)) {
            return collect($v)->map(fn ($x, $k) => (is_string($k) ? \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', $k)).': ' : '').$formatValue($x))->implode(', ') ?: '—';
        }
        return (string) $v;
    };
    $defaultTarget = $a->website ?: (data_get($details, 'landing_url') ?: data_get($details, 'booking_url'));
@endphp

<div class="flex flex-wrap items-center gap-2 mb-5">
    <a href="{{ route('admin.sponsors.index') }}" class="btn btn-ghost text-sm"><i data-lucide="arrow-left" class="w-4 h-4"></i> All applications</a>
    <span class="pill {{ $statusPill[$a->status] ?? 'pill-muted' }}">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
    <span class="pill {{ $payPill[$a->payment_status] ?? 'pill-muted' }}">Payment: {{ ucfirst($a->payment_status) }}</span>
    <span class="pill pill-muted">{{ ucfirst($a->type) }}</span>
</div>

@if (! $a->isPaid())
    <div class="mb-5 rounded-xl bg-warning/10 text-amber-800 text-sm p-4 flex items-start gap-2" role="alert">
        <i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5 shrink-0"></i>
        <div>
            <p class="font-semibold">The review fee is not paid (status: {{ $a->payment_status }}).</p>
            <p>
                @if ((float) $a->fee_amount > 0)
                    Expected {{ $a->fee_currency }} {{ number_format((float) $a->fee_amount, 2) }}.
                @endif
                You can only approve after payment, or by ticking “Waive the fee” in the approval form.
            </p>
        </div>
    </div>
@endif

<div class="grid gap-5 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-5">
        <div class="card p-6">
            <h2 class="font-display font-bold mb-4">Applicant</h2>
            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                <div><dt class="text-muted text-xs">Business</dt><dd class="font-medium">{{ $a->business_name }}</dd></div>
                <div><dt class="text-muted text-xs">Contact</dt><dd>{{ $a->contact_name }}</dd></div>
                <div><dt class="text-muted text-xs">Email</dt><dd class="break-all"><a href="mailto:{{ $a->email }}" class="text-primary hover:underline">{{ $a->email }}</a></dd></div>
                <div><dt class="text-muted text-xs">Phone</dt><dd>{{ $a->phone ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-muted text-xs">Website</dt><dd class="break-all">
                    @if ($a->website)<a href="{{ $a->website }}" target="_blank" rel="noopener noreferrer nofollow" class="text-primary hover:underline">{{ $a->website }}</a>@else — @endif
                </dd></div>
                <div><dt class="text-muted text-xs">Category</dt><dd>{{ $a->category ? ($categories[$a->category]['label'] ?? ucfirst($a->category)) : '—' }}</dd></div>
                <div><dt class="text-muted text-xs">Location</dt><dd>{{ collect([$a->city, $a->country])->filter()->implode(', ') ?: '—' }}</dd></div>
                <div><dt class="text-muted text-xs">Fee</dt><dd>{{ (float) $a->fee_amount > 0 ? $a->fee_currency.' '.number_format((float) $a->fee_amount, 2) : 'Free' }}</dd></div>
                <div><dt class="text-muted text-xs">Terms accepted</dt><dd>{{ $a->accepted_terms ? 'Yes' : 'No' }}@if ($a->terms_version) <span class="text-muted">(v{{ $a->terms_version }})</span>@endif</dd></div>
                <div><dt class="text-muted text-xs">Created</dt><dd>{{ $a->created_at?->format('d M Y, H:i') }}</dd></div>
                <div><dt class="text-muted text-xs">Submitted</dt><dd>{{ $a->submitted_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
                <div><dt class="text-muted text-xs">Reviewed</dt><dd>{{ $a->reviewed_at?->format('d M Y, H:i') ?? '—' }}@if ($a->reviewer) <span class="text-muted">by {{ $a->reviewer->name }}</span>@endif</dd></div>
                <div><dt class="text-muted text-xs">IP address</dt><dd class="font-mono text-xs">{{ $a->ip_address ?: '—' }}</dd></div>
            </dl>
            <div class="mt-5">
                <h3 class="text-xs text-muted mb-1">Description</h3>
                <p class="text-sm whitespace-pre-line">{{ $a->description }}</p>
            </div>
            @if ($a->review_note)
                <div class="mt-5 rounded-xl bg-slate-50 p-3">
                    <h3 class="text-xs text-muted mb-1">Review note</h3>
                    <p class="text-sm whitespace-pre-line">{{ $a->review_note }}</p>
                </div>
            @endif
        </div>

        <div class="card p-6">
            <h2 class="font-display font-bold mb-4">Application details</h2>
            @if (count($details))
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ($details as $key => $value)
                        <div class="py-2 grid sm:grid-cols-3 gap-1 sm:gap-4">
                            <dt class="text-muted">{{ $humanize($key) }}</dt>
                            <dd class="sm:col-span-2 break-words">
                                @if (is_string($value) && \Illuminate\Support\Str::startsWith($value, ['https://', 'http://']))
                                    <a href="{{ $value }}" target="_blank" rel="noopener noreferrer nofollow" class="text-primary hover:underline break-all">{{ $value }}</a>
                                @else
                                    <span class="whitespace-pre-line">{{ $formatValue($value) }}</span>
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="text-sm text-muted">No extra details were submitted.</p>
            @endif
        </div>

        <div class="card p-6">
            <h2 class="font-display font-bold mb-4">Payments</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-muted border-b border-slate-100">
                        <tr><th class="py-2 pr-3 font-semibold">Date</th><th class="py-2 pr-3 font-semibold">Gateway</th><th class="py-2 pr-3 font-semibold">Amount</th><th class="py-2 pr-3 font-semibold">Status</th><th class="py-2 font-semibold">Reference</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($a->payments->sortByDesc('created_at') as $pay)
                            <tr class="border-b border-slate-50 align-top">
                                <td class="py-2 pr-3 whitespace-nowrap">{{ $pay->created_at?->format('d M Y, H:i') }}@if ($pay->paid_at)<span class="block text-xs text-muted">paid {{ $pay->paid_at->format('d M Y, H:i') }}</span>@endif</td>
                                <td class="py-2 pr-3">{{ ucfirst((string) $pay->gateway) ?: '—' }}</td>
                                <td class="py-2 pr-3 whitespace-nowrap">{{ $pay->currency }} {{ number_format((float) $pay->amount, 2) }}</td>
                                <td class="py-2 pr-3"><span class="pill {{ $payPill[$pay->status] ?? 'pill-muted' }}">{{ ucfirst((string) $pay->status) }}</span>
                                    @if ($pay->failure_reason)<span class="block text-xs text-danger mt-1">{{ \Illuminate\Support\Str::limit($pay->failure_reason, 160) }}</span>@endif
                                </td>
                                <td class="py-2 font-mono text-xs break-all">{{ $pay->gateway_payment_id ?: ($pay->gateway_order_id ?: '—') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-center text-muted">No payment attempts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card p-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="font-display font-bold">Sponsored listings from this application</h2>
                <a href="{{ route('admin.sponsors.listings') }}" class="text-sm text-primary hover:underline">Manage listings</a>
            </div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($a->listings as $l)
                    <li class="py-2.5 flex flex-wrap justify-between gap-2">
                        <span><span class="font-medium">{{ $l->title }}</span> <span class="text-muted">· {{ $l->placement }} · priority {{ $l->priority }}</span></span>
                        <span class="flex items-center gap-2">
                            <span class="text-xs text-muted">{{ number_format((int) $l->impressions) }} views · {{ number_format((int) $l->clicks) }} clicks</span>
                            <span class="pill {{ $l->is_active ? 'pill-cashback' : 'pill-muted' }}">{{ $l->is_active ? 'Active' : 'Paused' }}</span>
                        </span>
                    </li>
                @empty
                    <li class="py-4 text-center text-muted">No listing yet. Approving creates one.</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- ===== Actions ===== --}}
    <div class="space-y-5">
        @if (! in_array($a->status, ['under_review', 'approved'], true))
            <div class="card p-5">
                <h2 class="font-display font-bold mb-2">Start review</h2>
                <p class="text-xs text-muted mb-3">Shows the team you are working on it.</p>
                <form method="POST" action="{{ route('admin.sponsors.review', $a) }}">@csrf @method('PUT')
                    <button class="btn btn-dark text-sm w-full"><i data-lucide="eye" class="w-4 h-4"></i> Mark under review</button>
                </form>
            </div>
        @endif

        <div class="card p-5">
            <h2 class="font-display font-bold mb-2">Payment status</h2>
            <form method="POST" action="{{ route('admin.sponsors.payment', $a) }}" class="space-y-3">@csrf @method('PUT')
                <label for="payment_status" class="text-sm font-semibold">Set to</label>
                <select id="payment_status" name="payment_status" class="input" required>
                    @foreach (['paid' => 'Paid (received outside the gateway)', 'waived' => 'Waived', 'refunded' => 'Refunded'] as $val => $label)
                        <option value="{{ $val }}" @selected($a->payment_status === $val)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-ghost border border-slate-200 text-sm w-full">Update payment</button>
            </form>
        </div>

        <div class="card p-5">
            <h2 class="font-display font-bold mb-3">Approve & publish</h2>
            @if ($a->status === 'approved')
                <p class="text-xs text-muted mb-3">Already approved. Submitting again creates another listing.</p>
            @endif
            <form method="POST" action="{{ route('admin.sponsors.approve', $a) }}" class="space-y-3">@csrf @method('PUT')
                <div>
                    <label for="ap-title" class="text-sm font-semibold">Listing title</label>
                    <input id="ap-title" name="title" value="{{ old('title', $a->business_name) }}" maxlength="160" class="input mt-1" required>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ap-category" class="text-sm font-semibold">Category</label>
                        <select id="ap-category" name="category" class="input mt-1">
                            <option value="">Any</option>
                            @foreach ($categories as $key => $cat)
                                <option value="{{ $key }}" @selected(old('category', $a->category) === $key)>{{ $cat['label'] }}</option>
                            @endforeach
                            @if ($a->category && ! array_key_exists($a->category, $categories))
                                <option value="{{ $a->category }}" @selected(old('category', $a->category) === $a->category)>{{ ucfirst($a->category) }}</option>
                            @endif
                        </select>
                    </div>
                    <div>
                        <label for="ap-city" class="text-sm font-semibold">City</label>
                        <input id="ap-city" name="city" value="{{ old('city', $a->city) }}" maxlength="120" class="input mt-1" placeholder="Any city">
                    </div>
                </div>
                <div>
                    <label for="ap-desc" class="text-sm font-semibold">Description</label>
                    <textarea id="ap-desc" name="description" rows="4" maxlength="600" class="input mt-1">{{ old('description', mb_substr((string) $a->description, 0, 600)) }}</textarea>
                    <p class="text-xs text-muted mt-1">Max 600 characters.</p>
                </div>
                <div>
                    <label for="ap-image" class="text-sm font-semibold">Image URL</label>
                    <input id="ap-image" type="url" name="image_url" value="{{ old('image_url') }}" maxlength="1024" class="input mt-1" placeholder="https://…">
                </div>
                <div>
                    <label for="ap-target" class="text-sm font-semibold">Target URL</label>
                    <input id="ap-target" type="url" name="target_url" value="{{ old('target_url', $defaultTarget) }}" maxlength="1024" class="input mt-1" placeholder="https://…" required>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ap-cta" class="text-sm font-semibold">Button label</label>
                        <input id="ap-cta" name="cta_label" value="{{ old('cta_label', 'View details') }}" maxlength="40" class="input mt-1">
                    </div>
                    <div>
                        <label for="ap-priority" class="text-sm font-semibold">Priority</label>
                        <input id="ap-priority" type="number" min="1" max="10000" name="priority" value="{{ old('priority', 100) }}" class="input mt-1">
                    </div>
                </div>
                <div>
                    <label for="ap-placement" class="text-sm font-semibold">Placement</label>
                    <select id="ap-placement" name="placement" class="input mt-1" required>
                        @foreach (\App\Models\SponsoredListing::PLACEMENTS as $pl)
                            <option value="{{ $pl }}" @selected(old('placement', 'all') === $pl)>{{ ucfirst($pl) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 gap-3">
                    <div>
                        <label for="ap-start" class="text-sm font-semibold">Starts</label>
                        <input id="ap-start" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" class="input mt-1">
                    </div>
                    <div>
                        <label for="ap-end" class="text-sm font-semibold">Ends</label>
                        <input id="ap-end" type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="input mt-1">
                        <p class="text-xs text-muted mt-1">Leave both empty to run with no end date.</p>
                    </div>
                </div>
                <div>
                    <label for="ap-note" class="text-sm font-semibold">Review note <span class="text-muted font-normal">(optional)</span></label>
                    <textarea id="ap-note" name="review_note" rows="2" maxlength="2000" class="input mt-1">{{ old('review_note') }}</textarea>
                </div>
                @unless ($a->isPaid())
                    <label class="flex items-start gap-2 text-sm rounded-xl bg-warning/10 p-3">
                        <input type="checkbox" name="waive_fee" value="1" class="rounded border-slate-300 mt-0.5" @checked(old('waive_fee'))>
                        <span>Waive the fee and approve without payment</span>
                    </label>
                @endunless
                <button class="btn btn-brand text-sm w-full"><i data-lucide="check" class="w-4 h-4"></i> Approve & publish listing</button>
            </form>
        </div>

        @if ($a->status !== 'rejected')
            <div class="card p-5">
                <h2 class="font-display font-bold mb-2">Reject</h2>
                <form method="POST" action="{{ route('admin.sponsors.reject', $a) }}" class="space-y-3" onsubmit="return confirm('Reject this application?')">@csrf @method('PUT')
                    <label for="rj-note" class="text-sm font-semibold">Reason (required)</label>
                    <textarea id="rj-note" name="review_note" rows="3" maxlength="2000" class="input" required placeholder="Shared with the applicant by email"></textarea>
                    <p class="text-xs text-muted">Email the applicant with this reason after rejecting.</p>
                    <button class="btn btn-ghost border border-slate-200 text-danger text-sm w-full"><i data-lucide="x" class="w-4 h-4"></i> Reject application</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
