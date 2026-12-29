{{-- ── URL filters banner (?f[field]=value) ────────────────────────────────
     Shown while urlFilters is non-empty. Overrides saved preferences until
     the user touches the filter panel or clicks "Clear" (clearUrlFilters).
     role="status": the banner appears/disappears dynamically and must be
     announced to assistive tech. --}}
<x-forge-alert color="warn" role="status" class="mb-4">
    <div class="flex flex-wrap items-center gap-2">
        @php
            // The screen's own title for the banner (urlFiltersTitle, 1.71.0).
            $urlFiltersTitle = is_string($crudConfig['urlFiltersTitle'] ?? null) ? trim($crudConfig['urlFiltersTitle']) : '';
        @endphp
        <span class="font-semibold">{{ $urlFiltersTitle !== '' ? $urlFiltersTitle : __('ptah::ui.url_filters_active') }}</span>

        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($urlFilters as $field => $spec)
                @php
                    $col = collect($crudConfig['cols'] ?? [])->sortBy(fn ($c) => ($c['colsTipo'] ?? '') === 'action')->firstWhere('colsNomeFisico', $field);
                    $label = $col['colsNomeLogico'] ?? $field;
                    // The option's label, as the table shows it, and the
                    // operator in words (1.70.1). Only scalar items are read.
                    $value = \Ptah\Support\UrlFilterText::of(is_array($col) ? $col : null, $spec);
                @endphp
                <span class="ptah-c-chip">
                    <span class="opacity-60 mr-0.5">{{ $label }}:</span>
                    {{ \Illuminate\Support\Str::limit($value, 30) }}
                </span>
            @endforeach
        </div>

        <button type="button" wire:click="clearUrlFilters"
            class="ml-auto inline-flex items-center gap-1 px-2.5 py-1 text-xs font-semibold rounded-md border transition-colors ptah-c-btn">
            {{ __('ptah::ui.btn_clear_url_filters') }}
        </button>
    </div>
</x-forge-alert>
