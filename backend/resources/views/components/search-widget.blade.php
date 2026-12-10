@props(['categories', 'active' => 'hotels'])

{{-- Premium multi-tab search. App-style on mobile, full multi-field on desktop.
     Pure HTML works without JS; Alpine powers the tabs. --}}
<div x-data="{ tab: '{{ $active }}' }" class="card p-2.5 sm:p-3" style="box-shadow:-10px -10px 26px #ffffff, 14px 16px 40px rgba(13,42,72,.22)">

    {{-- Tabs --}}
    <div class="flex gap-1 overflow-x-auto no-scrollbar p-1 mb-2">
        @foreach ($categories as $key => $cat)
            <button type="button" @click="tab = '{{ $key }}'"
                    class="press flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition whitespace-nowrap"
                    :class="tab === '{{ $key }}' ? 'text-white shadow' : 'text-muted hover:bg-slate-100'"
                    :style="tab === '{{ $key }}' ? 'background:linear-gradient(180deg,#14b8a6,#0d9488)' : ''">
                <i data-lucide="{{ $cat['icon'] }}" class="w-4 h-4"></i> {{ $cat['label'] }}
            </button>
        @endforeach
    </div>

    @foreach ($categories as $key => $cat)
        <form x-show="tab === '{{ $key }}'" x-cloak method="GET" action="{{ route('search') }}"
              class="grid gap-2.5 md:grid-cols-[1.5fr_1.15fr_1.15fr_auto_auto] md:gap-2 items-end p-1">
            <input type="hidden" name="category" value="{{ $key }}">

            @if (in_array($key, ['flights', 'trains', 'buses', 'cabs', 'transfers']))
                @php $originIcon = ['flights' => 'plane-takeoff', 'trains' => 'train-front', 'buses' => 'bus', 'cabs' => 'car', 'transfers' => 'car'][$key] ?? 'map-pin'; @endphp
                <div>
                    <label class="text-xs font-semibold text-muted px-1">From</label>
                    @include('partials.city-input', ['name' => 'origin', 'placeholder' => 'Origin city', 'icon' => $originIcon, 'value' => request('origin')])
                </div>
                <div>
                    <label class="text-xs font-semibold text-muted px-1">To</label>
                    @include('partials.city-input', ['name' => 'destination', 'placeholder' => 'Destination', 'icon' => 'map-pin', 'value' => request('destination')])
                </div>
                <div>
                    <label class="text-xs font-semibold text-muted px-1">Depart</label>
                    <div class="relative mt-1 date-field">
                        <i data-lucide="calendar" class="w-4 h-4 text-brand absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none z-10"></i>
                        <input type="date" name="depart_date" min="{{ now()->format('Y-m-d') }}" class="input pl-9 w-full">
                    </div>
                </div>
            @else
                <div>
                    <label class="text-xs font-semibold text-muted px-1">Destination / City</label>
                    @include('partials.city-input', ['name' => 'destination', 'placeholder' => 'Where to?', 'icon' => 'map-pin', 'value' => request('destination')])
                </div>
                <div>
                    <label class="text-xs font-semibold text-muted px-1">Check-in</label>
                    <div class="relative mt-1 date-field">
                        <i data-lucide="calendar" class="w-4 h-4 text-brand absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none z-10"></i>
                        <input type="date" name="depart_date" min="{{ now()->format('Y-m-d') }}" class="input pl-9 w-full">
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-muted px-1">Check-out</label>
                    <div class="relative mt-1 date-field">
                        <i data-lucide="calendar-check" class="w-4 h-4 text-brand absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none z-10"></i>
                        <input type="date" name="return_date" min="{{ now()->addDay()->format('Y-m-d') }}" class="input pl-9 w-full">
                    </div>
                </div>
            @endif

            <div>
                <label class="text-xs font-semibold text-muted px-1">Guests</label>
                <div class="relative mt-1">
                    <i data-lucide="users" class="w-4 h-4 text-muted absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input type="number" name="travellers" min="1" max="20" value="1" class="input pl-9 md:w-[5.5rem]">
                </div>
            </div>

            <button type="submit" class="btn btn-brand h-[48px] justify-center text-base md:text-sm md:px-5">
                <i data-lucide="search" class="w-4 h-4"></i> <span class="md:hidden lg:inline">Search</span><span class="hidden md:inline lg:hidden">Go</span><span class="hidden lg:inline"> deals</span>
            </button>
        </form>
    @endforeach
</div>
