{{-- A list of lines (colsTipo: repeater, 1.73.0). The rows live here while the
     person types, and go to formData as a whole; the server reads them again
     on saving (Ptah\Support\Repeater). --}}
@php
    $repeater = \Ptah\Support\Repeater::describe($col);
@endphp
<div
    class="w-full"
    wire:key="ptah-repeater-{{ $fField }}-{{ $editingId ?? 'new' }}"
    x-data="{
        rows: [],
        last: '',
        next: 0,
        path: @js('formData.'.$fField),
        fields: @js($repeater['fields']),
        max: {{ $repeater['max'] }},
        words: { remove: @js(__('ptah::ui.repeater_remove')), up: @js(__('ptah::ui.repeater_up')), down: @js(__('ptah::ui.repeater_down')) },
        init() {
            this.read(this.$wire.$get(this.path));
            this.$wire.$watch(this.path, (value) => { if (JSON.stringify(value ?? []) !== this.last) this.read(value); });
        },
        read(value) {
            const list = Array.isArray(value) ? value : [];
            this.last = JSON.stringify(list);
            this.rows = list.map((row) => ({ id: this.next++, cells: Object.fromEntries(this.fields.map((f) => [f.name, f.type === 'boolean' ? !! row?.[f.name] : String(row?.[f.name] ?? '')])) }));
        },
        send() {
            const list = this.rows.map((row) => ({ ...row.cells }));
            this.last = JSON.stringify(list);
            this.$wire.$set(this.path, list, false);
            this._markDirty?.(); this._draftTouch?.();
        },
        add() {
            this.rows.push({ id: this.next++, cells: Object.fromEntries(this.fields.map((f) => [f.name, f.type === 'boolean' ? false : ''])) });
            this.send();
            this.$nextTick(() => this.$refs.lines.lastElementChild?.querySelector('input, select')?.focus());
        },
        remove(at) {
            this.rows.splice(at, 1);
            this.send();
            this.$nextTick(() => this.$refs.add.focus());
        },
        move(at, by) {
            const [row] = this.rows.splice(at, 1);
            this.rows.splice(at + by, 0, row);
            this.send();
        },
        named(word, at) { return this.words[word].replace(':line', at + 1); },
    }"
    role="group"
    aria-labelledby="ptah-repeater-lbl-{{ $fField }}"
    data-ptah-field="{{ $fField }}"
    @if ($fError) aria-describedby="ptah-form-err-{{ $fField }}" @endif
>
    <span id="ptah-repeater-lbl-{{ $fField }}" class="block mb-1.5 text-xs font-medium ptah-c-form_lbl">
        {{ $fLabel }}@if ($fRequired)<span class="ptah-c-field_err ml-0.5">*</span>@endif
    </span>
    <div wire:ignore>
        <div x-ref="lines" class="ptah-rep">
            <template x-for="(row, at) in rows" :key="row.id">
                <div class="ptah-rep-line">
                    <span class="ptah-rep-n" x-text="at + 1" aria-hidden="true"></span>
                    <div class="ptah-rep-cells">
                        @foreach ($repeater['fields'] as $rField)
                            @php $rModel = "row.cells['".$rField['name']."']"; @endphp
                            <label class="ptah-rep-cell{{ $rField['type'] === 'boolean' ? ' ptah-rep-cell--check' : '' }}">
                                <span class="ptah-c-form_lbl">{{ $rField['label'] }}@if ($rField['required'])<span class="ptah-c-field_err ml-0.5">*</span>@endif</span>
                                @if ($rField['type'] === 'boolean')
                                    <input type="checkbox" x-model="{{ $rModel }}" @change="send()" class="rounded border-slate-300 text-primary" />
                                @elseif ($rField['type'] === 'select')
                                    <select x-model="{{ $rModel }}" @change="send()" class="ptah-rep-in ptah-c-form_in">
                                        <option value=""></option>
                                        @foreach ($rField['options'] as $rOption)
                                            <option value="{{ $rOption['value'] }}">{{ $rOption['label'] }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input type="{{ $rField['type'] }}" @if ($rField['type'] === 'number') step="any" @endif x-model="{{ $rModel }}" @input="send()" class="ptah-rep-in ptah-c-form_in" />
                                @endif
                            </label>
                        @endforeach
                    </div>
                    <div class="ptah-rep-tools">
                        <button type="button" class="ptah-rich-btn" @click="move(at, -1)" :disabled="at === 0" :title="named('up', at)" :aria-label="named('up', at)"><i class="bx bx-chevron-up" aria-hidden="true"></i></button>
                        <button type="button" class="ptah-rich-btn" @click="move(at, 1)" :disabled="at === rows.length - 1" :title="named('down', at)" :aria-label="named('down', at)"><i class="bx bx-chevron-down" aria-hidden="true"></i></button>
                        <button type="button" class="ptah-rich-btn" @click="remove(at)" :title="named('remove', at)" :aria-label="named('remove', at)"><i class="bx bx-trash" aria-hidden="true"></i></button>
                    </div>
                </div>
            </template>
        </div>
        <p class="ptah-rep-none" x-show="rows.length === 0">{{ __('ptah::ui.repeater_none') }}</p>
        <button type="button" x-ref="add" class="ptah-rep-add" data-ptah-repeater-add="{{ $fField }}" @click="add()" :disabled="rows.length >= max">
            <i class="bx bx-plus" aria-hidden="true"></i> {{ __('ptah::ui.repeater_add') }}
        </button>
    </div>
    @if ($fError)
        <p id="ptah-form-err-{{ $fField }}" class="mt-1 text-xs ptah-c-field_err">{{ $fError }}</p>
    @endif
</div>
