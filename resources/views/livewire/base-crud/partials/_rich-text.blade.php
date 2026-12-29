{{-- Formatted text (colsTipo: richtext, 1.73.0). The server writes the HTML
     again on opening and on saving (Ptah\Support\RichText), so what the
     browser sends is never trusted. `take()` only keeps what is pasted close
     to what the server will keep. --}}
@php
    $richTools = [
        'bold' => 'M7 5h6a3.5 3.5 0 0 1 0 7H7zM7 12h7a3.5 3.5 0 0 1 0 7H7z',
        'italic' => 'M10 5h8M6 19h8M14 5l-4 14',
        'underline' => 'M7 4v7a5 5 0 0 0 10 0V4M5 20h14',
        'h2' => 'M4 5v14M12 5v14M4 12h8M16 11c0-2 4-2 4 .2 0 1.8-4 3.3-4 5.8h4',
        'h3' => 'M4 5v14M12 5v14M4 12h8M16 9.5h4l-2.5 3c3.5 0 3.5 4.5-1.5 4',
        'ul' => 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01',
        'ol' => 'M10 6h10M10 12h10M10 18h10M4 5l1.5-1v4.500M4 14.500c0-1.5 3-1.5 3 .2 0 1.3-3 2-3 3.300h3',
        'quote' => 'M7 7h4v5c0 3-1 4-4 5M15 7h4v5c0 3-1 4-4 5',
        'link' => 'M10 14a4 4 0 0 0 6 .4l3-3a4 4 0 0 0-5.7-5.700l-1 1M14 10a4 4 0 0 0-6-.4l-3 3a4 4 0 0 0 5.7 5.700l1-1',
        'clear' => 'M6 5h13M12.5 5l-1 4M10.5 14l-1 5M7 19h5M4 4l16 16',
    ];
@endphp
<div
    class="w-full"
    wire:key="ptah-rich-{{ $fField }}-{{ $editingId ?? 'new' }}"
    x-data="{
        last: '',
        on: {},
        path: @js('formData.'.$fField),
        commands: { bold: 'bold', italic: 'italic', underline: 'underline', ul: 'insertUnorderedList', ol: 'insertOrderedList' },
        blocks: { h2: 'h2', h3: 'h3', quote: 'blockquote' },
        init() {
            this.show(this.$wire.$get(this.path));
            this.$wire.$watch(this.path, (value) => { if ((value ?? '') !== this.last) this.show(value); });
        },
        show(value) {
            this.last = value ?? '';
            this.$refs.area.innerHTML = this.last;
        },
        typed() {
            const area = this.$refs.area;
            this.last = area.textContent.trim() === '' ? '' : area.innerHTML;
            this.$wire.$set(this.path, this.last, {{ empty($col['colsOnChange']) ? 'false' : 'true' }});
            this.state();
        },
        state() {
            if (! this.$refs.area.contains(document.getSelection()?.anchorNode ?? null)) return;
            const on = {};
            for (const [tool, command] of Object.entries(this.commands)) on[tool] = document.queryCommandState(command);
            const block = document.queryCommandValue('formatBlock').toLowerCase();
            for (const [tool, tag] of Object.entries(this.blocks)) on[tool] = block === tag;
            on.link = !! this.anchor();
            this.on = on;
        },
        anchor() {
            const node = document.getSelection()?.anchorNode;
            return (node?.nodeType === 1 ? node : node?.parentElement)?.closest('a') ?? null;
        },
        run(tool) {
            this.$refs.area.focus();
            const block = this.blocks[tool];
            if (this.commands[tool]) document.execCommand(this.commands[tool]);
            else if (block) document.execCommand('formatBlock', false, '<' + (this.on[tool] ? 'p' : block) + '>');
            else if (tool === 'link') this.link();
            else { document.execCommand('removeFormat'); document.execCommand('unlink'); document.execCommand('formatBlock', false, '<p>'); }
            this.typed();
        },
        link() {
            const selection = document.getSelection();
            const range = selection.rangeCount ? selection.getRangeAt(0).cloneRange() : null;
            const anchor = this.anchor();
            let url = window.prompt(@js(__('ptah::ui.rich_link_ask')), anchor?.getAttribute('href') ?? 'https://');
            if (url === null) return;
            url = url.trim();
            this.$refs.area.focus();
            if (anchor) selection.selectAllChildren(anchor);
            else if (range) { selection.removeAllRanges(); selection.addRange(range); }
            if (url === '' || url === 'https://') { document.execCommand('unlink'); return; }
            if (! /^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url)) url = (url.includes('@') ? 'mailto:' : 'https://') + url;
            if (selection.isCollapsed) {
                const link = document.createElement('a');
                link.href = url;
                link.textContent = url.replace(/^(mailto|tel):/i, '');
                document.execCommand('insertHTML', false, link.outerHTML);
            } else document.execCommand('createLink', false, url);
        },
        take(event) {
            const html = event.clipboardData?.getData('text/html');
            if (! html) return;
            event.preventDefault();
            const page = new DOMParser().parseFromString(html, 'text/html');
            page.querySelectorAll('script, style, template, iframe, object, svg, math, title, meta, link').forEach((el) => el.remove());
            page.body.querySelectorAll('*').forEach((el) => {
                const href = el.tagName === 'A' ? el.getAttribute('href') ?? '' : '';
                [...el.attributes].forEach((attribute) => el.removeAttribute(attribute.name));
                if (/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(href)) el.setAttribute('href', href);
                else if (! /^(P|DIV|BR|STRONG|B|EM|I|U|S|STRIKE|DEL|H[1-6]|UL|OL|LI|BLOCKQUOTE)$/.test(el.tagName)) el.replaceWith(...el.childNodes);
            });
            document.execCommand('insertHTML', false, page.body.innerHTML);
        },
    }"
    @selectionchange.document="state()"
