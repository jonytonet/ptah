{{--
    O menu pessoal da forge-sidebar (1.65.0): o objeto Alpine do invólucro da
    nav. Segurar um item meio segundo (ou o botao "Organizar menu" do rodape)
    entra no modo organizar: alça para arrastar entre os irmaos, Alt + setas,
    estrela para Favoritos, pastas pessoais. Cada mudanca salva com debounce
    em PUT ptah/menu/personal; a resposta (a camada saneada) e a verdade.

    A arvore e do servidor e se reordena movendo os <li> no DOM: a ordem salva
    e lida do DOM (cada <ul data-mp-list> e seus <li data-mp-key>). Favoritos e
    pastas sao dados (x-for), entao arrastar ali reordena o array.

    Recebe $mpCfg: url, csrf, links (chave => label/url/icon/target/spa),
    layer, words, spa. Sem aspas duplas aqui: e o valor de um x-data.
--}}
{
    mpCfg: {{ \Illuminate\Support\Js::from($mpCfg) }},
    mpOrg: false,
    mpMore: false,
    mpFav: [],
    mpFolders: {},
    mpOpenF: {},
    mpEdit: null,
    mpMsg: '',
    mpPressing: null,
    mpSuppress: false,
    mpDrag: null,
    mpTimer: null,
    mpSeq: 1,
    mpReady: false,
    mpEl: null,

    init() {
        /* O invólucro: $root dentro de um grupo e o <li> do grupo, nao o menu. */
        this.mpEl = this.$el;
        const l = this.mpCfg.layer || {};
        this.mpFolders = JSON.parse(JSON.stringify(l.folders || {}));
        this.mpFav = (l.favorites || []).filter(e => e.startsWith('f:') ? !!this.mpFolders[e.slice(2)] : !!this.mpCfg.links[e.slice(2)]);
        Object.keys(this.mpFolders).forEach(id => { const n = parseInt(id.slice(1), 10); if (n >= this.mpSeq) this.mpSeq = n + 1; });
        this.mpReady = true;
    },

    mpLink(k) { return this.mpCfg.links[k] || null; },
    mpW(key, label) { return String(this.mpCfg.words[key] || '').replace(':label', label || '').replace(':name', label || ''); },
    mpIsFav(k) { return this.mpFav.indexOf('l:' + k) !== -1 || Object.values(this.mpFolders).some(f => f.items.indexOf(k) !== -1); },
    mpFolderItems(id) { return (this.mpFolders[id] ? this.mpFolders[id].items : []).filter(k => !!this.mpCfg.links[k]); },
    mpActive(k) { const it = this.mpLink(k); return !!it && it.url.replace(/\/$/, '') === window.location.pathname.replace(/\/$/, ''); },

    mpStart() {
        if (iconOnly()) return;
        this.mpOrg = true;
        this.mpMsg = this.mpCfg.words.hint;
    },
    mpStop() {
        if (this.mpEdit) this.mpRename(this.mpEdit, null);
        this.mpOrg = false;
        this.mpEdit = null;
        this.mpMsg = '';
    },

    /* Segurar: uma barra enche embaixo da linha; 6px de movimento ou soltar antes cancela. */
    mpDown(e) {
        if (this.mpOrg || e.button !== 0 || iconOnly() || e.target.closest('[data-mp-tool]')) return;
        const row = e.target.closest('[data-mp-key] > a, [data-mp-key] > button, [data-mp-entry] .ptah-nav-item');
        if (!row) return;
        row.classList.add('ptah-mp-pressing');
        const t = setTimeout(() => { row.classList.remove('ptah-mp-pressing'); this.mpPressing = null; this.mpSuppress = true; this.mpStart(); }, 500);
        this.mpPressing = { row: row, x: e.clientX, y: e.clientY, t: t };
    },
    mpCancelPress() {
        if (!this.mpPressing) return;
        clearTimeout(this.mpPressing.t);
        this.mpPressing.row.classList.remove('ptah-mp-pressing');
        this.mpPressing = null;
    },
    /* Organizando, link nao navega e grupo nao fecha; o clique que fecha um segurar tambem nao. */
    mpClick(e) {
        if (!this.mpOrg && !this.mpSuppress) return;
        if (e.target.closest('[data-mp-tool], .ptah-mp-bar, .ptah-mp-folder-name, .ptah-mp-add')) { this.mpSuppress = false; return; }
        if (e.target.closest('a, [data-mp-key] > button')) { e.preventDefault(); e.stopPropagation(); }
        this.mpSuppress = false;
    },

    /* Arrastar pela alça, so entre irmaos. Arvore: move o <li>. Favoritos: reordena o array. */
    mpGrip(e, entry, list) {
        if (!this.mpOrg) return;
        e.preventDefault();
        const li = e.target.closest('[data-mp-key], [data-mp-entry]');
        this.mpDrag = entry ? { entry: entry, list: list } : { li: li };
        if (li && !entry) li.classList.add('ptah-mp-dragging');
    },
    mpMove(e) {
        if (this.mpPressing && Math.hypot(e.clientX - this.mpPressing.x, e.clientY - this.mpPressing.y) > 6) this.mpCancelPress();
        if (!this.mpDrag) return;
        if (this.mpDrag.li) {
            const li = this.mpDrag.li, ul = li.parentElement;
            const sibs = Array.from(ul.children).filter(c => c.dataset && c.dataset.mpKey && c !== li);
            const before = sibs.find(s => { const r = s.getBoundingClientRect(); return e.clientY < r.top + r.height / 2; });
            if (before) { if (li.nextElementSibling !== before) ul.insertBefore(li, before); }
            else if (sibs.length && sibs[sibs.length - 1].nextElementSibling !== li) sibs[sibs.length - 1].after(li);
            return;
        }
        const list = this.mpList(this.mpDrag.list);
        const rows = Array.from(this.mpEl.querySelectorAll('[data-mp-fav-list]')).filter(r => r.dataset.mpFavList === this.mpDrag.list);
        let idx = rows.findIndex(r => { const b = r.getBoundingClientRect(); return e.clientY < b.top + b.height / 2; });
        if (idx < 0) idx = rows.length;
        const from = list.indexOf(this.mpDrag.entry);
        if (idx > from) idx--;
        if (from < 0 || idx === from) return;
        list.splice(from, 1);
        list.splice(idx, 0, this.mpDrag.entry);
    },
    mpUp() {
        this.mpCancelPress();
        if (!this.mpDrag) return;
        if (this.mpDrag.li) this.mpDrag.li.classList.remove('ptah-mp-dragging');
        this.mpDrag = null;
        this.mpSave();
    },
    /* A lista de favoritos ('fav') ou de uma pasta ('f:<id>'), por referencia. */
    mpList(key) {
        if (key === 'fav') return this.mpFav;
        const f = this.mpFolders[key.slice(2)];
        return f ? f.items : [];
    },
    mpEntryKey(list, entry) { return list === 'fav' ? entry : entry.replace(/^l:/, ''); },

    /* Alt + setas move a linha focada; Esc sai do modo. */
    mpKey(e) {
        if (!this.mpOrg) return;
        if (e.key === 'Escape' && !e.target.closest('.ptah-mp-folder-name')) { e.stopPropagation(); this.mpStop(); return; }
        if (!e.altKey || (e.key !== 'ArrowUp' && e.key !== 'ArrowDown')) return;
        e.preventDefault();
        const up = e.key === 'ArrowUp';
        const fav = e.target.closest('[data-mp-entry]');
        if (fav) {
            const list = this.mpList(fav.dataset.mpFavList), entry = this.mpEntryKey(fav.dataset.mpFavList, fav.dataset.mpEntry);
            const i = list.indexOf(entry), j = i + (up ? -1 : 1);
            if (i < 0 || j < 0 || j >= list.length) return;
            list.splice(i, 1); list.splice(j, 0, entry);
            this.$nextTick(() => { const r = this.mpEl.querySelector('[data-mp-entry=' + JSON.stringify(fav.dataset.mpEntry) + '] .ptah-nav-item'); if (r) r.focus(); });
            this.mpSave();
            return;
        }
        const li = e.target.closest('[data-mp-key]');
        if (!li) return;
        const focused = document.activeElement;
        let sib = up ? li.previousElementSibling : li.nextElementSibling;
        while (sib && !(sib.dataset && sib.dataset.mpKey)) sib = up ? sib.previousElementSibling : sib.nextElementSibling;
        if (!sib) return;
        if (up) sib.before(li); else sib.after(li);
        if (focused) focused.focus();
        this.mpSave();
    },

    mpToggle(k) {
        if (this.mpIsFav(k)) {
            this.mpFav = this.mpFav.filter(e => e !== 'l:' + k);
            Object.values(this.mpFolders).forEach(f => { f.items = f.items.filter(x => x !== k); });
        } else {
            this.mpFav.push('l:' + k);
        }
        this.mpSave();
    },
    mpAddFolder() {
        const id = 'p' + (this.mpSeq++);
        this.mpFolders[id] = { name: this.mpCfg.words.new_folder, items: [] };
        this.mpFav.push('f:' + id);
        this.mpEdit = id;
        this.$nextTick(() => { const i = this.mpEl.querySelector('.ptah-mp-folder-name'); if (i) { i.focus(); i.select(); } });
        this.mpSave();
    },
    mpRename(id, value) {
        if (!this.mpFolders[id]) return;
        if (value !== null) this.mpFolders[id].name = (String(value).trim() || this.mpCfg.words.new_folder).slice(0, 40);
        this.mpEdit = null;
        this.mpSave();
    },
    mpDeleteFolder(id) {
        const at = this.mpFav.indexOf('f:' + id);
        const back = (this.mpFolders[id] ? this.mpFolders[id].items : []).map(k => 'l:' + k);
        if (at !== -1) this.mpFav.splice(at, 1, ...back);
        delete this.mpFolders[id];
        this.mpSave();
    },
    /* solto -> pasta 1 -> pasta 2 -> ... -> solto */
    mpCycle(k, from) {
        const ids = Object.keys(this.mpFolders);
        const cur = from ? ids.indexOf(from) : -1;
        const next = cur + 1 < ids.length ? ids[cur + 1] : null;
        if (from) this.mpFolders[from].items = this.mpFolders[from].items.filter(x => x !== k);
        else this.mpFav = this.mpFav.filter(e => e !== 'l:' + k);
        if (next) { this.mpFolders[next].items.push(k); this.mpOpenF[next] = true; }
        else this.mpFav.push('l:' + k);
        this.mpSave();
    },

    mpLayer() {
        const order = {};
        this.mpEl.querySelectorAll('[data-mp-list]').forEach(ul => {
            order[ul.dataset.mpList] = Array.from(ul.children).filter(li => li.dataset && li.dataset.mpKey).map(li => li.dataset.mpKey);
        });
        return { order: order, favorites: this.mpFav, folders: this.mpFolders };
    },
    mpSave() {
        clearTimeout(this.mpTimer);
        this.mpTimer = setTimeout(() => this.mpSend(this.mpLayer(), false), 400);
    },
    mpSend(body, reload) {
        return fetch(this.mpCfg.url, {
            method: 'PUT',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.mpCfg.csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body),
        }).then(r => { if (!r.ok) throw new Error(String(r.status)); return r.json(); }).then(res => {
            if (reload) { window.location.reload(); return; }
            const l = res.data || {};
            /* So as listas de dados: a arvore ja esta no DOM na ordem nova. */
            if (!this.mpEdit) { this.mpFolders = l.folders || {}; this.mpFav = l.favorites || []; }
            if (this.mpOrg) this.mpMsg = this.mpCfg.words.saved;
        }).catch(() => { this.mpMsg = this.mpCfg.words.failed; });
    },
    mpRestore() {
        clearTimeout(this.mpTimer);
        this.mpSend({}, true);
    },
    mpGo(e, k) {
        const it = this.mpLink(k);
        if (!it || this.mpOrg) return;
        if (it.spa && window.Livewire && window.Livewire.navigate) { e.preventDefault(); window.Livewire.navigate(it.url); }
    },
}
