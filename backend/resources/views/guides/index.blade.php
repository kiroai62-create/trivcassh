@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="font-display text-3xl sm:text-4xl font-extrabold">Travel guides</h1>
    <p class="text-muted mt-2 max-w-2xl">Budgets, best time to visit, where to stay and how to get around — practical answers for Indian travellers.</p>

    @if ($guides->count())
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($guides as $g)
                <a href="{{ route('guides.show', $g->slug) }}" class="card card-hover overflow-hidden flex flex-col">
                    @if ($g->image_url)<div class="aspect-[16/9] bg-slate-100"><img src="{{ $g->image_url }}" alt="{{ $g->h1 }}" loading="lazy" class="w-full h-full object-cover"></div>@endif
                    <div class="p-5 flex-1 flex flex-col">
                        @if ($g->city)<span class="pill pill-muted self-start"><i data-lucide="map-pin" class="w-3 h-3"></i> {{ $g->city }}</span>@endif
                        <h2 class="mt-2 font-display font-bold text-lg leading-snug">{{ $g->h1 }}</h2>
                        <p class="text-sm text-muted mt-2 line-clamp-2">{{ $g->answer }}</p>
                        <span class="mt-auto pt-3 text-xs text-muted">Updated {{ $g->updated_at->format('d M Y') }}</span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-8">{{ $guides->links() }}</div>
    @else
        <div class="card p-10 text-center mt-8">
            <p class="font-semibold">Guides are coming soon.</p>
            <p class="text-muted text-sm mt-1">Meanwhile, plan your trip with the <a class="text-primary font-semibold" href="{{ route('planner') }}">free AI trip planner</a>.</p>
        </div>
    @endif
</div>
@endsection
