{{-- partner + data tools: GET form → partner links and/or verified entries --}}
<form method="GET" action="{{ route('tools.show', $tool['slug']) }}" class="grid sm:grid-cols-2 gap-4">
    <input type="hidden" name="go" value="1">
    @foreach ($tool['fields'] as $f)
        @include('tools._field', ['f' => $f, 'value' => $input[$f['key']] ?? ''])
    @endforeach
    <div class="sm:col-span-2"><button class="btn btn-primary"><i data-lucide="search" class="w-4 h-4"></i> {{ $tool['kind'] === 'data' ? 'Check' : 'Find' }}</button></div>
</form>

@if ($submitted && $entries !== null)
    <div class="mt-6">
        <h2 class="font-display font-bold">Verified information</h2>
        @forelse ($entries as $e)
            <div class="mt-3 rounded-xl border border-slate-100 p-4">
                <p class="font-semibold">{{ $e->title }}</p>
                <dl class="mt-2 grid sm:grid-cols-2 gap-x-6 gap-y-1.5 text-sm">
                    @foreach ((array) $tool['data_fields'] as $df)
                        @php $val = $e->data[$df['key']] ?? null; @endphp
                        @if ($val !== null && $val !== '' && ! str_ends_with($df['key'], '_url') && $df['key'] !== 'last_reviewed')
                            @php
                                if ($df['type'] === 'select') {
                                    $val = collect((array) $df['options'])->firstWhere('value', (string) $val)['label'] ?? $val;
                                }
                            @endphp
                            <div class="{{ in_array($df['key'], ['documents', 'conditions', 'notes'], true) ? 'sm:col-span-2' : '' }}">
                                <dt class="text-muted text-xs">{{ $df['label'] }}</dt>
                                <dd class="whitespace-pre-line">{{ $val }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
                <p class="text-xs text-muted mt-3">Verified {{ $e->verified_at?->format('d M Y') }} · <a href="{{ $e->source_url }}" target="_blank" rel="noopener nofollow" class="text-primary font-semibold">Official source</a>@if (! empty($e->data['official_url']) && $e->data['official_url'] !== $e->source_url) · <a href="{{ $e->data['official_url'] }}" target="_blank" rel="noopener nofollow" class="text-primary font-semibold">Apply / details</a>@endif</p>
            </div>
        @empty
            <div class="mt-3 rounded-xl bg-slate-50 p-4 text-sm">
                We have no verified entry for this yet. Rules change often, so please check the official sources listed on this page{{ $tool['partner_category'] ? ' or the partner sites below' : '' }}.
            </div>
        @endforelse
    </div>
@endif

@if ($submitted && $result !== null)
    <div class="mt-6">
        <h2 class="font-display font-bold">{{ $tool['kind'] === 'data' ? 'Check on partner sites' : 'Open on these sites' }}</h2>
        @if (count($result['partners']))
            <p class="text-sm text-muted mb-3">Links open the site with your details filled in where the site supports it.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                @foreach ($result['partners'] as $link)<x-partner-link-card :link="$link" />@endforeach
            </div>
        @else
            <p class="text-sm text-muted mt-2">No partner sites are set up for this tool yet. Use the official sources on this page.</p>
        @endif
        @if (count($result['sponsored']))
            <div class="mt-4 grid gap-4 sm:grid-cols-2">@foreach ($result['sponsored'] as $item)<x-sponsored-card :item="$item" />@endforeach</div>
        @endif
    </div>
@endif
