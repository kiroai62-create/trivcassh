@props(['link'])
{{-- A partner without a live price for this search: open the partner's own search (pre-filled). --}}
<a href="{{ $link['go_url'] }}" target="_blank" rel="nofollow sponsored noopener"
   class="card card-hover p-4 flex items-center gap-3 group">
    <span class="w-11 h-11 rounded-xl grid place-items-center font-display font-extrabold text-white shrink-0"
          style="background:linear-gradient(150deg,#0F62FE,#00B8A9)">{{ mb_strtoupper(mb_substr($link['provider_name'], 0, 1)) }}</span>
    <span class="min-w-0 flex-1">
        <span class="block font-semibold truncate">{{ $link['provider_name'] }}</span>
        <span class="block text-xs text-muted">Check price on partner site</span>
        @if ($link['cashback_eligible'])
            <span class="pill pill-cashback mt-1.5"><i data-lucide="badge-percent" class="w-3.5 h-3.5"></i> {{ $link['cashback_label'] ?? 'Cashback eligible' }}</span>
        @else
            <span class="pill pill-muted mt-1.5">No cashback on this option</span>
        @endif
    </span>
    <i data-lucide="arrow-up-right" class="w-5 h-5 text-muted group-hover:text-primary shrink-0"></i>
</a>
