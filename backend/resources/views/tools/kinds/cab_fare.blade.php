<div x-data="{
        f: { distance_km: '', trip: 'one_way', days: 1, night: 'no' },
        res: null, err: '', busy: false,
        async run() {
            this.err = ''; this.busy = true;
            const form = document.querySelector('#cab-form');
            const body = { origin: form.querySelector('[name=origin]').value, destination: form.querySelector('[name=destination]').value, trip: this.f.trip, days: Number(this.f.days) || 1, night: this.f.night === 'yes' };
            if (this.f.distance_km) body.distance_km = Number(this.f.distance_km);
            try { this.res = await tcApi('/tools/cab-fare', 'POST', body); } catch (e) { this.err = e.message; }
            this.busy = false;
        }
     }">
    <form id="cab-form" @submit.prevent="run()" class="grid sm:grid-cols-2 gap-4">
        <div><label class="text-sm font-semibold">From</label>@include('partials.city-input', ['name' => 'origin', 'placeholder' => 'e.g. Delhi', 'icon' => 'map-pin', 'value' => ''])</div>
        <div><label class="text-sm font-semibold">To</label>@include('partials.city-input', ['name' => 'destination', 'placeholder' => 'e.g. Jaipur', 'icon' => 'flag', 'value' => ''])</div>
        <div><label class="text-sm font-semibold" for="cab-km">Distance (km)</label><input id="cab-km" type="number" min="1" max="5000" x-model="f.distance_km" class="input mt-1" placeholder="Leave blank to estimate"></div>
        <div><label class="text-sm font-semibold" for="cab-trip">Trip</label><select id="cab-trip" x-model="f.trip" class="input mt-1"><option value="one_way">One way</option><option value="round_trip">Round trip</option></select></div>
        <div x-show="f.trip === 'round_trip'"><label class="text-sm font-semibold" for="cab-days">Days</label><input id="cab-days" type="number" min="1" max="30" x-model="f.days" class="input mt-1"></div>
        <div><label class="text-sm font-semibold" for="cab-night">Night travel</label><select id="cab-night" x-model="f.night" class="input mt-1"><option value="no">No</option><option value="yes">Yes</option></select></div>
        <div class="sm:col-span-2"><button class="btn btn-primary" :disabled="busy"><i data-lucide="car" class="w-4 h-4"></i> Estimate fare</button></div>
    </form>
    <p x-show="err" x-text="err" class="mt-3 text-sm text-danger"></p>
    <template x-if="res">
        <div class="mt-5 rounded-2xl bg-slate-50 p-5">
            <p class="text-sm"><span class="pill pill-muted">Estimate</span> <span x-text="res.distance_km + ' km ' + (res.distance_source === 'estimated' ? '(estimated)' : '')"></span></p>
            <div class="mt-3 grid sm:grid-cols-2 gap-3">
                <template x-for="e in res.estimates" :key="e.vehicle">
                    <div class="rounded-xl bg-white border border-slate-100 p-3"><p class="font-semibold" x-text="e.label"></p><p class="text-xs text-muted" x-text="e.seats + ' seats'"></p>
                        <p class="font-display text-xl font-extrabold mt-1" x-text="tcMoney(e.low).replace('.00','') + ' – ' + tcMoney(e.high).replace('.00','')"></p></div>
                </template>
            </div>
            <ul class="mt-3 text-xs text-muted list-disc pl-4"><template x-for="n in res.notes"><li x-text="n"></li></template></ul>
            <a href="{{ route('search', ['category' => 'cabs']) }}" class="btn btn-ghost border border-slate-200 text-sm mt-4">Compare cab partners</a>
        </div>
    </template>
</div>
