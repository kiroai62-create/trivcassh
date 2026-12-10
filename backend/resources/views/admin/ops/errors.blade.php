@extends('layouts.admin')
@section('title', 'Error inbox')
@section('heading', 'Error inbox')

@section('content')
@php
    $tabs = ['open' => 'Open', 'investigating' => 'Investigating', 'resolved' => 'Resolved', 'ignored' => 'Ignored', 'all' => 'All'];
    $statusPill = ['open' => 'pill-deal', 'investigating' => 'pill-brand', 'resolved' => 'pill-cashback', 'ignored' => 'pill-muted'];
@endphp

<div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5">
    <nav class="flex flex-wrap gap-2" aria-label="Filter by status">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.ops.errors.index', ['status' => $key]) }}"
               class="pill {{ $status === $key ? 'pill-brand' : 'pill-muted' }} px-3 py-2" @if ($status === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <a href="{{ route('admin.ops.index') }}" class="btn btn-ghost text-sm"><i data-lucide="activity" class="w-4 h-4"></i> Operations</a>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100">
                <tr>
                    <th class="p-4 font-semibold">Error</th>
                    <th class="p-4 font-semibold">Location</th>
                    <th class="p-4 font-semibold text-right">Count</th>
                    <th class="p-4 font-semibold">Last seen</th>
                    <th class="p-4 font-semibold">Assignee</th>
                    <th class="p-4 font-semibold">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($incidents as $err)
                    <tr class="border-b border-slate-50 hover:bg-slate-50 align-top">
                        <td class="p-4 max-w-md">
                            <a href="{{ route('admin.ops.errors.show', $err) }}" class="font-medium font-mono text-xs hover:text-primary" title="{{ $err->exception_class }}">{{ class_basename((string) $err->exception_class) }}</a>
                            <p class="text-xs text-muted break-words mt-0.5">{{ \Illuminate\Support\Str::limit((string) $err->message, 160) }}</p>
                        </td>
                        <td class="p-4 font-mono text-xs text-muted break-all max-w-xs">{{ $err->file ? \Illuminate\Support\Str::after((string) $err->file, base_path().DIRECTORY_SEPARATOR) : '—' }}@if ($err->line):{{ $err->line }}@endif</td>
                        <td class="p-4 text-right font-semibold">{{ number_format((int) $err->occurrences) }}</td>
                        <td class="p-4 whitespace-nowrap text-muted" title="{{ $err->last_seen_at?->toDayDateTimeString() }}">{{ $err->last_seen_at?->diffForHumans() ?? '—' }}</td>
                        <td class="p-4">{{ $err->assignee?->name ?? '—' }}</td>
                        <td class="p-4"><span class="pill {{ $statusPill[$err->status] ?? 'pill-muted' }}">{{ ucfirst($err->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty-state icon="check-circle-2" text="No errors with this status." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $incidents->links() }}</div>
</div>
@endsection
