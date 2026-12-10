@extends('layouts.admin')
@section('title', 'Legal pages')
@section('heading', 'Legal pages')

@section('content')
<div class="mb-5 rounded-xl bg-warning/10 text-amber-800 text-sm p-4 flex items-start gap-2 max-w-4xl" role="note">
    <i data-lucide="scale" class="w-4 h-4 mt-0.5 shrink-0"></i>
    <div class="space-y-1">
        <p><strong>These texts are drafts.</strong> Have a qualified lawyer review every page before you rely on it, and bump the version when the meaning changes.</p>
        <p>Placeholders such as <code>@{{legal_name}}</code>, <code>@{{address}}</code> and <code>@{{support_email}}</code> are filled in automatically from Settings → business, so keep company details there rather than typing them into the text.</p>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100">
                <tr>
                    <th class="p-4 font-semibold">Page</th>
                    <th class="p-4 font-semibold">Version</th>
                    <th class="p-4 font-semibold">Effective</th>
                    <th class="p-4 font-semibold">Published</th>
                    <th class="p-4 font-semibold">Updated</th>
                    <th class="p-4 font-semibold text-right"><span class="sr-only">Actions</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pages as $page)
                    <tr class="border-b border-slate-50 hover:bg-slate-50">
                        <td class="p-4">
                            <a href="{{ route('admin.legal-pages.edit', $page) }}" class="font-medium hover:text-primary">{{ $page->title }}</a>
                            <p class="text-xs text-muted font-mono">{{ $page->slug }}</p>
                        </td>
                        <td class="p-4">
                            @if (\Illuminate\Support\Str::contains(strtolower((string) $page->version), 'draft'))
                                <span class="pill pill-deal" title="Not yet reviewed by a lawyer">{{ $page->version }}</span>
                            @else
                                <span class="pill pill-muted">{{ $page->version }}</span>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap">{{ $page->effective_at?->format('d M Y') ?? '—' }}</td>
                        <td class="p-4"><span class="pill {{ $page->is_published ? 'pill-cashback' : 'pill-muted' }}">{{ $page->is_published ? 'Published' : 'Hidden' }}</span></td>
                        <td class="p-4 text-muted whitespace-nowrap">{{ $page->updated_at?->diffForHumans() }}</td>
                        <td class="p-4 text-right whitespace-nowrap">
                            <a href="{{ route('admin.legal-pages.edit', $page) }}" class="btn btn-ghost text-xs">Edit</a>
                            @if ($page->is_published)
                                <a href="{{ route('legal.show', $page->slug) }}" target="_blank" rel="noopener" class="btn btn-ghost text-xs"><i data-lucide="external-link" class="w-3.5 h-3.5"></i> View</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state icon="scale" text="No legal pages found. Run the database seeder to create the default drafts." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
