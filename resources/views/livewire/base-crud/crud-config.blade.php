<div>
    {{-- ── Botão de abertura ────────────────────────────────────────────────── --}}
    {{-- The editor's own gate (ptah_can_manage_config: master, a `crud.config`
         grant, or ptah.crud.config_editor with the module off). It asked for
         `configCrud` here — a key nothing else knows — so who was granted
         `crud.config` could open the editor but never saw the button. --}}
    @if (ptah_can_manage_config())
    <x-forge-button
        wire:click="openModal"
        flat
        color="dark"
        size="sm"
        class="ptah-c-control"
        :title="__('ptah::ui.cfg_btn_title')"
        :aria-label="__('ptah::ui.cfg_btn_title')">
        <x-slot name="icon">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </x-slot>
        <span class="ptah-c-btn_label">Config</span>
    </x-forge-button>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    {{-- ── Modal Enterprise ─────────────────────────────────────────────────── --}}
    {{-- ══════════════════════════════════════════════════════════════════════ --}}
    @teleport('body')
    <div{{ \Ptah\Support\CssFramework::scopeAttribute() }} x-data="crudConfigApp(@js($formEditFields), @js($customFilters), @js($conditionStyles))" x-init="init()"
        x-show="$wire.showModal" x-cloak
        x-on:keydown.escape.window="if ($wire.showModal) { $wire.showModal = false; $wire.closeModal(); }"
        class="fixed inset-0 z-[9999] flex items-center justify-center ptah-cfg">
        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="$wire.showModal = false; $wire.closeModal()">
        </div>

        {{-- Shell --}}
        <div class="relative flex w-full mx-4 overflow-hidden bg-white shadow-2xl max-w-7xl rounded-2xl"
            style="height: 90vh; max-height: 900px;">

            {{-- ── Sidebar ──────────────────────────────────────────────── --}}
            <aside class="flex flex-col text-white w-60 shrink-0 bg-slate-900">
                {{-- Header --}}
                <div class="px-5 pt-6 pb-5 border-b border-slate-700/60">
                    <div class="flex items-center gap-2 mb-1">
                        <svg class="w-4 h-4 text-primary/70" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="text-xs font-semibold tracking-widest uppercase text-slate-300">CRUD Config</span>
                    </div>
                    {{-- text-slate-400, not -500: the sidebar rail is a permanently-dark surface in
                         EITHER theme (see the .ptah-cfg-content scoping comment above), and -500
                         (2.56:1) never cleared 4.5:1 against bg-slate-900 here regardless of theme —
                         -400 is the same "legible on black" shade already used by every other rail
                         label (see CrudConfigDarkContrastBrowserTest). --}}
                    <p class="text-[11px] text-slate-400 font-mono truncate">{{ $model }}</p>
                    {{-- Badge de escopo da rota (read-only) --}}
                    <div class="mt-1.5 flex items-center gap-1.5">
                        @if ($configRoute)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-blue-900/50 text-blue-300 border border-blue-700/40">
                                <svg class="w-2.5 h-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                                </svg>
                                /{{ $configRoute }}
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-700/50 text-slate-400 border border-slate-600/40">
                                <svg class="w-2.5 h-2.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z"/>
                                </svg>
                                {{ __('ptah::ui.cfg_global_default') }}
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Nav items --}}
                <nav class="flex-1 overflow-y-auto py-3 px-2 space-y-0.5">
                    @php
                    $navItems = [
                    ['id' => 'cols', 'icon' => 'M3 10h18M3 6h18M3 14h18M3 18h18', 'label' =>
                    __('ptah::ui.cfg_nav_cols'), 'count' =>
                    count(array_filter($formEditFields, fn($c) => ($c['colsTipo'] ?? '') !== 'action'))],
                    ['id' => 'actions', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z', 'label' =>
                    __('ptah::ui.cfg_nav_actions'), 'count' =>
                    count(array_filter($formEditFields, fn($c) => ($c['colsTipo'] ?? '') === 'action'))],
                    ['id' => 'filters', 'icon' => 'M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1
                    0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z', 'label' =>
                    __('ptah::ui.cfg_nav_filters'),
                    'count' => count($customFilters)],
                    ['id' => 'styles', 'icon' => 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0
                    0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010
                    2.828l-8.486 8.485M7 17h.01', 'label' => __('ptah::ui.cfg_nav_styles'), 'count' =>
                    count($conditionStyles)],
                    ['id' => 'joins', 'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1
                    1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0
                    01-1 1h-2a1 1 0 01-1-1v-6z',
                    'label' => __('ptah::ui.cfg_nav_joins'), 'count' => count($joins)],
                    ['id' => 'general', 'icon' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0
                    110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4', 'label' =>
                    __('ptah::ui.cfg_nav_general'), 'count'
                    => null],
                    ['id' => 'permissions', 'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2
                    0 002 2zm10-10V7a4 4 0 00-8 0v4h8z', 'label' => __('ptah::ui.cfg_nav_permissions'), 'count' =>
                    null],
                    ['id' => 'hooks', 'icon' => 'M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4', 'label' => __('ptah::ui.cfg_nav_hooks'), 'count' => null],
                    ['id' => 'notifications', 'icon' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002
                    0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595
                    1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', 'label' => __('ptah::ui.cfg_nav_notifications'),
                    'count' => count($notificationRules)],
                    ];
                    @endphp

                    @foreach ($navItems as $nav)
                    <button @click="tab = '{{ $nav['id'] }}'"
                        :class="tab === '{{ $nav['id'] }}' ? 'bg-primary text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-slate-100'"
                        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-md text-sm font-medium transition-all duration-150">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $nav['icon'] }}" />
                        </svg>
                        <span class="flex-1 text-left text-[13px]">{{ $nav['label'] }}</span>
                        @if ($nav['count'] !== null)
                        <span
                            :class="tab === '{{ $nav['id'] }}' ? 'bg-primary text-white' : 'bg-slate-700 text-slate-300'"
                            class="text-[10px] font-bold px-1.5 py-0.5 rounded-full tabular-nums">{{ $nav['count']
                            }}</span>
                        @endif
                    </button>
                    @endforeach
                </nav>

                {{-- Footer sidebar --}}
                <div class="px-4 py-3 border-t border-slate-700/60">
                    {{-- text-slate-400, not -600 — same "permanently-dark rail" fix as the model-path
                         label above (-600 measured 2.36:1 against bg-slate-900). --}}
                    <p class="text-[10px] text-slate-400">ptah &bull; crud engine</p>
                </div>
            </aside>

            {{-- ── Conteúdo Principal ────────────────────────────────────── --}}
            <div class="flex flex-col flex-1 min-w-0 ptah-cfg-content">
                {{-- Top bar --}}
                <div class="flex items-center justify-between py-4 bg-white border-b px-7 border-slate-100">
                    <div>
                        <h2 class="text-base font-semibold text-slate-800" x-text="{
                                cols: '{{ __('ptah::ui.cfg_tab_title_cols') }}',
                                actions: '{{ __('ptah::ui.cfg_tab_title_actions') }}',
                                filters: '{{ __('ptah::ui.cfg_tab_title_filters') }}',
                                styles: '{{ __('ptah::ui.cfg_tab_title_styles') }}',
                                joins: '{{ __('ptah::ui.cfg_tab_title_joins') }}',
                                general: '{{ __('ptah::ui.cfg_tab_title_general') }}',
                                permissions: '{{ __('ptah::ui.cfg_tab_title_permissions') }}',
                                hooks: '{{ __('ptah::ui.cfg_tab_title_hooks') }}',
                                notifications: '{{ __('ptah::ui.cfg_tab_title_notifications') }}'
                            }[tab]"></h2>
                        <p class="text-xs text-slate-400 mt-0.5" x-text="{
                                cols: '{{ __('ptah::ui.cfg_tab_desc_cols') }}',
                                actions: '{{ __('ptah::ui.cfg_tab_desc_actions') }}',
                                filters: '{{ __('ptah::ui.cfg_tab_desc_filters') }}',
                                styles: '{{ __('ptah::ui.cfg_tab_desc_styles') }}',
                                joins: '{{ __('ptah::ui.cfg_tab_desc_joins') }}',
                                general: '{{ __('ptah::ui.cfg_tab_desc_general') }}',
                                permissions: '{{ __('ptah::ui.cfg_tab_desc_permissions') }}',
                                hooks: '{{ __('ptah::ui.cfg_tab_desc_hooks') }}',
                                notifications: '{{ __('ptah::ui.cfg_tab_desc_notifications') }}'
                            }[tab]"></p>
                    </div>
                    <button @click="$wire.showModal = false; $wire.closeModal()"
                        class="p-2 transition-colors rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Scroll area --}}
                <div class="flex-1 overflow-y-auto bg-slate-50">

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: COLUNAS ────────────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'cols'" class="p-6 space-y-5">

                        {{-- Tabela de colunas --}}
                        <div class="overflow-hidden bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-700">{{
                                        __('ptah::ui.cfg_col_table_title') }}</h3>
                                    <p class="text-xs text-slate-400 mt-0.5">{{ __('ptah::ui.cfg_col_table_hint') }}</p>
                                </div>
                            </div>

                            <table class="w-full text-xs">
                                <thead class="border-b bg-slate-50 border-slate-100">
                                    <tr
                                        class="text-left text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                        <th class="w-8 px-3 py-2.5"></th>
                                        <th class="px-3 py-2.5">{{ __('ptah::ui.cfg_col_th_field') }}</th>
                                        <th class="px-3 py-2.5">{{ __('ptah::ui.cfg_col_th_label') }}</th>
                                        <th class="px-3 py-2.5">{{ __('ptah::ui.cfg_col_th_type') }}</th>
                                        <th class="px-3 py-2.5">{{ __('ptah::ui.cfg_col_th_renderer') }}</th>
                                        <th class="px-3 py-2.5">{{ __('ptah::ui.cfg_col_th_mask') }}</th>
                                        <th class="px-3 py-2.5 text-center">{{ __('ptah::ui.cfg_col_th_save') }}</th>
                                        <th class="px-3 py-2.5 text-center">{{ __('ptah::ui.cfg_col_th_filterable') }}
                                        </th>
                                        <th class="px-3 py-2.5 w-20 text-center">{{ __('ptah::ui.cfg_col_th_actions') }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody id="cols-sortable" class="divide-y divide-slate-100">
                                    @foreach ($formEditFields as $i => $col)
                                    @if (($col['colsTipo'] ?? '') !== 'action')
                                    <tr class="transition-colors hover:bg-primary-light/60 ptah-cfg-tr"
                                        data-index="{{ $i }}" style="position:relative"
                                        onmouseenter="this.style.boxShadow='inset 3px 0 0 #5b21b6'"
                                        onmouseleave="this.style.boxShadow='none'">
                                        <td
                                            class="px-3 py-2 cursor-move select-none text-slate-300 hover:text-slate-500">
                                            <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M8 6h2v2H8zm6 0h2v2h-2zM8 11h2v2H8zm6 0h2v2h-2zM8 16h2v2H8zm6 0h2v2h-2z" />
                                            </svg>
                                        </td>
                                        <td class="px-3 py-2">
                                            <code
                                                class="text-[11px] font-mono text-primary bg-primary-light px-1.5 py-0.5 rounded">{{ $col['colsNomeFisico'] ?? '' }}</code>
                                            @if (!empty($col['colsRelacaoNested']))
                                            <span class="text-[10px] text-slate-400 ml-1">→ {{ $col['colsRelacaoNested']
                                                }}</span>
                                            @endif
                                            @if (!empty($col['colsPermission']))
                                            <svg class="inline-block w-3 h-3 ml-1 cfg-ink-warn" fill="currentColor"
                                                viewBox="0 0 24 24"
                                                title="{{ __('ptah::ui.cfg_col_permission_badge_title', ['key' => $col['colsPermission']]) }}">
                                                <path
                                                    d="M12 1a5 5 0 00-5 5v3H6a2 2 0 00-2 2v9a2 2 0 002 2h12a2 2 0 002-2v-9a2 2 0 00-2-2h-1V6a5 5 0 00-5-5zm0 2a3 3 0 013 3v3H9V6a3 3 0 013-3z" />
                                            </svg>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-slate-700">{{ $col['colsNomeLogico'] ?? '' }}</td>
                                        <td class="px-3 py-2">
                                            <span
                                                class="bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded text-[11px] font-medium">{{
                                                $col['colsTipo'] ?? 'text' }}</span>
                                        </td>
                                        <td class="px-3 py-2">
                                            @if (!empty($col['colsRenderer']))
                                            <span
                                                class="bg-primary-light text-primary px-1.5 py-0.5 rounded text-[11px] font-medium">{{
                                                $col['colsRenderer'] }}</span>
                                            @elseif (!empty($col['colsHelper']))
                                            <span
                                                class="bg-amber-50 text-amber-700 px-1.5 py-0.5 rounded text-[11px]">{{
                                                $col['colsHelper'] }}</span>
                                            @else
                                            <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            @if (!empty($col['colsMask']))
                                            <span
                                                class="bg-green-50 text-green-700 px-1.5 py-0.5 rounded text-[11px]">{{
                                                $col['colsMask'] }}</span>
                                            @else
                                            <span class="text-slate-300">—</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <span
                                                class="inline-block w-4 h-4 rounded-full {{ in_array($col['colsGravar'] ?? false, [true, 'S', 1, '1'], true) ? 'bg-green-400' : 'bg-slate-200' }}"></span>
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <span
                                                class="inline-block w-4 h-4 rounded-full {{ in_array($col['colsIsFilterable'] ?? false, [true, 'S', 1, '1'], true) ? 'bg-blue-400' : 'bg-slate-200' }}"></span>
                                        </td>
                                        <td class="px-3 py-2 text-center">
                                            <div class="flex items-center justify-center gap-1">
                                                <button wire:click="editField({{ $i }})" @click="editTab = 'basic'"
                                                    title="{{ __('ptah::ui.btn_edit_title') }}"
                                                    class="p-1 transition-colors rounded text-slate-400 hover:bg-primary-light hover:text-primary">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                                    </svg>
                                                </button>
                                                <button wire:click="removeField({{ $i }})"
                                                    wire:confirm="{{ __('ptah::ui.cfg_col_remove_confirm', ['col' => $col['colsNomeLogico'] ?? $col['colsNomeFisico']]) }}"
                                                    class="p-1 transition-colors rounded text-slate-400 hover:bg-red-50 hover:text-red-500">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M6 18L18 6M6 6l12 12" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endif
                                    @endforeach
                                    @if (count(array_filter($formEditFields, fn($c) => ($c['colsTipo'] ?? '') !==
                                    'action')) === 0)
                                    <tr>
                                        <td colspan="9" class="px-5 py-8 text-sm text-center text-slate-400">
                                            {{ __('ptah::ui.cfg_col_empty') }}
                                        </td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>

                        {{-- Formulário de edição/adição --}}
                        <div class="overflow-hidden bg-white border shadow-sm rounded-md border-slate-200"
                            x-data="{ editTab: 'basic' }">
                            <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100">
                                <h3 class="text-sm font-semibold text-slate-700">
                                    {{ $editingFieldIndex >= 0 ? __('ptah::ui.cfg_col_form_editing') :
                                    __('ptah::ui.cfg_col_form_new') }}
                                </h3>
                                @if ($editingFieldIndex >= 0)
                                <button wire:click="cancelEditField"
                                    class="text-xs text-slate-400 hover:text-slate-600">{{
                                    __('ptah::ui.cfg_col_cancel_edit') }}</button>
                                @endif
                            </div>

                            {{-- Sub-tabs do formulário --}}
                            <div class="flex gap-0 px-5 border-b border-slate-100 bg-slate-50">
                                @php
                                $fTabs = [
                                ['id' => 'basic', 'label' => __('ptah::ui.cfg_col_subtab_basic')],
                                ['id' => 'renderer', 'label' => __('ptah::ui.cfg_col_subtab_display')],
                                ['id' => 'mask', 'label' => __('ptah::ui.cfg_col_subtab_mask')],
                                ['id' => 'validation', 'label' => __('ptah::ui.cfg_col_subtab_validation')],
                                ['id' => 'relation', 'label' => __('ptah::ui.cfg_col_subtab_relation')],
                                ];
                                // The SD tab only makes sense for searchdropdown columns — hiding it
                                // otherwise avoids a confusing, always-irrelevant sub-tab.
                                if (in_array($formDataField['colsTipo'] ?? '', ['searchdropdown', 'manytomany'], true)) {
                                    $fTabs[] = ['id' => 'sd', 'label' => __('ptah::ui.cfg_col_subtab_sd')];
                                }
                                $fTabs[] = ['id' => 'total', 'label' => __('ptah::ui.cfg_col_subtab_totalizer')];
                                @endphp
                                @foreach ($fTabs as $ft)
                                <button @click="editTab = '{{ $ft['id'] }}'"
                                    :class="editTab === '{{ $ft['id'] }}' ? 'border-b-2 border-primary text-primary font-semibold' : 'text-slate-400 hover:text-slate-600'"
                                    class="px-3 py-2.5 text-[11px] transition-colors whitespace-nowrap">
                                    {{ $ft['label'] }}
                                </button>
                                @endforeach
                            </div>

                            <div class="p-5">
                                {{-- ── Básico ───────────────────────────────────── --}}
                                <div x-show="editTab === 'basic'" class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_field_label') }}</label>
                                        <input type="text" wire:model="formDataField.colsNomeFisico"
                                            title="{{ __('ptah::ui.cfg_tip_cols_nome_fisico') }}"
                                            placeholder="{{ __('ptah::ui.cfg_eg') }} supplier_id" class="font-mono cfg-input" />
                                    </div>
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_logic_label') }}</label>
                                        <input type="text" wire:model="formDataField.colsNomeLogico"
                                            title="{{ __('ptah::ui.cfg_tip_cols_nome_logico') }}"
                                            placeholder="{{ __('ptah::ui.cfg_ph_supplier') }}" class="cfg-input" />
                                    </div>
                                    {{-- Fonte SQL (colsSource) — para colunas de JOIN --}}
                                    <div class="col-span-2">
                                        <label class="cfg-label">
                                            {{ __('ptah::ui.cfg_col_sql_label') }}
                                            <span
                                                class="ml-1 inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-sky-100 text-sky-700">JOIN</span>
                                            <span class="font-normal text-slate-400">{!!
                                                __('ptah::ui.cfg_col_sql_optional') !!}</span>
                                        </label>
                                        <input type="text" wire:model="formDataField.colsSource"
                                            title="{{ __('ptah::ui.cfg_tip_cols_fonte_sql') }}"
                                            placeholder="{{ __('ptah::ui.cfg_eg') }} suppliers.name" class="font-mono cfg-input" />
                                        <div
                                            class="mt-2 p-3 rounded-md border border-sky-100 bg-sky-50 text-[11px] space-y-1.5">
                                            <p class="font-semibold text-sky-700">{{
                                                __('ptah::ui.cfg_col_field_guide_title') }}</p>
                                            <div class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-slate-600">
                                                <span class="font-mono font-semibold text-primary">{{
                                                    __('ptah::ui.cfg_term_phys_name') }}</span>
                                                <span>{!! __('ptah::ui.cfg_col_field_guide_phys_desc') !!}</span>
                                                <span class="font-mono font-semibold text-sky-700">{{
                                                    __('ptah::ui.cfg_term_sql_source') }}</span>
                                                <span>{!! __('ptah::ui.cfg_col_field_guide_sql_desc') !!}</span>
                                            </div>
                                            <p class="pt-1 border-t text-slate-500 border-sky-100">{!!
                                                __('ptah::ui.cfg_col_field_guide_formats') !!}</p>
                                            <ul class="space-y-0.5 text-slate-500">
                                                <li><code class="px-1 font-mono bg-white rounded">suppliers.name</code>
                                                    <span class="text-slate-400">{!!
                                                        __('ptah::ui.cfg_col_field_guide_qualified') !!}</span>
                                                </li>
                                                <li><code class="px-1 font-mono bg-white rounded">supplier.name</code>
                                                    <span class="text-slate-400">{!!
                                                        __('ptah::ui.cfg_col_field_guide_singular') !!} <code
                                                            class="px-1 bg-white rounded">suppliers.name</code></span>
                                                </li>
                                                <li><code
                                                        class="px-1 font-mono bg-white rounded">product_supplier.product.name</code>
                                                    <span class="text-slate-400">— {{
                                                        __('ptah::ui.cfg_col_field_guide_enc') }} <code
                                                            class="px-1 bg-white rounded">products.name</code></span>
                                                </li>
                                            </ul>
                                            <p class="font-medium text-amber-700">{!! __('ptah::ui.cfg_col_write_warn')
                                                !!}</p>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_type_label') }}</label>
                                        <select wire:model.live="formDataField.colsTipo"
                                            title="{{ __('ptah::ui.cfg_tip_cols_tipo') }}" class="cfg-input">
                                            <option value="text">{{ __('ptah::ui.cfg_col_type_text') }}</option>
                                            <option value="number">{{ __('ptah::ui.cfg_col_type_number') }}</option>
                                            <option value="date">{{ __('ptah::ui.cfg_col_type_date') }}</option>
                                            <option value="datetime">{{ __('ptah::ui.cfg_col_type_datetime') }}</option>
                                            <option value="select">{{ __('ptah::ui.cfg_col_type_select') }}</option>
                                            <option value="searchdropdown">{{ __('ptah::ui.cfg_col_type_sd') }}</option>
                                            <option value="manytomany">{{ __('ptah::ui.cfg_col_type_manytomany') }}</option>
                                            <option value="boolean">{{ __('ptah::ui.cfg_col_type_boolean') }}</option>
                                            <option value="textarea">{{ __('ptah::ui.cfg_col_type_textarea') }}</option>
                                            <option value="richtext">{{ __('ptah::ui.cfg_col_type_richtext') }}</option>
                                            <option value="repeater">{{ __('ptah::ui.cfg_col_type_repeater') }}</option>
                                        </select>
                                    </div>
                                    @if (($formDataField['colsTipo'] ?? '') === 'manytomany')
                                        <div class="col-span-2">
                                            <label class="cfg-label" for="cfg-pivot-table">{{ __('ptah::ui.cfg_col_pivot_table') }}</label>
                                            <input id="cfg-pivot-table" title="{{ __('ptah::ui.cfg_col_pivot_hint') }}" type="text" wire:model="formDataField.colsPivotTable" placeholder="product_tag" class="font-mono cfg-input" />
                                            <p class="text-[11px] ptah-c-muted mt-1">{{ __('ptah::ui.cfg_col_pivot_hint') }}</p>
                                        </div>
                                        <div>
                                            <label class="cfg-label" for="cfg-pivot-foreign">{{ __('ptah::ui.cfg_col_pivot_foreign') }}</label>
                                            <input id="cfg-pivot-foreign" title="{{ __('ptah::ui.cfg_col_pivot_foreign') }}" type="text" wire:model="formDataField.colsPivotForeign" placeholder="product_id" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label" for="cfg-pivot-related">{{ __('ptah::ui.cfg_col_pivot_related') }}</label>
                                            <input id="cfg-pivot-related" title="{{ __('ptah::ui.cfg_col_pivot_related') }}" type="text" wire:model="formDataField.colsPivotRelated" placeholder="tag_id" class="font-mono cfg-input" />
                                        </div>
                                    @endif
                                    @if (($formDataField['colsTipo'] ?? '') === 'repeater')
                                        <div class="col-span-2">
                                            <label class="cfg-label" for="cfg-repeater">{{ __('ptah::ui.cfg_col_repeater') }}</label>
                                            <textarea id="cfg-repeater" title="{{ __('ptah::ui.cfg_col_repeater_hint') }}" wire:model="formDataField.colsRepeater" rows="4" spellcheck="false"
                                                placeholder="product=Product,required&#10;qty=Quantity,number&#10;unit=Unit,select(Box=box|Can=can)" class="font-mono cfg-input"></textarea>
                                            <p class="text-[11px] ptah-c-muted mt-1">{{ __('ptah::ui.cfg_col_repeater_hint') }}</p>
                                        </div>
                                        <div>
                                            <label class="cfg-label" for="cfg-repeater-min">{{ __('ptah::ui.cfg_col_repeater_min') }}</label>
                                            <input id="cfg-repeater-min" title="{{ __('ptah::ui.cfg_col_repeater_min') }}" type="number" min="0" wire:model="formDataField.colsRepeaterMin" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label" for="cfg-repeater-max">{{ __('ptah::ui.cfg_col_repeater_max') }}</label>
                                            <input id="cfg-repeater-max" title="{{ __('ptah::ui.cfg_col_repeater_max') }}" type="number" min="1" placeholder="100" wire:model="formDataField.colsRepeaterMax" class="cfg-input" />
                                        </div>
                                    @endif
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_align_label') }}</label>
                                        <select wire:model="formDataField.colsAlign"
                                            title="{{ __('ptah::ui.cfg_tip_cols_align') }}" class="cfg-input">
                                            <option value="text-start">{{ __('ptah::ui.cfg_col_align_left') }}</option>
                                            <option value="text-center">{{ __('ptah::ui.cfg_col_align_center') }}
                                            </option>
                                            <option value="text-end">{{ __('ptah::ui.cfg_col_align_right') }}</option>
                                        </select>
                                    </div>
                                    <div class="flex col-span-2 gap-6">
                                        <label class="flex items-center gap-2 cursor-pointer select-none">
                                            <input type="checkbox" wire:model="formDataField.colsGravar"
                                                title="{{ __('ptah::ui.cfg_tip_cols_gravar') }}"
                                                class="text-primary rounded border-slate-300" />
                                            <span class="text-xs font-medium text-slate-600">{{
                                                __('ptah::ui.cfg_col_cb_save') }}</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer select-none">
                                            <input type="checkbox" wire:model="formDataField.colsRequired"
                                                title="{{ __('ptah::ui.cfg_tip_cols_required') }}"
                                                class="text-primary rounded border-slate-300" />
                                            <span class="text-xs font-medium text-slate-600">{{
                                                __('ptah::ui.cfg_col_cb_required') }}</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer select-none">
                                            <input type="checkbox" wire:model="formDataField.colsIsFilterable"
                                                title="{{ __('ptah::ui.cfg_tip_cols_is_filterable') }}"
                                                class="text-primary rounded border-slate-300" />
                                            <span class="text-xs font-medium text-slate-600">{{
                                                __('ptah::ui.cfg_col_cb_filterable') }}</span>
                                        </label>
                                        {{-- colsFilterMultiple (1.63.0): o filtro de um select ou
                                             searchdropdown aceita mais de um valor. --}}
                                        <label class="flex items-center gap-2 cursor-pointer select-none">
                                            <input type="checkbox" wire:model="formDataField.colsFilterMultiple"
                                                title="{{ __('ptah::ui.cfg_tip_cols_filter_multiple') }}"
                                                class="text-primary rounded" />
                                            <span class="text-xs font-medium ptah-c-form_lbl">{{
                                                __('ptah::ui.cfg_col_cb_filter_multiple') }}</span>
                                        </label>
                                        {{-- colsReadonly (1.48.0): mostrado no formulario, nunca gravado. --}}
                                        <label class="flex items-center gap-2 cursor-pointer select-none">
                                            <input type="checkbox" wire:model="formDataField.colsReadonly"
                                                title="{{ __('ptah::ui.cfg_tip_cols_readonly') }}"
                                                class="text-primary rounded" />
                                            <span class="text-xs font-medium ptah-c-form_lbl">{{
                                                __('ptah::ui.cfg_col_cb_readonly') }}</span>
                                        </label>
                                    </div>
                                    <div class="col-span-2">
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_default_value') }}</label>
                                        <input type="text" wire:model="formDataField.colsDefaultValue"
                                            title="{{ __('ptah::ui.cfg_tip_cols_default_value') }}" class="cfg-input" />
                                    </div>
                                    {{-- Column-level visibility permission (only when the "permissions" module is on) --}}
                                    @if (config('ptah.modules.permissions'))
                                    @php
                                        $permissionKeyOptions = array_merge(
                                            [['value' => '', 'label' => __('ptah::ui.cfg_col_permission_none')]],
                                            $this->availablePermissionKeys()
                                        );
                                    @endphp
                                    <div class="col-span-2">
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_permission_label') }}</label>
                                        <x-forge-select
                                            searchable
                                            wire:model="formDataField.colsPermission"
                                            title="{{ __('ptah::ui.cfg_tip_cols_permission') }}"
                                            :options="$permissionKeyOptions" />
                                        <p class="text-[11px] cfg-ink-warn mt-1">{{ __('ptah::ui.cfg_col_permission_hint') }}</p>
                                    </div>
                                    @endif
                                    {{-- Form block (section) + onChange formula (calculated fields) --}}
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_form_block') }}</label>
                                        <input type="text" wire:model="formDataField.colsFormBlock"
                                            title="{{ __('ptah::ui.cfg_tip_cols_form_block') }}"
                                            placeholder="{{ __('ptah::ui.cfg_ph_form_block') }}" class="cfg-input" />
                                        <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_col_form_block_hint') }}</p>
                                    </div>
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_on_change') }}</label>
                                        <input type="text" wire:model="formDataField.colsOnChange"
                                            title="{{ __('ptah::ui.cfg_tip_cols_on_change') }}"
                                            placeholder="merge(data, {'total': data['qty'] * data['price']})"
                                            class="cfg-input font-mono text-[11px]" />
                                        <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_col_on_change_hint') }}</p>
                                    </div>

                                    {{-- Select options (condicional) --}}
                                    @if (($formDataField['colsTipo'] ?? '') === 'select')
                                    <div class="col-span-2">
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_select_opts') }}</label>
                                        <input type="text" wire:model="formDataField.colsSelect"
                                            title="{{ __('ptah::ui.cfg_tip_cols_select') }}"
                                            placeholder="{{ __('ptah::ui.cfg_col_select_opts_ph') }}"
                                            class="font-mono cfg-input" />
                                        <p class="text-[11px] text-slate-400 mt-1">{!!
                                            __('ptah::ui.cfg_col_select_fmt_hint') !!}</p>
                                    </div>
                                    @endif
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_custom_method') }}</label>
                                        <input type="text" wire:model="formDataField.colsMetodoCustom"
                                            title="{{ __('ptah::ui.cfg_tip_cols_metodo_custom') }}"
                                            placeholder="App\Services\MyService\formatValue(%{{ __('ptah::ui.cfg_ph_field_token') }}%)"
                                            class="cfg-input font-mono text-[11px]" />
                                        <div class="flex items-center gap-2 mt-2">
                                            <input type="checkbox"
                                                id="colsMetodoRaw_{{ $col['colsNomeFisico'] ?? 'f' }}"
                                                wire:model="formDataField.colsMetodoRaw"
                                                title="{{ __('ptah::ui.cfg_tip_cols_metodo_raw') }}"
                                                class="text-primary rounded border-slate-300" />
                                            <label for="colsMetodoRaw_{{ $col['colsNomeFisico'] ?? 'f' }}"
                                                class="text-[11px] text-slate-600 cursor-pointer select-none">
                                                <strong>colsMetodoRaw</strong> — {{
                                                __('ptah::ui.cfg_col_method_raw_label') }}
                                            </label>
                                        </div>
                                        {{-- Guia de sintaxe (colapsável) --}}
                                        <div x-data="{ open: false }" class="mt-2">
                                            <button type="button" @click="open = !open"
                                                class="text-[11px] text-primary hover:text-primary font-medium flex items-center gap-1">
                                                <svg class="w-3 h-3 transition-transform"
                                                    :class="open ? 'rotate-90' : ''" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 5l7 7-7 7" />
                                                </svg>
                                                {{ __('ptah::ui.cfg_col_method_syntax') }}
                                            </button>
                                            <div x-show="open" x-cloak x-transition
                                                class="mt-2 p-3 rounded-md border border-primary bg-primary-light/60 text-[11px] space-y-2">
                                                <p class="font-semibold text-primary">{{ __('ptah::ui.cfg_syntax') }} <code
                                                        class="px-1 font-mono bg-white rounded">{{ __('ptah::ui.cfg_ph_method_sig') }}(%{{ __('ptah::ui.cfg_ph_field_token') }}1%, %{{ __('ptah::ui.cfg_ph_field_token') }}2%, 'literal')</code>
                                                </p>
                                                <ul class="space-y-1 list-disc list-inside text-slate-600">
                                                    <li><code class="px-1 font-mono bg-white rounded">%{{ __('ptah::ui.cfg_ph_field_token') }}%</code> →
                                                        {{ __('ptah::ui.cfg_col_method_guide_sub') }}</li>
                                                    <li><code class="px-1 font-mono bg-white rounded">'literal'</code>
                                                        {{ __('ptah::ui.cfg_or') }} <code
                                                            class="px-1 font-mono bg-white rounded">"literal"</code> →
                                                        {{ __('ptah::ui.cfg_col_method_guide_literal') }}</li>
                                                    <li>{{ __('ptah::ui.cfg_col_method_guide_multi') }}</li>
                                                    <li>{{ __('ptah::ui.cfg_col_method_guide_prefix_word') }} <code
                                                            class="px-1 font-mono bg-white rounded">App\Services\</code>
                                                        {{ __('ptah::ui.cfg_col_method_guide_prefix') }}</li>
                                                </ul>
                                                <div class="space-y-1 text-slate-500">
                                                    <p class="font-medium text-slate-600">{{ __('ptah::ui.cfg_examples') }}</p>
                                                    <p><code
                                                            class="px-1 font-mono bg-white rounded">Branch\MyService\getLabel(%id%)</code>
                                                    </p>
                                                    <p><code
                                                            class="px-1 font-mono bg-white rounded">Branch\MyService\format(%id%, %status%, 'active')</code>
                                                    </p>
                                                    <p><code
                                                            class="px-1 font-mono bg-white rounded">Branch\MyService\badge(%type%)</code>
                                                        {{ __('ptah::ui.cfg_col_method_guide_raw') }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_order_by') }}</label>
                                        <input type="text" wire:model="formDataField.colsOrderBy"
                                            title="{{ __('ptah::ui.cfg_tip_cols_order_by') }}"
                                            placeholder="{{ __('ptah::ui.cfg_ph_order_by') }}" class="cfg-input" />
                                    </div>

                                    {{-- ── Estilo da Célula ── --}}
                                    <div class="col-span-2 pt-4 mt-1 border-t border-slate-100">
                                        <p
                                            class="mb-3 text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                            <svg class="inline w-3.5 h-3.5 mr-1 text-primary" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                                            </svg>
                                            {{ __('ptah::ui.cfg_col_cell_style_title') }}
                                        </p>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="cfg-label">CSS Inline (colsCellStyle)</label>
                                                <input type="text" wire:model.live="formDataField.colsCellStyle"
                                                    title="{{ __('ptah::ui.cfg_tip_cols_cell_style') }}"
                                                    placeholder="font-weight:700; color:#1a56db; font-size:13px;"
                                                    class="cfg-input font-mono text-[11px]" />
                                                <p class="text-[11px] text-slate-400 mt-1">{{
                                                    __('ptah::ui.cfg_col_cell_style_hint') }}</p>
                                            </div>
                                            <div>
                                                <label class="cfg-label">{{ __('ptah::ui.cfg_col_cell_min_width')
                                                    }}</label>
                                                <input type="text" wire:model="formDataField.colsMinWidth"
                                                    title="{{ __('ptah::ui.cfg_tip_cols_min_width') }}"
                                                    placeholder="{{ __('ptah::ui.cfg_ph_min_width') }}" class="cfg-input" />
                                            </div>
                                            <div>
                                                <label class="cfg-label">{{ __('ptah::ui.cfg_col_cell_icon_prefix')
                                                    }}</label>
                                                <input type="text" wire:model="formDataField.colsCellIcon"
                                                    title="{{ __('ptah::ui.cfg_tip_cols_cell_icon') }}"
                                                    placeholder="bx bx-user-circle mr-1" class="font-mono cfg-input" />
                                                <p class="text-[11px] text-slate-400 mt-1">{{
                                                    __('ptah::ui.cfg_col_cell_icon_hint') }}</p>
                                            </div>
                                            <div>
                                                <label class="cfg-label">{{ __('ptah::ui.cfg_col_cell_tw_class')
                                                    }}</label>
                                                <input type="text" wire:model="formDataField.colsCellClass"
                                                    title="{{ __('ptah::ui.cfg_tip_cols_cell_class') }}"
                                                    placeholder="font-bold text-blue-600 uppercase"
                                                    class="font-mono cfg-input" />
                                            </div>
                                        </div>
                                        {{-- Preview ao vivo --}}
                                        @if (!empty($formDataField['colsCellStyle']) ||
                                        !empty($formDataField['colsCellClass']) ||
                                        !empty($formDataField['colsCellIcon']))
                                        <div
                                            class="flex items-center gap-3 px-4 py-3 mt-3 border rounded-md bg-slate-50 border-slate-200">
                                            <span class="text-[11px] text-slate-400 shrink-0">{{
                                                __('ptah::ui.cfg_col_cell_preview') }}</span>
                                            <span style="{{ $formDataField['colsCellStyle'] ?? '' }}"
                                                class="inline-flex items-center {{ $formDataField['colsCellClass'] ?? '' }}">
                                                @if (!empty($formDataField['colsCellIcon']))
                                                <span class="{{ $formDataField['colsCellIcon'] }}"></span>
                                                @endif
                                                {{ __('ptah::ui.cfg_col_cell_example') }}
                                            </span>
                                            <span class="text-[10px] text-slate-300 ml-auto font-mono">
                                                {{ $formDataField['colsCellStyle'] ?? '' }}
                                            </span>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- ── Exibição / Renderer DSL ──────────────────── --}}
                                <div x-show="editTab === 'renderer'" class="space-y-4">
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_label') }}</label>
                                        <select wire:model.live="formDataField.colsRenderer"
                                            title="{{ __('ptah::ui.cfg_tip_cols_renderer') }}" class="max-w-xs cfg-input">
                                            <option value="">{{ __('ptah::ui.cfg_col_renderer_none') }}</option>
                                            <option value="badge">{{ __('ptah::ui.cfg_col_renderer_opt_badge') }}
                                            </option>
                                            <option value="pill">{{ __('ptah::ui.cfg_col_renderer_opt_pill') }}</option>
                                            <option value="boolean">{{ __('ptah::ui.cfg_col_renderer_opt_boolean') }}
                                            </option>
                                            <option value="money">{{ __('ptah::ui.cfg_col_renderer_opt_money') }}
                                            </option>
                                            <option value="date">{{ __('ptah::ui.cfg_col_renderer_opt_date') }}</option>
                                            <option value="datetime">{{ __('ptah::ui.cfg_col_renderer_opt_datetime') }}
                                            </option>
                                            <option value="link">{{ __('ptah::ui.cfg_col_renderer_opt_link') }}</option>
                                            <option value="image">{{ __('ptah::ui.cfg_col_renderer_opt_image') }}
                                            </option>
                                            <option value="truncate">{{ __('ptah::ui.cfg_col_renderer_opt_truncate') }}
                                            </option>
                                            <optgroup label="{{ __('ptah::ui.cfg_col_renderer_group_data') }}">
                                                <option value="number">{{ __('ptah::ui.cfg_col_renderer_opt_number') }}
                                                </option>
                                                <option value="filesize">{{ __('ptah::ui.cfg_col_renderer_opt_filesize')
                                                    }}</option>
                                                <option value="duration">{{ __('ptah::ui.cfg_col_renderer_opt_duration')
                                                    }}</option>
                                                <option value="code">{{ __('ptah::ui.cfg_col_renderer_opt_code') }}
                                                </option>
                                                <option value="color">{{ __('ptah::ui.cfg_col_renderer_opt_color_sw') }}
                                                </option>
                                            </optgroup>
                                            <optgroup label="{{ __('ptah::ui.cfg_col_renderer_group_visual') }}">
                                                <option value="progress">{{ __('ptah::ui.cfg_col_renderer_opt_progress')
                                                    }}</option>
                                                <option value="rating">{{ __('ptah::ui.cfg_col_renderer_opt_rating') }}
                                                </option>
                                                <option value="qrcode">{{ __('ptah::ui.cfg_col_renderer_opt_qrcode') }}
                                                </option>
                                            </optgroup>
                                        </select>
                                    </div>

                                    {{-- badge / pill --}}
                                    @if (in_array($formDataField['colsRenderer'] ?? '', ['badge', 'pill']))
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_badge_map') }}</label>
                                        <p class="text-[11px] text-slate-400 mb-2">{{
                                            __('ptah::ui.cfg_col_badge_map_hint') }}</p>
                                        @foreach ($formDataField['colsRendererBadges'] ?? [] as $bi => $badge)
                                        <div class="flex items-center gap-2 mb-2">
                                            <input type="text"
                                                wire:model="formDataField.colsRendererBadges.{{ $bi }}.value"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_badge_value') }}"
                                                placeholder="{{ __('ptah::ui.cfg_ph_badge_value') }}" class="flex-1 font-mono cfg-input-sm" />
                                            <input type="text"
                                                wire:model="formDataField.colsRendererBadges.{{ $bi }}.label"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_badge_label') }}"
                                                placeholder="{{ __('ptah::ui.cfg_col_badge_label_ph') }}"
                                                class="flex-1 cfg-input-sm" />
                                            {{-- Swatches de Cor --}}
                                            @php
                                            $swPre = [
                                            ['k'=>'green', 'bg'=>'#22c55e','t'=>__('ptah::ui.color_green')],
                                            ['k'=>'yellow', 'bg'=>'#eab308','t'=>__('ptah::ui.color_yellow')],
                                            ['k'=>'red', 'bg'=>'#ef4444','t'=>__('ptah::ui.color_red')],
                                            ['k'=>'blue', 'bg'=>'#3b82f6','t'=>__('ptah::ui.color_blue')],
                                            ['k'=>'indigo', 'bg'=>'#6366f1','t'=>__('ptah::ui.color_indigo')],
                                            ['k'=>'purple', 'bg'=>'#a855f7','t'=>__('ptah::ui.color_purple')],
                                            ['k'=>'pink', 'bg'=>'#ec4899','t'=>__('ptah::ui.color_pink')],
                                            ['k'=>'gray', 'bg'=>'#9ca3af','t'=>__('ptah::ui.color_gray')],
                                            ];
                                            $swCur = $badge['color'] ?? 'gray';
                                            $swHex = str_starts_with($swCur, '#');
                                            @endphp
                                            <div class="flex items-center gap-1 shrink-0" title="{{ __('ptah::ui.cfg_badge_color_title') }}">
                                                @foreach ($swPre as $sw)
                                                <button type="button"
                                                    wire:click="$set('formDataField.colsRendererBadges.{{ $bi }}.color', '{{ $sw['k'] }}')"
                                                    style="background-color:{{ $sw['bg'] }}" title="{{ $sw['t'] }}"
                                                    class="w-4 h-4 rounded-full border-2 transition-transform hover:scale-125 {{ $swCur === $sw['k'] ? 'border-slate-700 scale-125' : 'border-white shadow-sm' }}">
                                                </button>
                                                @endforeach
                                                <input type="color" value="{{ $swHex ? $swCur : '#6366f1' }}"
                                                    @change="$wire.set('formDataField.colsRendererBadges.{{ $bi }}.color', $event.target.value)"
                                                    title="{{ __('ptah::ui.cfg_tip_renderer_badge_color_custom') }}"
                                                    class="w-6 h-5 p-0 overflow-hidden border rounded cursor-pointer border-slate-300" />
                                                @if ($swHex)
                                                <span class="text-[9px] font-mono" style="color:{{ $swCur }}">{{ $swCur
                                                    }}</span>
                                                @endif
                                            </div>
                                            <input type="text"
                                                wire:model="formDataField.colsRendererBadges.{{ $bi }}.icon"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_badge_icon') }}"
                                                placeholder="{{ __('ptah::ui.cfg_ph_badge_icon') }}" class="flex-1 cfg-input-sm" />
                                            <button
                                                wire:click="$set('formDataField.colsRendererBadges', array_values(array_filter($formDataField['colsRendererBadges'] ?? [], fn($k) => $k != {{ $bi }}, ARRAY_FILTER_USE_KEY)))"
                                                class="p-1 text-red-400 hover:text-red-600 shrink-0">✕</button>
                                        </div>
                                        @endforeach
                                        <button
                                            wire:click="$set('formDataField.colsRendererBadges', array_merge($formDataField['colsRendererBadges'] ?? [], [['value' => '', 'label' => '', 'color' => 'gray', 'icon' => '']]))"
                                            class="mt-1 text-xs font-medium text-primary hover:text-primary">{{
                                            __('ptah::ui.cfg_col_renderer_add_badge') }}</button>
                                    </div>
                                    @endif

                                    {{-- boolean --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'boolean')
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_bool_true')
                                                }}</label>
                                            <input type="text" wire:model="formDataField.colsRendererBoolTrue"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_bool_true') }}"
                                                placeholder="{{ __('ptah::ui.cfg_col_bool_true_ph') }}" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_bool_false')
                                                }}</label>
                                            <input type="text" wire:model="formDataField.colsRendererBoolFalse"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_bool_false') }}"
                                                placeholder="{{ __('ptah::ui.cfg_col_bool_false_ph') }}"
                                                class="cfg-input" />
                                        </div>
                                    </div>
                                    @endif

                                    {{-- money --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'money')
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_currency')
                                                }}</label>
                                            <select wire:model="formDataField.colsRendererCurrency"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_currency') }}" class="cfg-input">
                                                <option value="BRL">{{ __('ptah::ui.cfg_col_currency_brl') }}</option>
                                                <option value="USD">{{ __('ptah::ui.cfg_col_currency_usd') }}</option>
                                                <option value="EUR">{{ __('ptah::ui.cfg_col_currency_eur') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_decimals')
                                                }}</label>
                                            <input type="number" wire:model="formDataField.colsRendererDecimals" min="0"
                                                max="4" title="{{ __('ptah::ui.cfg_tip_renderer_money_decimals') }}" class="cfg-input" />
                                        </div>
                                        <label class="col-span-2 flex items-center gap-2 text-xs cursor-pointer">
                                            <input type="checkbox" wire:model="formDataField.colsRendererCents"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_money_cents') }}" class="rounded" />
                                            {{ __('ptah::ui.cfg_col_renderer_cents') }}
                                        </label>
                                    </div>
                                    @endif

                                    {{-- link --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'link')
                                    <div class="space-y-3">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_url_tmpl')
                                                }}</label>
                                            <input type="text" wire:model="formDataField.colsRendererLinkTemplate"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_link_template') }}"
                                                placeholder="{{ __('ptah::ui.cfg_ph_link_template') }}" class="font-mono cfg-input" />
                                            <p class="text-[11px] text-slate-400 mt-1">{!! __('ptah::ui.cfg_renderer_link_hint', ['field' => '<code class="px-1 rounded bg-slate-100">%'.e(__('ptah::ui.cfg_ph_field_token')).'%</code>', 'id' => '<code class="px-1 rounded bg-slate-100">%id%</code>']) !!}</p>
                                        </div>
                                        <div class="grid grid-cols-2 gap-4">
                                            <div>
                                                <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_link_label')
                                                    }}</label>
                                                <input type="text" wire:model="formDataField.colsRendererLinkLabel"
                                                    title="{{ __('ptah::ui.cfg_tip_renderer_link_label') }}"
                                                    placeholder="{{ __('ptah::ui.cfg_ph_link_label') }}" class="cfg-input" />
                                            </div>
                                            <div class="flex items-end pb-1">
                                                <label class="flex items-center gap-2 cursor-pointer">
                                                    <input type="checkbox"
                                                        wire:model="formDataField.colsRendererLinkNewTab"
                                                        title="{{ __('ptah::ui.cfg_tip_renderer_link_new_tab') }}"
                                                        class="text-primary rounded border-slate-300" />
                                                    <span class="text-xs text-slate-600">{{
                                                        __('ptah::ui.cfg_col_renderer_new_tab') }}</span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    @endif

                                    {{-- image --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'image')
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_width') }}</label>
                                            <input type="number" wire:model="formDataField.colsRendererImageWidth"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_image_width') }}"
                                                placeholder="40" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_height')
                                                }}</label>
                                            <input type="number" wire:model="formDataField.colsRendererImageHeight"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_image_height') }}"
                                                placeholder="40" class="cfg-input" />
                                        </div>
                                    </div>
                                    @endif

                                    {{-- truncate --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'truncate')
                                    <div class="max-w-xs">
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_max_chars') }}</label>
                                        <input type="number" wire:model="formDataField.colsRendererMaxChars"
                                            title="{{ __('ptah::ui.cfg_tip_renderer_max_chars') }}"
                                            placeholder="50" class="cfg-input" />
                                    </div>
                                    @endif

                                    {{-- number --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'number')
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_decimals') }}
                                                (colsRendererDecimals)</label>
                                            <input type="number" wire:model="formDataField.colsRendererDecimals" min="0"
                                                max="6" title="{{ __('ptah::ui.cfg_tip_renderer_number_decimals') }}" placeholder="2" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">Locale (colsRendererLocale)</label>
                                            <input type="text" wire:model="formDataField.colsRendererLocale"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_locale') }}"
                                                placeholder="pt-BR" class="font-mono cfg-input" />
                                            <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_renderer_locale_hint') }}</p>
                                        </div>
                                    </div>
                                    @endif

                                    {{-- progress --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'progress')
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_max_val') }}
                                                (colsRendererMax)</label>
                                            <input type="number" wire:model="formDataField.colsRendererMax"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_progress_max') }}"
                                                placeholder="100" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_color') }}
                                                (colsRendererColor)</label>
                                            <select wire:model="formDataField.colsRendererColor"
                                                title="{{ __('ptah::ui.cfg_tip_renderer_progress_color') }}" class="cfg-input">
                                                <option value="indigo">indigo</option>
                                                <option value="green">green</option>
                                                <option value="blue">blue</option>
                                                <option value="yellow">yellow</option>
                                                <option value="red">red</option>
                                                <option value="purple">purple</option>
                                            </select>
                                        </div>
                                    </div>
                                    @endif

                                    {{-- rating --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'rating')
                                    <div class="max-w-xs">
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_max_stars') }}
                                            (colsRendererMax)</label>
                                        <input type="number" wire:model="formDataField.colsRendererMax" placeholder="5"
                                            min="1" max="10" title="{{ __('ptah::ui.cfg_tip_renderer_rating_max') }}" class="cfg-input" />
                                    </div>
                                    @endif

                                    {{-- duration --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'duration')
                                    <div class="max-w-xs">
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_duration') }}
                                            (colsRendererDurationUnit)</label>
                                        <select wire:model="formDataField.colsRendererDurationUnit"
                                            title="{{ __('ptah::ui.cfg_tip_renderer_duration_unit') }}" class="cfg-input">
                                            <option value="minutes">{{ __('ptah::ui.cfg_duration_minutes') }}</option>
                                            <option value="seconds">{{ __('ptah::ui.cfg_duration_seconds') }}</option>
                                        </select>
                                    </div>
                                    @endif

                                    {{-- qrcode --}}
                                    @if (($formDataField['colsRenderer'] ?? '') === 'qrcode')
                                    <div class="max-w-xs">
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_renderer_qr_size') }}
                                            (colsRendererQrSize)</label>
                                        <input type="number" wire:model="formDataField.colsRendererQrSize"
                                            placeholder="64" min="32" max="256" title="{{ __('ptah::ui.cfg_tip_renderer_qr_size') }}" class="cfg-input" />
                                        <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_qr_size_hint') }}</p>
                                    </div>
                                    @endif
                                </div>

                                {{-- ── Máscara de Input ────────────────────────── --}}
                                <div x-show="editTab === 'mask'" class="space-y-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_mask_label') }}</label>
                                            <select wire:model.live="formDataField.colsMask"
                                                title="{{ __('ptah::ui.cfg_tip_cols_mask') }}" class="cfg-input">
                                                <option value="">{{ __('ptah::ui.cfg_col_mask_none') }}</option>
                                                <optgroup label="{{ __('ptah::ui.cfg_col_mask_grp_monetary') }}">
                                                    <option value="money_brl">money_brl — R$ 1.253,08</option>
                                                    <option value="money_usd">money_usd — $ 1,253.08</option>
                                                    <option value="percent">percent — 99,99%</option>
                                                </optgroup>
                                                <optgroup label="{{ __('ptah::ui.cfg_col_mask_grp_docs') }}">
                                                    <option value="cpf">cpf — 000.000.000-00</option>
                                                    <option value="cnpj">cnpj — 00.000.000/0000-00</option>
                                                    <option value="rg">rg — 00.000.000-0</option>
                                                    <option value="pis">pis — 000.00000.00-0</option>
                                                    <option value="ncm">ncm — 0000.00.00</option>
                                                    <option value="ean13">{{ __('ptah::ui.cfg_col_mask_ean13') }}
                                                    </option>
                                                </optgroup>
                                                <optgroup label="{{ __('ptah::ui.cfg_col_mask_grp_contact') }}">
                                                    <option value="phone">phone — (00) 0 0000-0000</option>
                                                    <option value="cep">cep — 00000-000</option>
                                                </optgroup>
                                                <optgroup label="{{ __('ptah::ui.cfg_col_mask_grp_vehicle') }}">
                                                    <option value="plate">{{ __('ptah::ui.cfg_col_mask_plate_mercosul') }}</option>
                                                </optgroup>
                                                <optgroup label="{{ __('ptah::ui.cfg_col_mask_grp_payment') }}">
                                                    <option value="credit_card">credit_card — 0000 0000 0000 0000
                                                    </option>
                                                </optgroup>
                                                <optgroup label="{{ __('ptah::ui.cfg_col_mask_grp_datetime') }}">
                                                    <option value="date">date — 00/00/0000</option>
                                                    <option value="datetime">datetime — 00/00/0000 00:00</option>
                                                    <option value="time">time — 00:00</option>
                                                </optgroup>
                                                <optgroup label="{{ __('ptah::ui.cfg_col_mask_grp_text') }}">
                                                    <option value="integer">{{ __('ptah::ui.cfg_col_mask_integer_opt') }}</option>
                                                    <option value="uppercase">{{
                                                        __('ptah::ui.cfg_col_mask_uppercase_opt') }}</option>
                                                </optgroup>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_mask_transform') }}</label>
                                            <select wire:model="formDataField.colsMaskTransform"
                                                title="{{ __('ptah::ui.cfg_tip_cols_mask_transform') }}" class="cfg-input">
                                                <option value="">{{ __('ptah::ui.cfg_col_mask_transform_none') }}</option>
                                                <option value="money_to_float">money_to_float — "R$ 1.253,08" → 1253.08
                                                </option>
                                                <option value="digits_only">digits_only — "055.465.309-52" →
                                                    "05546530952"</option>
                                                <option value="plate_clean">plate_clean — "ABC-1234" → "ABC1234" {{
                                                    __('ptah::ui.cfg_col_mask_plate_sfx') }}</option>
                                                <option value="date_br_to_iso">date_br_to_iso — "01/12/2024" →
                                                    "2024-12-01"</option>
                                                <option value="date_iso_to_br">date_iso_to_br — "2024-12-01" →
                                                    "01/12/2024"</option>
                                                <option value="uppercase">uppercase — "{{ __('ptah::ui.cfg_text_sample') }}" → "{{ __('ptah::ui.cfg_text_sample_upper') }}"</option>
                                                <option value="lowercase">lowercase — "{{ __('ptah::ui.cfg_text_sample_upper') }}" → "{{ __('ptah::ui.cfg_text_sample') }}"</option>
                                                <option value="trim">{{ __('ptah::ui.cfg_col_mask_trim_opt') }}</option>
                                            </select>
                                        </div>
                                    </div>

                                    {{-- Preview da transformação --}}
                                    @if (!empty($formDataField['colsMaskTransform']))
                                    <div class="px-4 py-3 border rounded-md bg-amber-50 border-amber-200">
                                        <p class="mb-1 text-xs font-semibold text-amber-700">{{
                                            __('ptah::ui.cfg_col_mask_transform_save') }}</p>
                                        <p class="text-xs text-amber-600">
                                            @switch($formDataField['colsMaskTransform'])
                                            @case('money_to_float') R$ 1.253,08 → <strong>1253.08</strong> @break
                                            @case('digits_only') 055.465.309-52 → <strong>05546530952</strong> {{ __('ptah::ui.cfg_col_mask_digits_preview') }} @break
                                            @case('plate_clean') "ABC-1234" → <strong>ABC1234</strong> {{
                                            __('ptah::ui.cfg_col_mask_plate_case') }} @break
                                            @case('date_br_to_iso') "01/12/2024" → <strong>2024-12-01</strong> @break
                                            @case('date_iso_to_br') "2024-12-01" → <strong>01/12/2024</strong> @break
                                            @case('uppercase') "{{ __('ptah::ui.cfg_text_sample') }}" → <strong>"{{ __('ptah::ui.cfg_text_sample_upper') }}"</strong> @break
                                            @case('lowercase') "{{ __('ptah::ui.cfg_text_sample_upper') }}" → <strong>"{{ __('ptah::ui.cfg_text_sample') }}"</strong> @break
                                            @case('trim') " {{ __('ptah::ui.cfg_text_sample') }} " → <strong>"{{ __('ptah::ui.cfg_text_sample') }}"</strong> @break
                                            @endswitch
                                        </p>
                                    </div>
                                    @endif
                                </div>

                                {{-- ── Validações ──────────────────────────────── --}}
                                <div x-show="editTab === 'validation'" class="space-y-4">
                                    <p class="text-xs text-slate-500">{!! __('ptah::ui.cfg_col_valid_hint') !!}</p>
                                    <div class="grid grid-cols-3 gap-3">
                                        @php
                                        $currentValidations = $formDataField['colsValidations'] ?? [];
                                        $hasRule = fn($r) => in_array($r, $currentValidations);
                                        $toggleRule = fn($r) => $hasRule($r)
                                        ? array_values(array_filter($currentValidations, fn($v) => $v !== $r))
                                        : [...$currentValidations, $r];
                                        @endphp
                                        @foreach (['email' => __('ptah::ui.cfg_col_valid_email'), 'url' =>
                                        __('ptah::ui.cfg_col_valid_url'), 'integer' =>
                                        __('ptah::ui.cfg_col_valid_integer'), 'numeric' =>
                                        __('ptah::ui.cfg_col_valid_numeric'), 'cpf' => __('ptah::ui.cfg_col_valid_cpf'),
                                        'cnpj' => __('ptah::ui.cfg_col_valid_cnpj'),
                                        'phone' => __('ptah::ui.cfg_col_valid_phone'), 'alpha' =>
                                        __('ptah::ui.cfg_col_valid_alpha'), 'alphanum' =>
                                        __('ptah::ui.cfg_col_valid_alphanum'), 'ncm' =>
                                        __('ptah::ui.cfg_col_valid_ncm')] as $rule => $ruleLabel)
                                        <label
                                            class="flex items-center gap-2 cursor-pointer p-2.5 rounded-md border {{ $hasRule($rule) ? 'border-primary bg-primary-light' : 'border-slate-200 bg-white hover:bg-slate-50' }} transition-colors select-none">
                                            <input type="checkbox" {{ $hasRule($rule) ? 'checked' : '' }}
                                                wire:change="$set('formDataField.colsValidations', {{ json_encode($toggleRule($rule)) }})"
                                                title="{{ __('ptah::ui.cfg_tip_valid_'.$rule) }}"
                                                class="text-primary rounded border-slate-300" />
                                            <span class="text-xs font-medium text-slate-700">{{ $ruleLabel }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_min') }}</label>
                                            <input type="number" step="any"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'min:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'min:')), 4) : '' }}"
                                                @change="
                                                        let rules = @js($currentValidations).filter(r => !r.startsWith('min:'));
                                                        if ($event.target.value !== '') rules.push('min:' + $event.target.value);
                                                        $wire.set('formDataField.colsValidations', rules);
                                                    " placeholder="{{ __('ptah::ui.cfg_eg') }} 0" title="{{ __('ptah::ui.cfg_tip_valid_min') }}" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_max') }}</label>
                                            <input type="number" step="any"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'max:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'max:')), 4) : '' }}"
                                                @change="
                                                        let rules = @js($currentValidations).filter(r => !r.startsWith('max:'));
                                                        if ($event.target.value !== '') rules.push('max:' + $event.target.value);
                                                        $wire.set('formDataField.colsValidations', rules);
                                                    " placeholder="{{ __('ptah::ui.cfg_eg') }} 9999" title="{{ __('ptah::ui.cfg_tip_valid_max') }}" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_min_len') }}</label>
                                            <input type="number" min="0"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'minLength:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'minLength:')), 10) : '' }}"
                                                @change="
                                                        let rules = @js($currentValidations).filter(r => !r.startsWith('minLength:'));
                                                        if ($event.target.value !== '') rules.push('minLength:' + $event.target.value);
                                                        $wire.set('formDataField.colsValidations', rules);
                                                    " placeholder="{{ __('ptah::ui.cfg_eg') }} 3" title="{{ __('ptah::ui.cfg_tip_valid_min_len') }}" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_max_len') }}</label>
                                            <input type="number" min="0"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'maxLength:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'maxLength:')), 10) : '' }}"
                                                @change="
                                                        let rules = @js($currentValidations).filter(r => !r.startsWith('maxLength:'));
                                                        if ($event.target.value !== '') rules.push('maxLength:' + $event.target.value);
                                                        $wire.set('formDataField.colsValidations', rules);
                                                    " placeholder="{{ __('ptah::ui.cfg_eg') }} 255" title="{{ __('ptah::ui.cfg_tip_valid_max_len') }}" class="cfg-input" />
                                        </div>
                                        <div class="col-span-2">
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_regex') }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'regex:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'regex:')), 6) : '' }}"
                                                @change="
                                                        let rules = @js($currentValidations).filter(r => !r.startsWith('regex:'));
                                                        if ($event.target.value !== '') rules.push('regex:' + $event.target.value);
                                                        $wire.set('formDataField.colsValidations', rules);
                                                    " placeholder="{{ __('ptah::ui.cfg_ph_regex') }}"
                                                title="{{ __('ptah::ui.cfg_tip_valid_regex') }}"
                                                class="font-mono cfg-input" />
                                        </div>
                                        {{-- ── Novas regras paramétricas ── --}}
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_digits') }}</label>
                                            <input type="number" min="1"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'digits:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'digits:')), 7) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('digits:'));
                                                    if ($event.target.value !== '') rules.push('digits:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="{{ __('ptah::ui.cfg_eg') }} 8" title="{{ __('ptah::ui.cfg_tip_valid_digits') }}" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_digits_btw')
                                                }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'digitsBetween:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'digitsBetween:')), 14) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('digitsBetween:'));
                                                    if ($event.target.value !== '') rules.push('digitsBetween:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="{{ __('ptah::ui.cfg_eg') }} 8,11" title="{{ __('ptah::ui.cfg_tip_valid_digits_btw') }}" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_after') }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'after:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'after:')), 6) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('after:'));
                                                    if ($event.target.value !== '') rules.push('after:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="{{ __('ptah::ui.cfg_ph_date_min') }}" title="{{ __('ptah::ui.cfg_tip_valid_after') }}" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_before') }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'before:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'before:')), 7) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('before:'));
                                                    if ($event.target.value !== '') rules.push('before:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="{{ __('ptah::ui.cfg_ph_date_max') }}" title="{{ __('ptah::ui.cfg_tip_valid_before') }}" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_date_fmt') }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'dateFormat:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'dateFormat:')), 11) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('dateFormat:'));
                                                    if ($event.target.value !== '') rules.push('dateFormat:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="{{ __('ptah::ui.cfg_ph_date_format') }}" title="{{ __('ptah::ui.cfg_tip_valid_date_fmt') }}" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_confirmed')
                                                }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'confirmed:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'confirmed:')), 10) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('confirmed:'));
                                                    if ($event.target.value !== '') rules.push('confirmed:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="password_confirmation" title="{{ __('ptah::ui.cfg_tip_valid_confirmed') }}" class="font-mono cfg-input" />
                                            <p class="text-[11px] text-slate-400 mt-1">{{
                                                __('ptah::ui.cfg_col_valid_confirmed_hint') }}</p>
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_unique') }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'unique:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'unique:')), 7) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('unique:'));
                                                    if ($event.target.value !== '') rules.push('unique:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="Product,email" title="{{ __('ptah::ui.cfg_tip_valid_unique') }}" class="font-mono cfg-input" />
                                            <p class="text-[11px] text-slate-400 mt-1">{{
                                                __('ptah::ui.cfg_col_valid_unique_hint') }}</p>
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_in') }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'in:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'in:')), 3) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('in:'));
                                                    if ($event.target.value !== '') rules.push('in:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="{{ __('ptah::ui.cfg_ph_in_list') }}" title="{{ __('ptah::ui.cfg_tip_valid_in') }}" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_valid_not_in') }}</label>
                                            <input type="text"
                                                value="{{ collect($currentValidations)->first(fn($v) => str_starts_with($v, 'notIn:')) ? substr(collect($currentValidations)->first(fn($v) => str_starts_with($v, 'notIn:')), 6) : '' }}"
                                                @change="
                                                    let rules = @js($currentValidations).filter(r => !r.startsWith('notIn:'));
                                                    if ($event.target.value !== '') rules.push('notIn:' + $event.target.value);
                                                    $wire.set('formDataField.colsValidations', rules);
                                                " placeholder="{{ __('ptah::ui.cfg_ph_not_in_list') }}" title="{{ __('ptah::ui.cfg_tip_valid_not_in') }}" class="font-mono cfg-input" />
                                        </div>
                                    </div>
                                    @if (!empty($currentValidations))
                                    <div class="px-4 py-3 border rounded-md bg-slate-50 border-slate-200">
                                        <p class="text-[11px] font-semibold text-slate-600 mb-1.5">{{
                                            __('ptah::ui.cfg_col_valid_rules_active') }}</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($currentValidations as $rv)
                                            <span
                                                class="bg-primary-light text-primary text-[11px] font-mono px-2 py-0.5 rounded-full">{{
                                                $rv }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    @endif
                                </div>

                                {{-- ── Relação ─────────────────────────────────── --}}
                                <div x-show="editTab === 'relation'" class="space-y-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_rel_name') }}</label>
                                            <input type="text" wire:model="formDataField.colsRelacao"
                                                title="{{ __('ptah::ui.cfg_tip_cols_relacao') }}"
                                                placeholder="{{ __('ptah::ui.cfg_eg') }} supplier" class="font-mono cfg-input" />
                                            <p class="text-[11px] text-slate-400 mt-1">{{
                                                __('ptah::ui.cfg_col_rel_name_hint') }}</p>
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_rel_display') }}</label>
                                            <input type="text" wire:model="formDataField.colsRelacaoExibe"
                                                title="{{ __('ptah::ui.cfg_tip_cols_relacao_exibe') }}"
                                                placeholder="{{ __('ptah::ui.cfg_eg') }} name" class="font-mono cfg-input" />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_col_rel_link') }}</label>
                                        <input type="text" wire:model="formDataField.colsRelacaoLink"
                                            title="{{ __('ptah::ui.cfg_col_rel_link_hint') }}"
                                            placeholder="{{ __('ptah::ui.cfg_eg') }} suppliers" class="font-mono cfg-input" />
                                        <p class="text-[11px] ptah-c-muted mt-1">{{ __('ptah::ui.cfg_col_rel_link_hint') }}</p>
                                    </div>
                                    <div
                                        class="p-4 space-y-3 border-2 border-primary border-dashed rounded-md bg-primary-light/50">
                                        <div>
                                            <p class="mb-1 text-xs font-semibold text-primary">
                                                {{ __('ptah::ui.cfg_col_rel_nested_title') }}
                                            </p>
                                            <p class="text-[11px] text-primary mb-3">{{
                                                __('ptah::ui.cfg_col_rel_nested_desc') }} <code
                                                    class="px-1 font-mono bg-white rounded">address.city.name</code></p>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_rel_nested_label')
                                                }}</label>
                                            <input type="text" wire:model="formDataField.colsRelacaoNested"
                                                title="{{ __('ptah::ui.cfg_tip_cols_relacao_nested') }}"
                                                placeholder="{{ __('ptah::ui.cfg_ph_rel_nested') }}"
                                                class="font-mono cfg-input" />
                                            <p class="text-[11px] text-slate-400 mt-1">{{
                                                __('ptah::ui.cfg_col_rel_nested_auto') }}</p>
                                        </div>
                                        @if (!empty($formDataField['colsRelacaoNested']))
                                        @php $nestedParts = explode('.', $formDataField['colsRelacaoNested']); @endphp
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            @foreach ($nestedParts as $pi => $part)
                                            <span
                                                class="{{ $pi === count($nestedParts) - 1 ? 'bg-green-100 text-green-700 font-semibold' : 'bg-white text-primary border border-primary' }} text-xs px-2 py-0.5 rounded font-mono">{{
                                                $part }}</span>
                                            @if ($pi < count($nestedParts) - 1) <span class="text-sm text-slate-300">
                                                →</span>
                                                @endif
                                                @endforeach
                                        </div>
                                        <p class="text-[11px] text-slate-500">{{ __('ptah::ui.cfg_eager_loads') }} <code
                                                class="px-1 font-mono rounded bg-slate-100">{{ implode('.', array_slice($nestedParts, 0, count($nestedParts) - 1)) }}</code>
                                        </p>
                                        @endif
                                    </div>
                                </div>

                                {{-- ── SearchDropdown Config ───────────────────── --}}
                                <div x-show="editTab === 'sd'" class="space-y-4">
                                    <div class="px-4 py-3 border border-blue-200 rounded-md bg-blue-50">
                                        <p class="text-xs text-blue-700">{!! __('ptah::ui.cfg_col_sd_type_hint') !!}</p>
                                    </div>

                                    {{-- ── Highlight: initial load behaviour + result limit ── --}}
                                    <div class="grid grid-cols-2 gap-4 p-4 border rounded-md border-emerald-200 bg-emerald-50">
                                        <div class="col-span-2">
                                            <label class="flex items-center gap-2 cursor-pointer select-none">
                                                <input type="checkbox" wire:model="formDataField.colsSDInitWithData"
                                                    title="{{ __('ptah::ui.cfg_tip_sd_init_with_data') }}"
                                                    class="text-primary rounded border-slate-300" />
                                                <span class="text-xs font-medium text-slate-700">{{ __('ptah::ui.cfg_col_sd_init_with_data') }}</span>
                                            </label>
                                            <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_col_sd_init_with_data_hint') }}</p>
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_limit') }}</label>
                                            <input type="number" wire:model="formDataField.colsSDLimit" placeholder="10"
                                                min="1" max="100" title="{{ __('ptah::ui.cfg_tip_sd_limit') }}" class="cfg-input" />
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 gap-4">
                                        @if (($formDataField['colsTipo'] ?? '') !== 'manytomany')
                                        <div class="col-span-2">
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_search_mode') }}</label>
                                            <div class="flex gap-3">
                                                <label class="flex items-center gap-2 cursor-pointer">
                                                    <input type="radio" wire:model.live="formDataField.colsSDTipo"
                                                        value="model" title="{{ __('ptah::ui.cfg_tip_sd_mode_model') }}" class="text-primary" />
                                                    <span class="text-xs font-medium text-slate-700">{{ __('ptah::ui.cfg_sd_mode_model') }}</span>
                                                </label>
                                                <label class="flex items-center gap-2 cursor-pointer">
                                                    <input type="radio" wire:model.live="formDataField.colsSDTipo"
                                                        value="service" title="{{ __('ptah::ui.cfg_tip_sd_mode_service') }}" class="text-primary" />
                                                    <span class="text-xs font-medium text-slate-700">{{
                                                        __('ptah::ui.cfg_col_sd_mode_service') }}</span>
                                                </label>
                                            </div>
                                        </div>
                                        @endif
                                        @if (($formDataField['colsSDTipo'] ?? 'model') === 'model' || ($formDataField['colsTipo'] ?? '') === 'manytomany')
                                        <div class="col-span-2">
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_model') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDModel"
                                                title="{{ __('ptah::ui.cfg_tip_sd_model') }}"
                                                placeholder="{{ __('ptah::ui.cfg_eg') }} Entrie/ShippingCompanies"
                                                class="font-mono cfg-input" />
                                        </div>
                                        @else
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_service') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDService"
                                                title="{{ __('ptah::ui.cfg_tip_sd_service') }}"
                                                placeholder="{{ __('ptah::ui.cfg_eg') }} Entrie/ShippingCompaniesService"
                                                class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_method') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDServiceMethod"
                                                title="{{ __('ptah::ui.cfg_tip_sd_service_method') }}"
                                                placeholder="{{ __('ptah::ui.cfg_eg') }} searchDropDownOfShippingCompanies"
                                                class="font-mono cfg-input" />
                                        </div>
                                        @endif
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_value_field') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDValor"
                                                title="{{ __('ptah::ui.cfg_tip_sd_value_field') }}"
                                                placeholder="id" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_label_field') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDLabel"
                                                title="{{ __('ptah::ui.cfg_tip_sd_label_field') }}"
                                                placeholder="name" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_label_two')
                                                }}</label>
                                            <input type="text" wire:model="formDataField.colsSDLabelTwo"
                                                title="{{ __('ptah::ui.cfg_tip_sd_label_two') }}"
                                                placeholder="cnpj" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_label_three') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDLabelThree"
                                                title="{{ __('ptah::ui.cfg_tip_sd_label_three') }}"
                                                placeholder="city" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_order_by') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDOrder"
                                                title="{{ __('ptah::ui.cfg_tip_sd_order_by') }}"
                                                placeholder="id asc" class="font-mono cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">Placeholder</label>
                                            <input type="text" wire:model="formDataField.colsSDPlaceholder"
                                                title="{{ __('ptah::ui.cfg_tip_sd_placeholder') }}"
                                                placeholder="{{ __('ptah::ui.search_placeholder') }}" class="cfg-input" />
                                        </div>
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_start_list') }}</label>
                                            <select wire:model="formDataField.colsSDStartList"
                                                title="{{ __('ptah::ui.cfg_tip_sd_start_list') }}" class="cfg-input">
                                                <option value="bottom">{{ __('ptah::ui.cfg_col_sd_start_list_bottom') }}</option>
                                                <option value="top">{{ __('ptah::ui.cfg_col_sd_start_list_top') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-span-2">
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_array_search') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDArraySearch"
                                                title="{{ __('ptah::ui.cfg_tip_sd_array_search') }}"
                                                placeholder="cnpj,email" class="font-mono cfg-input" />
                                            <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_col_sd_array_search_hint') }}</p>
                                        </div>

                                        {{-- ── Format masks (label / labelTwo / labelThree) ── --}}
                                        <div class="col-span-2 grid grid-cols-3 gap-4 pt-3 mt-1 border-t border-slate-100">
                                            <div>
                                                <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_mask_one') }}</label>
                                                <select wire:model="formDataField.colsSDMaskOne"
                                                    title="{{ __('ptah::ui.cfg_tip_sd_mask_one') }}" class="cfg-input">
                                                    <option value="defaultMask">{{ __('ptah::ui.cfg_col_mask_none') }}</option>
                                                    <option value="cnpj">cnpj</option>
                                                    <option value="cpf">cpf</option>
                                                    <option value="money">money</option>
                                                    <option value="phone">phone</option>
                                                    <option value="date">date</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_mask_two') }}</label>
                                                <select wire:model="formDataField.colsSDMaskTwo"
                                                    title="{{ __('ptah::ui.cfg_tip_sd_mask_two') }}" class="cfg-input">
                                                    <option value="defaultMask">{{ __('ptah::ui.cfg_col_mask_none') }}</option>
                                                    <option value="cnpj">cnpj</option>
                                                    <option value="cpf">cpf</option>
                                                    <option value="money">money</option>
                                                    <option value="phone">phone</option>
                                                    <option value="date">date</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_mask_three') }}</label>
                                                <select wire:model="formDataField.colsSDMaskThree"
                                                    title="{{ __('ptah::ui.cfg_tip_sd_mask_three') }}" class="cfg-input">
                                                    <option value="defaultMask">{{ __('ptah::ui.cfg_col_mask_none') }}</option>
                                                    <option value="cnpj">cnpj</option>
                                                    <option value="cpf">cpf</option>
                                                    <option value="money">money</option>
                                                    <option value="phone">phone</option>
                                                    <option value="date">date</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="col-span-2">
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_filters') }}</label>
                                            <input type="text" wire:model="formDataField.colsSDFilters"
                                                title="{{ __('ptah::ui.cfg_tip_sd_filters') }}"
                                                placeholder='[{"field":"active","value":"S"}]'
                                                class="cfg-input font-mono text-[11px]" />
                                        </div>

                                        {{-- ── Cascading dropdown (dependent fields) ── --}}
                                        <div class="col-span-2 px-4 py-3 mt-1 border rounded-md border-indigo-200 bg-indigo-50">
                                            <p class="mb-2 text-xs font-semibold text-indigo-700">
                                                {{ __('ptah::ui.cfg_col_sd_cascade_title') }}
                                            </p>
                                            <p class="mb-3 text-[11px] text-indigo-600">
                                                {{ __('ptah::ui.cfg_col_sd_cascade_hint') }}
                                            </p>
                                            <div class="grid grid-cols-2 gap-4">
                                                <div>
                                                    <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_depends_on') }}</label>
                                                    <input type="text" wire:model="formDataField.colsSDDependsOn"
                                                        title="{{ __('ptah::ui.cfg_tip_sd_depends_on') }}"
                                                        placeholder="{{ __('ptah::ui.cfg_eg') }} state_id" class="font-mono cfg-input" />
                                                    <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_col_sd_depends_on_hint') }}</p>
                                                </div>
                                                <div>
                                                    <label class="cfg-label">{{ __('ptah::ui.cfg_col_sd_filter_column') }}</label>
                                                    <input type="text" wire:model="formDataField.colsSDFilterColumn"
                                                        title="{{ __('ptah::ui.cfg_tip_sd_filter_column') }}"
                                                        placeholder="{{ __('ptah::ui.cfg_eg') }} state_id" class="font-mono cfg-input" />
                                                    <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_col_sd_filter_column_hint') }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- ── Totalizador ─────────────────────────────── --}}
                                <div x-show="editTab === 'total'" class="space-y-4">
                                    <label
                                        class="flex items-center gap-2 p-3 border rounded-md cursor-pointer select-none border-slate-200 hover:bg-slate-50">
                                        <input type="checkbox" wire:model.live="formDataField.totalizadorEnabled"
                                            title="{{ __('ptah::ui.cfg_tip_totalizador_enable') }}"
                                            class="text-primary rounded border-slate-300" />
                                        <span class="text-sm font-medium text-slate-700">{{
                                            __('ptah::ui.cfg_col_total_enable') }}</span>
                                    </label>
                                    @if (!empty($formDataField['totalizadorEnabled']))
                                    <div class="grid grid-cols-2 gap-4">
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_col_total_func') }}</label>
                                            <select wire:model="formDataField.totalizadorType"
                                                title="{{ __('ptah::ui.cfg_tip_totalizador_type') }}" class="cfg-input">
                                                <option value="sum">{{ __('ptah::ui.cfg_col_total_sum') }}</option>
                                                <option value="avg">{{ __('ptah::ui.cfg_col_total_avg') }}</option>
                                                <option value="count">{{ __('ptah::ui.cfg_col_total_count') }}</option>
                                                <option value="min">{{ __('ptah::ui.cfg_col_total_min') }}</option>
                                                <option value="max">{{ __('ptah::ui.cfg_col_total_max') }}</option>
                                            </select>
                                        </div>
                                        {{-- 1.50.0: format/label fields removed — nothing read them; the
                                             footer total uses this column's own renderer. --}}
                                    </div>
                                    @endif
                                </div>

                                {{-- Botão salvar campo --}}
                                <div class="flex justify-end pt-4 mt-4 border-t border-slate-100">
                                    @if ($editingFieldIndex >= 0)
                                    <button wire:click="updateField" wire:loading.attr="disabled"
                                        wire:target="updateField"
                                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light disabled:opacity-60">
                                        <span wire:loading wire:target="updateField"
                                            class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                        <svg wire:loading.remove wire:target="updateField" class="w-3.5 h-3.5"
                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                        {{ __('ptah::ui.cfg_col_btn_save') }}
                                    </button>
                                    @else
                                    <button wire:click="addField" wire:loading.attr="disabled" wire:target="addField"
                                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light disabled:opacity-60">
                                        <span wire:loading wire:target="addField"
                                            class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                        <svg wire:loading.remove wire:target="addField" class="w-3.5 h-3.5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                        </svg>
                                        {{ __('ptah::ui.cfg_col_btn_add') }}
                                    </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: AÇÕES ──────────────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'actions'" class="p-6 space-y-5">
                        <div class="overflow-hidden bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="px-5 py-3.5 border-b border-slate-100">
                                <h3 class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_act_tab_title') }}
                                </h3>
                            </div>
                            <table class="w-full text-xs">
                                <thead class="border-b bg-slate-50 border-slate-100">
                                    <tr
                                        class="text-left text-[11px] font-semibold text-slate-500 uppercase tracking-wider">
                                        <th class="px-4 py-2.5">{{ __('ptah::ui.cfg_act_th_name') }}</th>
                                        <th class="px-4 py-2.5">{{ __('ptah::ui.cfg_act_th_type') }}</th>
                                        <th class="px-4 py-2.5">{{ __('ptah::ui.cfg_act_th_value') }}</th>
                                        <th class="px-4 py-2.5">{{ __('ptah::ui.cfg_act_th_icon') }}</th>
                                        <th class="px-4 py-2.5">{{ __('ptah::ui.cfg_act_th_color') }}</th>
                                        <th class="px-4 py-2.5">{{ __('ptah::ui.cfg_act_th_permission') }}</th>
                                        <th class="px-4 py-2.5 w-20"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($formEditFields as $i => $col)
                                    @if (($col['colsTipo'] ?? '') === 'action')
                                    <tr
                                        class="{{ $editingActionIndex === $i ? 'bg-primary-light ring-1 ring-inset ring-primary/30' : 'hover:bg-slate-50' }}">
                                        <td class="px-4 py-2 font-medium text-slate-700">{{ $col['colsNomeLogico'] ?? ''
                                            }}</td>
                                        <td class="px-4 py-2"><span
                                                class="bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded text-[11px]">{{
                                                $col['actionType'] ?? 'link' }}</span></td>
                                        <td
                                            class="px-4 py-2 font-mono text-[11px] text-slate-500 max-w-[200px] truncate">
                                            {{ $col['actionValue'] ?? '' }}</td>
                                        <td class="px-4 py-2">
                                            @php $icon = ($col['actionIcon'] ?? '') ?: 'bx bx-link'; @endphp
                                            <div class="flex items-center gap-1.5">
                                                <i class="{{ $icon }} text-base text-slate-500"></i>
                                                <span class="font-mono text-[10px] text-slate-400">{{ $icon }}</span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-2"><span
                                                class="bg-{{ $col['actionColor'] ?? 'slate' }}-100 text-{{ $col['actionColor'] ?? 'slate' }}-700 px-1.5 py-0.5 rounded text-[11px]">{{
                                                $col['actionColor'] ?? 'primary' }}</span></td>
                                        <td class="px-4 py-2 font-mono text-[11px] text-slate-400">{{
                                            ($col['actionPermission'] ?? '') ?: '—' }}</td>
                                        <td class="px-4 py-2">
                                            <div class="flex items-center gap-1">
                                                <button wire:click="editAction({{ $i }})" title="{{ __('ptah::ui.btn_edit_title') }}"
                                                    class="p-1 transition-colors rounded text-slate-400 hover:text-primary">
                                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                        stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>
                                                <button wire:click="removeAction({{ $i }})"
                                                    wire:confirm="{{ __('ptah::ui.cfg_act_remove_confirm') }}"
                                                    class="p-1 transition-colors rounded text-slate-400 hover:text-red-500">✕</button>
                                            </div>
                                        </td>
                                    </tr>
                                    @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200
                                {{ $editingActionIndex >= 0 ? 'ring-2 ring-primary/30' : '' }}">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-slate-700">
                                    {{ $editingActionIndex >= 0 ? __('ptah::ui.cfg_act_form_editing') :
                                    __('ptah::ui.cfg_act_form_new') }}
                                </h3>
                                @if ($editingActionIndex >= 0)
                                <button wire:click="cancelEditAction"
                                    class="text-xs underline text-slate-400 hover:text-slate-600">
                                    {{ __('ptah::ui.cfg_act_cancel_edit') }}
                                </button>
                                @endif
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_act_name_label') }}</label>
                                    <input type="text" wire:model="formDataAction.colsNomeLogico"
                                        title="{{ __('ptah::ui.cfg_tip_action_name') }}"
                                        placeholder="{{ __('ptah::ui.cfg_ph_action_name') }}" class="cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_act_type_label') }}</label>
                                    <select wire:model="formDataAction.actionType"
                                        title="{{ __('ptah::ui.cfg_tip_action_type') }}" class="cfg-input">
                                        <option value="link">{{ __('ptah::ui.cfg_act_type_link') }}</option>
                                        <option value="livewire">{{ __('ptah::ui.cfg_act_type_livewire') }}</option>
                                        <option value="javascript">{{ __('ptah::ui.cfg_act_type_js') }}</option>
                                    </select>
                                </div>
                                <div class="col-span-2">
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_act_value_label') }}</label>
                                    <input type="text" wire:model="formDataAction.actionValue"
                                        title="{{ __('ptah::ui.cfg_tip_action_value') }}"
                                        placeholder="{{ __('ptah::ui.cfg_ph_action_value') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{!! __('ptah::ui.cfg_act_value_hint', ['id' => '<code class="px-1 rounded bg-slate-100">%id%</code>', 'field' => '<code class="px-1 rounded bg-slate-100">%'.e(__('ptah::ui.cfg_ph_field_token')).'%</code>']) !!}</p>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_act_icon_label') }}</label>
                                    <div class="flex gap-2">
                                        <input type="text" wire:model.live="formDataAction.actionIcon"
                                            title="{{ __('ptah::ui.cfg_tip_action_icon') }}"
                                            placeholder="bx bx-show" class="flex-1 font-mono cfg-input" />
                                        @if (!empty($formDataAction['actionIcon']))
                                        <div
                                            class="flex items-center justify-center w-10 border rounded-md h-9 border-slate-200 bg-slate-50 shrink-0">
                                            <i class="{{ $formDataAction['actionIcon'] }} text-xl text-slate-600"></i>
                                        </div>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_eg_cap') }} <code
                                            class="px-1 rounded bg-slate-100">bx bx-edit</code> · <code
                                            class="px-1 rounded bg-slate-100">bx bx-trash</code> · <code
                                            class="px-1 rounded bg-slate-100">bx bx-show</code></p>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_act_color_label') }}</label>
                                    <select wire:model="formDataAction.actionColor"
                                        title="{{ __('ptah::ui.cfg_tip_action_color') }}" class="cfg-input">
                                        <option value="primary">primary</option>
                                        <option value="success">success</option>
                                        <option value="danger">danger</option>
                                        <option value="warning">warning</option>
                                        <option value="info">info</option>
                                        <option value="secondary">secondary</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_act_permission_label') }}</label>
                                    <input type="text" wire:model="formDataAction.actionPermission"
                                        title="{{ __('ptah::ui.cfg_tip_action_permission') }}"
                                        placeholder="{{ __('ptah::ui.cfg_eg') }} agenda:update" class="font-mono cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label inline-flex items-center gap-2">
                                        <input type="checkbox" wire:model="formDataAction.actionConfirm"
                                            title="{{ __('ptah::ui.cfg_tip_action_confirm') }}" class="rounded text-primary" />
                                        {{ __('ptah::ui.cfg_act_confirm_label') }}
                                    </label>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_act_confirm_message_label') }}</label>
                                    <input type="text" wire:model="formDataAction.actionConfirmMessage"
                                        title="{{ __('ptah::ui.cfg_tip_action_confirm_message') }}"
                                        placeholder="{{ __('ptah::ui.row_action_confirm') }}" class="cfg-input" />
                                </div>
                            </div>

                            {{-- actionVisibleWhen (1.70.0): the row decides whether the action shows. --}}
                            <div class="space-y-2 pt-2">
                                <label class="cfg-label">{{ __('ptah::ui.cfg_act_visible_when_label') }}</label>
                                <p class="text-[11px] ptah-c-muted">{{ __('ptah::ui.cfg_act_visible_when_hint') }}</p>
                                @foreach (($formDataAction['_visibleRules'] ?? []) as $vi => $vrule)
                                    <div class="grid grid-cols-[1fr_auto_1fr_auto] gap-2 items-center" wire:key="cfg-visible-rule-{{ $vi }}">
                                        <input type="text" wire:model="formDataAction._visibleRules.{{ $vi }}.field"
                                            title="{{ __('ptah::ui.cfg_act_visible_when_hint') }}"
                                            placeholder="{{ __('ptah::ui.cfg_eg') }} status" aria-label="{{ __('ptah::ui.cfg_style_field_label') }}"
                                            class="font-mono cfg-input" />
                                        <select wire:model="formDataAction._visibleRules.{{ $vi }}.condition"
                                            title="{{ __('ptah::ui.cfg_style_op_label') }}"
                                            aria-label="{{ __('ptah::ui.cfg_style_op_label') }}" class="cfg-input">
                                            <option value="==">{{ __('ptah::ui.op_eq2') }}</option>
                                            <option value="!=">{{ __('ptah::ui.op_neq') }}</option>
                                            <option value=">">{{ __('ptah::ui.op_gt') }}</option>
                                            <option value="<">{{ __('ptah::ui.op_lt') }}</option>
                                            <option value=">=">{{ __('ptah::ui.op_gte') }}</option>
                                            <option value="<=">{{ __('ptah::ui.op_lte') }}</option>
                                            <option value="in">{{ __('ptah::ui.cfg_op_in_list') }}</option>
                                            <option value="not in">{{ __('ptah::ui.cfg_op_not_in_list') }}</option>
                                        </select>
                                        <input type="text" wire:model="formDataAction._visibleRules.{{ $vi }}.value"
                                            title="{{ __('ptah::ui.cfg_style_val_label') }}"
                                            placeholder="{{ __('ptah::ui.cfg_eg') }} pending, partial" aria-label="{{ __('ptah::ui.cfg_style_val_label') }}"
                                            class="font-mono cfg-input" />
                                        <button type="button" wire:click="removeVisibleRule({{ $vi }})"
                                            class="p-1 ptah-c-muted hover:text-danger" aria-label="{{ __('ptah::ui.cfg_act_visible_remove_rule') }}" title="{{ __('ptah::ui.cfg_act_visible_remove_rule') }}">
                                            <i class="bx bx-x" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                @endforeach
                                <button type="button" wire:click="addVisibleRule" class="text-xs font-semibold text-primary hover:underline">
                                    + {{ __('ptah::ui.cfg_act_visible_add_rule') }}
                                </button>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_act_visible_class_label') }}</label>
                                        <input type="text" wire:model="formDataAction._visibleClass"
                                            title="{{ __('ptah::ui.cfg_act_visible_class_label') }}"
                                            placeholder="@App\CrudActions\CanSettle" class="font-mono cfg-input" />
                                    </div>
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_act_when_hidden_label') }}</label>
                                        <select wire:model.live="formDataAction.actionWhenHidden" class="cfg-input"
                                            title="{{ __('ptah::ui.cfg_act_when_hidden_label') }}">
                                            <option value="hide">{{ __('ptah::ui.cfg_act_when_hidden_hide') }}</option>
                                            <option value="disable">{{ __('ptah::ui.cfg_act_when_hidden_disable') }}</option>
                                        </select>
                                    </div>
                                    @if (($formDataAction['actionWhenHidden'] ?? 'hide') === 'disable')
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_act_disabled_reason_label') }}</label>
                                            <input type="text" wire:model="formDataAction.actionDisabledReason"
                                                title="{{ __('ptah::ui.cfg_act_disabled_reason_label') }}"
                                                placeholder="{{ __('ptah::ui.row_action_unavailable') }}" class="cfg-input" />
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="flex justify-end pt-2 border-t border-slate-100">
                                <button wire:click="addAction"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors {{ $editingActionIndex >= 0 ? 'bg-primary hover:bg-primary' : 'bg-primary hover:bg-primary-light' }} rounded-md">
                                    {{ $editingActionIndex >= 0 ? __('ptah::ui.cfg_act_btn_save') :
                                    __('ptah::ui.cfg_act_btn_add') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: FILTROS CUSTOM ─────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'filters'" class="p-6 space-y-5">

                        {{-- ── Guia de uso ─────────────────────────────────── --}}
                        <div x-data="{ open: false }"
                            class="overflow-hidden border border-primary rounded-md bg-primary-light/50">
                            <button @click="open = !open"
                                class="flex items-center justify-between w-full px-4 py-3 text-left">
                                <span class="flex items-center gap-2 text-sm font-semibold text-primary">
                                    <i class="text-base bx bx-info-circle"></i>
                                    {{ __('ptah::ui.cfg_filter_guide_title') }}
                                </span>
                                <i class="text-lg text-primary/70 transition-transform bx"
                                    :class="open ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
                            </button>
                            <div x-show="open" x-transition class="px-4 pb-4 space-y-4 text-xs text-slate-600">

                                {{-- Cenário 1 --}}
                                <div class="p-3 bg-white border rounded-md border-slate-200">
                                    <p class="font-semibold text-slate-700 mb-1.5">{{
                                        __('ptah::ui.cfg_filter_guide_s1_title') }}</p>
                                    <p class="mb-2 text-slate-500">{{ __('ptah::ui.cfg_filter_guide_s1_desc') }}</p>
                                    <div
                                        class="grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px]">
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_field') }}</span> <span
                                            class="text-primary">status</span>
                                        <span class="text-slate-400">Label</span> <span
                                            class="text-primary">Status</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_type') }}</span> <span
                                            class="text-primary">select</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_operator') }}</span> <span
                                            class="text-primary">=</span>
                                        <span class="text-slate-400">whereHas</span> <span class="text-slate-300">{{ __('ptah::ui.cfg_guide_empty') }}</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_filter_rel_field') }}</span>
                                        <span class="text-slate-300">{{ __('ptah::ui.cfg_guide_empty') }}</span>
                                    </div>
                                    <p class="mt-2 italic text-slate-400">{{ __('ptah::ui.cfg_guide_generates') }} <code
                                            class="px-1 rounded bg-slate-100">WHERE status = 'ativo'</code></p>
                                </div>

                                {{-- Cenário 2 --}}
                                <div class="p-3 bg-white border rounded-md border-slate-200">
                                    <p class="font-semibold text-slate-700 mb-1.5">{{
                                        __('ptah::ui.cfg_filter_guide_s2_title') }}</p>
                                    <p class="mb-2 text-slate-500">{{ __('ptah::ui.cfg_filter_guide_s2_desc') }}</p>
                                    <div
                                        class="grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px]">
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_field') }}</span> <span
                                            class="text-primary">supplier_name</span>
                                        <span class="text-slate-400">Label</span> <span
                                            class="text-primary">{{ __('ptah::ui.cfg_guide_supplier') }}</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_type') }}</span> <span
                                            class="text-primary">text</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_operator') }}</span> <span
                                            class="text-primary">LIKE</span>
                                        <span class="text-slate-400">whereHas</span> <span
                                            class="text-primary">supplier</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_filter_rel_field') }}</span>
                                        <span class="text-primary">name</span>
                                    </div>
                                    <p class="mt-2 italic text-slate-400">{{ __('ptah::ui.cfg_guide_generates') }} <code
                                            class="px-1 rounded bg-slate-100">WHERE EXISTS (SELECT * FROM suppliers WHERE name LIKE '%...%')</code>
                                    </p>
                                </div>

                                {{-- Cenário 3 --}}
                                <div class="p-3 bg-white border rounded-md border-slate-200">
                                    <p class="font-semibold text-slate-700 mb-1.5">{{
                                        __('ptah::ui.cfg_filter_guide_s3_title') }}</p>
                                    <p class="mb-2 text-slate-500">{{ __('ptah::ui.cfg_filter_guide_s3_desc') }}</p>
                                    <div
                                        class="grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px]">
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_field') }}</span> <span
                                            class="text-primary">stock_qty</span>
                                        <span class="text-slate-400">Label</span> <span class="text-primary">{{ __('ptah::ui.cfg_guide_stock_qty') }}</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_type') }}</span> <span
                                            class="text-primary">number</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_operator') }}</span> <span
                                            class="text-primary">&gt;=</span>
                                        <span class="text-slate-400">whereHas</span> <span
                                            class="text-primary">stockMovements</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_filter_rel_field') }}</span>
                                        <span class="text-primary">quantity</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_filter_aggregate') }}</span>
                                        <span class="text-primary">SUM</span>
                                    </div>
                                    <p class="mt-2 italic text-slate-400">{{ __('ptah::ui.cfg_guide_generates') }} <code
                                            class="px-1 rounded bg-slate-100">HAVING SUM(quantity) &gt;= 100</code></p>
                                </div>

                                <p class="text-[11px] text-slate-400 pt-1">
                                    {!! __('ptah::ui.cfg_filter_guide_tip') !!}
                                </p>
                            </div>
                        </div>

                        {{-- ── Filtros cadastrados ──────────────────────────── --}}
                        @foreach ($customFilters as $fi => $cf)
                        <div class="p-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="flex items-start justify-between">
                                <div>
                                    <span class="text-sm font-semibold text-slate-700">{{ $cf['label'] ?? $cf['field']
                                        ?? __('ptah::ui.cfg_filter_fallback', ['n' => $fi]) }}</span>
                                    <p class="text-[11px] text-slate-400 font-mono mt-0.5">{{ $cf['field'] ?? '' }}</p>
                                </div>
                                <button wire:click="removeCustomFilter({{ $fi }})"
                                    wire:confirm="{{ __('ptah::ui.cfg_filter_remove_confirm') }}"
                                    class="text-lg leading-none text-slate-400 hover:text-red-500">✕</button>
                            </div>
                            <div class="flex flex-wrap gap-2 mt-2">
                                @if (!empty($cf['whereHas'])) <span class="tag">whereHas: {{ $cf['whereHas'] }}</span>
                                @endif
                                @if (!empty($cf['field_relation'])) <span class="tag">{{ __('ptah::ui.cfg_tag_field') }} {{
                                    $cf['field_relation'] }}</span> @endif
                                @if (!empty($cf['aggregate'])) <span class="tag bg-primary-light text-primary">{{
                                    $cf['aggregate'] }}</span> @endif
                                @if (!empty($cf['defaultOperator'])) <span class="tag bg-amber-50 text-amber-700">op: {{
                                    $cf['defaultOperator'] }}</span> @endif
                                @if (!empty($cf['colsFilterType'])) <span class="tag">{{ __('ptah::ui.cfg_tag_type') }} {{ $cf['colsFilterType']
                                    }}</span> @endif
                            </div>
                        </div>
                        @endforeach

                        {{-- ── Formulário: novo filtro ──────────────────────── --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_filter_form_title') }}
                            </h3>

                            <div class="grid grid-cols-2 gap-4">
                                {{-- Campo --}}
                                <div>
                                    <label class="cfg-label">
                                        {{ __('ptah::ui.cfg_filter_field_label') }} <span
                                            class="font-normal text-slate-400">{{ __('ptah::ui.cfg_hint_identifier') }}</span>
                                    </label>
                                    <input type="text" wire:model="formDataFilter.field" placeholder="{{ __('ptah::ui.cfg_eg') }} supplier_name"
                                        title="{{ __('ptah::ui.cfg_tip_filter_field') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_filter_field_hint')
                                        }}</p>
                                </div>

                                {{-- Label --}}
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_filter_lbl_label') }} <span
                                            class="font-normal text-slate-400">{{ __('ptah::ui.cfg_hint_shown_in_panel') }}</span></label>
                                    <input type="text" wire:model="formDataFilter.label" placeholder="{{ __('ptah::ui.cfg_ph_supplier') }}"
                                        title="{{ __('ptah::ui.cfg_tip_filter_label') }}"
                                        class="cfg-input" />
                                </div>

                                {{-- Tipo --}}
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_filter_type_label') }}</label>
                                    <select wire:model="formDataFilter.colsFilterType"
                                        title="{{ __('ptah::ui.cfg_tip_filter_type') }}" class="cfg-input">
                                        <option value="text">{{ __('ptah::ui.cfg_filter_type_text') }}</option>
                                        <option value="number">{{ __('ptah::ui.cfg_filter_type_number') }}</option>
                                        <option value="date">{{ __('ptah::ui.cfg_filter_type_date') }}</option>
                                        <option value="select">{{ __('ptah::ui.cfg_filter_type_select') }}</option>
                                    </select>
                                </div>

                                {{-- Operador --}}
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_filter_op_label') }}</label>
                                    <select wire:model="formDataFilter.defaultOperator"
                                        title="{{ __('ptah::ui.cfg_tip_filter_operator') }}" class="cfg-input">
                                        <option value="=">{{ __('ptah::ui.op_eq') }}</option>
                                        <option value="LIKE">{{ __('ptah::ui.op_like') }}</option>
                                        <option value=">">{{ __('ptah::ui.op_gt') }}</option>
                                        <option value="<">{{ __('ptah::ui.op_lt') }}</option>
                                        <option value=">=">{{ __('ptah::ui.op_gte') }}</option>
                                        <option value="<=">{{ __('ptah::ui.op_lte') }}</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Separador relação --}}
                            <div class="flex items-center gap-3 pt-1">
                                <div class="flex-1 border-t border-slate-200"></div>
                                <span class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">{{
                                    __('ptah::ui.cfg_filter_rel_sep') }}</span>
                                <div class="flex-1 border-t border-slate-200"></div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                {{-- whereHas --}}
                                <div>
                                    <label class="cfg-label">
                                        whereHas <span class="font-normal text-slate-400">{{
                                            __('ptah::ui.cfg_term_rel_name_ph') }}</span>
                                    </label>
                                    <input type="text" wire:model="formDataFilter.whereHas" placeholder="{{ __('ptah::ui.cfg_eg') }} supplier"
                                        title="{{ __('ptah::ui.cfg_tip_filter_where_has') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{!!
                                        __('ptah::ui.cfg_filter_rel_method_hint') !!}</p>
                                </div>

                                {{-- Campo na relação --}}
                                <div>
                                    <label class="cfg-label">
                                        {{ __('ptah::ui.cfg_filter_rel_field') }}
                                    </label>
                                    <input type="text" wire:model="formDataFilter.field_relation" placeholder="{{ __('ptah::ui.cfg_eg') }} name"
                                        title="{{ __('ptah::ui.cfg_tip_filter_field_relation') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_filter_rel_col_hint')
                                        }}</p>
                                </div>

                                {{-- Agregação --}}
                                <div>
                                    <label class="cfg-label">
                                        {{ __('ptah::ui.cfg_filter_aggregate') }} <span
                                            class="font-normal text-slate-400">{{ __('ptah::ui.cfg_hint_for_wherehas') }}</span>
                                    </label>
                                    <select wire:model="formDataFilter.aggregate"
                                        title="{{ __('ptah::ui.cfg_tip_filter_aggregate') }}" class="cfg-input">
                                        <option value="">{{ __('ptah::ui.cfg_filter_agg_none') }}</option>
                                        <option value="SUM">{{ __('ptah::ui.cfg_filter_agg_sum') }}</option>
                                        <option value="COUNT">{{ __('ptah::ui.cfg_filter_agg_count') }}</option>
                                        <option value="AVG">{{ __('ptah::ui.cfg_filter_agg_avg') }}</option>
                                        <option value="MAX">{{ __('ptah::ui.cfg_filter_agg_max') }}</option>
                                        <option value="MIN">{{ __('ptah::ui.cfg_filter_agg_min') }}</option>
                                    </select>
                                    <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_filter_agg_hint') }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex justify-end pt-2 border-t border-slate-100">
                                <button wire:click="addCustomFilter"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light">
                                    {{ __('ptah::ui.cfg_filter_btn_add') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: ESTILOS ────────────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'styles'" class="p-6 space-y-5">

                        {{-- ── Guia de uso ─────────────────────────────────── --}}
                        <div x-data="{ open: false }"
                            class="overflow-hidden border border-primary rounded-md bg-primary-light/50">
                            <button @click="open = !open"
                                class="flex items-center justify-between w-full px-4 py-3 text-left">
                                <span class="flex items-center gap-2 text-sm font-semibold text-primary">
                                    <i class="text-base bx bx-info-circle"></i>
                                    {{ __('ptah::ui.cfg_style_guide_title') }}
                                </span>
                                <i class="text-lg text-primary/70 transition-transform bx"
                                    :class="open ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
                            </button>
                            <div x-show="open" x-transition class="px-4 pb-4 space-y-4 text-xs text-slate-600">
                                <p class="text-slate-500">{!! __('ptah::ui.cfg_style_guide_intro') !!}</p>

                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    {{-- Exemplo 1 --}}
                                    <div class="p-3 bg-white border rounded-md border-slate-200">
                                        <p class="mb-2 font-semibold text-slate-700">{{ __('ptah::ui.cfg_style_guide_ex1_title') }}</p>
                                        <div
                                            class="grid grid-cols-2 gap-x-4 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px]">
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_field_short') }}</span> <span
                                                class="text-primary">status</span>
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_operator') }}</span> <span
                                                class="text-primary">==</span>
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_value') }}</span> <span
                                                class="text-primary">Active</span>
                                            <span class="text-slate-400">CSS</span> <span
                                                class="text-primary">background:#D4EDDA;color:#155724;</span>
                                        </div>
                                        <div class="mt-2 px-3 py-1.5 rounded text-xs font-medium"
                                            style="background:#D4EDDA;color:#155724;">
                                            {{ __('ptah::ui.cfg_style_guide_ex1_sample') }}
                                        </div>
                                    </div>

                                    {{-- Exemplo 2 --}}
                                    <div class="p-3 bg-white border rounded-md border-slate-200">
                                        <p class="mb-2 font-semibold text-slate-700">{{
                                            __('ptah::ui.cfg_style_guide_ex2_title') }}</p>
                                        <div
                                            class="grid grid-cols-2 gap-x-4 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px]">
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_field_short') }}</span> <span
                                                class="text-primary">stock</span>
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_operator') }}</span> <span
                                                class="text-primary">&lt;=</span>
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_value') }}</span> <span
                                                class="text-primary">5</span>
                                            <span class="text-slate-400">CSS</span> <span
                                                class="text-primary">background:#F8D7DA;color:#721C24;font-weight:bold;</span>
                                        </div>
                                        <div class="mt-2 px-3 py-1.5 rounded text-xs font-medium"
                                            style="background:#F8D7DA;color:#721C24;font-weight:bold;">
                                            {{ __('ptah::ui.cfg_style_guide_ex2_sample') }}
                                        </div>
                                    </div>

                                    {{-- Exemplo 3 --}}
                                    <div class="p-3 bg-white border rounded-md border-slate-200 sm:col-span-2">
                                        <p class="mb-2 font-semibold text-slate-700">{{ __('ptah::ui.cfg_style_guide_ex3_title') }}</p>
                                        <div
                                            class="grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px]">
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_field_short') }}</span> <span
                                                class="text-primary">type</span>
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_operator') }}</span> <span
                                                class="text-primary">==</span>
                                            <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_value') }}</span> <span
                                                class="text-primary">Supplier</span>
                                            <span class="text-slate-400">CSS</span> <span
                                                class="text-primary">color:#999;text-decoration:line-through;background:#F5F5F5;</span>
                                        </div>
                                        <div class="mt-2 px-3 py-1.5 rounded text-xs"
                                            style="color:#999;text-decoration:line-through;background:#F5F5F5;">
                                            {{ __('ptah::ui.cfg_style_guide_ex3_sample') }}
                                        </div>
                                    </div>
                                </div>

                                <p class="text-[11px] text-slate-400 pt-1">
                                    {!! __('ptah::ui.cfg_style_guide_field_tip', ['model' => '<code class="px-1 rounded bg-slate-100">BusinessPartner</code>', 'fields' => '<code class="px-1 rounded bg-slate-100">status</code>, <code class="px-1 rounded bg-slate-100">type</code>, <code class="px-1 rounded bg-slate-100">name</code>']) !!}
                                    {!! __('ptah::ui.cfg_style_guide_tip') !!}
                                </p>
                            </div>
                        </div>

                        {{-- ── Estilos cadastrados ──────────────────────────── --}}
                        @foreach ($conditionStyles as $si => $style)
                        <div class="p-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="flex items-start justify-between">
                                <div class="flex items-center gap-2">
                                    <code class="font-mono text-xs text-slate-700">{{ $style['field'] ?? '' }}</code>
                                    <span class="font-bold text-slate-400">{{ $style['condition'] ?? '==' }}</span>
                                    <code class="font-mono text-xs text-slate-700">{{ $style['value'] ?? '' }}</code>
                                </div>
                                <button wire:click="removeConditionStyle({{ $si }})"
                                    wire:confirm="{{ __('ptah::ui.cfg_style_remove_confirm') }}"
                                    class="text-slate-400 hover:text-red-500">✕</button>
                            </div>
                            <p class="text-[11px] font-mono text-primary bg-primary-light px-2 py-1 rounded mt-2">{{
                                $style['style'] ?? '' }}</p>
                            @if (!empty($style['style']))
                            <div class="mt-[calc(var(--spacing)*2)] px-[calc(var(--spacing)*3)] py-[calc(var(--spacing)*1.5)] text-xs rounded-[.25rem]" style="{{ $style['style'] }}">
                                {{ __('ptah::ui.cfg_style_preview_row') }}
                            </div>
                            @endif
                        </div>
                        @endforeach

                        {{-- ── Formulário: novo estilo ──────────────────────── --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_style_form_title') }}
                            </h3>
                            <div class="grid grid-cols-3 gap-4">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_style_field_label') }}</label>
                                    <input type="text" wire:model="formDataStyle.field" placeholder="{{ __('ptah::ui.cfg_eg') }} status"
                                        title="{{ __('ptah::ui.cfg_tip_style_field') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{!! __('ptah::ui.cfg_style_field_real_col', ['examples' => '<code class="px-1 rounded bg-slate-100">status</code>, <code class="px-1 rounded bg-slate-100">type</code>']) !!}</p>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_style_op_label') }}</label>
                                    <select wire:model="formDataStyle.condition"
                                        title="{{ __('ptah::ui.cfg_tip_style_operator') }}" class="cfg-input">
                                        <option value="==">{{ __('ptah::ui.op_eq2') }}</option>
                                        <option value="!=">{{ __('ptah::ui.op_neq') }}</option>
                                        <option value=">">{{ __('ptah::ui.op_gt') }}</option>
                                        <option value="<">{{ __('ptah::ui.op_lt') }}</option>
                                        <option value=">=">{{ __('ptah::ui.op_gte') }}</option>
                                        <option value="<=">{{ __('ptah::ui.op_lte') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_style_val_label') }}</label>
                                    <input type="text" wire:model="formDataStyle.value" placeholder="{{ __('ptah::ui.cfg_eg') }} Active"
                                        title="{{ __('ptah::ui.cfg_tip_style_value') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.op_style_case_hint') }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <label class="cfg-label">{{ __('ptah::ui.cfg_style_css_label') }}</label>
                                <input type="text" wire:model.live="formDataStyle.style"
                                    title="{{ __('ptah::ui.cfg_tip_style_css') }}"
                                    placeholder="background:#D4EDDA;color:#155724;" class="font-mono cfg-input" />
                                <p class="text-[11px] text-slate-400 mt-1">{!! __('ptah::ui.cfg_style_css_hint', ['sep' => '<code class="px-1 rounded bg-slate-100">;</code>', 'tr' => '<code class="px-1 rounded bg-slate-100">&lt;tr&gt;</code>']) !!}</p>
                            </div>
                            {{-- Preview ao vivo --}}
                            @if (!empty($formDataStyle['style']))
                            <div
                                class="flex items-center gap-3 px-4 py-3 border rounded-md bg-slate-50 border-slate-200">
                                <span class="text-[11px] text-slate-400 shrink-0">{{
                                    __('ptah::ui.cfg_style_preview_label') }}</span>
                                <div class="flex-1 px-[calc(var(--spacing)*3)] py-[calc(var(--spacing)*1.5)] text-xs rounded-[.25rem]" style="{{ $formDataStyle['style'] }}">
                                    {{ __('ptah::ui.cfg_style_preview_sample') }}
                                </div>
                            </div>
                            @endif
                            <div class="flex flex-wrap gap-2">
                                <p class="text-[11px] text-slate-400 font-semibold w-full">{{
                                    __('ptah::ui.cfg_style_presets') }}</p>
                                {{-- Preset colours are literal by design (free-form example CSS the user can
                                     already edit as plain text) — but #999 (2.61:1) and the missing `color` on
                                     "Urgent" (which fell through to the theme-tokenized .tag ink, illegible in
                                     dark mode) both failed WCAG AA regardless of theme. #6b6b6b/#856404 are the
                                     same swatches with a passing ink (4.5:1+ against their own literal
                                     background — see CrudConfigDarkContrastBrowserTest), not new "brand" colours. --}}
                                <button type="button"
                                    wire:click="$set('formDataStyle.style', 'color:#6b6b6b;text-decoration:line-through;background:#F5F5F5;')"
                                    class="cursor-pointer tag"
                                    style="color:#6b6b6b;text-decoration:line-through;background:#F5F5F5;">{{
                                    __('ptah::ui.cfg_style_preset_cancelled') }}</button>
                                <button type="button"
                                    wire:click="$set('formDataStyle.style', 'color:#856404;background:#FFF3CD;font-weight:bold;border-left:4px solid #FFC107;')"
                                    class="cursor-pointer tag hover:bg-amber-200"
                                    style="color:#856404;background:#FFF3CD;font-weight:bold;">{{
                                    __('ptah::ui.cfg_style_preset_urgent') }}</button>
                                <button type="button"
                                    wire:click="$set('formDataStyle.style', 'background:#D4EDDA;color:#155724;')"
                                    class="cursor-pointer tag hover:bg-green-200"
                                    style="background:#D4EDDA;color:#155724;">{{ __('ptah::ui.cfg_style_preset_success')
                                    }}</button>
                                <button type="button"
                                    wire:click="$set('formDataStyle.style', 'background:#F8D7DA;color:#721C24;font-weight:bold;')"
                                    class="cursor-pointer tag hover:bg-red-200"
                                    style="background:#F8D7DA;color:#721C24;font-weight:bold;">{{
                                    __('ptah::ui.cfg_style_preset_alert') }}</button>
                                <button type="button"
                                    wire:click="$set('formDataStyle.style', 'background:#CCE5FF;color:#004085;')"
                                    class="cursor-pointer tag hover:bg-blue-200"
                                    style="background:#CCE5FF;color:#004085;">{{ __('ptah::ui.cfg_style_preset_info')
                                    }}</button>
                            </div>
                            <div class="flex justify-end pt-2 border-t border-slate-100">
                                <button wire:click="addConditionStyle"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light">
                                    {{ __('ptah::ui.cfg_style_btn_add') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: JOINS ──────────────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'joins'" class="p-6 space-y-5">

                        {{-- ── Alerta: duplicata de tabela ─────────────── --}}
                        @if(session('joinError'))
                        <div
                            class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-red-700 border border-red-200 rounded-md bg-red-50">
                            <i class="text-lg bx bx-error-circle shrink-0"></i>
                            <span>{{ session('joinError') }}</span>
                        </div>
                        @endif

                        {{-- ── Guia de uso ─────────────────────────────── --}}
                        <div x-data="{ open: true }"
                            class="overflow-hidden border border-primary rounded-md bg-primary-light/50">
                            <button @click="open = !open"
                                class="flex items-center justify-between w-full px-4 py-3 text-left">
                                <span class="flex items-center gap-2 text-sm font-semibold text-primary">
                                    <i class="text-base bx bx-info-circle"></i>
                                    {{ __('ptah::ui.cfg_join_guide_title') }}
                                </span>
                                <i class="text-lg text-primary/70 transition-transform bx"
                                    :class="open ? 'bx-chevron-up' : 'bx-chevron-down'"></i>
                            </button>
                            <div x-show="open" x-transition class="px-4 pb-4 space-y-4 text-xs text-slate-600">
                                <p class="pt-1 text-slate-500">{!! __('ptah::ui.cfg_join_guide_intro') !!}</p>

                                {{-- Exemplo simples --}}
                                <div class="p-3 bg-white border border-slate-200 rounded-md space-y-1.5">
                                    <p class="font-semibold text-slate-700">{{ __('ptah::ui.cfg_join_guide_ex1_title')
                                        }}</p>
                                    <p class="text-[11px] text-slate-400 mb-2">{!! __('ptah::ui.cfg_join_guide_ex1_desc', ['table' => '<code class="px-1 rounded bg-slate-100">products</code>']) !!}</p>
                                    <div
                                        class="grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px]">
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_type') }}</span> <span
                                            class="text-primary">left</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_table') }}</span> <span
                                            class="text-primary">suppliers</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_on_left') }}</span> <span
                                            class="text-primary">products.supplier_id</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_on_right') }}</span> <span
                                            class="text-primary">suppliers.id</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_columns') }}</span> <span
                                            class="text-primary">suppliers.name:supplier_name</span>
                                    </div>
                                    <div
                                        class="mt-2 grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-primary-light rounded p-2 text-[11px]">
                                        <span class="font-sans text-slate-500">{{ __('ptah::ui.cfg_guide_in_columns_tab') }}</span><span></span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_term_phys_name') }}</span>
                                        <span class="text-primary">supplier_name</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_term_sql_source') }}</span> <span
                                            class="text-primary">suppliers.name</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_write') }}</span> <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_off') }}</span>
                                    </div>
                                </div>

                                {{-- Exemplo encadeado --}}
                                <div class="p-3 bg-white border border-primary rounded-md space-y-1.5">
                                    <p class="font-semibold text-slate-700">{{ __('ptah::ui.cfg_join_guide_ex2_title')
                                        }}</p>
                                    <p class="text-[11px] text-slate-400 mb-2">
                                        {!! __('ptah::ui.cfg_join_guide_ex2_desc', ['table' => '<code class="px-1 rounded bg-slate-100">product_stocks</code>', 'chain' => '<code class="px-1 rounded bg-slate-100">product_stocks → product_suppliers → products</code>']) !!}
                                    </p>

                                    <p class="text-[11px] font-semibold text-slate-600">{{
                                        __('ptah::ui.cfg_join_guide_j1_title') }}</p>
                                    <div
                                        class="grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px] mb-2">
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_table') }}</span> <span
                                            class="text-primary">product_suppliers</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_on_left') }}</span> <span
                                            class="text-primary">product_stocks.product_supplier_id</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_on_right') }}</span> <span
                                            class="text-primary">product_suppliers.id</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_columns') }}</span> <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_leave_empty') }}</span>
                                    </div>

                                    <p class="text-[11px] font-semibold text-slate-600">{{
                                        __('ptah::ui.cfg_join_guide_j2_title') }}</p>
                                    <div
                                        class="grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-slate-50 rounded p-2 text-[11px] mb-2">
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_table') }}</span> <span
                                            class="text-primary">products</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_on_left') }}</span> <span
                                            class="text-primary">product_suppliers.product_id</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_on_right') }}</span> <span
                                            class="text-primary">products.id</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_columns') }}</span> <span
                                            class="text-primary">products.name:product_name</span>
                                    </div>

                                    <div
                                        class="mt-2 grid grid-cols-2 gap-x-6 gap-y-1 font-mono bg-primary-light rounded p-2 text-[11px]">
                                        <span class="font-sans text-slate-500">{{ __('ptah::ui.cfg_guide_in_columns_tab') }}</span><span></span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_term_phys_name') }}</span>
                                        <span class="text-primary">product_name</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_term_sql_source') }}</span> <span
                                            class="text-primary">products.name</span>
                                        <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_write') }}</span> <span class="text-slate-400">{{ __('ptah::ui.cfg_guide_off') }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-400 mt-1.5">{{
                                        __('ptah::ui.cfg_join_guide_chain_note') }}</p>
                                </div>

                                <div class="p-3 space-y-1 bg-white border rounded-md border-slate-200">
                                    <p class="mb-1 font-semibold text-slate-700">{{ __('ptah::ui.cfg_join_guide_rules_title') }}</p>
                                    <ul class="space-y-1 text-[11px] text-slate-500 list-disc list-inside">
                                        <li>{!! __('ptah::ui.cfg_join_guide_rule_phys') !!}</li>
                                        <li>{!! __('ptah::ui.cfg_join_guide_rule_sql', ['example' => '<code class="px-1 rounded bg-slate-100">products.name</code>']) !!}</li>
                                        <li>{!! __('ptah::ui.cfg_join_guide_rule_write') !!}</li>
                                        <li>{!! __('ptah::ui.cfg_join_guide_rule_left') !!}</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        {{-- ── JOINs já configurados ───────────────────── --}}
                        @forelse ($joins as $ji => $join)
                        @php
                        $isLeft = strtolower($join['type'] ?? 'left') === 'left';
                        $isInner = ! $isLeft;
                        @endphp
                        <div class="overflow-hidden bg-white border shadow-sm rounded-md border-slate-200
                            {{ $isLeft ? 'border-l-4 border-l-sky-400' : 'border-l-4 border-l-amber-400' }}">
                            <div class="flex items-start justify-between px-5 py-4">
                                <div class="flex items-center min-w-0 gap-3">
                                    {{-- Badge tipo --}}
                                    <span class="shrink-0 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold uppercase tracking-wider
                                        {{ $isLeft ? 'bg-sky-100 text-sky-700' : 'bg-amber-100 text-amber-700' }}">
                                        {{ strtoupper($join['type'] ?? 'LEFT') }} JOIN
                                    </span>
                                    {{-- Nome da tabela --}}
                                    <span class="font-mono text-base font-bold truncate text-slate-800">{{
                                        $join['table'] ?? '—' }}</span>
                                    @if(!empty($join['distinct']))
                                    <span
                                        class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-primary-light text-primary">DISTINCT</span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 ml-4 shrink-0">
                                    <button wire:click="editJoin({{ $ji }})"
                                        class="inline-flex items-center gap-1. px-2.5 py-1 text-xs font-medium text-primary transition-colors border border-primary rounded-md hover:bg-primary-light">
                                        <i class="bx bx-edit-alt"></i> {{ __('ptah::ui.cfg_join_edit_btn') }}
                                    </button>
                                    <button wire:click="removeJoin({{ $ji }})"
                                        wire:confirm="{{ __('ptah::ui.cfg_join_remove_confirm', ['table' => $join['table'] ?? '']) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-red-600 transition-colors border border-red-200 rounded-md hover:bg-red-50">
                                        <i class="bx bx-trash"></i> {{ __('ptah::ui.cfg_join_remove_btn') }}
                                    </button>
                                </div>
                            </div>

                            {{-- ON condition --}}
                            <div class="px-5 pb-3 flex items-center gap-2 text-[12px] font-mono">
                                <span class="text-slate-400 text-[11px] uppercase tracking-wider font-sans">ON</span>
                                <span class="px-2 py-0.5 bg-slate-100 rounded text-slate-700">{{ $join['first'] ?? ''
                                    }}</span>
                                <span class="text-slate-400">=</span>
                                <span class="px-2 py-0.5 bg-slate-100 rounded text-slate-700">{{ $join['second'] ?? ''
                                    }}</span>
                            </div>

                            {{-- Colunas selecionadas --}}
                            @if(!empty($join['select']))
                            <div class="px-5 pb-4">
                                <p class="text-[11px] text-slate-400 uppercase tracking-wider mb-1.5">{{
                                    __('ptah::ui.cfg_join_cols_show') }}</p>
                                <div class="flex flex-wrap gap-2">
                                    @foreach($join['select'] as $sel)
                                    <span
                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-mono rounded-full bg-slate-100 text-slate-700">
                                        <span class="text-slate-500">{{ $sel['column'] ?? '' }}</span>
                                        <span class="text-slate-300 mx-0.5">→</span>
                                        <span class="font-semibold text-primary">{{ $sel['alias'] ?? '' }}</span>
                                    </span>
                                    @endforeach
                                </div>
                            </div>
                            @else
                            <div class="px-5 pb-4">
                                <p class="text-[11px] text-amber-600">{{ __('ptah::ui.cfg_join_no_cols_warn') }}</p>
                            </div>
                            @endif
                        </div>
                        @empty
                        <div
                            class="flex flex-col items-center justify-center py-12 text-center border-2 border-dashed rounded-md border-slate-200">
                            <svg class="w-10 h-10 mb-3 text-slate-300" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z" />
                            </svg>
                            <p class="text-sm font-medium text-slate-400">{{ __('ptah::ui.cfg_join_empty') }}</p>
                            <p class="mt-1 text-xs text-slate-300">{{ __('ptah::ui.cfg_join_empty_hint') }}</p>
                        </div>
                        @endforelse

                        {{-- ── Formulário: novo / editar JOIN ──────────── --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">

                            {{-- Header do form --}}
                            @if($editingJoinIndex >= 0)
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-primary-light text-primary uppercase tracking-wider">{{
                                        __('ptah::ui.cfg_join_form_editing') }}</span>
                                    <span class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_join_with') }} <span
                                            class="font-mono text-primary">{{ $joins[$editingJoinIndex]['table'] ??
                                            '' }}</span></span>
                                </div>
                            </div>
                            @else
                            <h3 class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_join_form_new') }}</h3>
                            @endif

                            <div class="grid grid-cols-2 gap-4">
                                {{-- Tipo --}}
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_join_type_label') }}</label>
                                    <select wire:model.live="formDataJoin.type"
                                        title="{{ __('ptah::ui.cfg_tip_join_type') }}" class="cfg-input">
                                        <option value="left">{{ __('ptah::ui.cfg_join_type_left') }}</option>
                                        <option value="inner">{{ __('ptah::ui.cfg_join_type_inner') }}</option>
                                    </select>
                                </div>

                                {{-- Tabela --}}
                                <div>
                                    <label class="cfg-label">
                                        {{ __('ptah::ui.cfg_join_table_label') }} <span
                                            class="font-normal text-slate-400">{{ __('ptah::ui.cfg_join_table_hint_db') }}</span>
                                    </label>
                                    <input type="text" wire:model.live="formDataJoin.table" placeholder="{{ __('ptah::ui.cfg_eg') }} suppliers"
                                        title="{{ __('ptah::ui.cfg_tip_join_table') }}"
                                        class="font-mono cfg-input {{ in_array($formDataJoin['table'] ?? '', array_column($joins, 'table')) && ($formDataJoin['table'] ?? '') !== '' && $editingJoinIndex < 0 ? 'border-red-400 bg-red-50' : '' }}" />
                                    @if(($formDataJoin['table'] ?? '') !== '' && in_array($formDataJoin['table'] ?? '',
                                    array_column($joins, 'table')) && $editingJoinIndex < 0) <p
                                        class="mt-1 text-[11px] font-medium text-red-600 flex items-center gap-1">
                                        <i class="bx bx-error-circle"></i>
                                        {{ __('ptah::ui.cfg_join_exist_err_prefix') }} <code
                                            class="px-1 bg-red-100 rounded">{{ $formDataJoin['table'] }}</code>{{
                                        __('ptah::ui.cfg_join_exist_err_suffix') }}
                                        </p>
                                        @else
                                        <p class="mt-1 text-[11px] text-slate-400">{{ __('ptah::ui.cfg_join_table_exact') }}</p>
                                        @endif
                                </div>

                                {{-- ON esquerda --}}
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_join_left_col') }} <span
                                            class="font-normal text-slate-400">(ON ...)</span></label>
                                    <input type="text" wire:model="formDataJoin.first"
                                        title="{{ __('ptah::ui.cfg_tip_join_left_col') }}"
                                        placeholder="{{ __('ptah::ui.cfg_eg') }} products.supplier_id" class="font-mono cfg-input" />
                                    <p class="mt-1 text-[11px] text-slate-400">{{ __('ptah::ui.cfg_format') }} <code
                                            class="px-1 rounded bg-slate-100">{{ __('ptah::ui.cfg_join_main_fk') }}</code></p>
                                </div>

                                {{-- ON direita --}}
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_join_right_col') }} <span
                                            class="font-normal text-slate-400">(ON ... = ...)</span></label>
                                    <input type="text" wire:model="formDataJoin.second" placeholder="{{ __('ptah::ui.cfg_eg') }} suppliers.id"
                                        title="{{ __('ptah::ui.cfg_tip_join_right_col') }}"
                                        class="font-mono cfg-input" />
                                    <p class="mt-1 text-[11px] text-slate-400">{{ __('ptah::ui.cfg_format') }} <code
                                            class="px-1 rounded bg-slate-100">{{ __('ptah::ui.cfg_join_joined_pk') }}</code></p>
                                </div>
                            </div>

                            {{-- Distinct --}}
                            <label
                                class="flex items-center gap-3 p-3 transition-colors border rounded-md cursor-pointer border-slate-200 hover:bg-slate-50">
                                <input type="checkbox" wire:model="formDataJoin.distinct"
                                    title="{{ __('ptah::ui.cfg_tip_join_distinct') }}"
                                    class="w-4 h-4 text-primary rounded border-slate-300" />
                                <div>
                                    <span class="text-sm font-medium text-slate-700">{{ __('ptah::ui.cfg_join_distinct')
                                        }}</span>
                                    <p class="text-[11px] text-slate-400">{{ __('ptah::ui.cfg_join_distinct_hint') }}
                                    </p>
                                </div>
                            </label>

                            {{-- Colunas --}}
                            <div>
                                <label class="cfg-label">
                                    {{ __('ptah::ui.cfg_join_cols_label') }}
                                    <span class="font-normal text-slate-400">{!! __('ptah::ui.cfg_join_cols_format', ['format' => '<code class="px-1 rounded bg-slate-100">'.e(__('ptah::ui.cfg_join_cols_format_value')).'</code>']) !!}</span>
                                </label>
                                <textarea wire:model="formDataJoin.selectRaw" rows="4"
                                    title="{{ __('ptah::ui.cfg_tip_join_select_raw') }}"
                                    placeholder="suppliers.name:supplier_name&#10;suppliers.phone:supplier_phone&#10;suppliers.cnpj:supplier_cnpj"
                                    class="w-full px-3 py-2 font-mono text-xs bg-white border rounded-md resize-y border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-transparent"></textarea>
                                <p class="mt-1 text-[11px] text-slate-400">{!! __('ptah::ui.cfg_join_selectraw_hint')
                                    !!}</p>
                            </div>

                            {{-- Notice pós-JOIN --}}
                            <div
                                class="flex gap-3 p-3.5 text-[11px] rounded-md border border-amber-200 bg-amber-50 text-amber-800">
                                <i class="bx bx-bulb text-base shrink-0 mt-0.5 text-amber-500"></i>
                                <div class="space-y-1.5">
                                    <p class="font-semibold">{!! __('ptah::ui.cfg_join_notice_title') !!}</p>
                                    <p>{{ __('ptah::ui.cfg_join_notice_each_alias') }}</p>
                                    <ul class="list-disc list-inside space-y-0.5 ml-1">
                                        <li>{!! __('ptah::ui.cfg_join_notice_phys') !!}</li>
                                        <li>{!! __('ptah::ui.cfg_join_notice_sql') !!}</li>
                                        <li>{!! __('ptah::ui.cfg_join_notice_write') !!}</li>
                                    </ul>
                                    <p class="mt-1 text-amber-700">{!! __('ptah::ui.cfg_join_notice_footer') !!}</p>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                                @if($editingJoinIndex >= 0)
                                <button wire:click="cancelEditJoin"
                                    class="px-4 py-2 text-xs font-medium transition-colors border rounded-md text-slate-600 border-slate-300 hover:bg-slate-50">
                                    {{ __('ptah::ui.cfg_join_cancel_edit') }}
                                </button>
                                <button wire:click="addJoin"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light">
                                    <i class="bx bx-check"></i> {{ __('ptah::ui.cfg_join_btn_update') }}
                                </button>
                                @else
                                <button wire:click="addJoin"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light"
                                    @if(in_array($formDataJoin['table'] ?? '' , array_column($joins, 'table' )) &&
                                    ($formDataJoin['table'] ?? '' ) !=='' ) disabled @endif>
                                    {{ __('ptah::ui.cfg_join_btn_add') }}
                                </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: GERAL ──────────────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'general'" class="p-6 space-y-5">
                        {{-- Aparência --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="pb-2 text-sm font-semibold border-b text-slate-700 border-slate-100">{{
                                __('ptah::ui.cfg_gen_appearance') }}
                            </h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="col-span-2">
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_display_name') }}</label>
                                    <input type="text" wire:model="displayName"
                                        title="{{ __('ptah::ui.cfg_tip_gen_display_name') }}"
                                        placeholder="{{ __('ptah::ui.cfg_gen_display_name_ph') }}" class="cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{{
                                        __('ptah::ui.cfg_gen_display_name_hint') }}</p>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_display_name_singular') }}</label>
                                    <input type="text" wire:model="displayNameSingular"
                                        title="{{ __('ptah::ui.cfg_tip_gen_display_name_singular') }}"
                                        placeholder="{{ __('ptah::ui.cfg_gen_display_name_singular_ph') }}" class="cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_display_name_gender') }}</label>
                                    <select wire:model="displayNameGender" class="cfg-input"
                                        title="{{ __('ptah::ui.cfg_tip_gen_display_name_gender') }}">
                                        <option value="m">{{ __('ptah::ui.modal_new_prefix') }} …</option>
                                        <option value="f">{{ __('ptah::ui.modal_new_prefix_f') }} …</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_link_linha') }}</label>
                                    <input type="text" wire:model="configLinkLinha" placeholder="{{ __('ptah::ui.cfg_ph_row_link') }}"
                                        title="{{ __('ptah::ui.cfg_tip_gen_link_linha') }}"
                                        class="font-mono cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_url_filters_title') }}</label>
                                    <input type="text" wire:model="urlFiltersTitle" placeholder="{{ __('ptah::ui.url_filters_active') }}"
                                        title="{{ __('ptah::ui.cfg_tip_gen_url_filters_title') }}"
                                        class="cfg-input" />
                                </div>
                                <div class="col-span-full">
                                    <label class="cfg-label" for="cfg-tabs-text">{{ __('ptah::ui.cfg_gen_tabs') }}</label>
                                    <textarea id="cfg-tabs-text" wire:model="tabsText" rows="3" spellcheck="false"
                                        placeholder="late:label=Late:color=danger:where=due_date < {today};status IN open,partial"
                                        title="{{ __('ptah::ui.cfg_tip_gen_tabs') }}"
                                        class="cfg-input font-mono text-[11px]"></textarea>
                                    <p class="text-[11px] ptah-c-muted mt-1">{{ __('ptah::ui.cfg_gen_tabs_hint') }}</p>
                                </div>
                                <div class="col-span-full">
                                    <label class="cfg-label" for="cfg-charts-text">{{ __('ptah::ui.cfg_gen_charts') }}</label>
                                    <textarea id="cfg-charts-text" wire:model="chartsText" rows="3" spellcheck="false"
                                        placeholder="status:type=breakdown:label=By status:group_by=status"
                                        title="{{ __('ptah::ui.cfg_tip_gen_charts') }}"
                                        class="cfg-input font-mono text-[11px]"></textarea>
                                    <p class="text-[11px] ptah-c-muted mt-1">{{ __('ptah::ui.cfg_gen_charts_hint') }}</p>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_table_class') }}</label>
                                    <input type="text" wire:model="tableClass" placeholder="table table-hover"
                                        title="{{ __('ptah::ui.cfg_tip_gen_table_class') }}"
                                        class="cfg-input font-mono text-[11px]" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_thead_class') }}</label>
                                    <input type="text" wire:model="theadClass" placeholder=""
                                        title="{{ __('ptah::ui.cfg_tip_gen_thead_class') }}"
                                        class="font-mono cfg-input" />
                                </div>
                            </div>
                            <div class="flex gap-6">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="uiCompactMode"
                                        title="{{ __('ptah::ui.cfg_tip_gen_compact') }}"
                                        class="text-primary rounded border-slate-300" />
                                    <span class="text-xs font-medium text-slate-700">{{ __('ptah::ui.cfg_gen_compact')
                                        }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="uiStickyHeader"
                                        title="{{ __('ptah::ui.cfg_tip_gen_sticky') }}"
                                        class="text-primary rounded border-slate-300" />
                                    <span class="text-xs font-medium text-slate-700">{{ __('ptah::ui.cfg_gen_sticky')
                                        }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="uiCopyCell"
                                        title="{{ __('ptah::ui.cfg_tip_gen_copy_cell') }}"
                                        class="text-primary rounded" style="border-color: var(--ptah-line-strong)" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_gen_copy_cell')
                                        }}</span>
                                </label>
                            </div>
                        </div>

                        {{-- Quebra de grupo + Mestre/Detalhe --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="pb-2 text-sm font-semibold border-b text-slate-700 border-slate-100">
                                {{ __('ptah::ui.cfg_gen_detail_title') }} &amp; {{ __('ptah::ui.cfg_gen_group_break') }}
                            </h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="col-span-2 md:col-span-1">
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_group_break') }}</label>
                                    <input type="text" wire:model="groupBreak" placeholder="{{ __('ptah::ui.cfg_eg') }} status"
                                        title="{{ __('ptah::ui.cfg_tip_gen_group_break') }}"
                                        class="font-mono cfg-input" />
                                    <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_gen_group_break_hint') }}</p>
                                    <label class="mt-3 cfg-label">{{ __('ptah::ui.cfg_gen_group_break_period') }}</label>
                                    <select wire:model="groupBreakPeriod" class="cfg-input"
                                        title="{{ __('ptah::ui.cfg_tip_gen_group_break_period') }}">
                                        <option value="">{{ __('ptah::ui.cfg_gen_group_break_period_value') }}</option>
                                        <option value="day">{{ __('ptah::ui.cfg_gen_group_break_period_day') }}</option>
                                        <option value="month">{{ __('ptah::ui.cfg_gen_group_break_period_month') }}</option>
                                        <option value="year">{{ __('ptah::ui.cfg_gen_group_break_period_year') }}</option>
                                    </select>
                                </div>
                                <div class="col-span-2 md:col-span-1">
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_detail_model') }}</label>
                                    <input type="text" wire:model="detailModel" placeholder="{{ __('ptah::ui.cfg_eg') }} OrderItem"
                                        title="{{ __('ptah::ui.cfg_tip_gen_detail_model') }}"
                                        class="font-mono cfg-input" />
                                    <p class="mt-1 text-[10px] text-slate-500">{{ __('ptah::ui.cfg_gen_detail_hint') }}</p>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_detail_fk') }}</label>
                                    <input type="text" wire:model="detailForeignKey" placeholder="{{ __('ptah::ui.cfg_eg') }} order_id"
                                        title="{{ __('ptah::ui.cfg_tip_gen_detail_fk') }}"
                                        class="font-mono cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_detail_label') }}</label>
                                    <input type="text" wire:model="detailTitle" placeholder="{{ __('ptah::ui.cfg_ph_detail_label') }}"
                                        title="{{ __('ptah::ui.cfg_tip_gen_detail_label') }}"
                                        class="cfg-input" />
                                </div>
                            </div>
                        </div>

                        {{-- Cache --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                <h3 class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_gen_cache') }}</h3>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model.live="cacheEnabled"
                                        title="{{ __('ptah::ui.cfg_tip_gen_cache_enabled') }}"
                                        class="text-primary rounded border-slate-300" />
                                    <span class="text-xs font-medium text-slate-700">{{
                                        __('ptah::ui.cfg_gen_cache_enabled') }}</span>
                                </label>
                            </div>
                            @if ($cacheEnabled)
                            <div class="max-w-xs">
                                <label class="cfg-label">{{ __('ptah::ui.cfg_gen_ttl') }}</label>
                                <input type="number" wire:model="cacheTtl" min="0" title="{{ __('ptah::ui.cfg_tip_gen_ttl') }}" class="cfg-input" />
                                <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_gen_ttl_hint') }}</p>
                            </div>
                            @endif
                        </div>

                        {{-- Export --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="pb-2 text-sm font-semibold border-b text-slate-700 border-slate-100">{{
                                __('ptah::ui.cfg_gen_export') }}
                            </h3>
                            <div class="grid grid-cols-3 gap-4">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_export_async') }}</label>
                                    <input type="number" wire:model="exportAsyncThreshold" min="1" title="{{ __('ptah::ui.cfg_tip_gen_export_async') }}" class="cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_export_max') }}</label>
                                    <input type="number" wire:model="exportMaxRows" min="1" title="{{ __('ptah::ui.cfg_tip_gen_export_max') }}" class="cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_export_orientation') }}</label>
                                    <select wire:model="exportOrientation"
                                        title="{{ __('ptah::ui.cfg_tip_gen_export_orientation') }}" class="cfg-input">
                                        <option value="landscape">{{ __('ptah::ui.cfg_gen_export_landscape') }}</option>
                                        <option value="portrait">{{ __('ptah::ui.cfg_gen_export_portrait') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Tempo Real (Broadcast) --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_gen_broadcast')
                                        }}</h3>
                                    <p class="text-[11px] text-slate-400 mt-0.5">{{
                                        __('ptah::ui.cfg_gen_broadcast_desc') }}</p>
                                </div>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model.live="broadcastEnabled"
                                        title="{{ __('ptah::ui.cfg_tip_gen_broadcast_enabled') }}"
                                        class="text-primary rounded border-slate-300" />
                                    <span class="text-xs font-medium text-slate-700">{{
                                        __('ptah::ui.cfg_gen_broadcast_enabled') }}</span>
                                </label>
                            </div>

                            @if ($broadcastEnabled)
                            @php
                            $bcBase = class_basename(str_replace('/', '\\', $model));
                            $bcChannel = $broadcastChannel ?: ('page-' . \Illuminate\Support\Str::kebab($bcBase) .
                            '-observer');
                            $bcEvent = $broadcastEvent ?: ('.page' . $bcBase . 'Observer');
                            @endphp
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_channel') }}</label>
                                    <input type="text" wire:model.live="broadcastChannel" placeholder="{{ $bcChannel }}"
                                        title="{{ __('ptah::ui.cfg_tip_broadcast_channel') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_empty_eq') }} <span class="font-mono">{{
                                            $bcChannel }}</span></p>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_event') }}</label>
                                    <input type="text" wire:model.live="broadcastEvent" placeholder="{{ $bcEvent }}"
                                        title="{{ __('ptah::ui.cfg_tip_gen_event') }}"
                                        class="font-mono cfg-input" />
                                    <p class="text-[11px] text-slate-400 mt-1">{{ __('ptah::ui.cfg_empty_eq') }} <span class="font-mono">{{
                                            $bcEvent }}</span></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_gen_broadcast_type') }}</label>
                                    <select wire:model.live="broadcastType" class="cfg-input" title="{{ __('ptah::ui.cfg_gen_broadcast_type') }}">
                                        <option value="private">{{ __('ptah::ui.cfg_gen_broadcast_private') }}</option>
                                        <option value="presence">{{ __('ptah::ui.cfg_gen_broadcast_presence') }}</option>
                                        <option value="public">{{ __('ptah::ui.cfg_gen_broadcast_public') }}</option>
                                    </select>
                                </div>
                                <label class="flex items-center gap-2 cursor-pointer self-end pb-2">
                                    <input type="checkbox" wire:model.live="broadcastPerCompany" class="rounded" title="{{ __('ptah::ui.cfg_gen_broadcast_per_company') }}" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_gen_broadcast_per_company') }}</span>
                                </label>
                            </div>
                            @if ($broadcastType === 'public')
                                <x-forge-alert color="warn">{{ __('ptah::ui.cfg_gen_broadcast_public_warn') }}</x-forge-alert>
                            @endif
                            @php
                                $bcKey = \Ptah\Support\BroadcastListener::key(['enabled' => true, 'type' => $broadcastType, 'perCompany' => $broadcastPerCompany, 'channel' => $broadcastChannel, 'event' => $broadcastEvent], $model, $broadcastPerCompany ? max(1, ptah_company_id()) : 0);
                            @endphp

                            {{-- Preview do listener gerado --}}
                            <div class="mt-1 p-3 rounded-md bg-slate-900 text-[11px] font-mono leading-relaxed">
                                <p class="text-slate-500 mb-1.5">{{ __('ptah::ui.cfg_broadcast_listener_comment') }}</p>
                                <p class="text-primary">&quot;{{ $bcKey }}&quot; <span
                                        class="text-slate-500">=&gt;</span> <span
                                        class="text-green-400">'handleBaseCrudUpdate'</span></p>
                                <p class="text-slate-500 mt-1.5 text-[10px]">{{ __('ptah::ui.cfg_broadcast_observer_hint') }} <span
                                        class="text-yellow-300">broadcast(new \App\Events\{{ $bcBase
                                        }}Updated())-&gt;toOthers();</span></p>
                            </div>
                            @else
                            <p class="text-xs text-slate-400">{{ __('ptah::ui.cfg_gen_broadcast_off_hint') }}</p>
                            @endif
                        </div>

                        {{-- Recursos (1.38.0) — tokens --ptah-* --}}
                        @php
                            $cfgFieldList = collect($formEditFields)->filter(fn ($c) => ! empty($c['colsNomeFisico']) && ($c['colsTipo'] ?? '') !== 'action');
                            $cfgSelectFields = $cfgFieldList->filter(fn ($c) => ! empty($c['colsSelect']));
                            $cfgDateFields = $cfgFieldList->filter(fn ($c) => in_array($c['colsTipo'] ?? '', ['date', 'datetime', 'datetime-local'], true) || str_ends_with((string) $c['colsNomeFisico'], '_at') || str_ends_with((string) $c['colsNomeFisico'], '_date'));
                        @endphp
                        <div class="p-5 space-y-4 border rounded-md border-(--ptah-line-strong)" style="background: var(--ptah-surface)">
                            <h3 class="pb-2 text-sm font-semibold border-b" style="color: var(--ptah-text-strong); border-color: var(--ptah-line)">{{ __('ptah::ui.cfg_features') }}</h3>

                            <div class="grid gap-4 sm:grid-cols-3">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model.live="featureImport" title="{{ __('ptah::ui.cfg_feature_import') }}" class="rounded" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_feature_import') }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="featureFormDraft" title="{{ __('ptah::ui.cfg_feature_form_draft') }}" class="rounded" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_feature_form_draft') }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="featureConflictCheck" title="{{ __('ptah::ui.cfg_feature_conflict_check') }}" class="rounded" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_feature_conflict_check') }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="featureCompare" title="{{ __('ptah::ui.cfg_feature_compare') }}" class="rounded" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_feature_compare') }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="featureHistory" title="{{ __('ptah::ui.cfg_feature_history') }}" class="rounded" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_feature_history') }}</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model="featureAttachments" title="{{ __('ptah::ui.cfg_feature_attachments') }}" class="rounded" />
                                    <span class="text-xs font-medium" style="color: var(--ptah-text)">{{ __('ptah::ui.cfg_feature_attachments') }}</span>
                                </label>
                            </div>
                            <p class="text-[11px] ptah-c-muted">{{ __('ptah::ui.cfg_feature_model_hint') }}</p>

                            @if ($featureImport)
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div>
                                        <label class="cfg-label">{{ __('ptah::ui.cfg_feature_import_mode') }}</label>
                                        <select wire:model.live="featureImportMode" title="{{ __('ptah::ui.cfg_feature_import_mode') }}" class="cfg-input">
                                            <option value="create">{{ __('ptah::ui.cfg_feature_import_create') }}</option>
                                            <option value="upsert">{{ __('ptah::ui.cfg_feature_import_upsert') }}</option>
                                        </select>
                                    </div>
                                    @if ($featureImportMode === 'upsert')
                                        <div>
                                            <label class="cfg-label">{{ __('ptah::ui.cfg_feature_import_key') }}</label>
                                            <select wire:model="featureImportKey" title="{{ __('ptah::ui.cfg_feature_import_key') }}" class="cfg-input">
                                                <option value="">—</option>
                                                @foreach ($cfgFieldList as $c)
                                                    <option value="{{ $c['colsNomeFisico'] }}">{{ $c['colsNomeLogico'] ?? $c['colsNomeFisico'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_feature_kanban') }}</label>
                                    <select wire:model="kanbanField" title="{{ __('ptah::ui.cfg_feature_kanban') }}" class="cfg-input">
                                        <option value="">{{ __('ptah::ui.cfg_feature_off') }}</option>
                                        @foreach ($cfgSelectFields as $c)
                                            <option value="{{ $c['colsNomeFisico'] }}">{{ $c['colsNomeLogico'] ?? $c['colsNomeFisico'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_feature_calendar_start') }}</label>
                                    <select wire:model="calendarStart" title="{{ __('ptah::ui.cfg_feature_calendar_start') }}" class="cfg-input">
                                        <option value="">{{ __('ptah::ui.cfg_feature_off') }}</option>
                                        @foreach ($cfgDateFields as $c)
                                            <option value="{{ $c['colsNomeFisico'] }}">{{ $c['colsNomeLogico'] ?? $c['colsNomeFisico'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_feature_calendar_end') }}</label>
                                    <select wire:model="calendarEnd" title="{{ __('ptah::ui.cfg_feature_calendar_end') }}" class="cfg-input">
                                        <option value="">—</option>
                                        @foreach ($cfgDateFields as $c)
                                            <option value="{{ $c['colsNomeFisico'] }}">{{ $c['colsNomeLogico'] ?? $c['colsNomeFisico'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: PERMISSÕES ─────────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'permissions'" class="p-6 space-y-5">
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="pb-2 text-sm font-semibold border-b text-slate-700 border-slate-100">{{
                                __('ptah::ui.cfg_perm_gates_title') }}</h3>
                            <div class="grid grid-cols-2 gap-4">
                                @php
                                    $permGateTips = [
                                        'permissionCreate' => 'cfg_tip_perm_create',
                                        'permissionEdit' => 'cfg_tip_perm_edit',
                                        'permissionDelete' => 'cfg_tip_perm_delete',
                                        'permissionExport' => 'cfg_tip_perm_export',
                                        'permissionRestore' => 'cfg_tip_perm_restore',
                                    ];
                                @endphp
                                @foreach (['permissionCreate' => __('ptah::ui.cfg_perm_create'), 'permissionEdit' =>
                                __('ptah::ui.cfg_perm_edit'),
                                'permissionDelete' => __('ptah::ui.cfg_perm_delete'), 'permissionExport' =>
                                __('ptah::ui.cfg_perm_export'), 'permissionRestore'
                                => __('ptah::ui.cfg_perm_restore')] as $prop => $permLabel)
                                <div>
                                    <label class="cfg-label">Gate: {{ $permLabel }}</label>
                                    <input type="text" wire:model="{{ $prop }}"
                                        title="{{ __('ptah::ui.'.$permGateTips[$prop]) }}"
                                        placeholder="{{ __('ptah::ui.cfg_ph_gate', ['name' => strtolower($permLabel)]) }}"
                                        class="font-mono cfg-input" />
                                </div>
                                @endforeach
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_perm_identifier') }}</label>
                                    <input type="text" wire:model="permissionIdentifier" placeholder="{{ __('ptah::ui.cfg_ph_perm_identifier') }}"
                                        title="{{ __('ptah::ui.cfg_tip_perm_identifier') }}"
                                        class="font-mono cfg-input" />
                                </div>
                            </div>
                        </div>
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="pb-2 text-sm font-semibold border-b text-slate-700 border-slate-100">{{
                                __('ptah::ui.cfg_perm_visibility_title') }}</h3>
                            <div class="grid grid-cols-2 gap-3">
                                @php
                                    $permVisibilityTips = [
                                        'showCreateButton' => 'cfg_tip_perm_btn_create',
                                        'showEditButton' => 'cfg_tip_perm_btn_edit',
                                        'showDeleteButton' => 'cfg_tip_perm_btn_delete',
                                        'showTrashButton' => 'cfg_tip_perm_btn_trash',
                                    ];
                                @endphp
                                @foreach (['showCreateButton' => __('ptah::ui.cfg_perm_btn_create'), 'showEditButton' =>
                                __('ptah::ui.cfg_perm_btn_edit'),
                                'showDeleteButton' => __('ptah::ui.cfg_perm_btn_delete'), 'showTrashButton' =>
                                __('ptah::ui.cfg_perm_btn_trash')] as $prop =>
                                $btnLabel)
                                <label
                                    class="flex items-center gap-2 cursor-pointer p-2.5 rounded-md border {{ $$prop ? 'border-primary bg-primary-light' : 'border-slate-200 bg-white' }} hover:bg-slate-50 transition-colors select-none">
                                    <input type="checkbox" wire:model="{{ $prop }}"
                                        title="{{ __('ptah::ui.'.$permVisibilityTips[$prop]) }}"
                                        class="text-primary rounded border-slate-300" />
                                    <span class="text-xs font-medium text-slate-700">{{ $btnLabel }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: LIFECYCLE HOOKS ───────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'hooks'" class="p-6 space-y-5">
                        <div class="p-5 space-y-5 bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="flex items-start gap-3 p-4 bg-blue-50 border border-blue-200 rounded-md">
                                <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="text-xs text-blue-800">
                                    <p class="font-semibold mb-1">{{ __('ptah::ui.cfg_hooks_info_title') }}</p>
                                    <p class="text-blue-700">{{ __('ptah::ui.cfg_hooks_info_desc') }}</p>
                                </div>
                            </div>

                            {{-- beforeCreate --}}
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <label class="cfg-label mb-0">{{ __('ptah::ui.cfg_hooks_before_create') }}</label>
                                    <span class="text-[10px] text-slate-500 font-mono bg-slate-100 px-1.5 py-0.5 rounded">function(&$data)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mb-2">{{ __('ptah::ui.cfg_hooks_before_create_desc') }}</p>
                                <textarea wire:model="hookBeforeCreate" rows="6"
                                    title="{{ __('ptah::ui.cfg_tip_hooks_before_create') }}"
                                    placeholder="{{ __('ptah::ui.cfg_hooks_example_syntax') }}&#10;&#10;// {{ __('ptah::ui.cfg_hooks_example_inline') }}&#10;merge(data, {'status': 'pending', 'uuid': uuid()})&#10;&#10;// {{ __('ptah::ui.cfg_hooks_example_class') }}&#10;@ProductHooks::beforeCreate&#10;@App\CrudHooks\ProductHooks"
                                    class="w-full font-mono text-[11px] cfg-input" style="resize: vertical;"></textarea>
                            </div>

                            {{-- afterCreate --}}
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <label class="cfg-label mb-0">{{ __('ptah::ui.cfg_hooks_after_create') }}</label>
                                    <span class="text-[10px] text-slate-500 font-mono bg-slate-100 px-1.5 py-0.5 rounded">function($record)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mb-2">{{ __('ptah::ui.cfg_hooks_after_create_desc') }}</p>
                                <textarea wire:model="hookAfterCreate" rows="6"
                                    title="{{ __('ptah::ui.cfg_tip_hooks_after_create') }}"
                                    placeholder="{{ __('ptah::ui.cfg_hooks_example_class') }}&#10;@ProductHooks::afterCreate&#10;@App\CrudHooks\ProductHooks@afterCreate&#10;&#10;// {{ __('ptah::ui.cfg_hooks_after_create_desc') }}"
                                    class="w-full font-mono text-[11px] cfg-input" style="resize: vertical;"></textarea>
                            </div>

                            {{-- beforeUpdate --}}
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <label class="cfg-label mb-0">{{ __('ptah::ui.cfg_hooks_before_update') }}</label>
                                    <span class="text-[10px] text-slate-500 font-mono bg-slate-100 px-1.5 py-0.5 rounded">function(&$data, $record)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mb-2">{{ __('ptah::ui.cfg_hooks_before_update_desc') }}</p>
                                <textarea wire:model="hookBeforeUpdate" rows="6"
                                    title="{{ __('ptah::ui.cfg_tip_hooks_before_update') }}"
                                    placeholder="{{ __('ptah::ui.cfg_hooks_example_syntax') }}&#10;&#10;// {{ __('ptah::ui.cfg_hooks_example_inline') }}&#10;merge(data, {'published_at': now()})&#10;&#10;// {{ __('ptah::ui.cfg_hooks_example_class') }}&#10;@ProductHooks::beforeUpdate&#10;@App\CrudHooks\ProductHooks"
                                    class="w-full font-mono text-[11px] cfg-input" style="resize: vertical;"></textarea>
                            </div>

                            {{-- afterUpdate --}}
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <label class="cfg-label mb-0">{{ __('ptah::ui.cfg_hooks_after_update') }}</label>
                                    <span class="text-[10px] text-slate-500 font-mono bg-slate-100 px-1.5 py-0.5 rounded">function($record)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mb-2">{{ __('ptah::ui.cfg_hooks_after_update_desc') }}</p>
                                <textarea wire:model="hookAfterUpdate" rows="6"
                                    title="{{ __('ptah::ui.cfg_tip_hooks_after_update') }}"
                                    placeholder="{{ __('ptah::ui.cfg_hooks_example_class') }}&#10;@ProductHooks::afterUpdate&#10;@App\CrudHooks\ProductHooks@afterUpdate&#10;&#10;// {{ __('ptah::ui.cfg_hooks_after_update_desc') }}"
                                    class="w-full font-mono text-[11px] cfg-input" style="resize: vertical;"></textarea>
                            </div>

                            {{-- beforeDelete --}}
                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <label class="cfg-label mb-0">{{ __('ptah::ui.cfg_hooks_before_delete') }}</label>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded ptah-c-muted" style="background: var(--ptah-surface-sunken)">function($record)</span>
                                </div>
                                <p class="text-[11px] ptah-c-muted mb-2">{{ __('ptah::ui.cfg_hooks_before_delete_desc') }}</p>
                                <textarea wire:model="hookBeforeDelete" rows="4"
                                    title="{{ __('ptah::ui.cfg_tip_hooks_before_delete') }}"
                                    placeholder="{{ __('ptah::ui.cfg_hooks_example_class') }}&#10;@BrandHooks::beforeDelete"
                                    class="w-full font-mono text-[11px] cfg-input" style="resize: vertical;"></textarea>
                            </div>

                            <div>
                                <div class="flex items-center gap-2 mb-2">
                                    <label class="cfg-label mb-0">{{ __('ptah::ui.cfg_hooks_after_delete') }}</label>
                                    <span class="text-[10px] font-mono px-1.5 py-0.5 rounded ptah-c-muted" style="background: var(--ptah-surface-sunken)">function($record)</span>
                                </div>
                                <p class="text-[11px] ptah-c-muted mb-2">{{ __('ptah::ui.cfg_hooks_after_delete_desc') }}</p>
                                <textarea wire:model="hookAfterDelete" rows="4"
                                    title="{{ __('ptah::ui.cfg_tip_hooks_after_delete') }}"
                                    placeholder="{{ __('ptah::ui.cfg_hooks_example_class') }}&#10;@BrandHooks::afterDelete"
                                    class="w-full font-mono text-[11px] cfg-input" style="resize: vertical;"></textarea>
                            </div>

                            <div class="flex items-start gap-3 p-4 bg-yellow-50 border border-yellow-200 rounded-md">
                                <svg class="w-5 h-5 text-yellow-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <div class="text-xs text-yellow-800">
                                    <p class="font-semibold mb-1">{{ __('ptah::ui.cfg_hooks_warning_title') }}</p>
                                    <p class="text-yellow-700">{{ __('ptah::ui.cfg_hooks_warning_desc') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- ═══════════════════════════════════════════════════ --}}
                    {{-- TAB: NOTIFICAÇÕES ─────────────────────────────────── --}}
                    {{-- ═══════════════════════════════════════════════════ --}}
                    <div x-show="tab === 'notifications'" class="p-6 space-y-5">
                        @if (! config('ptah.notifications.enabled'))
                        {{-- Module off: the tab stays visible with a step-by-step card instead of
                             hiding — a dev configuring this CRUD must still discover the feature. --}}
                        <div class="p-5 space-y-3 bg-white border shadow-sm rounded-md border-slate-200">
                            <h3 class="pb-2 text-sm font-semibold border-b text-slate-700 border-slate-100">
                                {{ __('ptah::ui.cfg_notif_off_title') }}</h3>
                            <p class="text-xs text-slate-400">{{ __('ptah::ui.cfg_notif_off_desc') }}</p>
                            <ol class="pl-1 space-y-2 text-[11px] text-slate-600 list-decimal list-inside">
                                <li>{!! __('ptah::ui.cfg_notif_off_step_env') !!}</li>
                                <li>{!! __('ptah::ui.cfg_notif_off_step_publish') !!}</li>
                                <li>{!! __('ptah::ui.cfg_notif_off_step_migrate') !!}</li>
                            </ol>
                        </div>
                        @else

                        {{-- ── Aviso: model sem a trait ─────────────────── --}}
                        @if($this->notificationTraitMissing())
                        <div class="flex items-start gap-3 p-4 border rounded-md border-amber-200 bg-amber-50">
                            <svg class="w-5 h-5 shrink-0 mt-0.5 cfg-ink-warn" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <p class="text-xs text-amber-800">{{ __('ptah::ui.cfg_notif_trait_missing', ['trait' =>
                                'SendsCrudNotifications']) }}</p>
                        </div>
                        @endif

                        {{-- ── Regras configuradas ──────────────────────── --}}
                        @forelse ($notificationRules as $ni => $rule)
                        <div class="overflow-hidden bg-white border shadow-sm rounded-md border-slate-200">
                            <div class="flex flex-wrap items-start justify-between gap-3 px-5 py-4">
                                <div class="flex flex-wrap items-center min-w-0 gap-2">
                                    <span class="tag bg-primary-light text-primary uppercase">{{ $rule['event'] ?? ''
                                        }}</span>
                                    <span class="tag">{{ $rule['audience'] ?? '' }}{{ !empty($rule['audienceValue']) ?
                                        ': '.$rule['audienceValue'] : '' }}</span>
                                    <span class="text-sm font-semibold truncate text-slate-800">{{ $rule['title'] ?? ''
                                        }}</span>
                                </div>
                                <div class="flex items-center gap-2 ml-4 shrink-0">
                                    <button wire:click="editNotificationRule({{ $ni }})"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-primary transition-colors border border-primary rounded-md hover:bg-primary-light">
                                        <i class="bx bx-edit-alt"></i> {{ __('ptah::ui.cfg_notif_edit_btn') }}
                                    </button>
                                    <button wire:click="removeNotificationRule({{ $ni }})"
                                        wire:confirm="{{ __('ptah::ui.cfg_notif_remove_confirm') }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-medium text-red-600 transition-colors border border-red-200 rounded-md hover:bg-red-50">
                                        <i class="bx bx-trash"></i> {{ __('ptah::ui.cfg_notif_remove_btn') }}
                                    </button>
                                </div>
                            </div>
                            @if(!empty($rule['body']))
                            <div class="px-5 pb-4 text-[11px] text-slate-500">{{ $rule['body'] }}</div>
                            @endif
                        </div>
                        @empty
                        <div
                            class="flex flex-col items-center justify-center py-12 text-center border-2 border-dashed rounded-md border-slate-200">
                            <svg class="w-10 h-10 mb-3 text-slate-300" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                    d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <p class="text-sm font-medium text-slate-400">{{ __('ptah::ui.cfg_notif_empty') }}</p>
                            <p class="mt-1 text-xs text-slate-300">{{ __('ptah::ui.cfg_notif_empty_hint') }}</p>
                        </div>
                        @endforelse

                        {{-- ── Formulário: nova / editar regra ──────────── --}}
                        <div class="p-5 space-y-4 bg-white border shadow-sm rounded-md border-slate-200">
                            @if($editingNotificationIndex >= 0)
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-primary-light text-primary uppercase tracking-wider">{{
                                __('ptah::ui.cfg_notif_form_editing') }}</span>
                            @else
                            <h3 class="text-sm font-semibold text-slate-700">{{ __('ptah::ui.cfg_notif_form_new') }}
                            </h3>
                            @endif

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_notif_event_label') }}</label>
                                    <select wire:model="formDataNotification.event"
                                        title="{{ __('ptah::ui.cfg_tip_notif_event') }}" class="cfg-input">
                                        <option value="created">{{ __('ptah::ui.cfg_notif_event_created') }}</option>
                                        <option value="updated">{{ __('ptah::ui.cfg_notif_event_updated') }}</option>
                                        <option value="deleted">{{ __('ptah::ui.cfg_notif_event_deleted') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_notif_type_label') }}</label>
                                    <select wire:model="formDataNotification.type"
                                        title="{{ __('ptah::ui.cfg_tip_notif_type') }}" class="cfg-input">
                                        <option value="info">{{ __('ptah::ui.cfg_notif_type_info') }}</option>
                                        <option value="success">{{ __('ptah::ui.cfg_notif_type_success') }}</option>
                                        <option value="warning">{{ __('ptah::ui.cfg_notif_type_warning') }}</option>
                                        <option value="danger">{{ __('ptah::ui.cfg_notif_type_danger') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_notif_audience_label') }}</label>
                                    <select wire:model.live="formDataNotification.audience"
                                        title="{{ __('ptah::ui.cfg_tip_notif_audience') }}" class="cfg-input">
                                        <option value="user">{{ __('ptah::ui.cfg_notif_audience_user') }}</option>
                                        <option value="role">{{ __('ptah::ui.cfg_notif_audience_role') }}</option>
                                        <option value="staff">{{ __('ptah::ui.cfg_notif_audience_staff') }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="cfg-label">
                                        {{ __('ptah::ui.cfg_notif_audience_value_label') }}
                                        <span class="font-normal text-slate-400">({{
                                            __('ptah::ui.cfg_notif_audience_count', ['count' =>
                                            $this->notificationAudienceCount()]) }})</span>
                                    </label>
                                    <input type="text" wire:model.live="formDataNotification.audienceValue"
                                        @if(($formDataNotification['audience'] ?? 'user' )==='staff' ) disabled
                                        @endif
                                        title="{{ __('ptah::ui.cfg_tip_notif_audience_value') }}"
                                        placeholder="{{ __('ptah::ui.cfg_notif_audience_value_placeholder') }}"
                                        class="cfg-input" />
                                </div>
                            </div>

                            <div>
                                <label class="cfg-label">{{ __('ptah::ui.cfg_notif_title_label') }}</label>
                                <input type="text" wire:model="formDataNotification.title" maxlength="180"
                                    title="{{ __('ptah::ui.cfg_tip_notif_title') }}"
                                    class="cfg-input" />
                            </div>

                            <div>
                                <label class="cfg-label">{{ __('ptah::ui.cfg_notif_body_label') }}</label>
                                <textarea wire:model="formDataNotification.body" rows="3"
                                    title="{{ __('ptah::ui.cfg_tip_notif_body') }}"
                                    class="w-full px-3 py-2 text-xs bg-white border rounded-md resize-y border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-transparent"></textarea>
                            </div>

                            <div>
                                <p class="text-[11px] text-slate-400 mb-1.5">{{
                                    __('ptah::ui.cfg_notif_placeholders_hint') }}</p>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach($this->notificationPlaceholderOptions() as $placeholder)
                                    <span class="font-mono tag">%{{ $placeholder }}%</span>
                                    @endforeach
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_notif_url_label') }}</label>
                                    <input type="text" wire:model="formDataNotification.url"
                                        title="{{ __('ptah::ui.cfg_tip_notif_url') }}"
                                        class="font-mono cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_notif_action_label_label') }}</label>
                                    <input type="text" wire:model="formDataNotification.actionLabel"
                                        title="{{ __('ptah::ui.cfg_tip_notif_action_label') }}"
                                        class="cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_notif_category_label') }}</label>
                                    <input type="text" wire:model="formDataNotification.category"
                                        title="{{ __('ptah::ui.cfg_tip_notif_category') }}"
                                        class="cfg-input" />
                                </div>
                                <div>
                                    <label class="cfg-label">{{ __('ptah::ui.cfg_notif_icon_label') }}</label>
                                    <input type="text" wire:model="formDataNotification.icon" title="{{ __('ptah::ui.cfg_tip_notif_icon') }}" class="cfg-input" />
                                </div>
                            </div>

                            <label
                                class="flex items-center gap-3 p-3 transition-colors border rounded-md cursor-pointer border-slate-200 hover:bg-slate-50">
                                <input type="checkbox" wire:model="formDataNotification.notifySelf"
                                    title="{{ __('ptah::ui.cfg_tip_notif_notify_self') }}"
                                    class="w-4 h-4 text-primary rounded border-slate-300" />
                                <div>
                                    <span class="text-sm font-medium text-slate-700">{{
                                        __('ptah::ui.cfg_notif_notify_self_label') }}</span>
                                    <p class="text-[11px] text-slate-400">{{
                                        __('ptah::ui.cfg_notif_notify_self_hint') }}</p>
                                </div>
                            </label>

                            <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
                                @if($editingNotificationIndex >= 0)
                                <button wire:click="cancelEditNotificationRule"
                                    class="px-4 py-2 text-xs font-medium transition-colors border rounded-md text-slate-600 border-slate-300 hover:bg-slate-50">
                                    {{ __('ptah::ui.cfg_notif_cancel_edit') }}
                                </button>
                                <button wire:click="addNotificationRule"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light">
                                    <i class="bx bx-check"></i> {{ __('ptah::ui.cfg_notif_btn_update') }}
                                </button>
                                @else
                                <button wire:click="addNotificationRule"
                                    class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md hover:bg-primary-light">
                                    {{ __('ptah::ui.cfg_notif_btn_add') }}
                                </button>
                                @endif
                            </div>
                        </div>
                        @endif
                    </div>

                </div>{{-- /scroll area --}}

                {{-- ── Footer ────────────────────────────────────────────── --}}
                <div
                    class="flex items-center justify-between gap-3 py-4 bg-white border-t px-7 border-slate-100 shrink-0">
                    <p class="text-xs text-slate-400">
                        {{ count($formEditFields) }} {{ __('ptah::ui.cfg_footer_unit_cols') }} · {{
                        count($customFilters) }} {{ __('ptah::ui.cfg_footer_unit_filters') }} · {{
                        count($conditionStyles) }} {{ __('ptah::ui.cfg_footer_unit_styles') }}
                    </p>
                    <div class="flex gap-3">
                        <button type="button" wire:click="previewForm"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold transition-colors bg-white border rounded-md text-primary border-primary/30 hover:bg-primary/5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                            {{ __('ptah::ui.cfg_preview_btn') }}
                        </button>
                        <button @click="$wire.showModal = false; $wire.closeModal()"
                            class="px-4 py-2 text-xs font-semibold transition-colors bg-white border rounded-md text-slate-600 border-slate-300 hover:bg-slate-50">
                            {{ __('ptah::ui.cfg_footer_cancel') }}
                        </button>
                        <button wire:click="save" wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-5 py-2 text-xs font-semibold text-white transition-colors bg-primary rounded-md shadow-sm hover:bg-primary-light disabled:opacity-60">
                            <span wire:loading wire:target="save"
                                class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                            <svg wire:loading.remove wire:target="save" class="w-3.5 h-3.5" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            {{ __('ptah::ui.cfg_footer_save') }}
                        </button>
                    </div>
                </div>
            </div>{{-- /content --}}
        </div>{{-- /shell --}}

        {{-- Inert form preview overlay (sits above the config modal) --}}
        @include('ptah::livewire.base-crud.partials._config-form-preview')
    </div>{{-- /fixed --}}
    @endteleport

    @once
    {{-- data-navigate-once: com navegacao SPA, nao baixar/rodar a biblioteca de
         novo a cada tela de CRUD (window.Sortable sobrevive a troca). --}}
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.3/Sortable.min.js" defer data-navigate-once></script>
    {{-- .cfg-label/.cfg-input/.cfg-input-sm/.tag moved to resources/css/ptah-components.css,
         scoped under .ptah-cfg and following the user's theme + dark mode (Onda 4 Parte A). --}}

    <script>
        function crudConfigApp(fields, filters, styles) {
    return {
        tab: 'cols',
        fields: fields,

        init() {
            this.initSortable();
        },

        initSortable(attempt = 0) {
            const el = document.getElementById('cols-sortable');
            if (!el || el.__ptahSortable) return;
            {{-- Navegacao SPA: a primeira tela com o editor alcancada sem recarga
                 injeta o Sortable de novo, e um <script src> injetado carrega
                 assincrono — pode chegar depois deste init. Espera um pouco. --}}
            if (typeof Sortable === 'undefined') {
                if (attempt < 50) setTimeout(() => this.initSortable(attempt + 1), 100);
                return;
            }
            {{-- init() roda duas vezes (Alpine chama init() sozinho e o x-init
                 chama de novo): sem a marca, duas instancias no mesmo tbody. --}}
            el.__ptahSortable = true;

            Sortable.create(el, {
                animation: 150,
                handle: 'td:first-child',
                ghostClass: 'bg-primary-light',
                onEnd: (evt) => {
                    // Monta a nova ordem de índices com base nos data-index
                    const rows = Array.from(el.querySelectorAll('tr[data-index]'));
                    const newOrder = rows.map(r => parseInt(r.getAttribute('data-index')));
                    this.$wire.reorderFields(newOrder);
                }
            });
        }
    }
}
    </script>
    @endonce
</div>
