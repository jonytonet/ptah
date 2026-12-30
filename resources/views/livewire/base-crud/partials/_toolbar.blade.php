{{-- ── Toolbar ──────────────────────────────────────────────────────── --}}
<div class="mb-4 border rounded-lg ptah-c-toolbar">
{{-- Medicao dos rotulos colapsaveis.

     Requisito: o rotulo aparece sempre que couber, e vira so icone APENAS quando a linha
     quebraria. Breakpoint de viewport nao expressa isso — depende da largura do CONTAINER
     (sidebar colapsada muda), da densidade escolhida (espacoso e mais largo) e do tamanho
     das strings traduzidas. Um `hidden lg:inline` escondia o texto com espaco sobrando e
     foi rejeitado em teste pelo usuario.

     Como mede: liga os rotulos, e verifica se algum filho direto ficou com offsetTop
     diferente do primeiro. Checa DOIS containers, esta linha e .ptah-c-toolbar_actions,
     porque o grupo de acoes pode quebrar internamente sem esta quebrar.

     ResizeObserver em vez de listener de resize: dispara tambem quando a densidade muda
     (a altura dos controles muda) e quando a sidebar colapsa — casos que o evento de
     janela nao cobre. Observa a LARGURA e ignora mudanca de altura: a propria troca de
     classe muda o tamanho observado, e como o callback do observer e ASSINCRONO um flag
     de reentrancia nao protege — ligar rotulo, disparar, medir, desligar, disparar de novo
     e um laco que sempre termina colapsado. Foi o que aconteceu: ficou so icone mesmo com
     espaco sobrando. Tambem re-mede quando as fontes carregam, porque medir antes disso da
     largura de texto errada.
     tamanho observado.

     O default e COLAPSADO (ver .ptah-c-btn_label no CSS): comecar expandido e colapsar
     depois faria a toolbar aparecer em duas linhas por um frame e pular para uma — salto
     de altura mais perceptivel que icone virando texto no mesmo lugar. --}}
