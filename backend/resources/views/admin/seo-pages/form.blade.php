@extends('layouts.admin')
@section('title', $page->exists ? 'Edit SEO page' : 'New SEO page')
@section('heading', $page->exists ? 'Edit: '.$page->h1 : 'New SEO page')

@section('content')
@php
    $categories = config('tripcash.categories', []);
    $action = $page->exists ? route('admin.seo-pages.update', $page) : route('admin.seo-pages.store');
    $hasOld = session()->hasOldInput();
    $faqs = collect(old('faqs', $page->faqs ?? []))->filter(fn ($f) => is_array($f) && (filled($f['q'] ?? null) || filled($f['a'] ?? null)))->values()->all();
    $faqRows = array_merge($faqs, array_fill(0, 3, ['q' => '', 'a' => '']));
@endphp

@if ($page->ai_generated)
    <div class="mb-5 rounded-xl bg-deal/10 text-orange-800 text-sm p-4 flex items-start gap-2 max-w-4xl" role="alert">
        <i data-lucide="sparkles" class="w-4 h-4 mt-0.5 shrink-0"></i>
        <div>
            <p class="font-semibold">AI generated — review before publishing.</p>
            <p>Check every fact, price range and date. Add your own experience and remove anything you cannot verify.</p>
        </div>
    </div>
@endif

<div class="flex flex-wrap items-center gap-2 mb-5">
    <a href="{{ route('admin.seo-pages.index') }}" class="btn btn-ghost text-sm"><i data-lucide="arrow-left" class="w-4 h-4"></i> All pages</a>
    @if ($page->exists && $page->status === 'published')
        <a href="{{ route('guides.show', $page->slug) }}" target="_blank" rel="noopener" class="btn btn-ghost text-sm"><i data-lucide="external-link" class="w-4 h-4"></i> View live page</a>
    @endif
</div>

