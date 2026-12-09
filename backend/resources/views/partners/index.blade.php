@extends('layouts.app')

@section('content')
@php $feeText = $fee['amount'] > 0 ? $fee['currency'].' '.number_format($fee['amount'], 2) : 'Free'; @endphp
<section class="hero-aurora">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-12 pb-10 text-center">
        <span class="pill pill-brand"><i data-lucide="handshake" class="w-3.5 h-3.5"></i> For travel businesses</span>
        <h1 class="mt-4 font-display text-3xl sm:text-5xl font-extrabold tracking-tight">Partner with {{ config('tripcash.brand') }}</h1>
        <p class="mt-3 text-muted text-lg max-w-2xl mx-auto">Reach travellers while they plan. Get listed in search, the AI trip planner and travel guides — reviewed by our team and clearly labelled.</p>
    </div>
</section>

<div class="max-w-5xl mx-auto px-4 sm:px-6 pb-16">
    <div class="grid md:grid-cols-2 gap-5">
        <div class="card p-6 flex flex-col">
            <span class="w-11 h-11 rounded-2xl grid place-items-center bg-brand/10 text-brand"><i data-lucide="store" class="w-5 h-5"></i></span>
            <h2 class="mt-4 font-display text-xl font-bold">Business listing</h2>
            <p class="text-muted mt-2 text-sm">For hotels, homestays, resorts, tour operators, activity providers, local guides, transfer and cab services, bus operators.</p>
            <ul class="mt-4 space-y-2 text-sm">
                <li class="flex gap-2"><i data-lucide="check" class="w-4 h-4 text-brand mt-0.5"></i> Shown to travellers searching or planning your city</li>
                <li class="flex gap-2"><i data-lucide="check" class="w-4 h-4 text-brand mt-0.5"></i> Bookings go to your own website or booking engine</li>
                <li class="flex gap-2"><i data-lucide="check" class="w-4 h-4 text-brand mt-0.5"></i> Share your API or channel-manager details for live prices later</li>
            </ul>
            <a href="{{ route('partners.apply', ['type' => 'listing']) }}" class="btn btn-primary mt-6 justify-center">Apply for a listing</a>
        </div>
        <div class="card p-6 flex flex-col">
            <span class="w-11 h-11 rounded-2xl grid place-items-center bg-deal/10 text-deal"><i data-lucide="megaphone" class="w-5 h-5"></i></span>
            <h2 class="mt-4 font-display text-xl font-bold">Sponsorship</h2>
            <p class="text-muted mt-2 text-sm">For travel brands, tourism boards, insurers, forex and card issuers who want a featured placement.</p>
            <ul class="mt-4 space-y-2 text-sm">
                <li class="flex gap-2"><i data-lucide="check" class="w-4 h-4 text-brand mt-0.5"></i> Choose placements: search, planner, guides, home</li>
                <li class="flex gap-2"><i data-lucide="check" class="w-4 h-4 text-brand mt-0.5"></i> Target cities and dates</li>
                <li class="flex gap-2"><i data-lucide="check" class="w-4 h-4 text-brand mt-0.5"></i> Impressions and clicks reported</li>
            </ul>
            <a href="{{ route('partners.apply', ['type' => 'sponsorship']) }}" class="btn btn-dark mt-6 justify-center">Apply for sponsorship</a>
        </div>
    </div>

    <div class="card p-6 mt-6">
        <h2 class="font-display font-bold text-lg">How it works</h2>
        <ol class="mt-4 grid sm:grid-cols-4 gap-4 text-sm">
            <li><p class="font-bold">1. Apply</p><p class="text-muted">Tell us about your business (5 minutes).</p></li>
            <li><p class="font-bold">2. Review fee</p><p class="text-muted">{{ $feeText }}, one time, for manual review.</p></li>
            <li><p class="font-bold">3. Review</p><p class="text-muted">We verify details, usually within 5 working days.</p></li>
            <li><p class="font-bold">4. Go live</p><p class="text-muted">Approved listings appear labelled "Sponsored".</p></li>
        </ol>
        <p class="text-xs text-muted mt-4">The review fee does not guarantee approval and is non-refundable once review starts. See the <a class="text-primary font-semibold" href="{{ route('sponsor-terms') }}">Sponsor & Partner Terms</a> and <a class="text-primary font-semibold" href="{{ route('refund') }}">Refund Policy</a>.</p>
    </div>
</div>
@endsection
