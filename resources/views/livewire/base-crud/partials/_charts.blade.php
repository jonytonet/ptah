{{-- ── Charts over the listing (`charts`, 1.75.1) ─────────────────────────────
     The page does not wait for them: this draws their shape, and the browser
     asks for the numbers after the records (chartsHtml()). The signature is the
     listing they are of; when it changes, they are asked again. --}}
<section class="ptah-charts mb-4" wire:key="ptah-charts" aria-label="{{ __('ptah::ui.charts') }}"
    data-signature="{{ $chartsSignature }}" x-bind:aria-busy="busy"
    x-data="{
        numbers: false,
        html: null,
        busy: true,
        asked: null,
        seq: 0,
        init() {
            this.load();
            this._off = Livewire.hook('commit', ({ component, commit, succeed }) => {
                if (component.id !== this.$wire.$id) return;
                const again = (commit.calls ?? []).some(call => call.method === '$refresh');
                succeed(() => this.$nextTick(() => this.load(again)));
            });
        },
        destroy() { if (typeof this._off === 'function') this._off(); },
        async load(again = false) {
            const signature = this.$root.dataset.signature;
            if (!again && signature === this.asked) return;
            this.asked = signature;
            this.busy = true;
            const mine = ++this.seq;
            let html = null;
            try { html = await this.$wire.chartsHtml(); } catch (e) { this.asked = null; }
            if (mine !== this.seq) return;
            this.busy = false;
            if (html === null) return;
            const on = this.$root.contains(document.activeElement) ? document.activeElement.dataset : null;
            this.html = html;
            if (on?.chart) this.$nextTick(() => [...this.$root.querySelectorAll('button[data-chart]:not(.ptah-charts-chip)')].find(b => b.dataset.chart === on.chart && b.dataset.value === on.value)?.focus());
        },
        read(event) {
            const bar = event.target.closest('.ptah-chart-bars button');
            this.$root.querySelectorAll('.ptah-chart-read').forEach(line => {
                line.textContent = bar && line.closest('.ptah-chart').contains(bar) ? bar.getAttribute('aria-label') : line.dataset.on;
            });
        },
        move(event) {
            const bar = event.target.closest('.ptah-chart-bars button');
            if (!bar) return;
            const bars = [...bar.parentElement.children];
            const to = { ArrowLeft: bars.indexOf(bar) - 1, ArrowRight: bars.indexOf(bar) + 1, Home: 0, End: bars.length - 1 }[event.key];
            if (to === undefined) return;
            event.preventDefault();
            const next = bars[Math.min(Math.max(to, 0), bars.length - 1)];
            bar.tabIndex = -1;
            next.tabIndex = 0;
            next.focus();
        },
    }"
    x-on:click="const bar = $event.target.closest('[data-chart]'); if (bar) $wire.selectChart(bar.dataset.chart, bar.dataset.value)"
    x-on:mouseover="read($event)" x-on:mouseleave="read($event)" x-on:focusin="read($event)" x-on:focusout="read($event)" x-on:keydown="move($event)">
    <div wire:ignore>
        <template x-if="html !== null"><div x-html="html"></div></template>
        <div x-show="html === null">
            <div class="ptah-charts-head"></div>
            <div class="ptah-charts-grid">
                @foreach ($listingCharts as $chart)
                    <div class="ptah-chart {{ $chart['type'] === 'trend' ? 'ptah-chart-wide' : '' }}">
                        <div class="ptah-chart-head"><h3>{{ $chart['label'] }}</h3></div>
                        <div class="ptah-chart-wait animate-pulse" aria-hidden="true"></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