<div class="flex flex-wrap items-center gap-2 px-4 py-3"
     x-bind:class="moreOpen ? 'ptah-c-toolbar_more_open' : ''"
     x-data="{
        moreOpen: false,
        _lastWidth: -1,
        _wrapped(el) {
            if (!el) return false;
            const kids = Array.from(el.children).filter(k => k.offsetParent !== null);
            if (kids.length < 2) return false;
            /* Compara o CENTRO vertical, nao o topo. Estes containers usam items-center,
               entao itens de alturas diferentes — o botao Novo, o campo de busca e os
               botoes de acao nao tem a mesma altura — ficam com offsetTop DIFERENTE mesmo
               na mesma linha. Comparar topo lia quebra sempre, e a toolbar vivia colapsada
               com espaco de sobra. Com items-center os centros coincidem na mesma linha e
               so divergem entre linhas. Tolerancia de 2px absorve arredondamento. */
            const center = k => k.offsetTop + k.offsetHeight / 2;
            const first = center(kids[0]);
            return kids.some(k => Math.abs(center(k) - first) > 2);
        },
        _measure() {
            const row = this.$el;
            row.classList.add('ptah-c-toolbar_labels');
            if (this._wrapped(row) || this._wrapped(row.querySelector('.ptah-c-toolbar_actions'))) {
                row.classList.remove('ptah-c-toolbar_labels');
            }
        },
        init() {
            this.$nextTick(() => this._measure());
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => this._measure());
            }
            this._ro = new ResizeObserver(entries => {
                const w = Math.round(entries[0].contentRect.width);
                if (w === this._lastWidth) return;
                this._lastWidth = w;
                if (this._raf) cancelAnimationFrame(this._raf);
                this._raf = requestAnimationFrame(() => this._measure());
            });
            this._ro.observe(this.$el);
            /* Cada resposta do componente redesenha a barra, e o morph tira a classe
               que _measure() poe (o HTML do servidor nao a tem): depois de filtrar, os
               rotulos sumiam com espaco sobrando ate a janela mudar de largura (1.62.1). */
            this._offCommit = Livewire.hook('commit', ({ component, succeed }) => {
                if (component.id !== this.$wire.$id) return;
                succeed(() => this.$nextTick(() => this._measure()));
            });
        },
        destroy() {
            if (this._ro) this._ro.disconnect();
            if (this._raf) cancelAnimationFrame(this._raf);
            if (typeof this._offCommit === 'function') this._offCommit();
        }
     }">

    {{-- Botão Novo.
         `order-2 sm:order-1` — a ordem do DOM nao muda, so a visual, e so no
         celular. A busca e `w-full` abaixo de `sm`, entao sozinha ela ocupa a
         primeira linha; com o Novo reordenado para depois dela, ele desce e
         divide a segunda linha com as demais acoes. De `sm` para cima a ordem
         original volta e o desktop fica identico ao que era. --}}
    @if ($effectivePerms['canCreate'])
        <x-forge-button @click="$wire.showModal = true; $wire.prepareCreate()" x-on:click.capture="window.dispatchEvent(new CustomEvent('ptah-form-opening'))" color="primary" size="sm" class="ptah-c-control order-2 sm:order-1">
            <x-slot name="icon">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
            </x-slot>
            {{ __('ptah::ui.btn_new') }}
        </x-forge-button>
    @endif

    {{-- Busca Global --}}
    {{-- A busca cede espaço (até 10rem) antes de a barra quebrar em duas linhas, e nunca
         passa da largura normal: sem o teto, na quebra ela ocuparia a primeira linha
         inteira. Ver .ptah-c-toolbar_search no CSS (1.74.0). --}}
    <div class="ptah-c-toolbar_search relative order-1 sm:order-2">
        <x-forge-input
            wire:model.live.debounce.400ms="search"
            type="text"
            :placeholder="__('ptah::ui.search_placeholder')"
            :aria-label="__('ptah::ui.search')"
            iconBefore='<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 105 11a6 6 0 0012 0z"/></svg>'
            class="ptah-c-search ptah-c-control"
        />
        @if ($search !== '')
            <button type="button"
                wire:click="$set('search', '')"
                class="absolute inset-y-0 right-2 flex items-center ptah-c-search_x"
                title="{{ __('ptah::ui.btn_clear_filters') }}"
                aria-label="{{ __('ptah::ui.btn_clear_filters') }}">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        @endif
        {{-- A dica visual do "/" dentro do campo foi removida a pedido do
             usuario ("ficou feio essa caixa"); o atalho segue documentado no
             overlay de atalhos (tecla ?). --}}
    </div>

    {{-- Grupo de acoes a direita. A classe .ptah-c-toolbar_actions e o que a medicao
         no container acima procura: este grupo e um flex proprio com flex-wrap, entao
         pode quebrar internamente SEM a linha externa quebrar. Medir so a externa
         deixaria passar exatamente o caso reportado. --}}
    <div class="ptah-c-toolbar_actions flex items-center gap-1.5 ml-auto flex-wrap order-3">

        {{-- Botão Filtros --}}
        @php
            $filterableCols = collect($crudConfig['cols'] ?? [])->where('colsIsFilterable', 'S')->count();
            $hasFilterable  = $filterableCols > 0 || !empty($crudConfig['customFilters']);
            $activeFilterCount = count(array_filter($filters)) + count(array_filter($dateRanges)) + ($quickDateFilter !== '' ? 1 : 0);
            // Modal: abre no navegador, sem esperar o servidor (1.62.1).
            $fpModalBtn = $this->filterPanelIsModal();
        @endphp
        @if ($hasFilterable)
            <button @if ($fpModalBtn) x-on:click="$wire.$set('showFilters', ! $wire.showFilters, false)" @else wire:click="toggleFilters" @endif data-ptah-filters-toggle
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all duration-150 focus:outline-none ptah-c-control
                       {{ $showFilters ? 'ptah-c-btn_on' : 'ptah-c-btn' }}"
                title="{{ __('ptah::ui.btn_filters') }}"
                aria-label="{{ __('ptah::ui.btn_filters') }}"
                aria-expanded="{{ $showFilters ? 'true' : 'false' }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
                {{-- Filtros e a acao mais usada da barra: o rotulo fica sempre (1.61.0). --}}
                <span class="ptah-c-btn_label ptah-c-btn_label_keep">{{ __('ptah::ui.btn_filters') }}</span>
                @if ($activeFilterCount > 0)
                    <span class="inline-flex items-center justify-center w-4 h-4 text-xs leading-none text-white rounded-full bg-primary">
                        {{ $activeFilterCount }}
                    </span>
                @endif
            </button>
        @endif

        {{-- Lixeira --}}
        @if ($permissions['showTrashButton'] ?? true)
            <button wire:click="toggleTrashed"
                class="ptah-c-toolbar_more_item inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all duration-150 focus:outline-none ptah-c-control
                       {{ $showTrashed ? 'ptah-c-btn_trash_on' : 'ptah-c-btn' }}"
                title="{{ $showTrashed ? __('ptah::ui.btn_view_active') : __('ptah::ui.btn_view_trash') }}"
                aria-label="{{ $showTrashed ? __('ptah::ui.btn_view_active') : __('ptah::ui.btn_view_trash') }}">
                @if ($showTrashed)
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"/>
                    </svg>
                    <span class="ptah-c-btn_label">{{ __('ptah::ui.btn_back') }}</span>
                @else
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span class="ptah-c-btn_label">{{ __('ptah::ui.btn_trash') }}</span>
                @endif
            </button>
        @endif

        {{-- Gráficos sobre a lista (`charts`, 1.75.0) --}}
        @if ($listingCharts !== [])
            <button type="button" wire:click="setChartsHidden({{ $chartsHidden ? 'false' : 'true' }})"
                class="ptah-c-toolbar_more_item inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all duration-150 focus:outline-none ptah-c-control
                       {{ $chartsHidden ? 'ptah-c-btn' : 'ptah-c-btn_on' }}"
                title="{{ __('ptah::ui.charts') }}" aria-label="{{ __('ptah::ui.charts') }}" aria-pressed="{{ $chartsHidden ? 'false' : 'true' }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="ptah-c-btn_label">{{ __('ptah::ui.charts') }}</span>
            </button>
        @endif

        {{-- Importação (importConfig.enabled) — mesmos portões do "Novo" mais
             permissions.import; HasCrudImport::importEnabled() é a mesma função
             que as ações consultam no servidor. --}}
        @if ($this->importEnabled())
            <div class="ptah-c-toolbar_more_item">
                <button type="button" wire:click="openImport"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all duration-150 focus:outline-none ptah-c-btn ptah-c-control"
                    title="{{ __('ptah::ui.btn_import') }}"
                    aria-label="{{ __('ptah::ui.btn_import') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span class="ptah-c-btn_label">{{ __('ptah::ui.btn_import') }}</span>
                </button>
            </div>
        @endif

        {{-- Exportação — escondida quando `permissions.export` nega, com a mesma
             funcao que a acao consulta (crudConfigAllows). Antes o botao aparecia
             sempre e a chave nao era lida por nada. --}}
        @if (!empty($exportCfg['enabled']) && ($effectivePerms['canExport'] ?? true))
            <div class="ptah-c-toolbar_more_item relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                <button @click="open = !open"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all duration-150 focus:outline-none ptah-c-btn ptah-c-control"
                    title="{{ __('ptah::ui.btn_export') }}"
                    aria-label="{{ __('ptah::ui.btn_export') }}"
                    aria-haspopup="true"
                    :aria-expanded="open">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span class="ptah-c-btn_label">{{ __('ptah::ui.btn_export') }}</span>
                    @if ($exportOverLimit ?? false)
                        <span class="inline-flex items-center justify-center px-1.5 h-4 text-[10px] font-bold leading-none rounded-full bg-warn text-dark"
                              title="{{ __('ptah::ui.export_limit_badge') }}">
                            {{ __('ptah::ui.export_limit_badge') }}
                        </span>
                    @endif
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                     style="transform-origin: top right"
                     class="absolute right-0 mt-1.5 border rounded-lg z-20 min-w-[160px] max-w-60 py-1.5 ptah-c-dd">
                    @foreach ($exportCfg['formats'] ?? ['excel'] as $fmt)
                        <button wire:click="export('{{ $fmt }}')" @click="open = false"
                            class="flex items-center gap-2.5 w-full px-4 py-2 text-sm ptah-c-dd_item">
                            @if ($fmt === 'excel')
                                <svg class="w-4 h-4 text-green-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                Excel
                            @elseif ($fmt === 'pdf')
                                <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                                PDF
                            @else
                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                </svg>
                                {{ strtoupper($fmt) }}
                            @endif
                        </button>
                    @endforeach
                    {{-- Print screen: opens crud/print in a new tab with ALL filtered
                         records (not just the paginated page), totals and copy-to-Excel. --}}
                    <div class="my-1 border-t ptah-c-dd_sep"></div>
                    <button wire:click="printView" @click="open = false"
                        class="flex items-center gap-2.5 w-full px-4 py-2 text-sm ptah-c-dd_item">
                        <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                        </svg>
                        {{ __('ptah::ui.btn_print') }}
                    </button>

                    {{-- Async export (Fase 3 — "grande volume"): opt-in per CRUD via
                         exportConfig.asyncExport.enabled. Degrades to the synchronous
                         export server-side when no real queue is configured, but the
                         button still shows a hint so the choice is not a silent no-op. --}}
                    {{-- 1.50.0: one entry per format the config allows
                         (asyncExport.excel default on, asyncExport.pdf default off). --}}
                    @php $asyncFormats = array_values(array_filter(['excel', 'pdf'], fn ($f) => $this->asyncFormatAllowed($f))); @endphp
                    @if ($asyncFormats !== [])
                        <div class="my-1 border-t ptah-c-dd_sep"></div>
                    @endif
                    @foreach ($asyncFormats as $asyncFmt)
                        <button wire:click="queueExport('{{ $asyncFmt }}')" @click="open = false"
                            class="flex flex-wrap items-center gap-1.5 w-full px-4 py-2 text-sm ptah-c-dd_item">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span class="flex-1 min-w-0 text-left wrap-break-word">{{ __('ptah::ui.btn_export_async') }}@if (count($asyncFormats) > 1) ({{ strtoupper($asyncFmt) }})@endif</span>
                            @if (config('queue.default') === 'sync')
                                <span class="shrink-0 px-1.5 py-0.5 text-[10px] font-bold leading-none rounded-full bg-warn text-dark"
                                      title="{{ __('ptah::ui.export_requires_queue') }}">
                                    {{ __('ptah::ui.export_requires_queue') }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Colunas: mostrar/ocultar, mostrar todas, ocultar todas, restaurar
             o padrão e reordenar — arrastando pela alça ou pelas setas ↑/↓
             (1.69.0, o mesmo menu das telas React/Vue, nas mesmas
             preferências: columnMenu() é a lista que a API também responde). --}}
        @if (!empty($formDataColumns))
            @php $menuColumns = $this->columnMenu(); $lastMenuColumn = count($menuColumns) - 1; @endphp
            <div class="ptah-c-toolbar_more_item relative"
                 x-data="{
                     open: false,
                     dragging: null,
                     over: null,
                     move(field, to, dir) {
                         this.$wire.moveColumn(field, to).then(() => this.$nextTick(() => {
                             {{-- O botão usado volta a ter o foco; na ponta, o outro. --}}
                             const item = [...this.$root.querySelectorAll('[data-col-item]')].find((el) => el.dataset.colItem === field);
                             const button = item?.querySelector('[data-col-move=' + dir + ']:not(:disabled)') ?? item?.querySelector('[data-col-move]:not(:disabled)');
                             button?.focus();
                         }));
                     },
                     drop(field, to) {
                         if (this.dragging && this.dragging !== field) this.$wire.moveColumn(this.dragging, to);
                         this.dragging = null;
                         this.over = null;
                     },
                 }"
                 @keydown.escape.window="open = false">
                <button type="button" @click="open = !open"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all duration-150 focus:outline-none ptah-c-control
                           {{ $hiddenColumnsCount > 0 ? 'ptah-c-btn_col_on' : 'ptah-c-btn' }}"
                    title="{{ __('ptah::ui.btn_columns') }}"
                    aria-label="{{ $hiddenColumnsCount > 0 ? __('ptah::ui.btn_columns').' ('.__('ptah::ui.col_hidden_count', ['count' => $hiddenColumnsCount]).')' : __('ptah::ui.btn_columns') }}"
                    aria-haspopup="true"
                    :aria-expanded="open">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M3 10h18M3 14h18M10 6v12M14 6v12"/>
                    </svg>
                    <span class="ptah-c-btn_label">{{ __('ptah::ui.btn_columns') }}</span>
                    @if ($hiddenColumnsCount > 0)
                        <span class="inline-flex items-center justify-center w-4 h-4 text-xs leading-none text-dark rounded-full bg-warn" aria-hidden="true">
                            {{ $hiddenColumnsCount }}
                        </span>
                    @endif
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div x-show="open" x-cloak @click.outside="open = false"
                     x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                     style="transform-origin: top right"
                     role="group" aria-label="{{ __('ptah::ui.btn_columns') }}"
                     wire:loading.attr="aria-busy" wire:target="moveColumn,showAllColumns,hideAllColumns,resetColumnLayout,updateColumns"
                     class="absolute right-0 mt-1.5 border rounded-lg z-20 py-2 overflow-y-auto ptah-c-dd ptah-c-col_dd">
                    {{-- Ações rápidas --}}
                    <div class="flex gap-2 px-3 pb-2 mb-1 border-b ptah-c-dd_sep">
                        <button type="button" wire:click="showAllColumns" @click="open = false" @disabled($menuColumns === [])
                            class="flex-1 px-1.5 py-1 text-xs text-center whitespace-nowrap transition-colors rounded ptah-c-col_dd_btn">
                            {{ __('ptah::ui.col_show_all') }}
                        </button>
                        <button type="button" wire:click="hideAllColumns" @click="open = false" @disabled($menuColumns === [])
                            class="flex-1 px-1.5 py-1 text-xs text-center whitespace-nowrap transition-colors rounded ptah-c-col_dd_btn">
                            {{ __('ptah::ui.col_hide_all') }}
                        </button>
                        {{-- Confirmado pelo Alpine, não por wire:confirm: a página não leva um
                             wire:confirm que nenhuma ação de linha pediu (CrudRowActionGuardsTest). --}}
                        <button type="button" data-col-reset @click="if (window.confirm(@js(__('ptah::ui.col_reset_confirm')))) $wire.resetColumnLayout()"
                            class="flex-1 px-1.5 py-1 text-xs text-center whitespace-nowrap transition-colors rounded ptah-c-col_dd_btn">
                            {{ __('ptah::ui.col_reset_layout') }}
                        </button>
                    </div>
                    @if ($menuColumns === [])
                        <p class="px-3 py-2 text-sm ptah-c-col_dd_empty">{{ __('ptah::ui.col_none') }}</p>
                    @else
                        {{-- Lista de colunas, na ordem que o usuário vê --}}
                        <ul class="ptah-c-col_dd_list" aria-label="{{ __('ptah::ui.col_drag_hint') }}">
                            @foreach ($menuColumns as $menuIndex => $menuCol)
                                @php
                                    $colField = $menuCol['field'];
                                    $colLabel = $menuCol['label'];
                                    $upLabel = __('ptah::ui.col_move_up', ['label' => $colLabel]);
                                    $downLabel = __('ptah::ui.col_move_down', ['label' => $colLabel]);
                                @endphp
                                <li wire:key="col-menu-{{ $colField }}"
                                    data-col-item="{{ $colField }}"
                                    draggable="true"
                                    @dragstart="dragging = @js($colField); $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', @js($colField))"
                                    @dragover.prevent="over = @js($colField)"
                                    @drop.prevent="drop(@js($colField), {{ $menuIndex }})"
                                    @dragend="dragging = null; over = null"
                                    :data-dragging="dragging === @js($colField) ? 'true' : null"
                                    :data-over="over === @js($colField) && dragging !== @js($colField) ? 'true' : null"
                                    class="flex items-center gap-1.5 pl-3 pr-2 ptah-c-col_dd_item">
                                    <span class="select-none ptah-c-col_dd_grip" aria-hidden="true" title="{{ __('ptah::ui.col_drag_hint') }}">⠿</span>
                                    <label class="flex items-center flex-1 gap-2.5 py-1.5 cursor-pointer select-none">
                                        <input type="checkbox"
                                            wire:model.live="formDataColumns.{{ $colField }}"
                                            wire:change="updateColumns"
                                            class="rounded cursor-pointer text-primary focus:ring-primary/30">
                                        <span class="text-sm ptah-c-dd_item">{{ $colLabel }}</span>
                                    </label>
                                    <button type="button" data-col-move="up"
                                        @click="move(@js($colField), {{ $menuIndex - 1 }}, 'up')"
                                        @disabled($menuIndex === 0)
                                        aria-label="{{ $upLabel }}" title="{{ $upLabel }}"
                                        class="inline-flex p-1 rounded ptah-c-col_dd_move">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                        </svg>
                                    </button>
                                    <button type="button" data-col-move="down"
                                        @click="move(@js($colField), {{ $menuIndex + 1 }}, 'down')"
                                        @disabled($menuIndex === $lastMenuColumn)
                                        aria-label="{{ $downLabel }}" title="{{ $downLabel }}"
                                        class="inline-flex p-1 rounded ptah-c-col_dd_move">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif

        {{-- Modo de visualização: auto ⇄ tabela ⇄ cards.

             'auto' e o default e o primeiro do grupo por ser o comportamento
             esperado: tabela no desktop, cards no celular, sem ninguem
             escolher nada. Os outros dois sao fixacoes explicitas que valem em
             qualquer largura — quem quer o mosaico no monitor grande, ou a
             tabela no telefone com rolagem horizontal, continua podendo. --}}
        {{-- `⋯` — revela os controles secundarios, que sao os MESMOS elementos
             do DOM e nao uma copia. Nada aqui reimplementa o painel de colunas,
             o de densidade ou o menu de exportacao, entao nao ha como divergir
             deles. Abaixo de `sm` os secundarios ficam `display:none` e este
             botao alterna a classe que os revela; de `sm` para cima ele
             desaparece e a barra volta a ser uma linha de icones. --}}
        <button type="button"
            @click="moreOpen = !moreOpen"
            class="ptah-c-toolbar_more_toggle inline-flex items-center justify-center p-2 transition-colors border rounded-md focus:outline-none ptah-c-control"
            x-bind:class="moreOpen ? 'ptah-c-btn_on' : 'ptah-c-btn'"
            x-bind:aria-expanded="moreOpen ? 'true' : 'false'"
            :title="moreOpen ? @js(__('ptah::ui.toolbar_more_hide')) : @js(__('ptah::ui.toolbar_more'))"
            :aria-label="moreOpen ? @js(__('ptah::ui.toolbar_more_hide')) : @js(__('ptah::ui.toolbar_more'))">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 12h.01M12 12h.01M18 12h.01"/>
            </svg>
        </button>

        <div class="inline-flex border rounded-md overflow-hidden ptah-c-btn" role="group" aria-label="{{ __('ptah::ui.btn_view_mode') }}">
            <button wire:click="setViewMode('auto')"
                class="p-2 transition-colors ptah-c-control {{ $viewMode === 'auto' ? 'ptah-c-btn_on' : '' }}"
                title="{{ __('ptah::ui.view_mode_auto') }}" aria-label="{{ __('ptah::ui.view_mode_auto') }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </button>
            <button wire:click="setViewMode('table')"
                class="p-2 transition-colors ptah-c-control {{ $viewMode === 'table' ? 'ptah-c-btn_on' : '' }}"
                title="{{ __('ptah::ui.view_mode_table') }}" aria-label="{{ __('ptah::ui.view_mode_table') }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18M3 6h18M3 18h18"/>
                </svg>
            </button>
            <button wire:click="setViewMode('cards')"
                class="p-2 transition-colors ptah-c-control {{ $viewMode === 'cards' ? 'ptah-c-btn_on' : '' }}"
                title="{{ __('ptah::ui.view_mode_cards') }}" aria-label="{{ __('ptah::ui.view_mode_cards') }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                </svg>
            </button>
            @if ($this->kanbanEnabled())
                <button wire:click="setViewMode('kanban')"
                    class="p-2 transition-colors ptah-c-control {{ $viewMode === 'kanban' ? 'ptah-c-btn_on' : '' }}"
                    title="{{ __('ptah::ui.view_mode_kanban') }}" aria-label="{{ __('ptah::ui.view_mode_kanban') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/>
                    </svg>
                </button>
            @endif
            @if ($this->calendarEnabled())
                <button wire:click="setViewMode('calendar')"
                    class="p-2 transition-colors ptah-c-control {{ $viewMode === 'calendar' ? 'ptah-c-btn_on' : '' }}"
                    title="{{ __('ptah::ui.view_mode_calendar') }}" aria-label="{{ __('ptah::ui.view_mode_calendar') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </button>
            @endif
        </div>

        {{-- Densidade da visualização --}}
        @php
            $densityMap = [
                'global'      => ['icon' => '◈', 'label' => __('ptah::ui.density_global')],
                'compact'     => ['icon' => '≡', 'label' => __('ptah::ui.density_compact')],
                'comfortable' => ['icon' => '☰', 'label' => __('ptah::ui.density_comfortable')],
                'spacious'    => ['icon' => '⊟', 'label' => __('ptah::ui.density_spacious')],
            ];
        @endphp
        <div class="ptah-c-toolbar_more_item relative" x-data="{ open: false }" @keydown.escape.window="open = false">
            <button @click="open = !open"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md border transition-all duration-150 focus:outline-none ptah-c-btn ptah-c-control"
                title="{{ __('ptah::ui.btn_density') }}"
                aria-label="{{ __('ptah::ui.btn_density') }}"
                aria-haspopup="true"
                :aria-expanded="open">
                {{-- Icone de linhas (1.61.0) no lugar dos caracteres soltos (◈ ≡ ☰ ⊟),
                     que nao diziam o que o botao fazia. --}}
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
                <span class="ptah-c-btn_label">{{ __('ptah::ui.btn_density') }}</span>
                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
            <div x-show="open" x-cloak @click.outside="open = false"
                     x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                     style="transform-origin: top right"
                 class="absolute right-0 mt-1.5 border rounded-lg z-20 min-w-[180px] py-1 ptah-c-dd">
                @foreach ($densityMap as $d => $info)
                    <button wire:click="setViewDensity('{{ $d }}')" @click="open = false"
                        class="flex items-center justify-between w-full px-4 py-2 text-sm transition-colors ptah-c-dd_item
                               {{ $viewDensity === $d ? 'font-semibold ptah-c-dd_active' : '' }}">
                        <span>{{ $info['label'] }}</span>
                        @if ($viewDensity === $d)
                            <svg class="w-4 h-4 shrink-0 ptah-c-dd_active" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Configuração do CRUD — only for users allowed to manage config
             (master / 'crud.config' grant when the permissions module is on, or
             the ptah.crud.config_editor opt-in when it is off). The component
             itself also re-checks on open/save (reachable by name). --}}
        @ptahCanManageConfig
            @livewire('ptah-crud-config', ['model' => $model, 'configRoute' => $configRoute], key('crud-cfg-'.$model))
        @endptahCanManageConfig

        {{-- Atualizar --}}
        <button wire:click="$refresh"
            class="ptah-c-toolbar_more_item inline-flex items-center justify-center p-2 transition-colors border rounded-md focus:outline-none ptah-c-btn ptah-c-control"
            title="{{ __('ptah::ui.btn_refresh') }}"
            aria-label="{{ __('ptah::ui.btn_refresh') }}">
            <svg class="w-4 h-4" wire:loading.class="animate-spin" wire:target="$refresh"
                 fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
        </button>

        {{-- Limpar filtros (visível quando houver algo ativo) --}}
        @if ($search !== '' || !empty(array_filter($filters)) || $showTrashed)
            <button wire:click="clearFilters"
                class="inline-flex items-center justify-center p-2 transition-colors border rounded-md focus:outline-none hover:bg-red-50 hover:text-red-500 hover:border-red-200 ptah-c-clear_btn ptah-c-control"
                title="{{ __('ptah::ui.btn_clear_filters') }}"
                aria-label="{{ __('ptah::ui.btn_clear_filters') }}">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        @endif

        {{-- Per page --}}
        <select wire:model.live="perPage"
            aria-label="{{ __('ptah::ui.per_page_label') }}"
            class="ptah-c-toolbar_more_item text-sm border rounded-md px-2 py-1.5 focus:outline-none focus:ring-2 ptah-c-perpage ptah-c-control">
            @foreach ([10, 15, 25, 50, 100] as $n)
                <option value="{{ $n }}">{{ $n }} {{ __('ptah::ui.per_page_suffix') }}</option>
            @endforeach
        </select>

    </div>
