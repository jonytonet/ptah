{{-- Search everything (1.73.0, ptah.forge.global_search): Ctrl+K or the button of
     the top bar. The screens are the links of the menu, already here; the records
     come from ptah.search. --}}
<div
    x-data="{
        open: false,
        q: '',
        hi: 0,
        links: @js(\Ptah\Support\MenuResolver::flatLinks()),
        groups: [],
        state: '',
        timer: null,
        asked: 0,

        fold(v) { return (v || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); },
        get term() { return this.q.trim(); },
        get screens() {
            const words = this.fold(this.q).split(/\s+/).filter(w => w !== '');
            return words.length === 0 ? [] : this.links.filter(l => words.every(w => l.search.includes(w))).slice(0, 6);
        },
        /* One list for the arrows: the screens, then the records of each screen. */
        get sections() {
            let at = 0;
            const line = (title, detail, url, target) => ({ at: at++, title, detail, url, target });
            const out = [];
            if (this.screens.length > 0) {
                out.push({ title: @js(__('ptah::ui.finder_screens')), items: this.screens.map(l => line(l.label, l.breadcrumb.slice(0, -1).reverse().join(' · '), l.url, l.target)) });
            }
            this.groups.forEach(g => out.push({ title: g.title, items: g.items.map(i => line(i.title, i.detail, i.url, '_self')) }));
            return out;
        },
        get lines() { return this.sections.flatMap(s => s.items); },

        show() { if (! this.open) { this.open = true; this.$nextTick(() => this.$refs.input.select()); } },
        close() { this.open = false; },
        ask() {
            this.hi = 0;
            clearTimeout(this.timer);
            const mine = ++this.asked;
            if (this.term.length < 2) { this.groups = []; this.state = ''; return; }
            this.state = 'loading';
            this.timer = setTimeout(async () => {
                try {
                    const answer = await fetch(@js(\Ptah\Support\GlobalSearch::url()) + '?q=' + encodeURIComponent(this.term), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (! answer.ok) throw new Error(answer.status);
                    const { data } = await answer.json();
                    if (mine === this.asked) { this.groups = data; this.state = ''; }
                } catch (e) {
                    if (mine === this.asked) { this.groups = []; this.state = 'failed'; }
                }
            }, 250);
        },
        move(step) {
            const n = this.lines.length;
            if (n === 0) return;
            this.hi = (this.hi + step + n) % n;
            this.$nextTick(() => document.getElementById('ptah-search-' + this.hi)?.scrollIntoView({ block: 'nearest' }));
        },
        go(line) {
            if (! line) return;
            this.close();
            if (line.target === '_blank') { window.open(line.url, '_blank'); return; }
            window.location.href = line.url;
        },
    }"
    @ptah-search.window="show()"
    @keydown.window="if (($event.ctrlKey || $event.metaKey) && ! $event.altKey && ! $event.shiftKey && $event.key.toLowerCase() === 'k') { $event.preventDefault(); open ? close() : show(); }"
>
    <template x-teleport="body">
        <div x-show="open" x-cloak class="ptah-search" @click.self="close()" @keydown.escape.stop="close()">
            <div class="ptah-search-panel" role="dialog" aria-modal="true" aria-label="{{ __('ptah::ui.finder_open') }}" x-trap.noscroll="open">
                <div class="ptah-search-field">
                    <i class="bx bx-search" aria-hidden="true"></i>
                    <input
                        type="text"
                        x-ref="input"
                        x-model="q"
                        @input="ask()"
                        @keydown.arrow-down.prevent="move(1)"
                        @keydown.arrow-up.prevent="move(-1)"
                        @keydown.enter.prevent="go(lines[hi])"
                        autocomplete="off"
                        spellcheck="false"
                        role="combobox"
                        aria-autocomplete="list"
                        aria-controls="ptah-search-list"
                        :aria-expanded="lines.length > 0 ? 'true' : 'false'"
                        :aria-activedescendant="lines.length > 0 ? 'ptah-search-' + hi : null"
                        placeholder="{{ __('ptah::ui.finder_placeholder') }}"
                        aria-label="{{ __('ptah::ui.finder_placeholder') }}"
                    />
                    <button type="button" class="ptah-search-close" @click="close()" aria-label="{{ __('ptah::ui.modal_close') }}"><i class="bx bx-x" aria-hidden="true"></i></button>
                </div>
                <div id="ptah-search-list" class="ptah-search-list" role="listbox" aria-label="{{ __('ptah::ui.finder_open') }}" x-show="lines.length > 0">
                    <template x-for="(section, s) in sections" :key="s + section.title">
                        <div role="group" :aria-label="section.title">
                            <p class="ptah-search-head" aria-hidden="true" x-text="section.title"></p>
                            <template x-for="line in section.items" :key="line.at">
                                <a :href="line.url" :id="'ptah-search-' + line.at" role="option" tabindex="-1" class="ptah-search-line" :class="line.at === hi ? 'ptah-search-on' : ''"
                                    :aria-selected="line.at === hi ? 'true' : 'false'" @mousemove="hi = line.at" @click="if (! ($event.ctrlKey || $event.metaKey || $event.shiftKey)) { $event.preventDefault(); go(line); }">
                                    <span class="ptah-search-title" x-text="line.title"></span>
                                    <span class="ptah-search-detail" x-show="line.detail !== ''" x-text="line.detail"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                </div>
                <p class="ptah-search-note" role="status">
                    <span x-show="term.length < 2 && lines.length === 0">{{ __('ptah::ui.finder_hint') }}</span>
                    <span x-show="state === 'loading'">{{ __('ptah::ui.finder_loading') }}</span>
                    <span x-show="state === 'failed'" class="ptah-search-failed">{{ __('ptah::ui.finder_failed') }}</span>
                    <span x-show="state === '' && term.length >= 2 && lines.length === 0">{{ __('ptah::ui.finder_none') }}</span>
                </p>
            </div>
        </div>
    </template>
</div>
