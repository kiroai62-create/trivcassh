@extends('layouts.admin')
@section('title', $provider->exists ? 'Edit provider' : 'Add provider')
@section('heading', $provider->exists ? 'Edit '.$provider->name : 'Add provider')

@section('content')
@php
    try {
        $cfg = optional($provider->activeConfiguration)->config ?? [];
    } catch (\Throwable $e) {
        $cfg = []; // undecryptable after an APP_KEY change: keys must be re-entered
    }
    $action = $provider->exists ? route('admin.providers.update', $provider) : route('admin.providers.store');
    $hasOld = session()->hasOldInput();
    $hasApiKey = ! empty($cfg['api_key']);
    $hasSecretKey = ! empty($cfg['secret_key']);
    $modeHelp = [
        'api' => ['Live prices (API)', 'shows live prices and availability fetched with the official API credentials below.'],
        'affiliate' => ['Affiliate link', 'sends users through your tracked affiliate link. No live price is shown; cashback only if ticked below.'],
        'link' => ['Plain link', 'an ordinary link to the provider’s site. No tracking, and cashback is never shown.'],
    ];
    $templates = $provider->search_url_templates ?? [];
    $providerCats = $provider->categories ?? [];
    $primaryCats = collect($categories)->only($providerCats)->all();
    $otherCats = collect($categories)->except($providerCats)->all();
