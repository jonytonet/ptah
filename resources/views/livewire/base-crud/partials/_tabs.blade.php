{{-- ── Tabs over the listing (`tabs`, 1.73.0) ────────────────────────────────
     Each number is what a click lists: same query, same filters (tabCounts()).
     The active tab goes to the URL, so the page can be shared or reloaded; a
     detail grid inside a row leaves the URL alone. --}}
<div class="ptah-tabs mb-3" role="group" aria-label="{{ __('ptah::ui.tabs_label') }}"
    @if (empty($lockedFilters))
        x-data x-init="$wire.$watch('tab', (tab) => {
            const url = new URL(window.location.href);
            tab === '' ? url.searchParams.delete('tab') : url.searchParams.set('tab', tab);
            window.history.replaceState(window.history.state, '', url);
        })"
    @endif>
    @foreach ([['key' => '', 'label' => __('ptah::ui.tab_all'), 'icon' => null, 'color' => null], ...$listingTabs] as $item)
        <button type="button" wire:key="tab-{{ $item['key'] }}" wire:click="selectTab('{{ $item['key'] }}')"
            aria-pressed="{{ $tab === $item['key'] ? 'true' : 'false' }}"
            @class(['ptah-tab', 'ptah-tab-on' => $tab === $item['key']])>
            @if ($item['icon'])
                <i class="{{ \Ptah\Support\IconClass::normalize($item['icon']) }}" aria-hidden="true"></i>
            @endif
            <span>{{ $item['label'] }}</span>
            <span class="ptah-tab-count" @if ($item['color']) data-color="{{ $item['color'] }}" @endif>{{ $tabCounts[$item['key']] ?? 0 }}</span>
        </button>
    @endforeach
</div>
