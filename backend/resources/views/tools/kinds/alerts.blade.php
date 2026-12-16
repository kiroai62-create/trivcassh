{{-- flight price-drop alerts --}}
@if ($liveReady)
    @auth
        <form method="POST" action="{{ route('tools.alerts.store') }}" class="grid sm:grid-cols-2 gap-4">
            @csrf
            @foreach ($tool['fields'] as $f)
                @if ($f['key'] === 'depart_month')
                    <div>
                        <label class="text-sm font-semibold" for="f-month">Travel month <span class="text-danger">*</span></label>
                        <input id="f-month" type="month" name="depart_month" min="{{ now()->format('Y-m') }}" value="{{ old('depart_month') }}" class="input mt-1" required>
                    </div>
                @else
                    @include('tools._field', ['f' => $f, 'value' => old($f['key'])])
                @endif
            @endforeach
            <div class="sm:col-span-2"><button class="btn btn-primary"><i data-lucide="bell-ring" class="w-4 h-4"></i> Create alert</button></div>
        </form>
        @if ($alerts->count())
            <h2 class="font-display font-bold mt-6">Your alerts</h2>
            <ul class="mt-2 divide-y divide-slate-100 text-sm">
                @foreach ($alerts as $a)
                    <li class="py-2.5 flex flex-wrap items-center gap-3">
                        <span class="flex-1 min-w-0 font-semibold">{{ $a->origin }} → {{ $a->destination }} <span class="text-muted font-normal">· {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $a->depart_month)->format('M Y') }}</span></span>
                        <span>Target ₹{{ number_format($a->target_price) }}</span>
                        <span class="text-muted">{{ $a->last_price !== null ? 'Last seen ₹'.number_format($a->last_price) : 'Not checked yet' }}</span>
                        @unless ($a->is_active)<span class="pill pill-muted">Expired</span>@endunless
                        <form method="POST" action="{{ route('tools.alerts.destroy', $a->id) }}">@csrf @method('DELETE')<button class="text-muted hover:text-danger" aria-label="Delete alert"><i data-lucide="trash-2" class="w-4 h-4"></i></button></form>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        <p>Sign in (free) to create fare alerts. We email you when the fare for your month is at or below your target.</p>
        <a href="{{ route('login.otp') }}" class="btn btn-primary mt-3">Sign in to create alerts</a>
    @endauth
@else
    <p class="font-semibold">Fare alerts start when a flight fare data source is connected.</p>
    <p class="text-sm text-muted mt-1">Until then, these sites offer their own free price alerts:</p>
    @if ($result && count($result['partners']))
        <div class="mt-4 grid gap-3 sm:grid-cols-2">@foreach ($result['partners'] as $link)<x-partner-link-card :link="$link" />@endforeach</div>
    @endif
@endif
