{{--
    forge-sidebar — Ptah Forge
    Props:
      - appName: string
      - logoUrl: string
      - items  : array de menu items (sobreescreve config ptah.forge.sidebar_items)
                 ['label', 'url', 'icon', 'match', 'children'?]
    Comportamentos:
      - Collapse/expand no desktop (icon-only) — estado persistido em localStorage (ptah_sidebar_collapsed)
      - Dark mode via classe .ptah-dark no ancestral (forge-dashboard-layout)
      - Mobile: overlay + deslize lateral via evento 'toggle-sidebar'
      - Ícones: classes CSS Boxicons (bx bx-home, bx bxs-gear…) ou FontAwesome (fas fa-user, fab fa-…)
      - driver=database: inicia com Dashboard fixo; grupos rendem como acordeon Alpine
--}}
@props([
    'appName' => config('app.name', 'Ptah'),
    'logoUrl' => null,
    'logoDarkUrl' => null,
    'items'   => null,
    // A acao do "Sair" do rodape (1.46.2). Sem ela, o logout do modulo auth do
    // ptah — errado numa tela de OUTRA identidade (o portal do cliente, outro
    // guard): o cliente era deslogado e jogado no login do painel.
    'logoutAction' => null,
])

@php
    // A resolucao do menu — cadeia de prioridade, Dashboard fixo do driver de
    // banco, fallback de demonstracao — mora em MenuResolver, e nao mais aqui.
    // Ela ganhou consumidores: o atalho de busca abaixo e a tool `find_menu`,
    // que diz a IA onde cada tela fica. Um assistente que responde "Cotacao
    // esta em Compras" enquanto a sidebar diz outra coisa e pior que um
    // assistente que nao sabe responder — a pessoa segue a instrucao, nao acha
    // a tela, e para de confiar nos dois. Uma segunda implementacao de "o que e
    // o menu" e exatamente como isso acontece.
    // O menu na ordem do usuario logado, com os favoritos dele (1.65.0). O
    // atalho de busca abaixo continua lendo o menu de todos (flatLinks).
    $mpPersonal = \Ptah\Support\MenuResolver::personal($items);
    $menuItems = $mpPersonal['tree'];
    $mpOn = $mpPersonal['personal'];

    // Os LINKS achatados, com a trilha que leva a cada um. Subproduto da arvore
    // que esta sendo renderizada de qualquer forma, entao o atalho nao custa
    // consulta nenhuma.
    $menuFlat = \Ptah\Support\MenuResolver::flatLinks($items);

    // Quando o atalho aparece.
    //
    // NAO quando ha scroll: scroll depende da altura da janela, e o campo
    // apareceria e desapareceria ao redimensionar. Mas o primeiro limite que
    // escolhi — 12 links — era arbitrario E silencioso: diminuir a janela
    // esperando o campo aparecer nao funcionava, e nada dizia por que. Um app
    // com 8 links nunca o veria, e foi exatamente isso que aconteceu.
    //
    // Duas razoes, entao, e o ANINHAMENTO e a mais forte: uma tela dentro de um
    // grupo fechado nao esta visivel para quem varre o menu com o olho, por
    // poucas que sejam. E exatamente ai que digitar ganha, e nao depende de
    // quantidade nenhuma.
    $menuJumpMin = (int) config('ptah.forge.sidebar_jump_min_items', 8);
    $menuIsNested = false;

    foreach ($menuFlat as $flatLink) {
        if (count($flatLink['breadcrumb']) > 1) {
            $menuIsNested = true;
            break;
        }
    }

    // O piso de 3 evita o campo num menu de demonstracao onde ele seria enfeite.
    $showMenuJump = config('ptah.forge.sidebar_jump', true)
        && count($menuFlat) >= 3
        && (count($menuFlat) >= max(2, $menuJumpMin) || $menuIsNested);

    // Navegacao SPA (ptah.forge.spa_navigation). Desligada, nada abaixo muda
    // um byte do HTML. Ligada, a sidebar e RE-RENDERIZADA a cada pagina (nao
    // @persist — ver partials/spa-navigation) e o que o re-render perderia vem
    // de window.ptahSpa: o hover-expandido e os grupos que a pessoa abriu.
    $ptahSpa = \Ptah\Support\SpaNavigation::enabled();
    $spaHovered = $ptahSpa ? '!!(window.ptahSpa && window.ptahSpa.hovered)' : 'false';
    if ($ptahSpa) {
        // O atalho navega por JS: cada link leva a decisao junto.
        $spaOptedOut = \Ptah\Support\SpaNavigation::optedOutUrls($menuItems);
        $menuFlat = array_map(
            fn (array $l): array => $l + ['spa' => \Ptah\Support\SpaNavigation::allows($l['url'], $l['target'], ! in_array($l['url'], $spaOptedOut, true))],
            $menuFlat
        );
    }

    /**
     * Renderiza ícone: aceita classes CSS Boxicons ("bx bx-home") ou FontAwesome ("fas fa-user").
     * Ícones desconhecidos ou vazios fazem fallback para bx bx-circle.
     */
    // O que o modo organizar precisa no cliente: cada link pela chave, a
    // camada salva, a rota e as palavras.
    $mpCfg = ['url' => null, 'csrf' => '', 'links' => (object) [], 'layer' => null, 'words' => (object) []];
    if ($mpOn) {
        $mpLinks = [];
        foreach (\Ptah\Support\PersonalMenu::links($menuItems) as $mpKey => $mpNode) {
            $mpUrl = \Ptah\Support\SafeUrl::sanitize($mpNode['url'] ?? '#');
            $mpTarget = $mpNode['target'] ?? '_self';
            $mpLinks[$mpKey] = [
                'label' => (string) ($mpNode['label'] ?? ($mpNode['text'] ?? '')),
                'url' => $mpUrl,
                'icon' => trim((string) ($mpNode['icon'] ?? '')) !== '' ? (string) $mpNode['icon'] : 'bx bx-circle',
                'target' => $mpTarget,
                'spa' => $ptahSpa && \Ptah\Support\SpaNavigation::allows($mpUrl, $mpTarget, ! \Ptah\Support\SpaNavigation::optsOut($mpNode)),
            ];
        }
        $mpCfg = [
            'url' => route('ptah.menu.personal', absolute: false),
            'csrf' => csrf_token(),
            'links' => (object) $mpLinks,
            'layer' => \Ptah\Support\PersonalMenu::layer(),
            'words' => [
                'hint' => __('ptah::ui.menu_personal_hint'),
                'saved' => __('ptah::ui.menu_personal_saved'),
                'failed' => __('ptah::ui.menu_personal_failed'),
                'new_folder' => __('ptah::ui.menu_personal_new_folder'),
                'pin' => __('ptah::ui.menu_personal_pin'),
                'unpin' => __('ptah::ui.menu_personal_unpin'),
                'drag' => __('ptah::ui.menu_personal_drag'),
                'move_folder' => __('ptah::ui.menu_personal_move_folder'),
                'delete_folder' => __('ptah::ui.menu_personal_delete_folder'),
            ],
        ];
    }

    $renderIcon = function(string $icon): string {
        $cls = (trim($icon) !== '') ? e($icon) : 'bx bx-circle';
        return '<i class="' . $cls . ' text-xl leading-none w-5 h-5 flex-shrink-0 flex items-center justify-center"></i>';
    };
