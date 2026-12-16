@php $actField = collect($tool['fields'])->firstWhere('key', 'activities'); @endphp
<div x-data="{
        f: { destination: '', start_date: '', days: 4, laundry_every_days: '' }, acts: [],
        res: null, err: '', busy: false, checked: {},
        async run() {
            this.err = ''; this.busy = true;
            const body = { destination: document.querySelector('#pk-form [name=destination]')?.value || this.f.destination, days: Number(this.f.days) || 1, activities: this.acts };
            if (this.f.start_date) body.start_date = this.f.start_date;
            if (this.f.laundry_every_days) body.laundry_every_days = Number(this.f.laundry_every_days);
            try { this.res = await tcApi('/tools/packing', 'POST', body); this.checked = {}; } catch (e) { this.err = e.message; }
            this.busy = false;
        }
     }">
    <form id="pk-form" @submit.prevent="run()" class="grid sm:grid-cols-2 gap-4">
        <div><label class="text-sm font-semibold">Destination <span class="text-danger">*</span></label>
            @include('partials.city-input', ['name' => 'destination', 'placeholder' => 'e.g. Manali', 'icon' => 'map-pin', 'value' => ''])</div>
        <div><label class="text-sm font-semibold" for="pk-start">Start date</label><input id="pk-start" type="date" x-model="f.start_date" class="input mt-1"></div>
        <div><label class="text-sm font-semibold" for="pk-days">Days <span class="text-danger">*</span></label><input id="pk-days" type="number" min="1" max="60" x-model="f.days" required class="input mt-1"></div>
        <div><label class="text-sm font-semibold" for="pk-l">Laundry every (days)</label><input id="pk-l" type="number" min="0" max="30" x-model="f.laundry_every_days" class="input mt-1" placeholder="Leave blank if none"></div>
        <div class="sm:col-span-2">
            <p class="text-sm font-semibold">Trip type</p>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ((array) ($actField['options'] ?? []) as $o)
                    <label class="cursor-pointer"><input type="checkbox" value="{{ $o['value'] }}" x-model="acts" class="peer sr-only"><span class="pill pill-muted peer-checked:bg-primary peer-checked:text-white">{{ $o['label'] }}</span></label>
                @endforeach
            </div>
        </div>
        <div class="sm:col-span-2"><button class="btn btn-primary" :disabled="busy"><i data-lucide="backpack" class="w-4 h-4"></i> Make my list</button></div>
    </form>
    <p x-show="err" x-text="err" class="mt-3 text-sm text-danger"></p>
    <template x-if="res">
        <div class="mt-5 space-y-4">
            <p x-show="res.weather" class="rounded-xl bg-primary/5 p-3 text-sm" x-text="res.weather ? res.weather.summary + ' (' + res.weather.source + ')' : ''"></p>
            <p x-show="res.note" class="text-xs text-muted" x-text="res.note"></p>
            <template x-for="g in res.groups" :key="g.key">
                <div class="rounded-xl border border-slate-100 p-4">
                    <p class="font-semibold" x-text="g.label"></p>
                    <ul class="mt-2 grid sm:grid-cols-2 gap-1.5 text-sm">
                        <template x-for="(it, i) in g.items" :key="i">
                            <li><label class="flex items-start gap-2 cursor-pointer"><input type="checkbox" x-model="checked[g.key + i]" class="mt-0.5 rounded border-slate-300">
                                <span :class="checked[g.key + i] ? 'line-through text-muted' : ''" x-text="it.title + (it.qty ? ' × ' + it.qty : '')"></span></label></li>
                        </template>
                    </ul>
                </div>
            </template>
            <button type="button" class="btn btn-ghost border border-slate-200 text-sm" onclick="window.print()"><i data-lucide="printer" class="w-4 h-4"></i> Print list</button>
        </div>
    </template>
</div>
