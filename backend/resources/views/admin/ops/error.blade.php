@extends('layouts.admin')
@section('title', 'Incident #'.$error->id)
@section('heading', 'Incident #'.$error->id)

@section('content')
@php
    $statusPill = ['open' => 'pill-deal', 'investigating' => 'pill-brand', 'resolved' => 'pill-cashback', 'ignored' => 'pill-muted'];
    $file = $error->file ? \Illuminate\Support\Str::after((string) $error->file, base_path().DIRECTORY_SEPARATOR) : null;
@endphp

<div class="flex flex-wrap items-center gap-2 mb-5">
    <a href="{{ route('admin.ops.errors.index') }}" class="btn btn-ghost text-sm"><i data-lucide="arrow-left" class="w-4 h-4"></i> Error inbox</a>
    <span class="pill {{ $statusPill[$error->status] ?? 'pill-muted' }}">{{ ucfirst($error->status) }}</span>
    @if ($error->level)<span class="pill pill-muted">{{ $error->level }}</span>@endif
</div>

<div class="grid gap-5 lg:grid-cols-3">
    <div class="lg:col-span-2 space-y-5">
        <div class="card p-6">
            <p class="font-mono text-xs text-muted break-all">{{ $error->exception_class }}</p>
            <h2 class="font-display font-bold text-lg mt-1 break-words">{{ $error->message ?: 'No message' }}</h2>
            @if ($file)
                <p class="font-mono text-xs text-muted mt-2 break-all">{{ $file }}@if ($error->line):{{ $error->line }}@endif</p>
            @endif

            <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm mt-5">
                <div><dt class="text-xs text-muted">Occurrences</dt><dd class="font-semibold">{{ number_format((int) $error->occurrences) }}</dd></div>
                <div><dt class="text-xs text-muted">Assigned to</dt><dd>{{ $error->assignee?->name ?? 'Nobody' }}</dd></div>
                <div><dt class="text-xs text-muted">First seen</dt><dd>{{ $error->first_seen_at?->format('d M Y, H:i:s') ?? '—' }} @if ($error->first_seen_at)<span class="text-muted text-xs">({{ $error->first_seen_at->diffForHumans() }})</span>@endif</dd></div>
                <div><dt class="text-xs text-muted">Last seen</dt><dd>{{ $error->last_seen_at?->format('d M Y, H:i:s') ?? '—' }} @if ($error->last_seen_at)<span class="text-muted text-xs">({{ $error->last_seen_at->diffForHumans() }})</span>@endif</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-muted">Last request</dt>
                    <dd class="font-mono text-xs break-all">{{ $error->last_method ? $error->last_method.' ' : '' }}{{ $error->last_url ?: '—' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-muted">Last request ID</dt>
                    <dd>
                        <span class="font-mono text-xs break-all">{{ $error->last_request_id ?: '—' }}</span>
                        @if ($error->last_request_id)
                            <p class="text-xs text-muted mt-0.5">Search the application logs for this ID to see every log line from the failing request.</p>
                        @endif
                    </dd></div>
                @if ($error->last_user_id)
                    <div><dt class="text-xs text-muted">Last user ID</dt><dd class="font-mono text-xs">{{ $error->last_user_id }}</dd></div>
                @endif
                @if ($error->resolved_at)
                    <div><dt class="text-xs text-muted">Resolved</dt><dd>{{ $error->resolved_at->format('d M Y, H:i') }}</dd></div>
                @endif
                <div class="sm:col-span-2"><dt class="text-xs text-muted">Fingerprint</dt><dd class="font-mono text-[11px] text-muted break-all">{{ $error->fingerprint }}</dd></div>
            </dl>
        </div>

        <div class="card p-6">
            <h2 class="font-display font-bold mb-3">Stack trace (excerpt)</h2>
            @if ($error->trace_excerpt)
                <pre class="text-[11px] leading-relaxed bg-secondary text-slate-200 rounded-xl p-4 overflow-x-auto max-h-[32rem] whitespace-pre">{{ $error->trace_excerpt }}</pre>
            @else
                <p class="text-sm text-muted">No trace was recorded.</p>
            @endif
        </div>
    </div>

    <form method="POST" action="{{ route('admin.ops.errors.update', $error) }}" class="card p-5 space-y-4 h-fit">
        @csrf @method('PUT')
        <h2 class="font-display font-bold">Update incident</h2>
        <div>
            <label for="err-status" class="text-sm font-semibold">Status</label>
            <select id="err-status" name="status" class="input mt-1" required>
                @foreach (\App\Models\SystemError::STATUSES as $s)
                    <option value="{{ $s }}" @selected(old('status', $error->status) === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="err-assignee" class="text-sm font-semibold">Assigned to</label>
            <select id="err-assignee" name="assigned_to" class="input mt-1">
                <option value="">Nobody</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" @selected((string) old('assigned_to', $error->assigned_to) === (string) $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="err-note" class="text-sm font-semibold">Resolution note</label>
            <textarea id="err-note" name="resolution_note" rows="6" maxlength="5000" class="input mt-1" placeholder="What caused it, what you changed, how to prevent it">{{ old('resolution_note', $error->resolution_note) }}</textarea>
            @error('resolution_note')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
        </div>
        <p class="text-xs text-muted">A resolved incident reopens automatically if the same error happens again. Ignored incidents stay ignored.</p>
        <button class="btn btn-primary w-full">Save</button>
    </form>
</div>
@endsection
