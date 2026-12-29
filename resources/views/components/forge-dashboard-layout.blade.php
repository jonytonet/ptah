{{--
    forge-dashboard-layout — Ptah Forge
    Full layout component for dashboard:
      sidebar + navbar + main content
    Props:
      - appName : string
      - logoUrl : string
      - title   : string
      - logoutAction : string|null  "Sair" da sidebar e da navbar (outra identidade/guard)
      - profileUrl   : string|null  "Perfil" da navbar (outra identidade/guard)
        Automatic behaviours:
            - Dark mode based on app preference (class based)
      - Sidebar collapse/expand persisted in localStorage
    Usage:
      <x-forge-dashboard-layout>
          <x-slot:title>Dashboard</x-slot:title>
          <p>Your content here</p>
      </x-forge-dashboard-layout>
--}}
@props([
    'appName' => config('app.name', 'Ptah'),
    'logoUrl' => null,
    // Repassadas a sidebar e a navbar — uma tela de outra identidade (outro
    // guard) diz para onde vao "Sair" e "Perfil" (1.46.2).
    'logoutAction' => null,
    'profileUrl' => null,
    'title'   => null,
    'theme'   => null,
])

@php
    // Aba "Aparência" de /profile (Ptah\Livewire\Auth\ProfilePage). O banco continua
    // sendo a fonte da verdade para usuário autenticado — renderizar os 6 atributos
    // aqui (em vez de via Alpine/localStorage) é o que evita flash no F5/navegação.
    // O cookie ptah_appearance (ver AppearancePresets::queueCookie) é só fallback:
    // visitante sem sessão, ou usuário autenticado que nunca salvou preferência.
    // Nunca inverter essa ordem — ver AppearancePresets::sanitize() para o porquê
    // de tudo passar por ali antes de tocar um atributo HTML.
    //
    // Precedência final do $theme (mode claro/escuro): prop :theme do chamador >
    // banco (autenticado) > cookie > localStorage (script abaixo) > claro.
    $ptahDbTheme = auth()->check() ? \Ptah\Models\UserPreference::get(auth()->id(), 'theme') : null;
    $ptahCookieTheme = \Ptah\Support\AppearancePresets::decodeCookie(request()->cookie(\Ptah\Support\AppearancePresets::COOKIE));
    $ptahAppearance = \Ptah\Support\AppearancePresets::sanitize($ptahDbTheme ?? $ptahCookieTheme);
    $theme = $theme ?? $ptahAppearance['mode'];

    // Uma condicao, dois consumidores: o widget flutuante e a classe no <body>
    // que reserva o espaco dele no fim da listagem. Se ficassem separadas, um
    // host poderia terminar com o espaco reservado sem botao (rodape morto) ou
    // com botao sem espaco (o defeito que isto corrige).
    $ptahHasAiLauncher = auth()->check()
        && config('ptah.modules.ai_agent')
        && class_exists(\Livewire\Livewire::class);

    // Navegacao SPA (ptah.forge.spa_navigation, desligada por padrao). Tudo o
    // que ela acrescenta abaixo e condicional e colado a uma linha existente
    // (`...>@if($ptahSpa)`), para que com o modo desligado o HTML saia
    // byte a byte igual ao de antes — ver SpaNavigationLayoutTest.
    $ptahSpa = \Ptah\Support\SpaNavigation::enabled();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-ptah-light="{{ $ptahAppearance['light'] }}"
    data-ptah-dark="{{ $ptahAppearance['dark'] }}"
    data-ptah-accent="{{ $ptahAppearance['accent'] }}"
    data-ptah-text="{{ $ptahAppearance['text'] }}"
    data-ptah-density="{{ $ptahAppearance['density'] }}"
    data-ptah-modal-drag="{{ config('ptah.crud.modal_draggable', true) ? '1' : '0' }}"
    data-ptah-fontsize="{{ $ptahAppearance['fontsize'] }}"@if($ptahSpa) data-ptah-spa @endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">@if($ptahSpa)
    {{-- Ver SpaNavigation::buildId(): um deploy novo forca recarga completa. --}}
    <meta name="ptah-build" content="{{ \Ptah\Support\SpaNavigation::buildId() }}">@endif

    <title>{{ $appName }}{{ isset($title) ? ' — ' . $title : '' }}</title>

    {{--
        Tailwind CSS:
        - Se o projeto usa Vite com @tailwindcss/vite, os estilos já vêm via @vite abaixo.
        - Fallback para CDN apenas quando não há assets compilados (desenvolvimento sem build).
        Bootstrap (ptah.css.framework): no Tailwind at all — ptah's pre-compiled
        stylesheet, then the host's own Vite entries that exist. ptah.css FIRST,
        like ptah-components.css inside a Tailwind host's app.css: a host rule
        overriding a ptah token with the same selector wins by source order in
        both. Its isolation from Bootstrap does not depend on order (docs/Css.md).
    --}}
    @if(\Ptah\Support\CssFramework::isBootstrap())
        {{ \Ptah\Support\CssFramework::stylesheetTag() }}
        @if(($ptahViteEntries = \Ptah\Support\CssFramework::viteEntries()) !== [])
            @vite($ptahViteEntries)
        @endif
    @elseif(file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        colors: {
                            primary: { DEFAULT: '{{ config('ptah.theme.colors.primary', '#5b21b6') }}', light: '#dbeafe', dark: '#1e3a8a' },
                            success: { DEFAULT: '{{ config('ptah.theme.colors.success', '#10b981') }}', light: '#d1fae5', dark: '#059669' },
                            danger:  { DEFAULT: '{{ config('ptah.theme.colors.danger', '#ef4444') }}', light: '#fee2e2', dark: '#dc2626' },
                            warn:    { DEFAULT: '{{ config('ptah.theme.colors.warn', '#f59e0b') }}', light: '#fef3c7', dark: '#d97706' },
                            dark:    { DEFAULT: '{{ config('ptah.theme.colors.dark', '#1e293b') }}', light: '#f1f5f9', dark: '#0f172a' },
                        }
                    }
                }
            }
        </script>
    @endif
    {{-- Icon libraries: Boxicons + FontAwesome Free --}}
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet">
    {{-- Optional web font (1.68.0, ptah.theme.font_url = PTAH_FONT_URL): ptah forces no
         font on the host; a URL set here is linked, the host's CSS names the family. --}}
    @if (is_string($ptahFontUrl = config('ptah.theme.font_url')) && $ptahFontUrl !== '')
        <link href="{{ $ptahFontUrl }}" rel="stylesheet">
    @endif

    {{-- Brand palette from config('ptah.theme.colors') --}}
    @include('ptah::partials.theme-colors')

    {{-- BEING DISMANTLED — do not add color here. Guarded by LayoutStyleBaselineTest, which
         holds a golden fixture of all 184 declaration sites and a ceiling that only ever
         shrinks (36 hex literals / 39 rules today).

         An earlier note called the whole block un-tokenizable. That was measured and is wrong:
         only 21 rules repaint Tailwind utility classes from a distance (.text-gray-400,
         .bg-slate-50, …), which works ONLY because an inline <style> is unlayered and so beats
         @layer utilities — those must move together with the view that uses them, and a green
         fixture does NOT prove such a move is safe (the fixture records what a rule declares,
         never which rule wins). The other ~84 rules select this package's own semantic classes
         (.ptah-sidebar, .ptah-nav-item, .ptah-navbar, …), compete with nothing, and should be
         migrated to resources/css/ptah-components.css using the --ptah-* neutral tokens.

         Why it matters: a literal written here is invisible to the user's theme choice, so the
         sidebar and navbar would stay slate no matter which tone the user picks. --}}
    <style>
        /* Overlay de carregando do BaseCrud (editar, salvar...): disco na cor da superficie. */
        .ptah-busy-spin { filter: drop-shadow(0 4px 12px rgba(0, 0, 0, .18)); }
        .ptah-busy-disc { fill: var(--ptah-surface); }
        [x-cloak] { display: none !important; }
        .scrollbar-none { scrollbar-width: none; -ms-overflow-style: none; }
        .scrollbar-none::-webkit-scrollbar { display: none; }
        @keyframes wave { 0%, 100% { transform: scaleY(0.4); } 50% { transform: scaleY(1.0); } }
        .animate-wave { animation: wave 1s ease-in-out infinite; }

        /* ─── Ptah Dark Mode ─────────────────────────────────────────── */
        /* Aplicado via .ptah-dark na div raiz, detectado do SO e/ou     */
        /* sobrescrito manualmente pelo usuário via localStorage.         */

        /* ─── Page Header ──────────────────────────────────── */
        .ptah-dark .ptah-page-header h1 { color: #e2e8f0; }
        .ptah-dark .ptah-page-header p  { color: #94a3b8; }
        /* .ptah-page-header a (back button) migrado para resources/css/ptah-components.css
           (.ptah-c-phdr_back) — essa regra ficava aqui em cima na cascata e vencia por
           especificidade (0,3,1 contra 0,2,0), anulando a migracao. Ver
           tests/Fixtures/css-layout-ledger.json para a contabilidade site a site. */

        /* ─── Buttons ───────────────────────────────────────── */
        /* .ptah-btn-light / .ptah-btn-secondary migrados para resources/css/ptah-components.css
           — essas regras usavam !important e ficavam aqui em cima na cascata, vencendo
           SEMPRE a migracao (a variante light/secondary do forge-button nunca renderizava
           no escuro). Ver tests/Fixtures/css-layout-ledger.json para a contabilidade
           site a site. */

        /* Inputs/Textarea/Select migrados para resources/css/ptah-components.css
           (secao "Form fields: input / textarea / select") — la ganharam o par
           claro que faltava aqui (so o escuro existia). Ver
           tests/Fixtures/css-layout-ledger.json para a contabilidade site a site. */

        /* ─── Stat Cards ────────────────────────────────────── */
        /* Background migrado para resources/css/ptah-components.css (secao
           "forge-stat-card"), la ganhou o par claro que faltava aqui; title/
           trend-neutral tambem migraram para .ptah-c-stat_muted. Ver
           tests/Fixtures/css-layout-ledger.json para a contabilidade site a site. */

        /* ─── Modal ──────────────────────────────────────────── */
        /* .ptah-modal-panel migrado para resources/css/ptah-components.css (secao
           "Modal generico (forge-modal)") — la ganhou o par claro que faltava aqui
           (so o escuro existia). Ver tests/Fixtures/css-layout-ledger.json para a
           contabilidade site a site. */

        /* ─── Table ──────────────────────────────────────────── */
        .ptah-dark .ptah-table-wrapper input[type="search"] {
            background-color: #1e293b;
            border-color: #475569;
            color: #e2e8f0;
        }
        .ptah-dark .ptah-table-wrapper input[type="search"]::placeholder { color: #64748b; }
        /* Mobile cards */
        .ptah-dark .ptah-table-wrapper .bg-white.rounded-md {
            background-color: #1e293b;
            border-color: #334155;
        }
        .ptah-dark .ptah-table-wrapper .text-gray-500 { color: #94a3b8; }
        .ptah-dark .ptah-table-wrapper .text-dark     { color: #cbd5e1; }
        .ptah-dark .ptah-table-wrapper .text-gray-400 { color: #64748b; }
        /* Desktop table */
        .ptah-dark .ptah-table-wrapper .overflow-x-auto.rounded-md { border-color: #334155; }
        .ptah-dark .ptah-table-wrapper thead tr {
            background-color: #0f172a;
            border-color: #334155;
        }
        .ptah-dark .ptah-table-wrapper thead th { color: #94a3b8; }
        .ptah-dark .ptah-table-wrapper tbody    { background-color: #1e293b; }
        .ptah-dark .ptah-table-wrapper tbody tr { border-color: #334155; }
        .ptah-dark .ptah-table-wrapper tbody td { color: #cbd5e1; }
        .ptah-dark .ptah-table-wrapper tbody tr:hover { background-color: rgba(91,33,182,.08); }

        /* ─── Pagination ──────────────────────────────────────── */
        /* .ptah-pagination button:not(.bg-primary) migrado para resources/css/ptah-components.css
           (.ptah-c-pag_btn/_num/_icon) — essa regra tinha especificidade (0,3,1) contra
           (0,2,0) das classes novas e vencia sempre, anulando a migracao no escuro. Ver
           tests/Fixtures/css-layout-ledger.json para a contabilidade site a site. */

        /* ─── Badge light ────────────────────────────────────── */
        /* Migrado para resources/css/ptah-components.css (secao "forge-badge"),
           la ganhou o par claro que faltava aqui. Ver
           tests/Fixtures/css-layout-ledger.json para a contabilidade site a site. */

        /* ─── Alert ──────────────────────────────────────────── */
        .ptah-dark .ptah-alert-primary { background-color: rgba(91,33,182,.18); }
        .ptah-dark .ptah-alert-success { background-color: rgba(16,185,129,.15); }
        .ptah-dark .ptah-alert-danger  { background-color: rgba(239,68,68,.15); }
        .ptah-dark .ptah-alert-warn    { background-color: rgba(245,158,11,.15); }

        /* .ptah-module-toolbar / .ptah-module-table migrados para
           resources/css/ptah-components.css (secao "Module screens") — la
           ganharam o par claro que faltava aqui (so o escuro existia). Ver
           tests/Fixtures/css-layout-ledger.json para a contabilidade site a
           site. */
    </style>

    {{-- Livewire (se disponível) --}}
    @if(class_exists(\Livewire\Livewire::class))
        @livewireStyles
    @endif

    @stack('styles')

    {{-- Anti-FOUC: resolve the theme and paint the dark class BEFORE first paint.
         Mirrors the Alpine darkMode logic exactly so there is never a light flash
         on F5 / navigation. Shared with layouts/forge-auth.blade.php — see the
         partial for the full precedence rules. --}}
    @include('ptah::partials.appearance-boot')
</head>
<body{{ \Ptah\Support\CssFramework::scopeAttribute() }} class="font-sans antialiased {{ $ptahHasAiLauncher ? 'ptah-has-ai-launcher' : '' }}">@if($ptahSpa)
    {{-- Primeiro filho do <body>: roda a cada visita antes de qualquer outro script. --}}
    @include('ptah::partials.spa-navigation')@endif


    {{--
        x-data raiz:
          sidebarOpen       — mobile: sidebar aberta/fechada
          sidebarCollapsed  — desktop: sidebar colapsada (icon-only) / expandida
          darkMode          — tema escuro ativo
                Persistencia em localStorage:
                    ptah_sidebar_collapsed -> 'true'/'false'
                    ptah_dark_mode         -> 'true'/'false'

        ATENÇÃO — NUNCA use aspas duplas dentro do x-data abaixo, nem em código nem em
        comentário. O atributo é delimitado por aspas duplas, então a primeira aspa
        interna FECHA o atributo e todo o resto do script é cuspido na página como
        texto visível. Foi exatamente o que aconteceu: três ocorrências (a palavra
        "mode" num comentário, um seletor meta[name=csrf-token] e um exemplo de
        seletor de preset) despejaram o Alpine inteiro na tela. Prosa longa vem para
        cá, em comentário Blade; dentro do atributo, só aspas simples.
        Guardado por LayoutXDataQuotingTest.

        Sobre o portador do tema: <html> é o único elemento que recebe .ptah-dark/.dark
        (applyTheme mais abaixo). Isso é invariante de arquitetura, não estilo: o
        @@custom-variant dark de forge.css já cobre toda a subárvore, inclusive conteúdo
        teleportado para o body, e os atributos data-ptah-* dos presets de aparência só
        existem no <html>. Se .ptah-dark voltasse a ser aplicada no body, os presets de
        tom escuro deixariam de casar e o body herdaria os tokens do bloco .ptah-dark
        genérico — silenciosamente, sem erro. Ver ThemeCarrierTest.
    --}}
    <div
        x-data="{
            sidebarOpen: false,

            sidebarCollapsed: localStorage.getItem('ptah_sidebar_collapsed') === 'true',

            isMd: window.innerWidth >= 768,
            isLg: window.innerWidth >= 1024,

            darkMode: (function() {
                var serverTheme = @js($theme);
                if (serverTheme === 'dark' || serverTheme === 'light') {
                    localStorage.setItem('ptah_dark_mode', serverTheme === 'dark');
                    return serverTheme === 'dark';
                }
                var saved = localStorage.getItem('ptah_dark_mode');
                if (saved !== null) return saved === 'true';
                return false;
            })(),

            // Rota de persistência do modo claro/escuro — só existe quando o usuário
            // está autenticado E o módulo de auth está habilitado (mesmo gate da rota
            // /profile, ver routes/ptah-auth.php). null para visitante: toggleDark()
            // então permanece 100% localStorage, como sempre foi.
            themeModeEndpoint: @js(auth()->check() && \Illuminate\Support\Facades\Route::has('ptah.appearance.theme-mode')
                ? route('ptah.appearance.theme-mode')
                : null),

            persistThemeMode() {
                if (!this.themeModeEndpoint) return;
                var token = document.querySelector('meta[name=csrf-token]');
                fetch(this.themeModeEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': token ? token.getAttribute('content') : '',
                    },
                    body: JSON.stringify({ mode: this.darkMode ? 'dark' : 'light' }),
                    keepalive: true,
                }).catch(() => {});
            },

            applyTheme(isDark) {
                document.documentElement.classList.toggle('ptah-dark', isDark);
                document.documentElement.classList.toggle('dark', isDark);
@if(\Ptah\Support\CssFramework::isBootstrap())
                document.documentElement.setAttribute('data-bs-theme', isDark ? 'dark' : 'light');
@endif
            },

            init() {
                /* Portador do tema: ver o comentario Blade acima deste elemento. */
                this.applyTheme(this.darkMode);
                /* Atualiza breakpoints reativamente */
                this._onResize = () => { this.isMd = window.innerWidth >= 768; this.isLg = window.innerWidth >= 1024; };
                window.addEventListener('resize', this._onResize);
            },

            destroy() {
                window.removeEventListener('resize', this._onResize);
            },

            toggleDark() {
                this.darkMode = !this.darkMode;
                localStorage.setItem('ptah_dark_mode', this.darkMode);
                this.applyTheme(this.darkMode);
                this.persistThemeMode();
            },

            toggleSidebarCollapse() {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                localStorage.setItem('ptah_sidebar_collapsed', this.sidebarCollapsed);
            }
        }"
        @keydown.window.ctrl.b.prevent="toggleSidebarCollapse()"
        @keydown.window.meta.b.prevent="toggleSidebarCollapse()"
        class="min-h-screen"
    >

        {{-- Sidebar --}}
        <x-forge-sidebar :app-name="$appName" :logo-url="$logoUrl" :logout-action="$logoutAction" />

        {{-- Main content — margem reage ao estado da sidebar --}}
        <div
            :style="isLg ? { marginLeft: sidebarCollapsed ? '4rem' : '16rem' } : (isMd ? { marginLeft: '4rem' } : {})"
            class="transition-all duration-300 ml-0"
        >

            {{-- Navbar --}}
            <x-forge-navbar :app-name="$appName" :logo-url="$logoUrl" :logout-action="$logoutAction" :profile-url="$profileUrl" />

            {{-- Page --}}
            <main class="pt-16 min-h-screen">
                {{-- Somebody inside another person's account (Ptah\Support\Impersonation, 1.73.0). --}}
                @if ($impersonation = \Ptah\Support\Impersonation::current())
                    <div class="ptah-impersonation" role="status">
                        <span class="bx bx-user-voice" aria-hidden="true"></span>
                        <span>{{ __('ptah::ui.impersonate_bar', ['by' => $impersonation['name'], 'name' => $impersonation['user_name']]) }}</span>
                        <form method="POST" action="{{ \Ptah\Support\Impersonation::url('stop') }}">
                            @csrf
                            <button type="submit">{{ __('ptah::ui.impersonate_stop') }}</button>
                        </form>
                    </div>
                @endif
                <div class="p-4 md:p-6 lg:p-8">
                    {{ \Ptah\Support\CssFramework::slot($slot, $attributes) }}
                </div>
            </main>

            {{-- Pilha global de toasts: escuta `ptah-toast` no window, serve qualquer tela.
                 Navegacao SPA: @persist — um toast disparado logo antes de trocar de
                 tela (salvou e navegou) continua visivel. Seguro mesmo dentro do x-data
                 raiz: o host nao le nada do escopo da raiz, so o proprio. --}}
            @if($ptahSpa)@persist('ptah-toasts')@endif<x-forge-toast-host />@if($ptahSpa)@endpersist @endif
        </div>
    </div>

    @includeWhen(\Ptah\Support\GlobalSearch::url() !== null, 'ptah::partials.global-search')

    {{-- Notification area --}}
    <x-forge-notification />

    @if ($ptahHasAiLauncher){{-- Navegacao SPA: @persist — uma conversa aberta sobrevive a troca
         de tela (o componente Livewire segue vivo, com a requisicao em voo). Fica fora
         do x-data raiz, entao nao herda escopo que a troca deixaria para tras. --}}
        @if($ptahSpa)@persist('ptah-ai-chat')@endif<livewire:ptah-ai-chat-widget />@if($ptahSpa)@endpersist @endif
    @endif

    @if(class_exists(\Livewire\Livewire::class))
        @livewireScripts
    @endif

    @stack('scripts')
</body>
</html>
