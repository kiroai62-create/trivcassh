@extends('layouts.app')

@section('content')
@php
    $steps = ['submitted' => 'Submitted', 'under_review' => 'In review', 'approved' => 'Approved'];
    $paid = in_array($application->payment_status, ['paid', 'waived'], true);
@endphp
<div class="max-w-xl mx-auto px-4 py-12">
    <div class="card p-7">
        <h1 class="font-display text-2xl font-extrabold">Application status</h1>
        <p class="text-muted mt-1">{{ $application->business_name }} · reference {{ $application->uuid }}</p>

        <dl class="mt-5 space-y-3 text-sm">
            <div class="flex justify-between"><dt class="text-muted">Payment</dt><dd><span class="pill {{ $paid ? 'pill-cashback' : 'pill-deal' }}">{{ ucfirst($application->payment_status) }}</span></dd></div>
            <div class="flex justify-between"><dt class="text-muted">Review</dt><dd><span class="pill {{ $application->status === 'approved' ? 'pill-cashback' : ($application->status === 'rejected' ? 'pill-deal' : 'pill-brand') }}">{{ str_replace('_', ' ', ucfirst($application->status)) }}</span></dd></div>
            <div class="flex justify-between"><dt class="text-muted">Submitted</dt><dd>{{ $application->submitted_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
        </dl>

        @if (! $paid && $application->needsPayment())
            <a href="{{ route('partners.pay', $application) }}" class="btn btn-primary w-full justify-center mt-6">Complete payment</a>
        @elseif ($application->status === 'rejected' && $application->review_note)
            <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm"><b>Reviewer note:</b> {{ $application->review_note }}</p>
        @elseif ($application->status === 'approved')
            <p class="mt-5 rounded-xl bg-success/10 p-4 text-sm">Your listing is approved and live. We will email you about placement and performance.</p>
        @else
            <p class="mt-5 text-sm text-muted">We review applications in order, usually within 5 working days, and reply by email to {{ $application->email }}. Bookmark this page to check progress.</p>
        @endif
    </div>
</div>
@endsection
