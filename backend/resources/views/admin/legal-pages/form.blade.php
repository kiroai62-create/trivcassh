@extends('layouts.admin')
@section('title', 'Edit '.$page->title)
@section('heading', 'Edit: '.$page->title)

@section('content')
@php $hasOld = session()->hasOldInput(); @endphp

<div class="flex flex-wrap items-center gap-2 mb-5">
    <a href="{{ route('admin.legal-pages.index') }}" class="btn btn-ghost text-sm"><i data-lucide="arrow-left" class="w-4 h-4"></i> All legal pages</a>
    @if ($page->is_published)
        <a href="{{ route('legal.show', $page->slug) }}" target="_blank" rel="noopener" class="btn btn-ghost text-sm"><i data-lucide="external-link" class="w-4 h-4"></i> View public page</a>
    @endif
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.legal-pages.update', $page) }}" class="lg:col-span-2 space-y-5">
        @csrf @method('PUT')
        <div class="card p-6 space-y-4">
            <div>
                <label for="lg-title" class="text-sm font-semibold">Title</label>
                <input id="lg-title" name="title" value="{{ old('title', $page->title) }}" maxlength="160" class="input mt-1" required>
                @error('title')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="lg-summary" class="text-sm font-semibold">Summary <span class="text-muted font-normal">(optional, plain language)</span></label>
                <textarea id="lg-summary" name="summary" rows="2" maxlength="300" class="input mt-1">{{ old('summary', $page->summary) }}</textarea>
                @error('summary')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="lg-body" class="text-sm font-semibold">Body (Markdown)</label>
                <textarea id="lg-body" name="body" rows="30" maxlength="200000" class="input mt-1 font-mono text-xs leading-relaxed" required>{{ old('body', $page->body) }}</textarea>
                @error('body')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid sm:grid-cols-3 gap-4 items-end">
                <div>
                    <label for="lg-version" class="text-sm font-semibold">Version</label>
                    <input id="lg-version" name="version" value="{{ old('version', $page->version) }}" maxlength="20" class="input mt-1" placeholder="1.0" required>
                    @error('version')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="lg-effective" class="text-sm font-semibold">Effective date</label>
                    <input id="lg-effective" type="date" name="effective_at" value="{{ old('effective_at', $page->effective_at?->format('Y-m-d')) }}" class="input mt-1">
                    @error('effective_at')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2 text-sm pb-3"><input type="checkbox" name="is_published" value="1" class="rounded border-slate-300" @checked($hasOld ? old('is_published') : $page->is_published)> Published</label>
            </div>
        </div>
        <div class="flex gap-2">
            <button class="btn btn-primary">Save page</button>
            <a href="{{ route('admin.legal-pages.index') }}" class="btn btn-ghost">Cancel</a>
        </div>
    </form>

    <aside class="space-y-5">
        <div class="card p-5">
            <h2 class="font-display font-bold mb-2">Placeholders</h2>
            <p class="text-xs text-muted mb-3">Type these exactly (including the double braces). They are replaced when the page is shown.</p>
            <dl class="text-sm space-y-2">
                <div><dt><code>@{{site_name}}</code></dt><dd class="text-xs text-muted">Site name (Settings → site)</dd></div>
                <div><dt><code>@{{domain}}</code></dt><dd class="text-xs text-muted">Site domain</dd></div>
                <div><dt><code>@{{legal_name}}</code></dt><dd class="text-xs text-muted">Registered company name (Settings → business)</dd></div>
                <div><dt><code>@{{address}}</code></dt><dd class="text-xs text-muted">Registered office address (Settings → business)</dd></div>
                <div><dt><code>@{{support_email}}</code></dt><dd class="text-xs text-muted">Support email</dd></div>
                <div><dt><code>@{{grievance_name}}</code></dt><dd class="text-xs text-muted">Grievance Officer name</dd></div>
                <div><dt><code>@{{grievance_email}}</code></dt><dd class="text-xs text-muted">Grievance Officer email</dd></div>
                <div><dt><code>@{{sponsor_fee}}</code></dt><dd class="text-xs text-muted">Partner review fee, e.g. USD 9.00</dd></div>
                <div><dt><code>@{{hold_days}}</code></dt><dd class="text-xs text-muted">Cashback hold period in days</dd></div>
                <div><dt><code>@{{min_withdrawal}}</code></dt><dd class="text-xs text-muted">Minimum withdrawal amount</dd></div>
            </dl>
        </div>
        <div class="rounded-xl bg-warning/10 text-amber-800 text-xs p-4">
            Have a qualified lawyer review changes before publishing. Change the version and effective date whenever the meaning changes so users can see what they agreed to.
        </div>
    </aside>
</div>
@endsection
