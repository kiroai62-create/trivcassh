@extends('layouts.app')

@section('content')
@php
    $feeText = $fee['amount'] > 0 ? $fee['currency'].' '.number_format($fee['amount'], 2) : 'free';
    $d = fn ($k, $def = null) => old('details.'.$k, $def);
@endphp
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <a href="{{ route('partners.index') }}" class="text-sm text-muted inline-flex items-center gap-1"><i data-lucide="arrow-left" class="w-4 h-4"></i> Partner with us</a>
    <h1 class="mt-2 font-display text-3xl font-extrabold">{{ $type === 'listing' ? 'Apply for a business listing' : 'Apply for sponsorship' }}</h1>
    <p class="text-muted mt-1">Review fee: <b class="text-ink">{{ $feeText }}</b> (paid on the next step). Fields marked * are required.</p>

    @if ($errors->any())
        <div class="mt-4 rounded-xl bg-danger/10 text-danger text-sm p-3">
            <p class="font-semibold">Please fix the following:</p>
            <ul class="list-disc pl-5 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('partners.store') }}" class="mt-6 space-y-6">
        @csrf
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="text" name="company_website" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">

        <section class="card p-6 space-y-4">
            <h2 class="font-display font-bold">Business</h2>
            <div class="grid sm:grid-cols-2 gap-4">
                <div><label class="text-sm font-semibold" for="business_name">Business name *</label><input id="business_name" name="business_name" required maxlength="160" value="{{ old('business_name') }}" class="input mt-1"></div>
                @if ($type === 'listing')
                    <div>
                        <label class="text-sm font-semibold" for="category">Type of business *</label>
                        <select id="category" name="category" required class="input mt-1">
                            <option value="">Choose…</option>
                            @foreach ($categories as $k => $label)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                @else
                    <div>
                        <label class="text-sm font-semibold" for="category">Related category</label>
                        <select id="category" name="category" class="input mt-1">
                            <option value="">Any / brand campaign</option>
                            @foreach (config('tripcash.categories') as $k => $c)<option value="{{ $k }}" @selected(old('category') === $k)>{{ $c['label'] }}</option>@endforeach
                        </select>
                    </div>
                @endif
                <div><label class="text-sm font-semibold" for="website">Website</label><input id="website" type="url" name="website" maxlength="512" value="{{ old('website') }}" class="input mt-1" placeholder="https://"></div>
                <div><label class="text-sm font-semibold" for="city">City *</label><input id="city" name="city" required maxlength="120" value="{{ old('city') }}" class="input mt-1"></div>
                <div><label class="text-sm font-semibold" for="country">Country</label><input id="country" name="country" maxlength="80" value="{{ old('country', 'India') }}" class="input mt-1"></div>
                <div><label class="text-sm font-semibold" for="gstin">GSTIN</label><input id="gstin" name="details[gstin]" maxlength="20" value="{{ $d('gstin') }}" class="input mt-1"></div>
                <div class="sm:col-span-2"><label class="text-sm font-semibold" for="registration_number">Registration / licence number</label><input id="registration_number" name="details[registration_number]" maxlength="80" value="{{ $d('registration_number') }}" class="input mt-1" placeholder="Company, tourism department or guide licence"></div>
            </div>
            <div>
                <label class="text-sm font-semibold" for="description">Describe your business or campaign *</label>
                <textarea id="description" name="description" required minlength="40" maxlength="3000" rows="5" class="input mt-1" placeholder="What you offer, who it is for, what makes it good, price range…">{{ old('description') }}</textarea>
            </div>
        </section>

        <section class="card p-6 space-y-4">
            <h2 class="font-display font-bold">Contact</h2>
            <div class="grid sm:grid-cols-3 gap-4">
                <div><label class="text-sm font-semibold" for="contact_name">Your name *</label><input id="contact_name" name="contact_name" required maxlength="120" value="{{ old('contact_name') }}" class="input mt-1"></div>
                <div><label class="text-sm font-semibold" for="email">Email *</label><input id="email" type="email" name="email" required maxlength="190" value="{{ old('email', auth()->user()?->email) }}" class="input mt-1"></div>
                <div><label class="text-sm font-semibold" for="phone">Phone *</label><input id="phone" name="phone" required maxlength="32" value="{{ old('phone', auth()->user()?->phone) }}" class="input mt-1" placeholder="+91…"></div>
            </div>
        </section>

        @if ($type === 'listing')
            <section class="card p-6 space-y-4">
                <h2 class="font-display font-bold">Property / service details</h2>
                <div class="grid sm:grid-cols-3 gap-4">
                    <div><label class="text-sm font-semibold">Property / service type</label><input name="details[property_type]" maxlength="60" value="{{ $d('property_type') }}" class="input mt-1" placeholder="Boutique hotel, trek, city tour…"></div>
                    <div><label class="text-sm font-semibold">Rooms / capacity</label><input type="number" name="details[rooms_count]" min="1" value="{{ $d('rooms_count') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">Star rating (if any)</label><input type="number" step="0.5" min="0" max="5" name="details[star_rating]" value="{{ $d('star_rating') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">Price from (₹)</label><input type="number" min="0" name="details[price_from]" value="{{ $d('price_from') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">Price to (₹)</label><input type="number" min="0" name="details[price_to]" value="{{ $d('price_to') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">Languages</label><input name="details[languages]" maxlength="200" value="{{ $d('languages') }}" class="input mt-1" placeholder="Hindi, English"></div>
                    <div class="sm:col-span-3"><label class="text-sm font-semibold">Address</label><input name="details[address]" maxlength="300" value="{{ $d('address') }}" class="input mt-1"></div>
                </div>
            </section>

            <section class="card p-6 space-y-4">
                <h2 class="font-display font-bold">Booking & integration</h2>
                <p class="text-sm text-muted">Travellers are sent to your booking page. If you have an API or channel manager, we can show live availability later.</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="text-sm font-semibold">Booking page URL</label><input type="url" name="details[booking_url]" maxlength="512" value="{{ $d('booking_url') }}" class="input mt-1" placeholder="https://"></div>
                    <div><label class="text-sm font-semibold">Booking engine</label><input name="details[booking_engine]" maxlength="120" value="{{ $d('booking_engine') }}" class="input mt-1" placeholder="e.g. eZee, Cloudbeds, own website"></div>
                    <div><label class="text-sm font-semibold">Channel manager</label><input name="details[channel_manager]" maxlength="120" value="{{ $d('channel_manager') }}" class="input mt-1" placeholder="e.g. STAAH, SiteMinder"></div>
                    <div>
                        <label class="text-sm font-semibold">Do you have an availability/price API?</label>
                        <select name="details[has_api]" class="input mt-1">
                            @foreach (['no' => 'No', 'yes' => 'Yes', 'not_sure' => 'Not sure'] as $k => $l)<option value="{{ $k }}" @selected($d('has_api', 'no') === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-semibold">API type</label>
                        <select name="details[api_type]" class="input mt-1">
                            <option value="">—</option>
                            @foreach (['rest' => 'REST / JSON', 'soap' => 'SOAP / XML', 'ical' => 'iCal calendar', 'channel_manager' => 'Via channel manager', 'other' => 'Other'] as $k => $l)<option value="{{ $k }}" @selected($d('api_type') === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="text-sm font-semibold">API documentation URL</label><input type="url" name="details[api_docs_url]" maxlength="512" value="{{ $d('api_docs_url') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">API base URL</label><input type="url" name="details[api_base_url]" maxlength="512" value="{{ $d('api_base_url') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">Technical contact email</label><input type="email" name="details[api_contact_email]" maxlength="190" value="{{ $d('api_contact_email') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">Affiliate program (if any)</label><input name="details[affiliate_program]" maxlength="300" value="{{ $d('affiliate_program') }}" class="input mt-1" placeholder="Network name or link"></div>
                    <div><label class="text-sm font-semibold">Commission you can offer (%)</label><input type="number" min="0" max="100" step="0.5" name="details[commission_offered]" value="{{ $d('commission_offered') }}" class="input mt-1"></div>
                </div>
                <p class="text-xs text-muted">Never paste passwords or secret API keys here. We will request credentials securely after approval.</p>
            </section>
        @else
            <section class="card p-6 space-y-4">
                <h2 class="font-display font-bold">Campaign</h2>
                <div>
                    <p class="text-sm font-semibold">Placements *</p>
                    <div class="mt-2 flex flex-wrap gap-3">
                        @foreach ($placements as $k => $label)
                            <label class="flex items-center gap-2 text-sm card px-3 py-2 cursor-pointer"><input type="checkbox" name="details[placements][]" value="{{ $k }}" class="rounded border-slate-300" @checked(in_array($k, (array) $d('placements', []), true))> {{ $label }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div><label class="text-sm font-semibold">Landing page URL *</label><input type="url" name="details[landing_url]" required maxlength="512" value="{{ $d('landing_url') }}" class="input mt-1" placeholder="https://"></div>
                    <div><label class="text-sm font-semibold">Creative / banner URL</label><input type="url" name="details[creative_url]" maxlength="512" value="{{ $d('creative_url') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">Target cities</label><input name="details[target_cities]" maxlength="300" value="{{ $d('target_cities') }}" class="input mt-1" placeholder="Goa, Jaipur"></div>
                    <div><label class="text-sm font-semibold">Audience</label><input name="details[audience]" maxlength="300" value="{{ $d('audience') }}" class="input mt-1" placeholder="Families, honeymooners…"></div>
                    <div><label class="text-sm font-semibold">Monthly budget</label><input type="number" min="0" name="details[monthly_budget]" value="{{ $d('monthly_budget') }}" class="input mt-1"></div>
                    <div>
                        <label class="text-sm font-semibold">Budget currency</label>
                        <select name="details[budget_currency]" class="input mt-1"><option value="INR" @selected($d('budget_currency', 'INR') === 'INR')>INR</option><option value="USD" @selected($d('budget_currency') === 'USD')>USD</option></select>
                    </div>
                    <div><label class="text-sm font-semibold">Start</label><input type="date" name="details[campaign_start]" min="{{ now()->toDateString() }}" value="{{ $d('campaign_start') }}" class="input mt-1"></div>
                    <div><label class="text-sm font-semibold">End</label><input type="date" name="details[campaign_end]" value="{{ $d('campaign_end') }}" class="input mt-1"></div>
                </div>
            </section>
        @endif

        <label class="flex items-start gap-3 text-sm">
            <input type="checkbox" name="accept_terms" value="1" required class="mt-1 rounded border-slate-300" @checked(old('accept_terms'))>
            <span>I confirm the information is accurate and I accept the <a href="{{ route('sponsor-terms') }}" target="_blank" class="text-primary font-semibold">Sponsor & Partner Terms</a>. I understand the review fee does not guarantee approval.</span>
        </label>
        <button class="btn btn-primary px-7 py-3">Continue{{ $fee['amount'] > 0 ? ' to payment' : '' }} <i data-lucide="arrow-right" class="w-4 h-4"></i></button>
    </form>
</div>
@endsection
