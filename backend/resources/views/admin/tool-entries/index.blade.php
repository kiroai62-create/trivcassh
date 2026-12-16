@extends('layouts.admin')
@section('title', 'Tool data')
@section('heading', 'Tool data')

@section('content')
<div class="card p-4 mb-5 text-sm text-muted">
    Verified reference entries shown by the free data tools. Add only information you checked on an <b>official source</b>, with its link and the date you checked. Tools show "no verified entry yet" plus official links when nothing matches.
</div>
<nav class="flex flex-wrap gap-2 mb-5">
    @foreach ($dataTools as $t)
        <a href="{{ route('admin.tool-entries.index', ['tool' => $t['slug']]) }}" class="pill {{ $t['slug'] === $tool['slug'] ? 'pill-brand' : 'pill-muted' }} px-3 py-2">{{ $t['name'] }} <span class="opacity-70">({{ $counts[$t['slug']] ?? 0 }})</span></a>
    @endforeach
</nav>
<div class="flex items-center justify-between mb-3">
    <h2 class="font-display font-bold">{{ $tool['name'] }}</h2>
    <div class="flex gap-2">
        <a href="{{ route('tools.show', $tool['slug']) }}" target="_blank" class="btn btn-ghost text-sm border border-slate-200">View tool</a>
        <a href="{{ route('admin.tool-entries.create', ['tool' => $tool['slug']]) }}" class="btn btn-primary text-sm"><i data-lucide="plus" class="w-4 h-4"></i> Add entry</a>
    </div>
</div>
<div class="card overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="text-left text-muted border-b border-slate-100">
            <tr><th class="p-3">Title</th>@foreach ($tool['filters'] as $k)<th class="p-3">{{ ucfirst(str_replace('_', ' ', $k)) }}</th>@endforeach<th class="p-3">Verified</th><th class="p-3">Active</th><th class="p-3"></th></tr>
        </thead>
        <tbody>
            @forelse ($entries as $e)
                <tr class="border-b border-slate-50">
                    <td class="p-3 font-semibold">{{ $e->title }}</td>
                    @foreach ($tool['filters'] as $k)<td class="p-3">{{ $e->data[$k] ?? '—' }}</td>@endforeach
                    <td class="p-3">{{ $e->verified_at?->format('d M Y') }} @if ($e->verified_at && $e->verified_at->lt(now()->subMonths(6)))<span class="pill pill-deal">re-check</span>@endif</td>
                    <td class="p-3">{{ $e->is_active ? 'Yes' : 'No' }}</td>
                    <td class="p-3 text-right"><a href="{{ route('admin.tool-entries.edit', $e) }}" class="text-primary font-semibold">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($tool['filters']) + 4 }}" class="p-6 text-center text-muted">No entries yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $entries->links() }}</div>
@endsection