>
    <span id="ptah-rich-lbl-{{ $fField }}" class="block mb-1.5 text-xs font-medium ptah-c-form_lbl">
        {{ $fLabel }}@if ($fRequired)<span class="ptah-c-field_err ml-0.5">*</span>@endif
    </span>
    <div class="ptah-rich{{ $fError ? ' ptah-rich--error' : '' }}">
        <div class="ptah-rich-bar" role="group" aria-label="{{ __('ptah::ui.rich_toolbar', ['field' => $fLabel]) }}">
            @foreach ($richTools as $tool => $path)
                <button type="button" class="ptah-rich-btn" title="{{ __('ptah::ui.rich_'.$tool) }}" aria-label="{{ __('ptah::ui.rich_'.$tool) }}"
                    data-ptah-rich="{{ $tool }}"
                    @if ($tool !== 'clear') :aria-pressed="on['{{ $tool }}'] ? 'true' : 'false'" @endif
                    @mousedown.prevent @click="run('{{ $tool }}')">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                </button>
            @endforeach
        </div>
        <div wire:ignore>
            <div x-ref="area" class="ptah-rich-area ptah-rich-text" contenteditable="true" role="textbox" aria-multiline="true"
                aria-labelledby="ptah-rich-lbl-{{ $fField }}" data-ptah-field="{{ $fField }}" data-placeholder="{{ $fPlaceholder }}"
                @if ($fRequired) aria-required="true" @endif
                :aria-invalid="$wire.formErrors?.[@js($fField)] ? 'true' : null"
                :aria-describedby="$wire.formErrors?.[@js($fField)] ? 'ptah-form-err-{{ $fField }}' : null"
                @focus="document.execCommand('defaultParagraphSeparator', false, 'p')"
                @input="typed()" @paste="take($event)"></div>
        </div>
    </div>
    @if ($fError)
        <p id="ptah-form-err-{{ $fField }}" class="mt-1 text-xs ptah-c-field_err">{{ $fError }}</p>
    @endif
</div>
