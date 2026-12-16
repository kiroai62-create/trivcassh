@php
    $defaults = ['days' => 4, 'nights' => 3, 'travellers' => 2, 'rooms' => 1, 'contingency_percent' => 10];
    $fields = collect($tool['fields']);
@endphp
<div x-data="{
        f: @js(collect($fields)->mapWithKeys(fn ($x) => [$x['key'] => $defaults[$x['key']] ?? null])),
        res: null, err: '', busy: false,
        async run() {
            this.err = ''; this.busy = true;
            const body = { currency: 'INR' };
            for (const [k, v] of Object.entries(this.f)) { if (v !== null && v !== '') body[k] = Number(v); }
            try { this.res = await tcApi('/tools/budget', 'POST', body); } catch (e) { this.err = e.message; }
            this.busy = false;
        }
     }">
    <form @submit.prevent="run()" class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        @foreach ($fields as $x)
            <div>
                <label class="text-xs font-semibold" for="b-{{ $x['key'] }}">{{ $x['label'] }}</label>
                <input id="b-{{ $x['key'] }}" type="number" min="0" step="any" x-model="f.{{ $x['key'] }}" placeholder="{{ $x['placeholder'] }}" class="input mt-1" @required($x['required'])>
            </div>
        @endforeach
        <div class="col-span-2 sm:col-span-3"><button class="btn btn-primary" :disabled="busy"><i data-lucide="calculator" class="w-4 h-4"></i> Calculate budget</button></div>
    </form>
    <p x-show="err" x-text="err" class="mt-3 text-sm text-danger"></p>
    <template x-if="res">
        <div class="mt-5 rounded-2xl bg-slate-50 p-5">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div><p class="text-xs text-muted">Estimated total</p><p class="font-display text-3xl font-extrabold" x-text="tcMoney(res.total)"></p></div>
                <div class="text-sm text-right"><p x-text="tcMoney(res.per_person) + ' per person'"></p><p class="text-muted" x-text="tcMoney(res.per_day) + ' per day'"></p></div>
            </div>
            <ul class="mt-4 divide-y divide-slate-200 text-sm">
                <template x-for="l in res.lines" :key="l.key"><li class="py-1.5 flex justify-between"><span x-text="l.label"></span><span class="font-semibold" x-text="tcMoney(l.amount)"></span></li></template>
            </ul>
            <ul class="mt-3 text-xs text-muted list-disc pl-4"><template x-for="a in res.assumptions"><li x-text="a"></li></template></ul>
        </div>
    </template>
</div>