@endphp
<form method="POST" action="{{ $action }}" class="max-w-3xl space-y-6">
    @csrf
    @if ($provider->exists) @method('PUT') @endif

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Provider details</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="text-sm font-semibold">Name</label><input name="name" value="{{ old('name', $provider->name) }}" class="input mt-1" required></div>
            <div>
                <label class="text-sm font-semibold">Affiliate network</label>
                <select name="affiliate_network_id" class="input mt-1">
                    <option value="">— None —</option>
                    @foreach ($networks as $n)<option value="{{ $n->id }}" @selected($provider->affiliate_network_id==$n->id)>{{ $n->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="text-sm font-semibold">Adapter (driver)</label>
                <select name="adapter" class="input mt-1">
                    @foreach ($drivers as $d)<option value="{{ $d }}" @selected($provider->adapter==$d)>{{ $d }}</option>@endforeach
                </select>
            </div>
            <div><label class="text-sm font-semibold">Commission %</label><input type="number" step="0.01" name="commission_percent" value="{{ old('commission_percent', $provider->commission_percent ?? 5) }}" class="input mt-1" required></div>
            <div><label class="text-sm font-semibold">Priority (lower = first)</label><input type="number" name="priority" value="{{ old('priority', $provider->priority ?? 100) }}" class="input mt-1" required></div>
            <div><label class="text-sm font-semibold">Logo URL</label><input name="logo_url" value="{{ old('logo_url', $provider->logo_url) }}" class="input mt-1"></div>
        </div>
        <div>
            <label class="text-sm font-semibold">Categories</label>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-2">
                @foreach ($categories as $key => $cat)
                    <label class="flex items-center gap-2 text-sm card p-2.5 cursor-pointer">
                        <input type="checkbox" name="categories[]" value="{{ $key }}" class="rounded border-slate-300" @checked(in_array($key, $provider->categories ?? []))>
                        {{ $cat['label'] }}
                    </label>
                @endforeach
            </div>
        </div>
        <div><label class="text-sm font-semibold">Tracking template</label>
            <input name="tracking_template" value="{{ old('tracking_template', $provider->tracking_template) }}" class="input mt-1 font-mono text-xs" placeholder="https://{host}/deeplink?subid={click_id}&url={target}">
            <p class="text-xs text-muted mt-1">Placeholders: <code>{host}</code> <code>{click_id}</code> <code>{target}</code> <code>{offer_ref}</code></p>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked($hasOld ? old('is_active') : ($provider->is_active ?? true))> Active</label>
    </div>

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Display mode</h2>
        <div>
            <label for="pv-link-mode" class="text-sm font-semibold">How results from this provider are shown</label>
            <select id="pv-link-mode" name="link_mode" class="input mt-1" required>
                @foreach ($modeHelp as $mode => [$modeLabel, $modeText])
                    <option value="{{ $mode }}" @selected(old('link_mode', $provider->link_mode ?? 'affiliate') === $mode)>{{ $modeLabel }}</option>
                @endforeach
            </select>
            <ul class="text-xs text-muted mt-2 space-y-1">
                @foreach ($modeHelp as $mode => [$modeLabel, $modeText])
                    <li><strong class="text-ink">{{ $modeLabel }}:</strong> {{ $modeText }}</li>
                @endforeach
            </ul>
            @error('link_mode')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="pv-website" class="text-sm font-semibold">Website URL</label>
            <input id="pv-website" type="url" name="website_url" value="{{ old('website_url', $provider->website_url) }}" maxlength="512" class="input mt-1" placeholder="https://www.provider.com">
            <p class="text-xs text-muted mt-1">Must start with https://. Used when no search URL template matches.</p>
            @error('website_url')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="rounded-xl border border-warning/30 bg-warning/5 p-4 space-y-3">
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="cashback_eligible" value="1" class="rounded border-slate-300 mt-0.5" @checked($hasOld ? old('cashback_eligible') : $provider->cashback_eligible)>
                <span><span class="font-semibold">Cashback eligible</span>
                    <span class="block text-xs text-amber-800 mt-0.5">Tick only after you confirmed sub-id tracking works and the program allows cashback/incentive traffic. Ignored in “Plain link” mode, which never shows cashback.</span>
                </span>
            </label>
            <div>
                <label for="pv-cashback-note" class="text-sm font-semibold">Cashback note <span class="text-muted font-normal">(optional)</span></label>
                <input id="pv-cashback-note" name="cashback_note" value="{{ old('cashback_note', $provider->cashback_note) }}" maxlength="255" class="input mt-1" placeholder="e.g. Not on gift cards or cancelled bookings">
                @error('cashback_note')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <h3 class="text-sm font-semibold">Search URL templates</h3>
            <p class="text-xs text-muted mt-1">Deep link opened for each category. Must start with https://. Placeholders:
                @foreach (['city', 'destination', 'origin', 'checkin', 'checkout', 'date', 'return_date', 'travellers', 'adults', 'rooms'] as $ph)<code class="mr-1">{{ '{'.$ph.'}' }}</code>@endforeach
            </p>
            @error('search_url_templates.*')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            <div class="space-y-3 mt-3">
                @foreach ($primaryCats as $key => $cat)
                    <div>
                        <label for="pv-tpl-{{ $key }}" class="text-xs font-semibold">{{ $cat['label'] }}</label>
                        <input id="pv-tpl-{{ $key }}" name="search_url_templates[{{ $key }}]" value="{{ old('search_url_templates.'.$key, $templates[$key] ?? '') }}" maxlength="1024" class="input mt-1 font-mono text-xs" placeholder="https://www.provider.com/search?q={destination}&checkin={checkin}">
                    </div>
                @endforeach
            </div>
            @if (count($otherCats))
                <details class="mt-3" @if (count($primaryCats) === 0) open @endif>
                    <summary class="cursor-pointer text-xs font-semibold text-primary select-none">{{ count($primaryCats) ? 'Other categories' : 'All categories' }}</summary>
                    <div class="space-y-3 mt-3">
                        @foreach ($otherCats as $key => $cat)
                            <div>
                                <label for="pv-tpl-{{ $key }}" class="text-xs font-semibold">{{ $cat['label'] }}</label>
                                <input id="pv-tpl-{{ $key }}" name="search_url_templates[{{ $key }}]" value="{{ old('search_url_templates.'.$key, $templates[$key] ?? '') }}" maxlength="1024" class="input mt-1 font-mono text-xs" placeholder="https://…">
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>
    </div>

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">API credentials <span class="pill pill-muted ml-1">encrypted at rest</span></h2>
        <p class="text-sm text-muted">Only used in “Live prices (API)” mode. Leave Base URL empty and this provider shows no live prices; it never falls back to demo or sample data. Add a Base URL and key to start live search without a redeploy.</p>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label for="cfg-base" class="text-sm font-semibold">Base URL</label><input id="cfg-base" type="url" name="config[base_url]" value="{{ old('config.base_url', $cfg['base_url'] ?? '') }}" class="input mt-1" placeholder="https://api.provider.com"></div>
            <div><label for="cfg-path" class="text-sm font-semibold">Search path</label><input id="cfg-path" name="config[search_path]" value="{{ old('config.search_path', $cfg['search_path'] ?? '/search') }}" class="input mt-1"></div>
            <div>
                <label for="cfg-key" class="text-sm font-semibold">API key</label>
                <input id="cfg-key" name="config[api_key]" type="password" autocomplete="new-password" class="input mt-1" placeholder="{{ $hasApiKey ? '•••••• saved' : '' }}">
                @if ($hasApiKey)
                    <p class="text-xs text-muted mt-1">Leave blank to keep the saved key.</p>
                    <label class="flex items-center gap-2 text-xs mt-1.5"><input type="checkbox" name="clear_api_key" value="1" class="rounded border-slate-300"> Remove saved API key</label>
                @endif
            </div>
            <div>
                <label for="cfg-secret" class="text-sm font-semibold">Secret key</label>
                <input id="cfg-secret" name="config[secret_key]" type="password" autocomplete="new-password" class="input mt-1" placeholder="{{ $hasSecretKey ? '•••••• saved' : '' }}">
                @if ($hasSecretKey)
                    <p class="text-xs text-muted mt-1">Leave blank to keep the saved secret.</p>
                    <label class="flex items-center gap-2 text-xs mt-1.5"><input type="checkbox" name="clear_secret_key" value="1" class="rounded border-slate-300"> Remove saved secret key</label>
                @endif
            </div>
            <div><label for="cfg-host" class="text-sm font-semibold">Host</label><input id="cfg-host" name="config[host]" value="{{ old('config.host', $cfg['host'] ?? '') }}" class="input mt-1" placeholder="provider.com"></div>
            <div><label for="cfg-aff" class="text-sm font-semibold">Affiliate ID / marker</label><input id="cfg-aff" name="config[affiliate_id]" value="{{ old('config.affiliate_id', $cfg['affiliate_id'] ?? '') }}" class="input mt-1" placeholder="e.g. Travelpayouts marker"><p class="text-xs text-muted mt-1">Added to booking links by adapters that support it (e.g. travelpayouts_flights).</p></div>
        </div>
    </div>

    <div class="flex gap-2">
        <button class="btn btn-primary">Save provider</button>
        <a href="{{ route('admin.providers.index') }}" class="btn btn-ghost">Cancel</a>
    </div>
</form>
@endsection