@endphp

{{-- Overlay mobile --}}
<div
    x-show="sidebarOpen"
    @click="sidebarOpen = false"
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="ptah-sidebar-overlay fixed inset-0 bg-black/50 z-30 lg:hidden"
    style="display: none;"
></div>

{{--
    Sidebar — comportamento do modo colapsado (decisao FIX 1 / Onda C):
      - iconOnly(): true quando o rótulo deve ficar FORA do fluxo (nao so opacity:0),
        ou seja, quando ninguem está passando o mouse E (tablet icon-only, ou desktop
        colapsado). Todo texto/seta usa x-show="!iconOnly()" — display:none real, sem
        vazar largura — em vez do :style anterior (max-width:0 ainda somava ao gap).
      - Grupo (menuGroup) colapsado: clicar no ícone expande a sidebar (persistindo
        ptah_sidebar_collapsed) E abre o grupo, em vez de um flyout separado — mais
        simples e previsível, e cobre o caso sem hover (touch) em que o preview por
        hover nunca chega a acontecer.
      - A sublista do grupo (x-show="open && !iconOnly()") só é desenhada quando o
        rótulo está visível: era o trilho (border-l/ml-3/pl-3) aparecendo estreito e
        desalinhado dentro dos 4rem da trilha só-ícones.
--}}
<aside
    x-data="{
        hovered: {!! $spaHovered !!},
        peek: false,
        isMd: window.innerWidth >= 768,
        isLg: window.innerWidth >= 1024,
        iconOnly() {
            /* peek: expansao temporaria em tablet (md sem hover confiavel) — o ramo
               tablet ignorava qualquer intencao do usuario e o clique no grupo nao
               tinha efeito visivel (achado de revisao, Onda C). */
            /* sidebarOpen no tablet: o hamburguer abre a trilha por inteiro (1.44.1) —
               antes so escurecia a tela, e ela seguia estreita ate o mouse passar. */
            return !this.hovered && !this.peek && !(this.sidebarOpen && !this.isLg)
                && ((!this.isLg && this.isMd) || (this.isLg && this.sidebarCollapsed));
        }
    }"
    @mouseenter="hovered = true"
    @mouseleave="hovered = false"
    @resize.window="isMd = window.innerWidth >= 768; isLg = window.innerWidth >= 1024"
    :class="{
        'translate-x-0':     sidebarOpen,
        '-translate-x-full': !sidebarOpen,
    }"
    :style="isLg ? { width: (sidebarCollapsed && !hovered) ? '4rem' : '16rem' } : (isMd && (peek || sidebarOpen) ? { width: '16rem' } : {})"
    @click.outside="peek = false"
    class="ptah-sidebar fixed inset-y-0 left-0 z-40 w-64 border-r flex flex-col overflow-hidden
           transition-all duration-300 ease-in-out
           md:translate-x-0 md:w-16 md:hover:w-64 lg:translate-x-0"
    @toggle-sidebar.window="sidebarOpen = !sidebarOpen"
