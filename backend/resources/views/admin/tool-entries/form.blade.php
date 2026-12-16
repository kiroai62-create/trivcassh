@extends('layouts.admin')
@section('title', $entry->exists ? 'Edit entry' : 'Add entry')
@section('heading', $tool['name'].' — '.($entry->exists ? 'edit entry' : 'new entry'))

@section('content')
<form method="POST" action="{{ $entry->exists ? route('admin.tool-entries.update', $entry) : route('admin.tool-entries.store') }}" class="max-w-3xl space-y-5">
    @csrf
    @if ($entry->exists) @method('PUT') @endif
    <input type="hidden" name="tool_slug" value="{{ $tool['slug'] }}">
    <div class="card p-6 space-y-4">
        <div><label class="text-sm font-semibold" for="te-title">Title</label><input id="te-title" name="title" required maxlength="190" value="{{ old('title', $entry->title) }}" class="input mt-1" placeholder="e.g. Thailand — Indian passport"></div>
        <div class="grid sm:grid-cols-2 gap-4">
            @foreach ((array) $tool['data_fields'] as $f)
                @php $v = old('data.'.$f['key'], $entry->data[$f['key']] ?? ''); @endphp
                <div class="{{ in_array($f['key'], ['documents', 'conditions', 'notes'], true) ? 'sm:col-span-2' : '' }}">
                    <label class="text-sm font-semibold" for="te-{{ $f['key'] }}">{{ $f['label'] }}@if ($f['required']) *@endif</label>
                    @if ($f['type'] === 'select')
                        <select id="te-{{ $f['key'] }}" name="data[{{ $f['key'] }}]" class="input mt-1" @required($f['required'])>
                            <option value="">—</option>
                            @foreach ((array) $f['options'] as $o)<option value="{{ $o['value'] }}" @selected((string) $v === (string) $o['value'])>{{ $o['label'] }}</option>@endforeach
                        </select>
                    @elseif (in_array($f['key'], ['documents', 'conditions', 'notes'], true))
                        <textarea id="te-{{ $f['key'] }}" name="data[{{ $f['key'] }}]" rows="5" class="input mt-1" @required($f['required'])>{{ $v }}</textarea>
                    @else
                        <input id="te-{{ $f['key'] }}" name="data[{{ $f['key'] }}]" value="{{ $v }}" type="{{ $f['type'] === 'number' ? 'number' : ($f['type'] === 'date' ? 'date' : 'text') }}" @if ($f['type'] === 'number') step="any" @endif class="input mt-1" placeholder="{{ $f['placeholder'] }}" @required($f['required'])>
                    @endif
                    @error('data.'.$f['key'])<p class="text-xs text-danger mt-1">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </div>
    <div class="card p-6 grid sm:grid-cols-3 gap-4">
        <div class="sm:col-span-2"><label class="text-sm font-semibold" for="te-src">Official source URL *</label><input id="te-src" name="source_url" type="url" required value="{{ old('source_url', $entry->source_url) }}" class="input mt-1" placeholder="https://"></div>
        <div><label class="text-sm font-semibold" for="te-ver">Checked on *</label><input id="te-ver" name="verified_at" type="date" required max="{{ now()->toDateString() }}" value="{{ old('verified_at', $entry->verified_at?->toDateString() ?? now()->toDateString()) }}" class="input mt-1"></div>
        <div><label class="text-sm font-semibold" for="te-sort">Sort order</label><input id="te-sort" name="sort_order" type="number" min="0" value="{{ old('sort_order', $entry->sort_order) }}" class="input mt-1"></div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2 mt-6"><input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $entry->is_active))> Show on the tool</label>
    </div>
    <div class="flex gap-2">
        <button class="btn btn-primary">Save</button>
        <a href="{{ route('admin.tool-entries.index', ['tool' => $tool['slug']]) }}" class="btn btn-ghost">Cancel</a>
    </div>
</form>
@if ($entry->exists)
    <form method="POST" action="{{ route('admin.tool-entries.destroy', $entry) }}" class="mt-4" onsubmit="return confirm('Delete this entry?')">@csrf @method('DELETE')<button class="text-sm text-danger font-semibold">Delete entry</button></form>
@endif
@endsection
