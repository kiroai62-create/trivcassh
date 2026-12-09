{{-- Cookie notice + optional third-party analytics, loaded only after consent. --}}
@php
    $ga4 = \App\Models\Setting::get('analytics.ga4_measurement_id');
    $umamiSrc = \App\Models\Setting::get('analytics.umami_script_url');
    $umamiId = \App\Models\Setting::get('analytics.umami_website_id');
@endphp
<div x-data="{ c: localStorage.getItem('tc_consent') }" x-cloak x-show="!c"
     class="fixed inset-x-3 bottom-20 md:bottom-4 md:left-auto md:right-4 md:max-w-md z-[60] card p-4 shadow-lift text-sm">
    <p class="text-ink">We use essential cookies to keep you signed in and to track partner clicks for cashback. With your OK we also use analytics to improve {{ config('tripcash.brand') }}.
        <a href="{{ route('cookies') }}" class="text-primary font-semibold">Cookie policy</a></p>
    <div class="mt-3 flex gap-2 justify-end">
        <button type="button" class="btn btn-ghost text-sm" @click="localStorage.setItem('tc_consent','essential'); c='essential'">Essential only</button>
        <button type="button" class="btn btn-primary text-sm" @click="localStorage.setItem('tc_consent','all'); c='all'; window.tcLoadAnalytics && window.tcLoadAnalytics()">Accept all</button>
    </div>
</div>
@if ($ga4 || ($umamiSrc && $umamiId))
<script>
    window.tcLoadAnalytics = function () {
        if (window.__tcAnalyticsLoaded) return; window.__tcAnalyticsLoaded = true;
        @if ($ga4)
        var g = document.createElement('script'); g.async = true; g.src = 'https://www.googletagmanager.com/gtag/js?id=' + @json($ga4);
        document.head.appendChild(g);
        window.dataLayer = window.dataLayer || []; window.gtag = function(){ dataLayer.push(arguments); };
        gtag('js', new Date()); gtag('config', @json($ga4), { anonymize_ip: true });
        @endif
        @if ($umamiSrc && $umamiId)
        var u = document.createElement('script'); u.defer = true; u.src = @json($umamiSrc); u.setAttribute('data-website-id', @json($umamiId));
        document.head.appendChild(u);
        @endif
    };
    if (localStorage.getItem('tc_consent') === 'all') window.tcLoadAnalytics();
</script>
@endif
