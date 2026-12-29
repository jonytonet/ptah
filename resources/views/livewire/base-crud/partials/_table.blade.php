{{-- ── Tabela ──────────────────────────────────────────────────────── --}}
{{-- Loading indicator (filter/search/sort) --}}
<div wire:loading.delay wire:target.except="{{ $ptahFormOnlyTargets ?? '' }}" class="h-0.5 mb-2 overflow-hidden rounded-full bg-primary/10">
    <div class="h-full w-full ptah-loading-bar"></div>
</div>

<div class="overflow-x-auto border rounded-lg ptah-c-tbl_wrap transition-opacity duration-300"
     wire:loading.class="opacity-60" wire:target.except="{{ $ptahFormOnlyTargets ?? '' }}"
     id="ptah-table-wrap-{{ $crudTitle }}"
     data-ptah-copy="{{ ($crudConfig['uiPreferences']['copyCell'] ?? true) ? '1' : '0' }}">
    {{-- uiPreferences.stickyHeader / highlightOnHover (1.50.1): written by the
         editor and read by nothing until now — both default on, as before. --}}
    <table class="{{ $crudConfig['tableClass'] ?? 'table' }} ptah-cols-table w-full text-sm
        @if($viewDensity === 'compact') text-xs @elseif($viewDensity === 'spacious') text-base @endif
        @if(! ($crudConfig['uiPreferences']['stickyHeader'] ?? true)) ptah-no-sticky-head @endif
        @if(! ($crudConfig['uiPreferences']['highlightOnHover'] ?? true)) ptah-no-row-hover @endif">

        @php
            $masterDetails = $crudConfig['masterDetail'] ?? [];
            // Row actions (1.64.0): merged = the custom actions go in the fixed
            // column, before the default buttons; columns = one column each.
            $raMerged = $this->rowActionsMerged();
            $raCustom = $raMerged ? $this->customRowActions() : [];
            $raHasDefaults = $effectivePerms['canUpdate'] || $effectivePerms['canDelete'] || ($effectivePerms['canCreate'] && ! $showTrashed);
            // The fixed column: the default buttons, or (merged) a custom action
            // for a user without them — a read-only user lost the column.
            $raShowCol = $raHasDefaults || $raCustom !== [];
            // An action without an icon only fits in the "⋯" menu, with its label.
            $raAllIcons = collect($raCustom)->every(fn ($c) => \Ptah\Support\IconClass::normalize((string) (($c['actionIcon'] ?? '') ?: ($c['actionIcone'] ?? ''))) !== '');
        @endphp
        <thead class="{{ $crudConfig['theadClass'] ?? 'ptah-c-thead' }}">
            <tr id="ptah-thead-row-{{ $crudTitle }}">
                @if (!empty($masterDetails))
                    <th class="w-8 px-2 py-3 ptah-no-print"></th>
                @endif
                @if ($canSelectRows)
                    <th class="px-3 py-3 w-8 ptah-c-th_text ptah-no-print">
                        <input type="checkbox" wire:click="toggleSelectAll" @checked($selectAll)
                               aria-label="{{ __('ptah::ui.bulk_select_all') }}"
                               class="rounded cursor-pointer text-primary focus:ring-primary/30">
                    </th>
                @endif
                @foreach ($visibleCols as $col)
                    @if (($col['colsTipo'] ?? '') !== 'action')
                        @php
                            $colField    = $col['colsNomeFisico'];
                            $colSortBy   = $col['colsOrderBy'] ?? $colField;
                            $colLabel    = $col['colsNomeLogico'] ?? $colField;
                            $colAlign    = $col['colsAlign'] ?? 'text-start';
                            $isSortable  = !str_contains($colField, '.') && empty($col['colsMetodoCustom']);
                            $savedWidth  = $columnWidths[$colField] ?? null;
                            $thStyle     = $savedWidth ? "width:{$savedWidth}px;min-width:60px;" : 'min-width:60px;';
                            // The label follows the column (1.68.0): numbers to the right.
                            $thJustify   = match ($colAlign) { 'text-end', 'text-right' => 'justify-end text-right', 'text-center' => 'justify-center text-center', default => '' };
                        @endphp
                        <th class="group/th relative px-3 py-3 text-xs font-semibold uppercase tracking-wider whitespace-nowrap ptah-c-th_text {{ $colAlign }} ptah-sortable-col"
                            data-column="{{ $colField }}"
                            style="{{ $thStyle }}"
                            @if($isSortable)
                                aria-sort="{{ $sort === $colSortBy ? ($direction === 'ASC' ? 'ascending' : 'descending') : 'none' }}"
                            @endif
                            draggable="true"
                            ondragstart="ptahColDragStart(event, '{{ $crudTitle }}')"
                            ondragover="ptahColDragOver(event)"
                            ondrop="ptahColDragDrop(event, '{{ $crudTitle }}')"
                            ondragend="ptahColDragEnd(event)">
                            <div class="relative flex items-center gap-1.5">
                                {{-- Grip (initia o drag) — visible only while hovering the header. In the
                                     th's left padding, out of the flow (1.68.0): in the flow it pushed every
                                     label ~18px off its column and widened the table, hiding the last one. --}}
                                <span class="absolute -left-3 top-1/2 -translate-y-1/2 transition-opacity select-none ptah-drag-grip shrink-0 cursor-grab opacity-0 group-hover/th:opacity-100 group-focus-within/th:opacity-100"
                                      title="{{ __('ptah::ui.col_drag_title') }}">
                                    <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor">
                                        <circle cx="7" cy="5"  r="1.5"/><circle cx="13" cy="5"  r="1.5"/>
                                        <circle cx="7" cy="10" r="1.5"/><circle cx="13" cy="10" r="1.5"/>
                                        <circle cx="7" cy="15" r="1.5"/><circle cx="13" cy="15" r="1.5"/>
                                    </svg>
                                </span>
                                {{-- Label (sort) — a real button so keyboard users can sort --}}
                                @if ($isSortable)
                                    <button type="button" wire:click.stop="sortBy('{{ $colSortBy }}')"
                                        class="flex-1 inline-flex items-center gap-1 {{ $thJustify }} cursor-pointer select-none ptah-c-sort_hover bg-transparent border-0 p-0 text-inherit font-semibold uppercase tracking-wider text-xs"
                                        aria-label="{{ __('ptah::ui.sort_by_column', ['column' => $colLabel]) }}">
                                        {{ $colLabel }}
                                        @if ($sort === $colSortBy)
                                            @if ($direction === 'ASC')
                                                <svg class="w-3 h-3 shrink-0 ptah-c-sort_active" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/></svg>
                                            @else
                                                <svg class="w-3 h-3 shrink-0 ptah-c-sort_active" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                            @endif
                                        @else
                                            <svg class="w-3 h-3 shrink-0 ptah-c-sort_idle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 9l4-4 4 4M16 15l-4 4-4-4"/></svg>
                                        @endif
                                    </button>
                                @else
                                    <span class="flex-1 inline-flex items-center gap-1 {{ $thJustify }}">{{ $colLabel }}</span>
                                @endif
                            </div>
                            {{-- Resize handle (wider hitbox, thin visual on hover) --}}
                            <div class="ptah-resize-handle absolute top-0 -right-1 h-full w-3 cursor-col-resize z-10 hover:bg-primary/30 transition-colors"
                                 onclick="event.stopPropagation()"
                                 onmousedown="ptahResizeStart(event, '{{ $colField }}', '{{ $crudTitle }}')">
                            </div>
                        </th>
                    @endif
                @endforeach

                {{-- Colunas action (so no modo `columns`; no `merged` vao para a coluna fixa) --}}
                @foreach ($raMerged ? [] : $visibleCols as $col)
                    @if (($col['colsTipo'] ?? '') === 'action')
                        <th class="px-3 py-3 text-xs font-semibold tracking-wider text-center uppercase whitespace-nowrap ptah-c-th_text" style="width:1%">
                            {{ $col['colsNomeLogico'] ?? __('ptah::ui.col_default_action') }}
                        </th>
                    @endif
                @endforeach

                {{-- Coluna de ações (sticky: stays visible on horizontal scroll). No lugar do
                     titulo, o botao que a recolhe numa faixa (1.64.0, tecla `a`). --}}
                @if ($raShowCol)
                    {{-- width:1% + nowrap = shrink-to-fit dos ícones, sem sobra --}}
                    <th class="sticky right-0 z-[1] px-3 py-3 text-xs font-semibold tracking-wider text-center uppercase whitespace-nowrap ptah-c-th_text ptah-c-sticky_th ptah-no-print ptah-actions-th {{ $actionsCollapsed ? 'ptah-actions-folded' : '' }}"
                        :class="_actionsCollapsed && 'ptah-actions-folded'" style="width:1%">
                        <button type="button" @click="_toggleActions()" data-ptah-actions-toggle
                            class="ptah-actions-toggle inline-flex items-center justify-center rounded focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                            :aria-expanded="(! _actionsCollapsed).toString()" aria-expanded="{{ $actionsCollapsed ? 'false' : 'true' }}"
                            aria-controls="ptah-table-wrap-{{ $crudTitle }}" aria-label="{{ __('ptah::ui.row_actions') }}"
                            :title="_actionsCollapsed ? @js(__('ptah::ui.row_actions_show').' (a)') : @js(__('ptah::ui.row_actions_hide').' (a)')"
                            title="{{ __($actionsCollapsed ? 'ptah::ui.row_actions_show' : 'ptah::ui.row_actions_hide') }} (a)">
                            <svg x-show="! _actionsCollapsed" @if ($actionsCollapsed) style="display:none" @endif class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 3v18M17.5 8h1.5M17.5 12h1.5M17.5 16h1.5"/>
                            </svg>
                            <svg x-show="_actionsCollapsed" @unless ($actionsCollapsed) style="display:none" @endunless class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 3v18M11 9l-3 3 3 3"/>
                            </svg>
                        </button>
                    </th>
                @endif
            </tr>
        </thead>

        <tbody class="ptah-c-tbody_div">
            @php
                // ── Group break ("quebra"): headers + per-group subtotals ──
                $breakField  = $crudConfig['groupBreak'] ?? null;
                // groupBreakPeriod (1.55.0): a date column broken by day, month
                // or year instead of by its exact value. The query already
                // orders by the column, so a period's rows are adjacent.
                $breakPeriod = in_array($crudConfig['groupBreakPeriod'] ?? null, ['day', 'month', 'year'], true)
                    ? $crudConfig['groupBreakPeriod'] : null;
                $breakCol    = $breakField ? collect($crudConfig['cols'] ?? [])->firstWhere('colsNomeFisico', $breakField) : null;
                $breakLabel  = $breakCol['colsNomeLogico'] ?? $breakField;
                // 1.66.1: each subtotal by its totalizer's own aggregate (a count was a sum of the ids).
                $breakAcc    = ($breakField && !empty($totData)) ? new \Ptah\Support\GroupSubtotal($totAggs ?? []) : null;
                $prevBreak   = '__ptah_init__';
                $breakSums   = [];
                $breakCount  = 0;
            @endphp
            @forelse ($rows as $row)
                @if ($breakField)
                    @php
                        $curBreak = data_get($row, $breakField);
                        $breakTitle = null;
                        if ($breakPeriod !== null && $curBreak !== null && $curBreak !== '') {
                            try {
                                $breakDate = \Illuminate\Support\Carbon::parse($curBreak)->locale(app()->getLocale());
                                $curBreak = $breakDate->format(['day' => 'Y-m-d', 'month' => 'Y-m', 'year' => 'Y'][$breakPeriod]);
                                $breakTitle = match ($breakPeriod) {
                                    'day' => $breakDate->isoFormat('L'),
                                    'month' => $breakDate->translatedFormat('F Y'),
                                    default => $breakDate->format('Y'),
                                };
                            } catch (\Throwable) {
                                $breakTitle = null;
                            }
                        }
                    @endphp

                    {{-- Subtotal do grupo anterior --}}
                    @if ($prevBreak !== '__ptah_init__' && $curBreak !== $prevBreak)
                        @php $breakSums = $breakAcc?->values() ?? []; @endphp
                        @include('ptah::livewire.base-crud.partials._break-subtotal')
                        @php $breakSums = []; $breakCount = 0; $breakAcc = $breakAcc?->fresh(); @endphp
                    @endif

                    {{-- Cabeçalho do grupo --}}
                    @if ($curBreak !== $prevBreak)
                        <tr class="ptah-c-break_row" wire:key="break-{{ md5((string) $curBreak) }}-{{ $loop->index }}">
                            <td colspan="99" class="px-4 py-2 text-xs font-semibold uppercase tracking-wide ptah-c-break_td">
                                <span class="opacity-60">{{ $breakLabel }}:</span>
                                @if ($breakTitle !== null)
                                    {{ \Illuminate\Support\Str::ucfirst($breakTitle) }}
                                @else
                                    {!! $breakCol ? $this->formatCell($breakCol, $row) : e((string) $curBreak) !!}
                                @endif
                            </td>
                        </tr>
                    @endif

                    @php
                        $prevBreak = $curBreak;
                        $breakCount++;
                        $breakAcc?->add($row);
                    @endphp
                @endif
                @php
                    $rowStyle = \Ptah\Support\RowStyle::readable($this->getRowStyle($row));
                    $rowLink  = $this->rowLinkFor($row);
                @endphp

                <tr style="{{ $rowStyle }}"
                    class="group transition-colors ptah-c-tr ptah-tr
                        {{ in_array($row->id ?? 0, $selectedRows) ? 'ptah-c-tr_selected' : '' }}
                        {{ $rowLink ? 'cursor-pointer' : '' }}"
                    @if($rowLink)
                        @click="ptahRowNav($event, {{ \Illuminate\Support\Js::from($rowLink) }})"
                        @auxclick="ptahRowNav($event, {{ \Illuminate\Support\Js::from($rowLink) }})"
                    @endif
                    data-ptah-row="{{ $row->id ?? '' }}"
                    wire:key="row-{{ $row->id ?? $loop->index }}">

                    {{-- Mestre/detalhe: expandir linha --}}
                    @if (!empty($masterDetails))
                        @php $isExpanded = in_array($row->id ?? 0, $expandedRows, true); @endphp
                        <td class="px-2 py-(--ptah-row-py) ptah-no-print" onclick="event.stopPropagation()">
                            <button wire:click="toggleDetail({{ $row->id ?? 0 }})" @click.stop
                                class="p-1.5 -m-1 rounded transition-all text-slate-400 hover:text-primary {{ $isExpanded ? 'rotate-90 text-primary' : '' }}"
                                title="{{ __('ptah::ui.btn_detail_title') }}"
                                aria-label="{{ __('ptah::ui.btn_detail_title') }}"
                                aria-expanded="{{ $isExpanded ? 'true' : 'false' }}">
                                <svg class="w-4 h-4 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>
                        </td>
                    @endif

                    {{-- Checkbox de seleção em bulk --}}
                    @if ($canSelectRows)
                        <td class="px-3 py-(--ptah-row-py) ptah-no-print" onclick="event.stopPropagation()">
                            <input type="checkbox" wire:model.live="selectedRows" value="{{ $row->id ?? 0 }}"
                                   onclick="event.stopPropagation()"
                                   aria-label="{{ __('ptah::ui.bulk_select_row', ['id' => $row->id ?? 0]) }}"
                                   class="rounded cursor-pointer text-primary focus:ring-primary/30">
                        </td>
                    @endif

                    {{-- Células de dados --}}
                    @foreach ($visibleCols as $col)
                        @if (($col['colsTipo'] ?? '') !== 'action')
                            @php
                                $cellField    = $col['colsNomeFisico'];
                                $cellAlign    = $col['colsAlign'] ?? 'text-start';
                                $reverse      = in_array($col['colsReverse'] ?? false, [true, 'S', 1, '1'], true);
                                $cellSavedW   = $columnWidths[$cellField] ?? null;
                                $cellMinWidth = $cellSavedW
                                    ? "width:{$cellSavedW}px;min-width:60px;"
                                    : (! empty($col['colsMinWidth']) ? 'min-width:' . $col['colsMinWidth'] . ';' : '');
                            @endphp
                            <td class="px-3 py-(--ptah-row-py) whitespace-nowrap {{ $cellAlign }} {{ in_array($cellAlign, ['text-end', 'text-right'], true) ? 'tabular-nums' : '' }} {{ $reverse ? 'font-medium' : '' }}"
                                @if($cellMinWidth) style="{{ $cellMinWidth }}" @endif
                                @if(in_array($col['colsIsFilterable'] ?? false, [true, 'S', 1, '1'], true)) data-ptah-filter-field="{{ $cellField }}" @endif>
                                {!! $this->listingCell($col, $row) !!}
                            </td>
                        @endif
                    @endforeach

                    {{-- Colunas action (so no modo `columns`) --}}
                    @foreach ($raMerged ? [] : $visibleCols as $col)
                        @if (($col['colsTipo'] ?? '') === 'action')
                            <td class="px-3 py-(--ptah-row-py) text-center whitespace-nowrap">
                                {{-- Shared with the card view: see
                                     _row-action.blade.php for why this is a
                                     partial and not two copies. --}}
                                @include('ptah::livewire.base-crud.partials._row-action', ['col' => $col, 'row' => $row])
                            </td>
                        @endif
                    @endforeach

                    {{-- Botões de ação padrão (sticky column; p-2 gives each a 32x32 touch target,
                         no negative margin — that used to make adjacent buttons overlap and eat
                         into the cell's own padding) --}}
                    @if ($raShowCol)
                        <td class="sticky right-0 z-[1] px-3 py-(--ptah-row-py) text-center whitespace-nowrap ptah-c-sticky_cell ptah-no-print ptah-actions-td {{ $actionsCollapsed ? 'ptah-actions-folded' : '' }}"
                            :class="_actionsCollapsed && 'ptah-actions-folded'" :aria-hidden="_actionsCollapsed ? 'true' : null" style="width:1%">
                            {{-- Recolhida: a celula fica, vazia; os botoes saem da tela e do Tab. --}}
                            <div class="ptah-row-btns flex items-center justify-center gap-1" x-show="! _actionsCollapsed" @if ($actionsCollapsed) style="display:none" @endif>
                                @if ($raCustom !== [])
                                    @php
                                        $raTrashed = $showTrashed && method_exists($row, 'trashed') && $row->trashed();
                                        $raDefaults = $raTrashed
                                            ? ($effectivePerms['canRestore'] ? 1 : 0)
                                            : (($effectivePerms['canUpdate'] ? 1 : 0) + ($effectivePerms['canCreate'] ? 1 : 0) + ($effectivePerms['canDelete'] ? 1 : 0));
                                        // Up to 4 icons in the cell; past that (or an action without
                                        // an icon) every custom action goes into the "⋯" menu.
                                        $raOverflow = ! $raAllIcons || count($raCustom) + $raDefaults > 4;
                                    @endphp
                                    @if ($raOverflow)
                                        @include('ptah::livewire.base-crud.partials._row-actions-menu', ['actions' => $raCustom, 'row' => $row])
                                    @else
                                        @foreach ($raCustom as $raCol)
                                            @include('ptah::livewire.base-crud.partials._row-action', ['col' => $raCol, 'row' => $row, 'mode' => 'cell'])
                                        @endforeach
                                    @endif
                                    @if ($raDefaults > 0)
                                        <span class="ptah-c-act_divider" aria-hidden="true"></span>
                                    @endif
                                @endif

                                {{-- Editar --}}
                                @if ($effectivePerms['canUpdate'] && !$showTrashed)
                                    <button wire:click="openEdit({{ $row->id ?? 0 }})" wire:loading.attr="disabled"
                                        @click.stop
                                        class="p-2 rounded transition-colors ptah-c-act_edit"
                                        title="{{ __('ptah::ui.btn_edit_title') }}"
                                        aria-label="{{ __('ptah::ui.btn_edit_title') }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </button>
                                @endif

                                {{-- Duplicar --}}
                                @if ($effectivePerms['canCreate'] && !$showTrashed)
                                    <button wire:click="duplicateRecord({{ $row->id ?? 0 }})" wire:loading.attr="disabled"
                                        @click.stop
                                        class="p-2 rounded transition-colors ptah-c-act_dup"
                                        title="{{ __('ptah::ui.btn_duplicate_title') }}"
                                        aria-label="{{ __('ptah::ui.btn_duplicate_title') }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                        </svg>
                                    </button>
                                @endif

                                {{-- Excluir / Restaurar --}}
                                @if ($showTrashed && method_exists($row, 'trashed') && $row->trashed())
                                    @if ($effectivePerms['canRestore'])
                                        <button wire:click="restoreRecord({{ $row->id ?? 0 }})"
                                            @click.stop
                                            class="p-2 rounded transition-colors ptah-c-act_restore"
                                            title="{{ __('ptah::ui.btn_restore_title') }}"
                                            aria-label="{{ __('ptah::ui.btn_restore_title') }}">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                        </button>
                                    @endif
                                @elseif ($effectivePerms['canDelete'])
                                    <button wire:click="confirmDelete({{ $row->id ?? 0 }})"
                                        @click.stop
                                        class="p-2 rounded transition-colors ptah-c-act_del"
                                        title="{{ __('ptah::ui.btn_delete_title') }}"
                                        aria-label="{{ __('ptah::ui.btn_delete_title') }}">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                @endif

                            </div>
                        </td>
                    @endif

                </tr>

                {{-- Linha expandida: grids de detalhe (BaseCrud aninhado, lazy) --}}
                @if (!empty($masterDetails) && in_array($row->id ?? 0, $expandedRows, true))
                    <tr wire:key="detail-row-{{ $row->id }}" class="ptah-c-detail_row">
                        <td colspan="99" class="px-6 py-4 ptah-c-detail_td">
                            <div class="space-y-4">
                                @foreach ($masterDetails as $dIdx => $detail)
                                    @if (!empty($detail['model']) && !empty($detail['foreignKey']))
                                        <div>
                                            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                                {{ $detail['title'] ?? $detail['model'] }}
                                            </p>
                                            @livewire('ptah-base-crud', [
                                                'model' => $detail['model'],
                                                'lockedFilters' => [$detail['foreignKey'] => $row->id],
                                            ], key('detail-'.$model.'-'.$row->id.'-'.$dIdx))
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </td>
                    </tr>
                @endif
            @empty
                <tr>
                    <td colspan="99" class="px-6 py-16 text-center ptah-empty-cell">
                        @php
                            $emptyIsFiltered = $search !== ''
                                || count(array_filter($filters)) > 0
                                || count(array_filter($dateRanges)) > 0
                                || $quickDateFilter !== '';
                        @endphp
                        <x-forge-empty
                            :title="$emptyIsFiltered ? __('ptah::ui.empty_filtered_title') : __('ptah::ui.empty_title')"
                            :description="$emptyIsFiltered ? __('ptah::ui.empty_filtered_subtitle') : __('ptah::ui.empty_subtitle')">
                            <x-slot:icon>
                                @if ($emptyIsFiltered)
                                    <svg class="w-8 h-8 ptah-c-empty_icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                                    </svg>
                                @else
                                    <svg class="w-8 h-8 ptah-c-empty_icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                    </svg>
                                @endif
                            </x-slot:icon>
                            @if ($emptyIsFiltered)
                                <x-slot:cta>
                                    <button wire:click="clearFilters"
                                        class="mt-1 inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all ptah-c-btn">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        {{ __('ptah::ui.btn_clear_filters') }}
                                    </button>
                                </x-slot:cta>
                            @endif
                        </x-forge-empty>
                    </td>
                </tr>
            @endforelse

            {{-- Subtotal do último grupo da página --}}
            @if ($breakField && $prevBreak !== '__ptah_init__')
                @php $breakSums = $breakAcc?->values() ?? []; @endphp
                @include('ptah::livewire.base-crud.partials._break-subtotal')
            @endif
        </tbody>

        {{-- Totalizadores --}}
        @if (!empty($totItems ?? $totData))
            <tfoot class="ptah-c-tfoot">
                <tr>
                    @if (!empty($masterDetails))
                        <td class="ptah-no-print"></td>
                    @endif
                    @if ($canSelectRows)
                        <td class="ptah-no-print"></td>
                    @endif
                    @foreach ($visibleCols as $col)
                        @if (($col['colsTipo'] ?? '') !== 'action')
                            @php
                                // Todos os totais da coluna (soma E media do mesmo campo): com
                                // mais de um, cada valor leva o nome do que ele e.
                                $totHere = array_values(array_filter($totItems ?? [], fn ($t) => $t['field'] === ($col['colsNomeFisico'] ?? '') && $t['value'] !== null));
                            @endphp
                                <td class="px-3 py-2.5 whitespace-nowrap ptah-c-tfoot_td {{ $col['colsAlign'] ?? 'text-start' }}">
                                @foreach ($totHere as $tot)
                                    <div>
                                        @if (count($totHere) > 1)
                                            <span class="text-xs font-normal opacity-70">{{ __('ptah::ui.export_'.$tot['aggregate']) }}</span>
                                        @endif
                                        {{-- Uma contagem nunca e dinheiro, mesmo sob a coluna de valor. --}}
                                        {{-- colsRenderer money (1.55.0): formatted like the cells, in the column's own currency. --}}
                                        @if (($col['colsRenderer'] ?? '') === 'money' && $tot['aggregate'] !== 'count')
                                            {{ $this->renderMoney($col, (float) $tot['value']) }}
                                        @elseif (($col['colsHelper'] ?? '') === 'currencyFormat' && $tot['aggregate'] !== 'count')
                                            {{ __('ptah::ui.currency_prefix') }}{{ number_format((float) $tot['value'], 2, __('ptah::ui.number_dec_point'), __('ptah::ui.number_thousands')) }}
                                        @else
                                            {{ $tot['value'] }}
                                        @endif
                                    </div>
                                @endforeach
                            </td>
                        @endif
                    @endforeach
                    @foreach ($raMerged ? [] : $visibleCols as $col)
                        @if (($col['colsTipo'] ?? '') === 'action')
                            <td></td>
                        @endif
                    @endforeach
                    @if ($raShowCol)
                        <td class="ptah-no-print"></td>
                    @endif
                </tr>
            </tfoot>
        @endif

    </table>
</div>

