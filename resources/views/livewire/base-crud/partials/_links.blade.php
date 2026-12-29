{{-- Several related records (colsTipo: manytomany, 1.73.0): a chip for each
     one, and the search of the searchdropdown to add more. The list lives in
     formData as {value, label}; the server reads only the values. --}}
@php
    $lkSettings = $this->sdSettings($col);
    $lkDependsOn = $col['colsSDDependsOn'] ?? null;
    $lkParentEmpty = $lkDependsOn && in_array($formData[$lkDependsOn] ?? null, [null, ''], true);
    $lkParentLabel = $lkDependsOn ? (($this->findColByField($lkDependsOn)['colsNomeLogico'] ?? null) ?: $lkDependsOn) : null;
@endphp
<div class="w-full" data-ptah-field="{{ $fField }}">
    <label for="ptah-field-{{ $fField }}" class="block mb-1.5 text-xs font-medium ptah-c-form_lbl">
        {{ $fLabel }}@if ($fRequired)<span class="ptah-c-field_err ml-0.5">*</span>@endif
    </label>
    <div
        wire:key="ptah-links-{{ $fField }}-{{ $editingId ?? 'new' }}"
        x-data="{
            field: @js($fField),
            items: [],
            results: [],
            query: '',
            open: false,
            typed: false,
            active: -1,
            removeWord: @js(__('ptah::ui.links_remove')),
            init() {
                this.items = this.list(this.$wire.$get('formData.' + this.field));
                this.$wire.$watch('formData.' + this.field, (value) => { this.items = this.list(value); });
                this.$wire.$watch('sdResults', (value) => {
                    this.results = Object.values(value?.[this.field] ?? {});
                    this.active = -1;
                    this.open = document.activeElement === this.$refs.input && (this.options.length > 0 || this.typed);
                });
            },
            list(value) { return Array.isArray(value) ? value.map((item) => ({ value: String(item?.value ?? item), label: String(item?.label ?? item?.value ?? item) })) : []; },
            get options() { return this.results.filter((option) => ! this.items.some((item) => item.value === String(option.value))); },
            send() {
                this.$wire.$set('formData.' + this.field, this.items.map((item) => ({ ...item })), false);
                this._markDirty?.(); this._draftTouch?.();
            },
            search() {
                this.typed = this.query.trim() !== '';
                this.typed ? this.$wire.searchDropdown(this.field, this.query) : this.$wire.openDropdown(this.field);
            },
            show() { this.options.length ? (this.open = true) : this.$wire.openDropdown(this.field); },
            pick(option) {
                if (! option) return;
                this.items.push({ value: String(option.value), label: String(option.label ?? option.value) });
                this.send();
                this.active = -1;
                if (this.query !== '') { this.query = ''; this.search(); }
                this.open = this.options.length > 0;
                this.$refs.input.focus();
            },
            drop(at) {
                this.items.splice(at, 1);
                this.send();
                this.$refs.input.focus();
            },
            move(step) {
                if (! this.open) { this.show(); return; }
                this.active = Math.min(this.options.length - 1, Math.max(0, this.active + step));
                this.$nextTick(() => this.$refs.list.querySelectorAll('[data-sd-opt]')[this.active]?.scrollIntoView({ block: 'nearest' }));
            },
            leave() { this.open = false; this.active = -1; this.query = ''; this.typed = false; },
        }"
        @focusout="if (! $el.contains($event.relatedTarget)) leave()"
        class="relative"
    >
        <div class="ptah-links ptah-c-form_in" @click.self="$refs.input.focus()" @if ($fError) data-invalid="true" @endif>
            <div wire:ignore class="contents">
                <template x-for="(item, at) in items" :key="item.value">
                    <span class="ptah-c-chip">
                        <span x-text="item.label"></span>
                        <button type="button" @click="drop(at)" class="leading-none" :title="removeWord.replace(':name', item.label)" :aria-label="removeWord.replace(':name', item.label)">&times;</button>
                    </span>
                </template>
            </div>
            <input type="text"
                x-ref="input"
                id="ptah-field-{{ $fField }}"
                x-model="query"
                role="combobox"
                aria-autocomplete="list"
                aria-controls="ptah-list-{{ $fField }}"
                :aria-expanded="open ? 'true' : 'false'"
                :aria-activedescendant="open && active >= 0 ? 'ptah-sdopt-{{ $fField }}-' + active : null"
                @input.debounce.300ms="search()"
                @focus="show()"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
                @keydown.enter.prevent="if (open) pick(options[active])"
                @keydown.backspace="if (query === '' && items.length) drop(items.length - 1)"
                @keydown.escape="if (open) { open = false; active = -1; $event.stopPropagation(); }"
                placeholder="{{ $lkParentEmpty ? __('ptah::ui.sd_select_parent_first', ['parent' => $lkParentLabel]) : ($lkSettings['placeholder'] ?: __('ptah::ui.search_entity', ['label' => $fLabel])) }}"
                autocomplete="off"
                data-ptah-links="{{ $fField }}"
                @if ($lkParentEmpty) disabled @endif
                @if ($fRequired) aria-required="true" @endif
                @if ($fError) aria-invalid="true" aria-describedby="ptah-form-err-{{ $fField }}" @endif
            />
        </div>
        <div wire:ignore x-show="open" x-cloak x-ref="list" id="ptah-list-{{ $fField }}" role="listbox" aria-multiselectable="true"
            x-init="@include('ptah::partials.float', ['open' => 'open', 'up' => $lkSettings['startList'] === 'top'])"
            class="absolute z-50 w-full {{ $lkSettings['startList'] === 'top' ? 'bottom-full mb-1' : 'mt-1' }} overflow-y-auto rounded-md max-h-48 ptah-c-dd">
            <template x-for="(option, at) in options" :key="option.value">
                <button type="button" data-sd-opt role="option" aria-selected="false" tabindex="-1"
                    :id="'ptah-sdopt-{{ $fField }}-' + at"
                    @mousemove="active = at"
                    @mousedown.prevent="pick(option)"
                    :class="active === at ? 'ptah-c-dd_opt_active' : ''"
                    class="block w-full px-4 py-2 text-sm text-left ptah-c-dd_opt">
                    <span x-text="option.label"></span>
                    <template x-if="option.labelTwo"><span class="block text-[11px] opacity-70" x-text="option.labelTwo"></span></template>
                    <template x-if="option.labelThree"><span class="block text-[11px] opacity-70" x-text="option.labelThree"></span></template>
                </button>
            </template>
            <p x-show="options.length === 0" class="px-4 py-3 text-xs ptah-c-fp_muted" role="status">{{ __('ptah::ui.no_results') }}</p>
        </div>
    </div>
    @if ($fError)
        <p id="ptah-form-err-{{ $fField }}" class="mt-1 text-xs ptah-c-field_err">{{ $fError }}</p>
    @endif
</div>
