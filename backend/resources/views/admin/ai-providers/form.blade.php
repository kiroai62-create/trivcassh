@extends('layouts.admin')
@section('title', $provider->exists ? 'Edit AI provider' : 'Add AI provider')
@section('heading', $provider->exists ? 'Edit '.$provider->name : 'Add AI provider')

@section('content')
@php
    $action = $provider->exists ? route('admin.ai-providers.update', $provider) : route('admin.ai-providers.store');
    $hasOld = session()->hasOldInput();
    $headerLines = collect($provider->extra_headers ?? [])->map(fn ($v, $k) => $k.': '.$v)->implode("\n");
    $quickPresets = collect($presets)->except('custom');
@endphp

<form method="POST" action="{{ $action }}" class="max-w-3xl space-y-6"
      x-data="{ fill(p) { if (p[0]) $refs.name.value = p[0]; $refs.base.value = p[1]; $refs.model.value = p[2]; } }">
    @csrf
    @if ($provider->exists) @method('PUT') @endif

    @if ($quickPresets->isNotEmpty())
        <div class="card p-5">
            <h2 class="font-display font-bold text-sm mb-2">Quick fill</h2>
            <p class="text-xs text-muted mb-3">Fills name, base URL and model. You still need to paste your own API key.</p>
            <div class="flex flex-wrap gap-2">
                @foreach ($quickPresets as $key => $preset)
                    <button type="button" class="btn btn-ghost text-xs border border-slate-200" @click="fill({{ \Illuminate\Support\Js::from(array_values($preset)) }})">{{ $preset[0] }}</button>
                @endforeach
            </div>
        </div>
    @endif

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Connection</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="ai-name" class="text-sm font-semibold">Name</label>
                <input id="ai-name" x-ref="name" name="name" value="{{ old('name', $provider->name) }}" class="input mt-1" maxlength="120" required>
                @error('name')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="ai-slug" class="text-sm font-semibold">Slug <span class="text-muted font-normal">(optional)</span></label>
                <input id="ai-slug" name="slug" value="{{ old('slug', $provider->slug) }}" class="input mt-1 font-mono text-xs" maxlength="120" placeholder="Generated from the name">
                @error('slug')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="ai-base" class="text-sm font-semibold">Base URL</label>
                <input id="ai-base" x-ref="base" type="url" name="base_url" value="{{ old('base_url', $provider->base_url) }}" class="input mt-1 font-mono text-xs" maxlength="512" placeholder="https://api.example.com/v1" required>
                <p class="text-xs text-muted mt-1">The OpenAI-compatible root. <code>/chat/completions</code> is added automatically.</p>
                @error('base_url')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label for="ai-key" class="text-sm font-semibold">API key <span class="pill pill-muted ml-1">encrypted at rest</span></label>
                <input id="ai-key" type="password" name="api_key" class="input mt-1 font-mono text-xs" autocomplete="new-password" maxlength="2000"
                       placeholder="{{ $provider->exists && $provider->hasKey() ? '•••• saved' : 'Paste the API key' }}">
                <p class="text-xs text-muted mt-1">
                    @if ($provider->exists)
                        Leave blank to keep the saved key. The key is never shown again after saving.
                    @else
                        The key is never shown again after saving.
                    @endif
                </p>
                @error('api_key')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
                @if ($provider->exists && $provider->hasKey())
                    <label class="flex items-center gap-2 text-sm mt-2"><input type="checkbox" name="clear_api_key" value="1" class="rounded border-slate-300"> Remove the saved API key</label>
                @endif
            </div>
            <div class="sm:col-span-2">
                <label for="ai-model" class="text-sm font-semibold">Model</label>
                <input id="ai-model" x-ref="model" name="model" value="{{ old('model', $provider->model) }}" class="input mt-1 font-mono text-xs" maxlength="190" required>
                @error('model')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="card p-6 space-y-4">
        <h2 class="font-display font-bold">Limits & fallback</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label for="ai-priority" class="text-sm font-semibold">Priority (lower = tried first)</label>
                <input id="ai-priority" type="number" min="1" max="100000" name="priority" value="{{ old('priority', $provider->priority ?? 10) }}" class="input mt-1" required>
                @error('priority')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="ai-timeout" class="text-sm font-semibold">Timeout (seconds)</label>
                <input id="ai-timeout" type="number" min="5" max="180" name="timeout_seconds" value="{{ old('timeout_seconds', $provider->timeout_seconds ?? 30) }}" class="input mt-1" required>
                @error('timeout_seconds')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="ai-max-out" class="text-sm font-semibold">Max output tokens</label>
                <input id="ai-max-out" type="number" min="256" max="32000" name="max_output_tokens" value="{{ old('max_output_tokens', $provider->max_output_tokens ?? 2048) }}" class="input mt-1" required>
                @error('max_output_tokens')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="ai-daily" class="text-sm font-semibold">Daily token limit <span class="text-muted font-normal">(optional)</span></label>
                <input id="ai-daily" type="number" min="1000" name="daily_token_limit" value="{{ old('daily_token_limit', $provider->daily_token_limit) }}" class="input mt-1" placeholder="No limit">
                <p class="text-xs text-muted mt-1">When reached, the next provider is used until midnight.</p>
                @error('daily_token_limit')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        <div>
            <label for="ai-headers" class="text-sm font-semibold">Extra headers <span class="text-muted font-normal">(optional)</span></label>
            <textarea id="ai-headers" name="extra_headers" rows="3" maxlength="2000" class="input mt-1 font-mono text-xs" placeholder="HTTP-Referer: https://trivcash.com&#10;X-Title: TrivCash">{{ old('extra_headers', $headerLines) }}</textarea>
            <p class="text-xs text-muted mt-1">One <code>Header-Name: value</code> per line. Authorization, Host and Content-Length are ignored; the API key is sent automatically.</p>
            @error('extra_headers')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="ai-notes" class="text-sm font-semibold">Notes</label>
            <textarea id="ai-notes" name="notes" rows="2" maxlength="500" class="input mt-1" placeholder="Account owner, billing plan, free-tier limits…">{{ old('notes', $provider->notes) }}</textarea>
            @error('notes')<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
        </div>
        <div class="flex flex-wrap gap-x-6 gap-y-2">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked($hasOld ? old('is_active') : $provider->is_active)> Active</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="supports_json_mode" value="1" class="rounded border-slate-300" @checked($hasOld ? old('supports_json_mode') : $provider->supports_json_mode)> Supports JSON mode (<code>response_format</code>)</label>
        </div>
    </div>

    <div class="flex gap-2">
        <button class="btn btn-primary">{{ $provider->exists ? 'Save changes' : 'Add provider' }}</button>
        <a href="{{ route('admin.ai-providers.index') }}" class="btn btn-ghost">Cancel</a>
    </div>
</form>
@endsection