</div>{{-- end main flex row --}}

{{-- Filter chips (busca ativa + filtros ativos) --}}
{{-- 1.61.0: busca e filtros sao lembrados entre visitas; a faixa diz que a
     lista ESTA filtrada, com um rotulo e um "Limpar tudo", para quem volta a tela
     nao achar que sumiram registros. --}}
@if ($search !== '' || count($textFilter) > 0)
    <div class="flex flex-wrap items-center gap-1.5 px-4 pb-2.5 -mt-1" role="status" data-ptah-active-filters>
        <span class="text-xs font-semibold ptah-c-muted mr-0.5">{{ __('ptah::ui.filters_applied') }}:</span>
        @if ($search !== '')
            <span class="ptah-c-chip">
                <svg class="w-3 h-3 shrink-0 opacity-50" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11A6 6 0 105 11a6 6 0 0012 0z"/></svg>
                {{ \Illuminate\Support\Str::limit($search, 30) }}
                <button type="button" wire:click="$set('search', '')" title="{{ __('ptah::ui.filters_remove', ['label' => __('ptah::ui.search_placeholder')]) }}" aria-label="{{ __('ptah::ui.filters_remove', ['label' => __('ptah::ui.search_placeholder')]) }}">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </span>
        @endif
        @foreach ($textFilter as $badge)
            <span class="ptah-c-chip">
                <span class="opacity-60 mr-0.5">{{ $badge['label'] }}:</span>
                {{ \Illuminate\Support\Str::limit((string) $badge['value'], 20) }}
                <button type="button" wire:click="removeTextFilterBadge('{{ $badge['field'] }}')" title="{{ __('ptah::ui.filters_remove', ['label' => $badge['label']]) }}" aria-label="{{ __('ptah::ui.filters_remove', ['label' => $badge['label']]) }}">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </span>
        @endforeach
        @if (($search !== '' ? 1 : 0) + count($textFilter) > 1)
            <button type="button" wire:click="clearFilters" class="text-xs font-semibold underline underline-offset-2 ml-1 ptah-c-muted hover:opacity-80">{{ __('ptah::ui.filters_clear_all') }}</button>
        @endif
    </div>
@endif

</div>{{-- end toolbar wrapper --}}



