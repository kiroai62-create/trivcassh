@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 grid lg:grid-cols-[1fr_15rem] gap-8">
    <article>
        <h1 class="font-display text-3xl font-extrabold">{{ $page->title }}</h1>
        <p class="text-xs text-muted mt-2">Version {{ $page->version }}@if ($page->effective_at) · effective {{ $page->effective_at->format('d M Y') }}@endif · last updated {{ $page->updated_at->format('d M Y') }}</p>
        <div class="prose prose-slate max-w-none mt-6 prose-headings:font-display prose-a:text-primary prose-table:text-sm">
            {!! $page->bodyHtml() !!}
        </div>
    </article>
    <aside class="lg:sticky lg:top-20 self-start card p-4">
        <p class="text-xs font-bold uppercase tracking-wide text-muted">Policies</p>
        <ul class="mt-2 space-y-1.5 text-sm">
            @foreach ($others as $o)
                <li><a href="{{ route('legal.show', $o->slug) }}" class="{{ $o->slug === $page->slug ? 'text-primary font-semibold' : 'text-ink hover:text-primary' }}">{{ $o->title }}</a></li>
            @endforeach
        </ul>
    </aside>
</div>
@endsection
