@props(['item'])
{{-- Paid placement. Always labelled "Sponsored". --}}
<a href="{{ $item['click_url'] }}" target="_blank" rel="sponsored nofollow noopener" class="card card-hover overflow-hidden flex flex-col">
    @if (! empty($item['image_url']))
        <div class="aspect-[16/9] bg-slate-100 overflow-hidden"><img src="{{ $item['image_url'] }}" alt="{{ $item['title'] }}" loading="lazy" class="w-full h-full object-cover"></div>
    @endif
    <div class="p-4 flex flex-col gap-1.5 flex-1">
        <span class="pill pill-deal self-start"><i data-lucide="megaphone" class="w-3.5 h-3.5"></i> {{ $item['label'] ?? 'Sponsored' }}</span>
        <h3 class="font-semibold leading-snug">{{ $item['title'] }}</h3>
        @if (! empty($item['city']))<p class="text-xs text-muted flex items-center gap-1"><i data-lucide="map-pin" class="w-3.5 h-3.5"></i> {{ $item['city'] }}</p>@endif
        @if (! empty($item['description']))<p class="text-sm text-muted line-clamp-2">{{ $item['description'] }}</p>@endif
        <span class="mt-auto pt-2 text-sm font-semibold text-primary inline-flex items-center gap-1">{{ $item['cta_label'] ?? 'View details' }} <i data-lucide="arrow-up-right" class="w-4 h-4"></i></span>
    </div>
</a>
