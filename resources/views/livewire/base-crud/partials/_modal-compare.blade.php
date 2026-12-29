{{-- ── Compare the selected records (HasCrudCompare, 1.73.0) ─────────────────
     One line per field, one column per record. The search and "Only
     differences" work on what is already here: no request. --}}
@if ($showCompareModal && ($comparison = $this->comparison($selectedRows)) !== null)
    <x-forge-modal wire:model="showCompareModal" :title="__('ptah::ui.compare_title')" :size="count($comparison['records']) > 3 ? 'full' : '2xl'">
        <div wire:key="compare-{{ implode('-', array_column($comparison['records'], 'id')) }}"
            x-data="{
                query: '',
                different: false,
                fields: @js(array_map(fn (array $f): array => [$f['label'].' '.$f['field'], $f['same']], $comparison['fields'])),
                fold: (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(),
                shows(at) {
                    const [name, same] = this.fields[at];
                    return !(this.different && same) && this.fold(name).includes(this.fold(this.query.trim()));
                },
            }">
            <div class="ptah-cmp-bar">
                <input type="search" x-model="query" class="ptah-cmp-search" placeholder="{{ __('ptah::ui.compare_search') }}" aria-label="{{ __('ptah::ui.compare_search') }}" />
                <label class="ptah-cmp-only">
                    <input type="checkbox" x-model="different" class="rounded" />
                    {{ __('ptah::ui.compare_only_diff') }}
                </label>
            </div>
            <div class="ptah-cmp-wrap" tabindex="0" role="region" aria-label="{{ __('ptah::ui.compare_title') }}">
                <table class="ptah-cmp">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('ptah::ui.compare_field') }}</th>
                            @foreach ($comparison['records'] as $record)
                                <th scope="col">#{{ $record['id'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comparison['fields'] as $at => $field)
                            <tr wire:key="compare-field-{{ $at }}" x-show="shows({{ $at }})" @class(['ptah-cmp-diff' => ! $field['same']])>
                                <th scope="row">
                                    {{ $field['label'] }}
                                    @unless ($field['same'])
                                        <span class="ptah-cmp-dot" aria-hidden="true"></span><span class="sr-only">{{ __('ptah::ui.compare_differs') }}</span>
                                    @endunless
                                </th>
                                @foreach ($field['cells'] as $cell)
                                    <td>{!! $cell !!}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="ptah-cmp-none" x-show="! fields.some((field, at) => shows(at))" x-cloak>{{ __('ptah::ui.compare_none') }}</p>
            </div>
        </div>

        <x-slot name="footer">
            <x-forge-button wire:click="closeCompare" color="dark" flat>{{ __('ptah::ui.modal_close') }}</x-forge-button>
        </x-slot>
    </x-forge-modal>
@endif