<form method="POST" action="{{ $action }}" class="max-w-4xl space-y-6">
    @csrf
    @if ($page->exists) @method('PUT') @endif

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Search appearance</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="seo-slug" class="text-sm font-semibold">Slug</label>
                <input id="seo-slug" name="slug" value="{{ old('slug', $page->slug) }}" maxlength="190" class="input mt-1 font-mono text-xs" placeholder="best-time-to-visit-goa" required>
                <p class="text-xs text-muted mt-1">Letters, numbers, dashes. Changing it breaks existing links.</p>
                @error('slug')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="seo-type" class="text-sm font-semibold">Type</label>
                <select id="seo-type" name="type" class="input mt-1" required>
                    @foreach (\App\Models\SeoPage::TYPES as $t)
                        <option value="{{ $t }}" @selected(old('type', $page->type) === $t)>{{ ucfirst(str_replace('_', ' ', $t)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2" x-data="{ n: 0 }" x-init="n = $refs.f.value.length">
                <label for="seo-title" class="text-sm font-semibold">SEO title</label>
                <input id="seo-title" x-ref="f" @input="n = $event.target.value.length" name="title" value="{{ old('title', $page->title) }}" maxlength="190" class="input mt-1" required>
                <p class="text-xs mt-1" :class="n > 60 ? 'text-warning' : 'text-muted'"><span x-text="n"></span> characters · aim for 60 or fewer so Google shows it in full.</p>
                @error('title')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="seo-h1" class="text-sm font-semibold">H1 (page heading)</label>
                <input id="seo-h1" name="h1" value="{{ old('h1', $page->h1) }}" maxlength="190" class="input mt-1" required>
                @error('h1')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2" x-data="{ n: 0 }" x-init="n = $refs.f.value.length">
                <label for="seo-meta" class="text-sm font-semibold">Meta description</label>
                <textarea id="seo-meta" x-ref="f" @input="n = $event.target.value.length" name="meta_description" rows="2" maxlength="300" class="input mt-1" required>{{ old('meta_description', $page->meta_description) }}</textarea>
                <p class="text-xs mt-1" :class="n > 155 ? 'text-warning' : 'text-muted'"><span x-text="n"></span> characters · aim for 155 or fewer.</p>
                @error('meta_description')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Content</h2>
        <div>
            <label for="seo-answer" class="text-sm font-semibold">Direct answer</label>
            <textarea id="seo-answer" name="answer" rows="3" maxlength="1500" class="input mt-1" required>{{ old('answer', $page->answer) }}</textarea>
            <p class="text-xs text-muted mt-1">2–4 sentences that answer the main question directly. Shown at the top of the page; answer engines and AI assistants often quote it.</p>
            @error('answer')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="seo-body" class="text-sm font-semibold">Body (Markdown)</label>
            <textarea id="seo-body" name="body" rows="24" maxlength="100000" class="input mt-1 font-mono text-xs leading-relaxed" required>{{ old('body', $page->body) }}</textarea>
            <p class="text-xs text-muted mt-1">Use <code>## Heading</code>, lists and links. Raw HTML is stripped when the page is shown.</p>
            @error('body')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="card p-6 space-y-4">
        <div>
            <h2 class="font-display font-bold">FAQs</h2>
            <p class="text-xs text-muted">Rows with an empty question or answer are dropped on save. Up to 15.</p>
        </div>
        <div class="space-y-3">
            @foreach ($faqRows as $i => $faq)
                <fieldset class="rounded-xl border border-slate-100 p-3 grid gap-2">
                    <legend class="text-xs text-muted px-1">FAQ {{ $i + 1 }}</legend>
                    <label for="faq-{{ $i }}-q" class="sr-only">Question {{ $i + 1 }}</label>
                    <input id="faq-{{ $i }}-q" name="faqs[{{ $i }}][q]" value="{{ $faq['q'] ?? '' }}" maxlength="300" class="input" placeholder="Question">
                    <label for="faq-{{ $i }}-a" class="sr-only">Answer {{ $i + 1 }}</label>
                    <textarea id="faq-{{ $i }}-a" name="faqs[{{ $i }}][a]" rows="2" maxlength="1500" class="input" placeholder="Answer (1–3 sentences)">{{ $faq['a'] ?? '' }}</textarea>
                </fieldset>
            @endforeach
        </div>
    </div>

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Context</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="seo-city" class="text-sm font-semibold">City</label>
                <input id="seo-city" name="city" value="{{ old('city', $page->city) }}" maxlength="120" class="input mt-1">
            </div>
            <div>
                <label for="seo-category" class="text-sm font-semibold">Category</label>
                <select id="seo-category" name="category" class="input mt-1">
                    <option value="">None</option>
                    @foreach ($categories as $key => $cat)
                        <option value="{{ $key }}" @selected(old('category', $page->category) === $key)>{{ $cat['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="seo-origin" class="text-sm font-semibold">Origin <span class="text-muted font-normal">(routes)</span></label>
                <input id="seo-origin" name="origin" value="{{ old('origin', $page->origin) }}" maxlength="120" class="input mt-1">
            </div>
            <div>
                <label for="seo-destination" class="text-sm font-semibold">Destination</label>
                <input id="seo-destination" name="destination" value="{{ old('destination', $page->destination) }}" maxlength="120" class="input mt-1">
            </div>
            <div>
                <label for="seo-image" class="text-sm font-semibold">Image URL</label>
                <input id="seo-image" type="url" name="image_url" value="{{ old('image_url', $page->image_url) }}" maxlength="1024" class="input mt-1" placeholder="https://…">
                @error('image_url')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="seo-author" class="text-sm font-semibold">Author name</label>
                <input id="seo-author" name="author_name" value="{{ old('author_name', $page->author_name) }}" maxlength="120" class="input mt-1" placeholder="Shown as the byline">
            </div>
        </div>
    </div>

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Publishing</h2>
        <div class="grid sm:grid-cols-2 gap-4 items-end">
            <div>
                <label for="seo-status-f" class="text-sm font-semibold">Status</label>
                <select id="seo-status-f" name="status" class="input mt-1" required>
                    <option value="draft" @selected(old('status', $page->status) === 'draft')>Draft (not public)</option>
                    <option value="published" @selected(old('status', $page->status) === 'published')>Published</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm pb-3"><input type="checkbox" name="noindex" value="1" class="rounded border-slate-300" @checked($hasOld ? old('noindex') : $page->noindex)> noindex (hide from search engines and sitemap)</label>
        </div>
        @if ($page->published_at)
            <p class="text-xs text-muted">First published {{ $page->published_at->format('d M Y, H:i') }}.</p>
        @endif
    </div>

    <div class="flex gap-2">
        <button class="btn btn-primary">Save page</button>
        <a href="{{ route('admin.seo-pages.index') }}" class="btn btn-ghost">Cancel</a>
    </div>
</form>

@if ($page->exists)
    <form method="POST" action="{{ route('admin.seo-pages.destroy', $page) }}" class="max-w-4xl mt-6 pt-6 border-t border-slate-200" onsubmit="return confirm('Delete this page permanently?')">
        @csrf @method('DELETE')
        <button class="btn btn-ghost text-sm text-danger"><i data-lucide="trash-2" class="w-4 h-4"></i> Delete page</button>
    </form>
@endif
@endsection
