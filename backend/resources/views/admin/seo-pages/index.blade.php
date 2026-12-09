@extends('layouts.admin')
@section('title', 'SEO guides')
@section('heading', 'SEO guides')

@section('content')
@php
    $categories = config('tripcash.categories', []);
    $typeLabel = fn ($t) => ucfirst(str_replace('_', ' ', (string) $t));
@endphp

<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5">
    <p class="text-muted text-sm max-w-2xl">Guides, city and route pages that answer real traveller questions. Published pages are added to the sitemap unless marked noindex.</p>
    <a href="{{ route('admin.seo-pages.create') }}" class="btn btn-primary text-sm"><i data-lucide="plus" class="w-4 h-4"></i> New page</a>
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-4">
        <form method="GET" action="{{ route('admin.seo-pages.index') }}" class="card p-4 flex flex-col sm:flex-row gap-3 sm:items-end" role="search">
            <div class="flex-1">
                <label for="seo-q" class="text-xs font-semibold">Search H1</label>
                <input id="seo-q" type="search" name="q" value="{{ request('q') }}" class="input mt-1" placeholder="e.g. Goa">
            </div>
            <div>
                <label for="seo-status" class="text-xs font-semibold">Status</label>
                <select id="seo-status" name="status" class="input mt-1">
                    <option value="">All</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="published" @selected(request('status') === 'published')>Published</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button class="btn btn-dark text-sm">Filter</button>
                @if (request()->hasAny(['q', 'status']))
                    <a href="{{ route('admin.seo-pages.index') }}" class="btn btn-ghost text-sm">Reset</a>
                @endif
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-muted border-b border-slate-100">
                        <tr>
                            <th class="p-4 font-semibold">Page</th>
                            <th class="p-4 font-semibold">Type</th>
                            <th class="p-4 font-semibold">City</th>
                            <th class="p-4 font-semibold">Status</th>
                            <th class="p-4 font-semibold">Updated</th>
                            <th class="p-4 font-semibold text-right"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pages as $page)
                            <tr class="border-b border-slate-50 hover:bg-slate-50 align-top">
                                <td class="p-4">
                                    <a href="{{ route('admin.seo-pages.edit', $page) }}" class="font-medium hover:text-primary">{{ $page->h1 }}</a>
                                    <p class="text-xs text-muted font-mono break-all">/guides/{{ $page->slug }}</p>
                                </td>
                                <td class="p-4">{{ $typeLabel($page->type) }}</td>
                                <td class="p-4">{{ $page->city ?: '—' }}</td>
                                <td class="p-4">
                                    <div class="flex flex-wrap gap-1">
                                        <span class="pill {{ $page->status === 'published' ? 'pill-cashback' : 'pill-muted' }}">{{ ucfirst($page->status) }}</span>
                                        @if ($page->ai_generated)<span class="pill pill-deal">AI draft</span>@endif
                                        @if ($page->noindex)<span class="pill pill-muted">noindex</span>@endif
                                    </div>
                                </td>
                                <td class="p-4 whitespace-nowrap text-muted" title="{{ $page->updated_at?->toDayDateTimeString() }}">{{ $page->updated_at?->diffForHumans() }}</td>
                                <td class="p-4 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.seo-pages.edit', $page) }}" class="btn btn-ghost text-xs">Edit</a>
                                    @if ($page->status === 'published')
                                        <a href="{{ route('guides.show', $page->slug) }}" target="_blank" rel="noopener" class="btn btn-ghost text-xs"><i data-lucide="external-link" class="w-3.5 h-3.5"></i> View</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><x-empty-state icon="file-search" text="No pages match. Create one or ask the AI for a draft." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $pages->links() }}</div>
        </div>
    </div>

    <div>
        <form method="POST" action="{{ route('admin.seo-pages.generate') }}" class="card p-5 space-y-3">
            @csrf
            <h2 class="font-display font-bold flex items-center gap-2"><i data-lucide="sparkles" class="w-4 h-4 text-brand"></i> AI draft</h2>
            <p class="text-xs text-muted">Creates a <strong>draft</strong> only. A person must fact-check it, add first-hand experience and edit it before publishing. Unreviewed AI pages hurt rankings and trust.</p>
            <div>
                <label for="gen-topic" class="text-sm font-semibold">Topic or question</label>
                <input id="gen-topic" name="topic" value="{{ old('topic') }}" maxlength="160" class="input mt-1" placeholder="Best time to visit Goa" required>
                @error('topic')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="gen-type" class="text-sm font-semibold">Type</label>
                <select id="gen-type" name="type" class="input mt-1" required>
                    @foreach (\App\Models\SeoPage::TYPES as $t)
                        <option value="{{ $t }}" @selected(old('type', 'guide') === $t)>{{ $typeLabel($t) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gen-city" class="text-sm font-semibold">City <span class="text-muted font-normal">(optional)</span></label>
                <input id="gen-city" name="city" value="{{ old('city') }}" maxlength="120" class="input mt-1">
            </div>
            <div>
                <label for="gen-category" class="text-sm font-semibold">Category <span class="text-muted font-normal">(optional)</span></label>
                <select id="gen-category" name="category" class="input mt-1">
                    <option value="">None</option>
                    @foreach ($categories as $key => $cat)
                        <option value="{{ $key }}" @selected(old('category') === $key)>{{ $cat['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-brand text-sm w-full"><i data-lucide="wand-2" class="w-4 h-4"></i> Generate draft</button>
            <p class="text-[11px] text-muted">Uses the configured AI providers. Takes up to a minute.</p>
        </form>
    </div>
</div>
@endsection
