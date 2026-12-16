@php
    $opts = collect($tool['fields'])->firstWhere('key', 'from')['options'] ?? [];
@endphp
<div x-data="{
        amount: 1000, from: 'INR', to: 'USD', res: null, err: '', busy: false, rates: null,
        async run() {
            this.err = ''; this.busy = true;
            try { this.res = await tcApi('/tools/currency/convert?from=' + this.from + '&to=' + this.to + '&amount=' + (this.amount || 0)); }
            catch (e) { this.err = e.message; this.res = null; }
            this.busy = false;
        },
        async loadRates() { try { this.rates = await tcApi('/tools/currency/rates?base=INR'); } catch (e) {} },
        swap() { [this.from, this.to] = [this.to, this.from]; this.run(); }
     }" x-init="run(); loadRates()">
    <div class="grid sm:grid-cols-[1fr_1fr_auto_1fr] gap-3 items-end">
        <div><label class="text-sm font-semibold" for="cc-amt">Amount</label><input id="cc-amt" type="number" min="0" step="any" x-model.number="amount" @input.debounce.400ms="run()" class="input mt-1"></div>
        <div><label class="text-sm font-semibold" for="cc-from">From</label>
            <select id="cc-from" x-model="from" @change="run()" class="input mt-1">@foreach ($opts as $o)<option value="{{ $o['value'] }}">{{ $o['label'] }}</option>@endforeach</select></div>
        <button type="button" @click="swap()" class="btn btn-ghost border border-slate-200 h-11" aria-label="Swap currencies"><i data-lucide="arrow-left-right" class="w-4 h-4"></i></button>
        <div><label class="text-sm font-semibold" for="cc-to">To</label>
            <select id="cc-to" x-model="to" @change="run()" class="input mt-1">@foreach ($opts as $o)<option value="{{ $o['value'] }}">{{ $o['label'] }}</option>@endforeach</select></div>
    </div>
    <p x-show="err" x-text="err" class="mt-3 text-sm text-danger"></p>
    <template x-if="res">
        <div class="mt-5 rounded-2xl bg-slate-50 p-5">
            <p class="text-sm text-muted" x-text="res.amount.toLocaleString('en-IN') + ' ' + res.from + ' ='"></p>
            <p class="font-display text-3xl font-extrabold" x-text="tcMoney(res.result, res.to)"></p>
            <p class="text-xs text-muted mt-2" x-text="'1 ' + res.from + ' = ' + res.rate + ' ' + res.to + ' · rate date ' + res.date + ' · ' + res.source + (res.stale ? ' (last known rate)' : '')"></p>
            <p class="text-xs text-muted mt-1" x-text="res.disclaimer"></p>
        </div>
    </template>
    <template x-if="rates">
        <div class="mt-5">
            <p class="text-sm font-semibold">₹ value of popular currencies <span class="text-muted font-normal" x-text="'(' + rates.date + ')'"></span></p>
            <div class="mt-2 grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                <template x-for="c in ['USD','EUR','GBP','AED','THB','SGD','JPY','AUD']" :key="c">
                    <div class="rounded-xl border border-slate-100 p-2.5" x-show="rates.rates[c]">
                        <span class="text-muted" x-text="'1 ' + c"></span>
                        <span class="block font-semibold" x-text="rates.rates[c] ? '₹' + (1 / rates.rates[c]).toFixed(2) : ''"></span>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
