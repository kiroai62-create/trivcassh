{{-- search + packages: compares partner sites through the main search --}}
<form method="GET" action="{{ route('search') }}" class="grid sm:grid-cols-2 gap-4">
    <input type="hidden" name="category" value="{{ $tool['search_category'] }}">
    @foreach ($tool['fields'] as $f)
        @continue($f['key'] === 'budget')
        @include('tools._field', ['f' => $f, 'value' => $input[$f['key']] ?? ''])
    @endforeach
    <div class="sm:col-span-2 flex flex-wrap items-center gap-3">
        <button class="btn btn-primary"><i data-lucide="search" class="w-4 h-4"></i> Compare</button>
        <span class="text-xs text-muted">{{ $liveReady ? 'Includes live / recent prices from connected partners plus links to other sites.' : 'Opens each partner site with your search filled in. You book and pay there.' }}</span>
    </div>
</form>
@if ($tool['kind'] === 'packages')
    <div class="mt-5 rounded-xl bg-slate-50 p-4 text-sm flex flex-col sm:flex-row sm:items-center gap-3">
        <span class="flex-1">Want a package built for you? Tell our travel team your budget and dates.</span>
        <a href="{{ route('tools.show', 'travel-concierge') }}" class="btn btn-ghost border border-slate-200 text-sm">Ask the concierge</a>
    </div>
@endif
