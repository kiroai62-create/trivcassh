@extends('layouts.app')

@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-10">
    <nav class="text-xs text-muted" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> / <a href="{{ route('guides.index') }}">Guides</a></nav>
    <h1 class="mt-3 font-display text-3xl sm:text-4xl font-extrabold leading-tight">{{ $page->h1 }}</h1>
    <p class="text-xs text-muted mt-2">
        @if ($page->author_name) By {{ $page->author_name }} · @endif Updated <time datetime="{{ $page->updated_at->toDateString() }}">{{ $page->updated_at->format('d M Y') }}</time>
    </p>

    {{-- Direct answer first (featured snippets / AI answers quote this block). --}}
    <div class="mt-6 card p-5 border-l-4" style="border-left-color:#00B8A9">
        <p class="text-[11px] font-bold uppercase tracking-wide text-brand">Quick answer</p>
        <p class="mt-1 text-ink leading-relaxed">{{ $page->answer }}</p>
    </div>

    @if ($page->image_url)
        <img src="{{ $page->image_url }}" alt="{{ $page->h1 }}" class="mt-6 rounded-2xl w-full object-cover aspect-[16/9]" loading="lazy">
    @endif

    <div class="prose prose-slate max-w-none mt-8 prose-headings:font-display prose-a:text-primary">
        {!! $page->bodyHtml() !!}
    </div>

    @if (count($partners))
        <section class="mt-10">
            <h2 class="font-display text-xl font-bold">Check prices on partner sites</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ($partners as $link)<x-partner-link-card :link="$link" />@endforeach
            </div>
        </section>
    @endif

    @if (count($sponsored))
        <section class="mt-8 grid gap-4 sm:grid-cols-2">
            @foreach ($sponsored as $item)<x-sponsored-card :item="$item" />@endforeach
        </section>
    @endif

    @if (count($page->faqList()))
        <section class="mt-10">
            <h2 class="font-display text-xl font-bold">Frequently asked questions</h2>
            <div class="mt-3 space-y-3">
                @foreach ($page->faqList() as $f)
                    <details class="card p-4">
                        <summary class="font-semibold cursor-pointer">{{ $f['q'] }}</summary>
                        <p class="text-muted text-sm mt-2">{{ $f['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    <div class="card p-5 mt-10 flex flex-col sm:flex-row items-start sm:items-center gap-4" style="background:linear-gradient(120deg,rgba(15,98,254,.06),rgba(0,184,169,.08))">
        <div class="flex-1"><p class="font-semibold">Turn this into your own plan</p><p class="text-sm text-muted">Free day-by-day itinerary with budget and packing list.</p></div>
        <a href="{{ route('planner', array_filter(['destination' => $page->destination ?: $page->city])) }}" class="btn btn-primary text-sm"><i data-lucide="sparkles" class="w-4 h-4"></i> Plan this trip</a>
    </div>

    @if ($related->count())
        <section class="mt-10">
            <h2 class="font-display text-lg font-bold">Related guides</h2>
            <ul class="mt-3 space-y-2">
                @foreach ($related as $r)<li><a class="text-primary font-semibold" href="{{ route('guides.show', $r->slug) }}">{{ $r->h1 }}</a></li>@endforeach
            </ul>
        </section>
    @endif
</article>
@endsection
