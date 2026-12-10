@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto px-4 py-12">
    <div class="card p-7">
        <h1 class="font-display text-2xl font-extrabold">Pay the review fee</h1>
        <p class="text-muted mt-1">{{ $application->business_name }} · {{ $application->type === 'listing' ? 'Business listing' : 'Sponsorship' }}</p>
        <div class="mt-5 rounded-xl bg-slate-50 p-4 flex items-center justify-between">
            <span class="text-sm text-muted">One-time review fee</span>
            <span class="font-display text-2xl font-extrabold">{{ $application->fee_currency }} {{ number_format($application->fee_amount, 2) }}</span>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-xl bg-danger/10 text-danger text-sm p-3">{{ $errors->first() }}</div>
        @endif

        @if (count($gateways))
            <form method="POST" action="{{ route('partners.pay.start', $application) }}" class="mt-5 space-y-3">
                @csrf
                @foreach ($gateways as $key => $g)
                    <label class="card p-4 flex items-center gap-3 cursor-pointer">
                        <input type="radio" name="gateway" value="{{ $key }}" @checked($loop->first) class="text-primary">
                        <span class="font-semibold">{{ $g->label() }}</span>
                    </label>
                @endforeach
                <button class="btn btn-primary w-full justify-center py-3"><i data-lucide="lock" class="w-4 h-4"></i> Pay securely</button>
            </form>
        @else
            <div class="mt-5 rounded-xl bg-warning/10 text-sm p-4">
                Online payment is not available right now. Your application is saved — email <a class="text-primary font-semibold" href="mailto:{{ \App\Models\Setting::get('site.support_email', 'support@trivcash.com') }}">{{ \App\Models\Setting::get('site.support_email', 'support@trivcash.com') }}</a> with reference <b>{{ $application->uuid }}</b> and we will send a payment link.
            </div>
        @endif
        <p class="text-xs text-muted mt-4">Payments are processed by the payment provider; we never see your card details. Reference: {{ $application->uuid }}</p>
    </div>
</div>
@endsection
