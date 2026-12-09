@extends('layouts.admin')
@section('title', 'AI Assistant')
@section('heading', 'AI Assistant & Planner')

@section('content')
<div class="max-w-4xl space-y-6">
    <div class="card p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold">Models & API keys</h2>
                <p class="text-sm text-muted">Models are managed as providers (any OpenAI-compatible base URL + key), tried in priority order with automatic fallback.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.ai-providers.index') }}" class="btn btn-primary text-sm"><i data-lucide="cpu" class="w-4 h-4"></i> Manage AI providers</a>
                <form method="POST" action="{{ route('admin.ai.test') }}">@csrf<button class="btn btn-ghost text-sm border border-slate-200"><i data-lucide="flask-conical" class="w-4 h-4"></i> Test AI</button></form>
            </div>
        </div>
        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            @forelse ($providers as $p)
                <span class="pill {{ $p->is_active && $p->hasKey() ? 'pill-cashback' : 'pill-muted' }}">
                    <i data-lucide="{{ $p->is_active && $p->hasKey() ? 'check-circle' : 'circle' }}" class="w-3.5 h-3.5"></i>
                    {{ $p->priority }} · {{ $p->name }} · {{ $p->is_active ? ($p->hasKey() ? 'active' : 'no key') : 'off' }}
                </span>
            @empty
                <span class="text-muted">No providers yet. Add one to enable the assistant and trip planner.</span>
            @endforelse
        </div>
        <p class="text-xs text-muted mt-3">Without an active provider the assistant shows partner options only, and the trip planner asks users to try again later. It never invents a plan.</p>
    </div>

    <form method="POST" action="{{ route('admin.ai.update') }}" class="space-y-6">
        @csrf @method('PUT')

        <div class="card p-6 space-y-4">
            <h2 class="font-display font-bold">General</h2>
            <label class="flex items-center justify-between gap-3">
                <span><span class="font-semibold text-sm">Enable AI assistant</span><span class="block text-xs text-muted">Show the assistant on the site and accept questions.</span></span>
                <select name="enabled" class="input w-32">
                    <option value="1" @selected($get('ai.enabled', true))>Enabled</option>
                    <option value="0" @selected(! $get('ai.enabled', true))>Disabled</option>
                </select>
            </label>
            <div><label class="text-sm font-semibold">Assistant name</label><input name="assistant_name" value="{{ $get('ai.assistant_name', 'TrivCash AI') }}" class="input mt-1"></div>
            <div><label class="text-sm font-semibold">Welcome message</label><textarea name="welcome_message" rows="2" class="input mt-1">{{ $get('ai.welcome_message') }}</textarea></div>
            <div>
                <label class="text-sm font-semibold">Quick suggestions <span class="text-muted font-normal">(one per line)</span></label>
                <textarea name="suggestions" rows="4" class="input mt-1" placeholder="Where to stay in Manali with kids?">{{ $get('ai.suggestions') }}</textarea>
            </div>
        </div>

        <div class="card p-6 space-y-4">
            <h2 class="font-display font-bold">Behaviour</h2>
            <div>
                <label class="text-sm font-semibold">Assistant system prompt <span class="text-muted font-normal">(blank = default)</span></label>
                <textarea name="system_prompt" rows="5" class="input mt-1" placeholder="You are the TrivCash travel assistant…">{{ $get('ai.system_prompt') }}</textarea>
                <p class="text-xs text-muted mt-1">Fixed safety rules are always added: no invented prices or links, bookings happen on partner sites.</p>
            </div>
            <div>
                <label class="text-sm font-semibold">Trip planner extra instructions <span class="text-muted font-normal">(optional)</span></label>
                <textarea name="planner_prompt" rows="4" class="input mt-1" placeholder="Prefer vegetarian food options; include one rest slot per day…">{{ $get('ai.planner_prompt') }}</textarea>
                <p class="text-xs text-muted mt-1">Added before the planner's built-in JSON format rules.</p>
            </div>
        </div>

        <button class="btn btn-primary">Save settings</button>
    </form>
</div>
@endsection
