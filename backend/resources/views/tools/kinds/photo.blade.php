{{-- Runs entirely in the browser: the photo is never uploaded. --}}
<div x-data="{
        presets: {
            india_passport: { label: 'India passport (35 × 45 mm)', w: 413, h: 531 },
            us_2x2: { label: 'US passport / visa (2 × 2 in, 600 × 600 px)', w: 600, h: 600 },
            schengen_uk: { label: 'Schengen / UK (35 × 45 mm)', w: 413, h: 531 },
            square_51: { label: 'Square 51 × 51 mm', w: 600, h: 600 },
        },
        preset: 'india_passport', img: null, zoom: 1, ox: 0, oy: 0, out: '', drag: null,
        load(ev) {
            const file = ev.target.files[0]; if (!file) return;
            if (!/^image\/(jpeg|png|webp)$/.test(file.type)) { alert('Choose a JPG, PNG or WebP photo.'); return; }
            const r = new FileReader();
            r.onload = () => { const i = new Image(); i.onload = () => { this.img = i; this.zoom = 1; this.ox = 0; this.oy = 0; this.draw(); }; i.src = r.result; };
            r.readAsDataURL(file);
        },
        draw() {
            if (!this.img) return;
            const p = this.presets[this.preset], c = this.$refs.canvas; c.width = p.w; c.height = p.h;
            const ctx = c.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, p.w, p.h);
            const s = Math.max(p.w / this.img.width, p.h / this.img.height) * this.zoom;
            const w = this.img.width * s, h = this.img.height * s;
            ctx.drawImage(this.img, (p.w - w) / 2 + this.ox, (p.h - h) / 2 + this.oy, w, h);
            // guide: head should sit between the two lines
            ctx.strokeStyle = 'rgba(15,98,254,.6)'; ctx.setLineDash([6, 6]);
            [0.1, 0.8].forEach(y => { ctx.beginPath(); ctx.moveTo(0, p.h * y); ctx.lineTo(p.w, p.h * y); ctx.stroke(); });
            ctx.setLineDash([]);
        },
        render() {
            if (!this.img) return;
            const p = this.presets[this.preset], c = document.createElement('canvas'); c.width = p.w; c.height = p.h;
            const ctx = c.getContext('2d'); ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, p.w, p.h);
            const s = Math.max(p.w / this.img.width, p.h / this.img.height) * this.zoom;
            const w = this.img.width * s, h = this.img.height * s;
            ctx.drawImage(this.img, (p.w - w) / 2 + this.ox, (p.h - h) / 2 + this.oy, w, h);
            this.out = c.toDataURL('image/jpeg', 0.92);
        },
        start(e) { this.drag = { x: e.clientX, y: e.clientY, ox: this.ox, oy: this.oy }; },
        move(e) { if (!this.drag) return; this.ox = this.drag.ox + (e.clientX - this.drag.x); this.oy = this.drag.oy + (e.clientY - this.drag.y); this.draw(); }
     }" @pointerup.window="drag = null">
    <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="text-sm font-semibold" for="ph-preset">Photo size</label>
            <select id="ph-preset" x-model="preset" @change="draw()" class="input mt-1"><template x-for="(p, k) in presets" :key="k"><option :value="k" x-text="p.label"></option></template></select></div>
        <div><label class="text-sm font-semibold" for="ph-file">Your photo</label><input id="ph-file" type="file" accept="image/jpeg,image/png,image/webp" @change="load($event)" class="input mt-1 text-sm"></div>
    </div>
    <p class="text-xs text-muted mt-2"><i data-lucide="lock" class="w-3 h-3 inline"></i> Your photo stays on this device; it is not uploaded.</p>
    <div x-show="img" class="mt-4 grid sm:grid-cols-[auto_1fr] gap-5 items-start">
        <canvas x-ref="canvas" @pointerdown="start($event)" @pointermove="move($event)" class="max-w-full w-64 border border-slate-200 rounded-lg touch-none cursor-move bg-white"></canvas>
        <div class="space-y-3">
            <label class="block text-sm font-semibold">Zoom <input type="range" min="0.5" max="3" step="0.01" x-model.number="zoom" @input="draw()" class="w-full"></label>
            <p class="text-xs text-muted">Drag the photo so the top of the head is near the upper line and the chin near the lower line. Use a plain light background, face the camera, no glasses or shadows.</p>
            <button type="button" class="btn btn-primary" @click="render()"><i data-lucide="camera" class="w-4 h-4"></i> Create photo</button>
            <template x-if="out">
                <div><img :src="out" alt="Your resized photo" class="w-40 border border-slate-200 rounded"><a :href="out" download="passport-photo.jpg" class="btn btn-ghost border border-slate-200 text-sm mt-2">Download JPG</a></div>
            </template>
        </div>
    </div>
</div>
