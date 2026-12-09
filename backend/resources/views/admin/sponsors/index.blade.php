@extends('layouts.admin')
@section('title', 'Partner applications')
@section('heading', 'Partner applications')

@section('content')
@php
    $statusPill = ['submitted' => 'pill-brand', 'under_review' => 'pill-deal', 'approved' => 'pill-cashback', 'rejected' => 'pill-muted', 'draft' => 'pill-muted'];
    $payPill = ['paid' => 'pill-cashback', 'waived' => 'pill-brand', 'pending' => 'pill-deal', 'failed' => 'pill-deal', 'refunded' => 'pill-muted', 'unpaid' => 'pill-muted'];
    $tabs = ['' => 'All (excl. drafts)'] + collect(\App\Models\SponsorApplication::STATUSES)->mapWithKeys(fn ($s) => [$s => ucfirst(str_replace('_', ' ', $s))])->all();
    $nonDraftTotal = $counts->except('draft')->sum();
@endphp

<div class="flex flex-col lg:flex-row lg:justify-between lg:items-start gap-4 mb-5">
    <div class="card px-4 py-3 text-sm flex items-start gap-3">
        <i data-lucide="receipt" class="w-5 h-5 text-brand mt-0.5 shrink-0"></i>
        <div>
            @if ($feeEnabled && $fee['amount'] > 0)
                <p>Review fee: <strong>{{ $fee['currency'] }} {{ number_format($fee['amount'], 2) }}</strong> per application.</p>
            @else
                <p>Review fee: <strong>off</strong>. Applications are free to submit.</p>
            @endif
            <p class="text-xs text-muted">Change the fee in Settings → sponsors.</p>
        </div>
    </div>
    <a href="{{ route('admin.sponsors.listings') }}" class="btn btn-primary text-sm self-start"><i data-lucide="megaphone" class="w-4 h-4"></i> Sponsored listings</a>
</div>

<nav class="flex flex-wrap gap-2 mb-4" aria-label="Filter by status">
    @foreach ($tabs as $key => $label)
        @php
            $isActive = ($status ?? '') === $key || ($key === '' && ! in_array($status, \App\Models\SponsorApplication::STATUSES, true));
            $count = $key === '' ? $nonDraftTotal : (int) ($counts[$key] ?? 0);
        @endphp
        <a href="{{ route('admin.sponsors.index', $key === '' ? [] : ['status' => $key]) }}"
           class="pill {{ $isActive ? 'pill-brand' : 'pill-muted' }} px-3 py-2" @if ($isActive) aria-current="page" @endif>
            {{ $label }} <span class="opacity-70">{{ number_format($count) }}</span>
        </a>
    @endforeach
</nav>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100">
                <tr>
                    <th class="p-4 font-semibold">Business</th>
                    <th class="p-4 font-semibold">Type</th>
                    <th class="p-4 font-semibold">Category / city</th>
                    <th class="p-4 font-semibold">Email</th>
                    <th class="p-4 font-semibold">Fee</th>
                    <th class="p-4 font-semibold">Payment</th>
                    <th class="p-4 font-semibold">Status</th>
                    <th class="p-4 font-semibold">Received</th>
                    <th class="p-4 font-semibold text-right"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $a)
                    <tr class="border-b border-slate-50 hover:bg-slate-50">
                        <td class="p-4 font-medium"><a href="{{ route('admin.sponsors.show', $a) }}" class="hover:text-primary">{{ $a->business_name }}</a></td>
                        <td class="p-4">{{ ucfirst($a->type) }}</td>
                        <td class="p-4">{{ $a->category ? ucfirst($a->category) : '—' }}<span class="block text-xs text-muted">{{ $a->city ?: '—' }}</span></td>
                        <td class="p-4 break-all">{{ $a->email }}</td>
                        <td class="p-4 whitespace-nowrap">{{ (float) $a->fee_amount > 0 ? $a->fee_currency.' '.number_format((float) $a->fee_amount, 2) : 'Free' }}</td>
                        <td class="p-4"><span class="pill {{ $payPill[$a->payment_status] ?? 'pill-muted' }}">{{ ucfirst($a->payment_status) }}</span></td>
                        <td class="p-4"><span class="pill {{ $statusPill[$a->status] ?? 'pill-muted' }}">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span></td>
                        <td class="p-4 whitespace-nowrap text-muted" title="{{ $a->created_at?->toDayDateTimeString() }}">{{ $a->created_at?->format('d M Y') }}</td>
                        <td class="p-4 text-right"><a href="{{ route('admin.sponsors.show', $a) }}" class="btn btn-ghost text-xs">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9"><x-empty-state icon="handshake" text="No applications for this filter." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $applications->links() }}</div>
</div>
@endsection
