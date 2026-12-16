<div x-data="{
        members: ['Me', 'Friend 1'], newMember: '',
        expenses: [{ title: 'Hotel', amount: '', paid_by: 'Me', split_between: [] }],
        res: null, err: '', busy: false,
        addMember() { const n = this.newMember.trim(); if (n && !this.members.includes(n)) this.members.push(n); this.newMember = ''; },
        removeMember(i) { const n = this.members[i]; this.members.splice(i, 1); this.expenses.forEach(e => { if (e.paid_by === n) e.paid_by = this.members[0] || ''; e.split_between = e.split_between.filter(x => x !== n); }); },
        addExpense() { this.expenses.push({ title: '', amount: '', paid_by: this.members[0] || '', split_between: [] }); },
        async run() {
            this.err = ''; this.busy = true;
            try {
                this.res = await tcApi('/tools/split', 'POST', { currency: 'INR', members: this.members,
                    expenses: this.expenses.filter(e => Number(e.amount) > 0).map(e => ({ ...e, amount: Number(e.amount) })) });
            } catch (e) { this.err = e.message; }
            this.busy = false;
        }
     }">
    <h2 class="font-display font-bold">People</h2>
    <div class="mt-2 flex flex-wrap gap-2">
        <template x-for="(m, i) in members" :key="m">
            <span class="pill pill-muted"><span x-text="m"></span><button type="button" class="ml-1" @click="removeMember(i)" :aria-label="'Remove ' + m">×</button></span>
        </template>
    </div>
    <form class="mt-2 flex gap-2" @submit.prevent="addMember()"><input x-model="newMember" maxlength="60" class="input" placeholder="Add a name"><button class="btn btn-ghost border border-slate-200">Add</button></form>

    <h2 class="font-display font-bold mt-6">Expenses</h2>
    <div class="mt-2 space-y-3">
        <template x-for="(e, i) in expenses" :key="i">
            <div class="rounded-xl border border-slate-100 p-3 grid sm:grid-cols-[1fr_8rem_9rem_auto] gap-2 items-start">
                <input x-model="e.title" maxlength="120" class="input" placeholder="What was it?" aria-label="Expense title">
                <input x-model="e.amount" type="number" min="0" step="0.01" class="input" placeholder="₹ amount" aria-label="Amount">
                <select x-model="e.paid_by" class="input" aria-label="Paid by"><template x-for="m in members" :key="m"><option :value="m" x-text="'Paid by ' + m"></option></template></select>
                <button type="button" class="text-muted hover:text-danger p-2" @click="expenses.splice(i, 1)" aria-label="Remove expense"><i data-lucide="x" class="w-4 h-4"></i></button>
                <div class="sm:col-span-4 flex flex-wrap gap-2 text-xs">
                    <span class="text-muted">Split between:</span>
                    <template x-for="m in members" :key="m">
                        <label class="inline-flex items-center gap-1"><input type="checkbox" :value="m" x-model="e.split_between" class="rounded border-slate-300"><span x-text="m"></span></label>
                    </template>
                    <span class="text-muted">(none ticked = everyone)</span>
                </div>
            </div>
        </template>
    </div>
    <div class="mt-3 flex gap-2">
        <button type="button" class="btn btn-ghost border border-slate-200" @click="addExpense()"><i data-lucide="plus" class="w-4 h-4"></i> Add expense</button>
        <button type="button" class="btn btn-primary" @click="run()" :disabled="busy"><i data-lucide="split" class="w-4 h-4"></i> Settle up</button>
    </div>
    <p x-show="err" x-text="err" class="mt-3 text-sm text-danger"></p>
    <template x-if="res">
        <div class="mt-5 rounded-2xl bg-slate-50 p-5">
            <p class="text-sm text-muted">Total spent <b class="text-ink" x-text="tcMoney(res.total)"></b></p>
            <table class="w-full text-sm mt-3"><thead class="text-muted text-left"><tr><th class="py-1">Person</th><th>Paid</th><th>Share</th><th>Balance</th></tr></thead>
                <tbody><template x-for="m in res.members" :key="m.name"><tr class="border-t border-slate-200"><td class="py-1.5" x-text="m.name"></td><td x-text="tcMoney(m.paid)"></td><td x-text="tcMoney(m.owed)"></td><td :class="m.net < 0 ? 'text-danger' : 'text-success'" x-text="(m.net > 0 ? '+' : '') + tcMoney(m.net)"></td></tr></template></tbody></table>
            <p class="font-semibold mt-4">Who pays whom</p>
            <ul class="mt-1 text-sm space-y-1">
                <template x-for="s in res.settlements"><li><b x-text="s.from"></b> pays <b x-text="s.to"></b> <span x-text="tcMoney(s.amount)"></span></li></template>
                <li x-show="!res.settlements.length" class="text-muted">Everyone is settled.</li>
            </ul>
        </div>
    </template>
</div>