>
    {{-- Logo --}}
    <div
        :class="iconOnly() ? 'justify-center' : ''"
        class="ptah-sidebar-logo-wrapper h-16 flex items-center gap-3 px-4 border-b flex-shrink-0">
        @php
            // A prop vence; sem ela, o logo do config (ptah.brand).
            $ptahLogo = $logoUrl ?: \Ptah\Support\Brand::logo();
            $ptahLogoDark = $logoUrl ? $logoDarkUrl : \Ptah\Support\Brand::logoDark();
        @endphp
        <div class="w-8 h-8 rounded-lg {{ $ptahLogo ? '' : 'bg-primary' }} flex items-center justify-center flex-shrink-0">
            @if($ptahLogo)
                @include('ptah::partials.brand-logo', ['logoSrc' => $ptahLogo, 'logoDarkSrc' => $ptahLogoDark, 'logoAlt' => $appName, 'logoClass' => 'h-8 w-8 object-contain'])
            @else
                <span class="text-white font-bold text-sm">
                    {{ mb_strtoupper(mb_substr($appName, 0, 1)) }}
                </span>
            @endif
        </div>
        <span
            x-show="!iconOnly()"
            class="ptah-sidebar-app-name font-bold text-base whitespace-nowrap">
            {{ $appName }}
        </span>
    </div>

    {{-- ─── Atalho: digite e vá direto ───────────────────────────────────
         Posicao: TOPO, entre o logo e a nav, e isso foi decidido, nao herdado.
         Tres razoes:

           1. A parte de baixo ja e do Sair. Encostar uma busca — acao
              frequente — em cima de um sair — acao rara e cuidadosa — convida
              ao clique errado.
           2. O caso de uso e menu longo, que rola. No topo o campo fica sempre
              visivel e a nav rola por baixo dele; dentro da area que rola ele
              sumiria justo quando e necessario.
           3. Controle que filtra uma lista vem ANTES da lista.

         Custa ~44px de altura da nav, menos que empurrar o Sair.

         Filtragem no CLIENTE, de proposito. O SearchDropdown do pacote consulta
         Eloquent a cada tecla; aqui os dados ja estao nesta pagina — foi a
         propria sidebar que os renderizou. Um round-trip por tecla para
         procurar o que ja esta na memoria do navegador seria mais lento e mais
         caro sem nada em troca.
    --}}
    @if($showMenuJump)
    <div
        x-data="{
            q: '',
            hi: -1,
            items: @js($menuFlat),

            /* Mesma dobra do MenuResolver::fold — minusculas sem acento, para
               'cotacao' achar 'Cotação'. As duas pontas tem de concordar: esta
               busca e a da tool `find_menu` que a IA usa. */
            fold(v) {
                return (v || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
            },

            get results() {
                const words = this.fold(this.q).split(/\s+/).filter(w => w !== '');
                if (words.length === 0) return [];

                /* Palavra por palavra, em qualquer ordem: 'cotacao compras' acha
                   'Compras > Cotação' mesmo sem essa ordem na trilha. */
                return this.items
                    .filter(it => words.every(w => it.search.includes(w)))
                    .slice(0, 12);
            },

            /* Folha primeiro, depois o caminho: voce digitou a folha, e e ela
               que o olho procura na lista. */
            trail(it) {
                return it.breadcrumb.slice(0, -1).reverse();
            },

            go(it) {
                if (!it) return;@if($ptahSpa)
                if (it.spa && window.Livewire && window.Livewire.navigate) { this.reset(); window.Livewire.navigate(it.url); return; }@endif

                if (it.target === '_blank') { window.open(it.url, '_blank'); return; }
                window.location.href = it.url;
            },

            move(delta) {
                const n = this.results.length;
                if (n === 0) return;
                this.hi = (this.hi + delta + n) % n;
            },

            reset() { this.q = ''; this.hi = -1; },
        }"
        class="ptah-sidebar-jump flex-shrink-0 border-b px-2 py-2"
    >
        {{-- Colapsada nao cabe input: vira lupa que expande e foca, o mesmo
             gesto que os grupos ja fazem hoje. --}}
        <button
            x-show="iconOnly()"
            type="button"
            @click="if (isLg) { sidebarCollapsed = false; localStorage.setItem('ptah_sidebar_collapsed', 'false'); } else { peek = true; } $nextTick(() => $refs.jump && $refs.jump.focus())"
            :title="@js(__('ptah::ui.sidebar_jump_placeholder'))"
            :aria-label="@js(__('ptah::ui.sidebar_jump_placeholder'))"
            class="ptah-sidebar-jump-icon w-full flex items-center justify-center h-9 rounded-md transition-colors"
        >
            <i class="bx bx-search text-xl leading-none"></i>
        </button>

        <div x-show="!iconOnly()" class="relative">
            <label for="ptah-sidebar-jump" class="sr-only">{{ __('ptah::ui.sidebar_jump_placeholder') }}</label>
            <i class="bx bx-search ptah-sidebar-jump-glyph pointer-events-none absolute left-2 top-1/2 -translate-y-1/2 text-base leading-none"></i>
            <input
                id="ptah-sidebar-jump"
                x-ref="jump"
                x-model="q"
                type="text"
                autocomplete="off"
                role="combobox"
                :aria-expanded="results.length > 0 ? 'true' : 'false'"
                aria-controls="ptah-sidebar-jump-list"
                placeholder="{{ __('ptah::ui.sidebar_jump_placeholder') }}"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
                @keydown.enter.prevent="go(results[hi] || results[0])"
                @keydown.escape.stop="reset()"
                @input="hi = -1"
                class="ptah-sidebar-jump-input w-full rounded-md border pl-7 pr-7 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary/40"
            >
            <button
                x-show="q !== ''"
                x-cloak
                type="button"
                @click="reset(); $refs.jump.focus()"
                class="ptah-sidebar-jump-clear absolute right-1.5 top-1/2 -translate-y-1/2 flex h-5 w-5 items-center justify-center rounded"
                :aria-label="@js(__('ptah::ui.sidebar_jump_clear'))"
                :title="@js(__('ptah::ui.sidebar_jump_clear'))"
            >
                <i class="bx bx-x text-base leading-none"></i>
            </button>

            {{-- Resultados. `absolute` sobre a nav: a lista NAO empurra o menu
                 para baixo enquanto se digita, senao o painel inteiro se mexe a
                 cada tecla. --}}
            <ul
                id="ptah-sidebar-jump-list"
                x-show="results.length > 0"
                x-cloak
                role="listbox"
                class="ptah-sidebar-jump-results absolute left-0 right-0 top-full z-50 mt-1 max-h-80 overflow-y-auto rounded-md border py-1 shadow-lg"
            >
                <template x-for="(it, i) in results" :key="it.url + i">
                    <li role="option" :aria-selected="i === hi ? 'true' : 'false'">
                        <button
                            type="button"
                            @click="go(it)"
                            @mouseenter="hi = i"
                            :class="i === hi ? 'ptah-is-hi' : ''"
                            class="ptah-sidebar-jump-item w-full px-2.5 py-1.5 text-left text-sm"
                        >
                            <span class="ptah-sidebar-jump-label block truncate font-medium" x-text="it.label"></span>
                            <span
                                x-show="trail(it).length > 0"
                                class="ptah-sidebar-jump-path block truncate text-xs"
                                x-text="trail(it).join(' · ')"
                            ></span>
                        </button>
                    </li>
                </template>
            </ul>

            {{-- Nada encontrado: dito, nao silencioso. Uma lista que nao abre
                 nao distingue "nao existe" de "quebrou". --}}
            <p
                x-show="q.trim() !== '' && results.length === 0"
                x-cloak
                class="ptah-sidebar-jump-empty absolute left-0 right-0 top-full z-50 mt-1 rounded-md border px-2.5 py-2 text-xs shadow-lg"
            >{{ __('ptah::ui.sidebar_jump_empty') }}</p>
        </div>
    </div>
    @endif

    {{-- O menu pessoal (1.65.0) envolve a nav e o rodape: o botao de organizar
         fica no rodape e o modo vale para os dois. --}}
    <div x-data="@if ($mpOn)@include('ptah::partials.menu-personal-data', ['mpCfg' => $mpCfg])@else{ mpOrg: false }@endif"
        class="ptah-mp flex-1 min-h-0 flex flex-col"
        :class="mpOrg ? 'ptah-mp-org' : ''"
        @if ($mpOn)
            @pointerdown="mpDown($event)"
            @pointermove.window="mpMove($event)"
            @pointerup.window="mpUp()"
            @pointercancel.window="mpUp()"
            @click.capture="mpClick($event)"
            @contextmenu="if ($event.target.closest('[data-mp-key], [data-mp-entry]')) $event.preventDefault()"
            @keydown="mpKey($event)"
        @endif
    >
    @if ($mpOn)
        <div class="ptah-mp-bar" x-show="mpOrg" x-cloak role="status">
            <div class="ptah-mp-bar-row">
                <span class="ptah-mp-bar-title">{{ __('ptah::ui.menu_personal_organizing') }}</span>
                <span class="ptah-mp-bar-actions">
                    <button type="button" class="ptah-mp-restore" @click="mpRestore()">{{ __('ptah::ui.menu_personal_restore') }}</button>
                    <button type="button" class="ptah-mp-done" @click="mpStop()">{{ __('ptah::ui.menu_personal_done') }}</button>
                </span>
            </div>
            <p class="ptah-mp-msg" x-text="mpMsg"></p>
        </div>
    @endif

    {{-- Nav --}}
    <nav class="flex-1 overflow-y-auto overflow-x-hidden py-4 px-2 scrollbar-none">
        @if ($mpOn)
            @include('ptah::partials.menu-personal-favorites', ['mpFavorites' => $mpPersonal['favorites'], 'renderIcon' => $renderIcon, 'ptahSpa' => $ptahSpa])
        @endif
        <ul class="space-y-1" @if ($mpOn) data-mp-list="_root" @endif>
            @foreach($menuItems as $item)
                @php
                    $itemType   = $item['type'] ?? 'menuLink';
                    $itemLabel  = $item['label'] ?? ($item['text'] ?? '');
                    $itemIcon   = $item['icon'] ?? 'bx bx-circle';
                    // Sanitizada na SAIDA e nao so na entrada: um item gravado
                    // antes da 1.34.8 pode ja carregar `javascript:`, e validar
                    // o formulario nao alcanca o que ja esta no banco.
                    $itemUrl    = \Ptah\Support\SafeUrl::sanitize($item['url'] ?? '#');
                    $itemTarget = $item['target'] ?? '_self';
                    $itemMatch  = $item['match'] ?? ltrim($itemUrl, '/');
                    $children   = $item['children'] ?? [];
                    $hasKids    = !empty($children);
                    $isActive   = $itemMatch ? (request()->is($itemMatch) || request()->is($itemMatch . '/*')) : false;
                    // Um grupo está ativo se a página estiver em qualquer nível
                    // abaixo dele, e não só nos filhos diretos (1.60.1).
                    $groupActive = $hasKids && \Ptah\Support\MenuResolver::isActiveBranch($item);
                    $mpKey = (string) ($item['ptah_key'] ?? '');
                @endphp

                {{-- ── menuGroup com filhos → acordeon Alpine ── --}}
                @if($itemType === 'menuGroup' && $hasKids)
                    <li x-data="{ open: {{ $groupActive ? 'true' : 'false' }}@if($ptahSpa) || !!(window.ptahSpa && window.ptahSpa.open.indexOf({{ \Illuminate\Support\Js::from($itemLabel) }}) !== -1)@endif }"@if($ptahSpa) data-ptah-group="{{ $itemLabel }}" @endif @if ($mpOn) data-mp-key="{{ $mpKey }}" class="relative" @endif>
                        @if ($mpOn)
                            @include('ptah::partials.menu-personal-tools', ['mpKey' => $mpKey, 'mpLabel' => $itemLabel, 'mpIsLink' => false])
                        @endif
                        {{-- Botão do grupo. Colapsada (iconOnly): expande a sidebar E abre o
                             grupo (decisão documentada no comentário acima do <aside>) em vez
                             de apenas alternar `open` — sem isso o grupo abriria escondido
                             atrás da trilha só-ícones. --}}
                        <button
                            type="button"
                            @click="if (iconOnly()) { if (isLg) { sidebarCollapsed = false; localStorage.setItem('ptah_sidebar_collapsed', 'false'); } else { peek = true; } open = true; } else { open = !open; }"
                            :title="iconOnly() ? @js($itemLabel) : null"
                            :aria-expanded="open"
                            aria-haspopup="true"
                            {{-- Colapsada, a sublista some e este botao e o UNICO vestigio do
                                 item ativo la dentro — so text-primary no icone nao se enxerga
                                 de relance (feedback do usuario, com screenshot). Com filho
                                 ativo + iconOnly, o grupo veste a mesma pilula ativa dos itens
                                 de topo. --}}
                            :class="iconOnly() ? 'justify-center{{ $groupActive ? ' ptah-nav-active bg-primary-light' : '' }}' : ''"
                            class="ptah-nav-item w-full flex items-center gap-3 px-3 py-2.5 rounded-md transition-colors duration-150
                                {{ $groupActive ? 'text-primary font-semibold' : 'hover:text-primary' }}"
                        >
                            <span class="flex-shrink-0 w-5 h-5 flex items-center justify-center">
                                {!! $renderIcon($itemIcon) !!}
                            </span>
                            <span
                                x-show="!iconOnly()"
                                class="flex-1 text-left whitespace-nowrap text-sm">
                                {{ $itemLabel }}
                            </span>
                            {{-- Seta --}}
                            <svg
                                x-show="!iconOnly()"
                                :class="open ? 'rotate-180' : ''"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                class="w-3.5 h-3.5 flex-shrink-0 transition-transform duration-200">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        {{-- Sub-itens. So desenha quando o rotulo do grupo tambem esta visivel
                             — colapsada (iconOnly), a lista fica fora do fluxo em vez de render
                             estreito com o trilho (border-l/ml-3/pl-3) cortado pelos 4rem. --}}
                        <ul x-show="{{ $mpOn ? '(open || mpOrg)' : 'open' }} && !iconOnly()" x-collapse class="mt-1 ml-3 pl-3 border-l space-y-0.5 ptah-c-sidebar_subnav" @if ($mpOn) data-mp-list="{{ $mpKey }}" @endif>
                            {{-- Filhos de um nivel qualquer (1.60.1): um filho com filhos vira
                                 subgrupo que abre e fecha, ate ptah.menu.max_depth. Com dois
                                 niveis o HTML sai igual ao de antes. --}}
                            @include('ptah::partials.sidebar-subnav', [
                                'nodes' => $children,
                                'trail' => [$itemLabel],
                                'depth' => 2,
                                'renderIcon' => $renderIcon,
                                'ptahSpa' => $ptahSpa,
                                'mpOn' => $mpOn,
                            ])
                        </ul>
                    </li>

                {{-- ── menuGroup sem filhos → label desabilitado ── --}}
                @elseif($itemType === 'menuGroup')
                    <li @if ($mpOn) data-mp-key="{{ $mpKey }}" class="relative" @endif>
                        @if ($mpOn)
                            @include('ptah::partials.menu-personal-tools', ['mpKey' => $mpKey, 'mpLabel' => $itemLabel, 'mpIsLink' => false])
                        @endif
                        <div
                            :title="iconOnly() ? @js($itemLabel) : null"
                            :class="iconOnly() ? 'justify-center' : ''"
                            class="flex items-center gap-3 px-3 py-2.5 rounded-md text-gray-400 cursor-default"
                        >
                            <span class="flex-shrink-0 w-5 h-5 flex items-center justify-center">
                                {!! $renderIcon($itemIcon) !!}
                            </span>
                            <span
                                x-show="!iconOnly()"
                                class="whitespace-nowrap text-sm italic">
                                {{ $itemLabel }}
                            </span>
                        </div>
                    </li>

                {{-- ── menuLink → link normal ── --}}
                @else
                    <li @if ($mpOn) data-mp-key="{{ $mpKey }}" class="relative" @endif>
                        @if ($mpOn)
                            @include('ptah::partials.menu-personal-tools', ['mpKey' => $mpKey, 'mpLabel' => $itemLabel, 'mpIsLink' => true])
                        @endif
                        <a
                            href="{{ $itemUrl }}"
                            target="{{ $itemTarget }}"{!! \Ptah\Support\SpaNavigation::attr($itemUrl, $itemTarget, ! \Ptah\Support\SpaNavigation::optsOut($item)) !!}
                            :title="iconOnly() ? @js($itemLabel) : null"
                            @if ($isActive) aria-current="page" @endif
                            :class="iconOnly() ? 'justify-center' : ''"
                            class="ptah-nav-item flex items-center gap-3 px-3 py-2.5 rounded-md transition-colors duration-150 relative
                                {{ $isActive
                                    ? 'ptah-nav-active bg-primary-light text-primary font-semibold'
                                    : 'hover:text-primary'
                                }}"
                        >
                            <span class="flex-shrink-0 w-5 h-5 flex items-center justify-center">
                                {!! $renderIcon($itemIcon) !!}
                            </span>
                            <span
                                x-show="!iconOnly()"
                                class="whitespace-nowrap text-sm">
                                {{ $itemLabel }}
                            </span>
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </nav>

    {{-- Logout --}}
    @php
        $logoutAction = $logoutAction ?? (config('ptah.modules.auth') && \Illuminate\Support\Facades\Route::has('ptah.auth.logout')
            ? route('ptah.auth.logout')
            : (\Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#'));
    @endphp
    <div class="ptah-sidebar-footer p-2 border-t flex-shrink-0">
        @if ($mpOn)
            {{-- A quebra antes do Sair: a seta mostra o "Organizar menu" (fechado a
                 cada carga; aberto enquanto organiza). Segurar um item continua
                 entrando no modo direto. --}}
            <div class="ptah-mp-more" x-show="!iconOnly() && !mpOrg">
                <button type="button" class="ptah-mp-more-btn"
                    @click="mpMore = !mpMore"
                    :aria-expanded="(mpMore || mpOrg) ? 'true' : 'false'"
                    aria-controls="ptah-mp-organize"
                    aria-label="{{ __('ptah::ui.menu_personal_more') }}"
                    title="{{ __('ptah::ui.menu_personal_more') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true" :class="(mpMore || mpOrg) ? 'ptah-mp-more-open' : ''"><path d="m6 15 6-6 6 6"/></svg>
                </button>
            </div>
            <button type="button" id="ptah-mp-organize"
                x-show="!iconOnly() && (mpMore || mpOrg)" x-cloak
                @click="mpOrg ? mpStop() : mpStart()"
                class="ptah-mp-organize w-full flex items-center gap-3 px-3 py-2 rounded-md transition-colors duration-150"
                :aria-pressed="mpOrg ? 'true' : 'false'"
            >
                <span class="flex-shrink-0 w-5 h-5 flex items-center justify-center">
                    <i class="bx bx-sort-alt-2 text-xl leading-none"></i>
                </span>
                <span class="whitespace-nowrap text-sm" x-text="mpOrg ? {{ \Illuminate\Support\Js::from(__('ptah::ui.menu_personal_done')) }} : {{ \Illuminate\Support\Js::from(__('ptah::ui.menu_personal_organize')) }}">{{ __('ptah::ui.menu_personal_organize') }}</span>
            </button>
        @endif
        <form method="POST" action="{{ $logoutAction }}" onsubmit="try{Object.keys(localStorage).forEach(function(k){if(k.indexOf('ptah:draft:')===0)localStorage.removeItem(k)})}catch(e){}">
            @csrf
            <button
                type="submit"
                :title="iconOnly() ? @js(__('ptah::ui.navbar_user_logout')) : null"
                :class="iconOnly() ? 'justify-center' : ''"
                class="ptah-logout-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-md transition-colors duration-150"
            >
                <span class="flex-shrink-0 w-5 h-5 flex items-center justify-center">
                    <i class="bx bx-log-out text-xl leading-none"></i>
                </span>
                <span
                    x-show="!iconOnly()"
                    class="whitespace-nowrap text-sm font-medium">
                    {{ __('ptah::ui.navbar_user_logout') }}
                </span>
            </button>
        </form>
    </div>
    </div>
</aside>
