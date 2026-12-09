@extends('layouts.admin')
@section('title', 'AI providers')
@section('heading', 'AI providers')

@section('content')
@php
    $presets = \App\Http\Controllers\Admin\AiProviderController::PRESETS;
    $byId = $providers->keyBy('id');
@endphp

<div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-3 mb-5">
    <div class="text-sm text-muted max-w-2xl space-y-1">
        <p>Any OpenAI-compatible platform works: add its base URL, API key and model. Active providers are tried in priority order (lowest first) and the next one is used automatically if a call fails. A daily token limit is optional and stops a provider for the rest of the day once reached.</p>
        <p class="text-warning font-medium flex items-start gap-1.5"><i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5 shrink-0"></i> Only add third-party aggregator platforms you trust. Every prompt, including user questions, passes through them.</p>
    </div>
    <div x-data="{ open:false }" class="relative shrink-0" @keydown.escape.window="open=false" @click.outside="open=false">
        <button type="button" @click="open=!open" class="btn btn-primary text-sm" :aria-expanded="open.toString()" aria-haspopup="true">
            <i data-lucide="plus" class="w-4 h-4"></i> Add provider <i data-lucide="chevron-down" class="w-4 h-4"></i>
        </button>
        <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-72 card p-1.5 z-30" role="menu">
            @foreach ($presets as $key => [$pName, $pUrl, $pModel])
                <a href="{{ route('admin.ai-providers.create', ['preset' => $key]) }}" class="block rounded-lg px-3 py-2 text-sm hover:bg-slate-50" role="menuitem">
                    <span class="font-semibold">{{ $pName }}</span>
                    @if ($pModel)<span class="block text-xs text-muted font-mono truncate">{{ $pModel }}</span>@endif
                </a>
            @endforeach
        </div>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left text-muted border-b border-slate-100">
                <tr>
                    <th class="p-4 font-semibold">Priority</th>
                    <th class="p-4 font-semibold">Provider</th>
                    <th class="p-4 font-semibold">Model</th>
                    <th class="p-4 font-semibold">Status</th>
                    <th class="p-4 font-semibold">API key</th>
                    <th class="p-4 font-semibold">Today</th>
                    <th class="p-4 font-semibold">Last result</th>
                    <th class="p-4 font-semibold text-right">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($providers as $p)
                    @php $t = $today->get($p->id); @endphp
                    <tr class="border-b border-slate-50 hover:bg-slate-50 align-top">
                        <td class="p-4 font-mono">{{ $p->priority }}</td>
                        <td class="p-4">
                            <p class="font-medium">{{ $p->name }}</p>
                            <p class="text-xs text-muted font-mono break-all">{{ $p->base_url }}</p>
                            @if ($p->daily_token_limit)
                                <p class="text-xs text-muted mt-0.5">Daily limit: {{ number_format($p->daily_token_limit) }} tokens</p>
                            @endif
                        </td>
                        <td class="p-4"><span class="font-mono text-xs">{{ $p->model }}</span></td>
                        <td class="p-4">
                            <form method="POST" action="{{ route('admin.ai-providers.toggle', $p) }}">@csrf @method('PUT')
                                <button class="pill {{ $p->is_active ? 'pill-cashback' : 'pill-muted' }}" title="{{ $p->is_active ? 'Click to disable' : 'Click to enable' }}">{{ $p->is_active ? 'Active' : 'Disabled' }}</button>
                            </form>
                        </td>
                        <td class="p-4">
                            @if ($p->hasKey())
                                <span class="pill pill-brand"><i data-lucide="key-round" class="w-3 h-3"></i> Set</span>
                            @else
                                <span class="pill pill-deal">Missing</span>
                            @endif
                        </td>
                        <td class="p-4 text-xs whitespace-nowrap">
                            @if ($t)
                                <p>{{ number_format((int) $t->calls) }} calls</p>
                                <p class="text-muted">{{ number_format((int) $t->tokens) }} tokens</p>
                                <p class="{{ (int) $t->errors > 0 ? 'text-danger font-semibold' : 'text-muted' }}">{{ number_format((int) $t->errors) }} errors</p>
                            @else
                                <span class="text-muted">No calls</span>
                            @endif
                        </td>
                        <td class="p-4 text-xs max-w-xs">
                            <p><span class="text-muted">OK:</span> {{ $p->last_success_at?->diffForHumans() ?? '—' }}</p>
                            <p><span class="text-muted">Fail:</span> {{ $p->last_failure_at?->diffForHumans() ?? '—' }}</p>
                            @if ($p->last_error)
                                <p class="text-danger mt-1 break-words" title="{{ $p->last_error }}">{{ \Illuminate\Support\Str::limit($p->last_error, 120) }}</p>
                            @endif
                        </td>
                        <td class="p-4 text-right whitespace-nowrap">
                            <a href="{{ route('admin.ai-providers.edit', $p) }}" class="btn btn-ghost text-xs">Edit</a>
                            <form method="POST" action="{{ route('admin.ai-providers.test', $p) }}" class="inline">@csrf
                                <button class="btn btn-ghost text-xs" @disabled(! $p->hasKey()) title="{{ $p->hasKey() ? 'Send a small test prompt' : 'Add an API key first' }}">Test</button>
                            </form>
                            <form method="POST" action="{{ route('admin.ai-providers.destroy', $p) }}" class="inline" onsubmit="return confirm('Remove this AI provider? Its saved API key is deleted too.')">@csrf @method('DELETE')
                                <button class="btn btn-ghost text-xs text-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><x-empty-state icon="cpu" text="No AI providers yet. Use “Add provider” to connect one." /></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="grid gap-5 lg:grid-cols-2 mt-5">
    <div class="card p-5">
        <h2 class="font-display font-bold mb-3">Usage, last 7 days</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-left text-muted border-b border-slate-100">
                    <tr><th class="py-2 pr-3 font-semibold">Provider</th><th class="py-2 pr-3 font-semibold">Feature</th><th class="py-2 pr-3 font-semibold">Status</th><th class="py-2 pr-3 font-semibold text-right">Calls</th><th class="py-2 pr-3 font-semibold text-right">Tokens</th><th class="py-2 font-semibold text-right">Avg ms</th></tr>
                </thead>
                <tbody>
                    @forelse ($usage->sortBy([['ai_provider_id', 'asc'], ['feature', 'asc']]) as $u)
                        <tr class="border-b border-slate-50">
                            <td class="py-2 pr-3">{{ $byId->get($u->ai_provider_id)?->name ?? ($u->ai_provider_id ? '#'.$u->ai_provider_id : 'None') }}</td>
                            <td class="py-2 pr-3">{{ $u->feature ?: '—' }}</td>
                            <td class="py-2 pr-3"><span class="pill {{ $u->status === 'error' ? 'pill-deal' : 'pill-cashback' }}">{{ $u->status }}</span></td>
                            <td class="py-2 pr-3 text-right">{{ number_format((int) $u->calls) }}</td>
                            <td class="py-2 pr-3 text-right">{{ number_format((int) $u->tokens) }}</td>
                            <td class="py-2 text-right">{{ number_format((float) $u->avg_ms) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-muted">No AI calls in the last 7 days.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-5">
        <h2 class="font-display font-bold mb-3">Recent errors</h2>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($recentErrors as $e)
                <li class="py-2.5">
                    <div class="flex justify-between gap-3">
                        <span class="font-medium">{{ $e->provider?->name ?? 'Unknown provider' }} <span class="text-muted font-normal">· {{ $e->feature ?: '—' }}</span></span>
                        <span class="text-xs text-muted whitespace-nowrap">{{ $e->created_at?->diffForHumans() }}</span>
                    </div>
                    <p class="text-xs text-danger break-words mt-0.5">{{ \Illuminate\Support\Str::limit((string) $e->error, 240) ?: 'No message recorded' }}</p>
                    @if ($e->request_id)<p class="text-[11px] text-muted font-mono mt-0.5">request {{ $e->request_id }}</p>@endif
                </li>
            @empty
                <li class="py-6 text-center text-muted">No errors recorded.</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
