{{--
    Favoritos da forge-sidebar (1.65.0): links fixados e pastas pessoais, no
    topo da nav.

    Duas copias do mesmo desenho. A do servidor aparece antes do Alpine subir,
    entao o menu nao pula quando a pagina carrega; quando o Alpine sobe, ela
    some (x-show="false") e a copia de dados (x-for) assume, a que o modo
    organizar edita. Recebe $mpFavorites (PersonalMenu::apply), $renderIcon e
    $ptahSpa.
--}}
@php
    $mpLinkRow = function (array $node) use ($renderIcon): string {
        $url = \Ptah\Support\SafeUrl::sanitize($node['url'] ?? '#');
        $target = $node['target'] ?? '_self';
        $match = $node['match'] ?? ltrim($url, '/');
        $active = $match ? request()->is($match) : false;

        return '<a href="'.e($url).'" target="'.e($target).'"'
            .\Ptah\Support\SpaNavigation::attr($url, $target, ! \Ptah\Support\SpaNavigation::optsOut($node))
            .($active ? ' aria-current="page"' : '')
            .' class="ptah-nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg transition-all duration-200 '
            .($active ? 'ptah-nav-active bg-primary-light text-primary font-semibold' : 'hover:text-primary').'">'
            .'<span class="flex-shrink-0 w-4 h-4 flex items-center justify-center text-sm">'.$renderIcon((string) ($node['icon'] ?? '')).'</span>'
            .'<span class="min-w-0 truncate text-sm">'.e((string) ($node['label'] ?? ($node['text'] ?? ''))).'</span></a>';
    };
@endphp

{{-- A copia do servidor: so quando ha favoritos. --}}
@if ($mpFavorites !== [])
    <div class="ptah-mp-favs" x-show="false">
        <p class="ptah-mp-section">{{ __('ptah::ui.menu_personal_favorites') }}</p>
        <ul class="space-y-0.5">
            @foreach ($mpFavorites as $fav)
                @if ($fav['type'] === 'link')
                    <li>{!! $mpLinkRow($fav['node']) !!}</li>
                @else
                    <li>
                        <span class="ptah-nav-item ptah-mp-folder-row flex items-center gap-2.5 px-3 py-2 rounded-lg">
                            <i class="bx bx-folder text-base leading-none w-4 h-4 flex items-center justify-center"></i>
                            <span class="flex-1 min-w-0 truncate text-sm">{{ $fav['name'] }}</span>
                        </span>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
@endif

{{-- A copia de dados. --}}
<div class="ptah-mp-favs" x-show="mpReady && !iconOnly() && (mpFav.length > 0 || mpOrg)" x-cloak>
    <p class="ptah-mp-section">
        <span>{{ __('ptah::ui.menu_personal_favorites') }}</span>
        <button type="button" class="ptah-mp-add" x-show="mpOrg" @click="mpAddFolder()">{{ __('ptah::ui.menu_personal_add_folder') }}</button>
    </p>
    <p class="ptah-mp-empty" x-show="mpFav.length === 0">{{ __('ptah::ui.menu_personal_favorites_empty') }}</p>
    <ul class="space-y-0.5">
        <template x-for="e in mpFav" :key="e">
            <li class="relative" :data-mp-entry="e" data-mp-fav-list="fav" :class="mpDrag && mpDrag.entry === e ? 'ptah-mp-dragging' : ''">
                {{-- Link fixado --}}
                <template x-if="e.startsWith('l:') && mpLink(e.slice(2))">
                    <div>
                        <span class="ptah-mp-tools" data-mp-tool>
                            <button type="button" class="ptah-mp-fold" x-show="Object.keys(mpFolders).length > 0" @click="mpCycle(e.slice(2), null)" :aria-label="mpW('move_folder', mpLink(e.slice(2)).label)" :title="mpW('move_folder', mpLink(e.slice(2)).label)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6.5A1.5 1.5 0 0 1 4.5 5H9l2 2.5h8.5A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5z"/></svg>
                            </button>
                            <button type="button" class="ptah-mp-star ptah-mp-on" aria-pressed="true" @click="mpToggle(e.slice(2))" :aria-label="mpW('unpin', mpLink(e.slice(2)).label)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg>
                            </button>
                            <button type="button" class="ptah-mp-grip" tabindex="-1" @pointerdown="mpGrip($event, e, 'fav')" :aria-label="mpW('drag', mpLink(e.slice(2)).label)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.4"/><circle cx="15" cy="6" r="1.4"/><circle cx="9" cy="12" r="1.4"/><circle cx="15" cy="12" r="1.4"/><circle cx="9" cy="18" r="1.4"/><circle cx="15" cy="18" r="1.4"/></svg>
                            </button>
                        </span>
                        <a :href="mpLink(e.slice(2)).url" :target="mpLink(e.slice(2)).target" @click="mpGo($event, e.slice(2))"
                            :aria-current="mpActive(e.slice(2)) ? 'page' : null"
                            class="ptah-nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg transition-all duration-200"
                            :class="mpActive(e.slice(2)) ? 'ptah-nav-active bg-primary-light text-primary font-semibold' : 'hover:text-primary'">
                            <span class="flex-shrink-0 w-4 h-4 flex items-center justify-center text-sm"><i :class="mpLink(e.slice(2)).icon" class="text-xl leading-none w-5 h-5 flex-shrink-0 flex items-center justify-center"></i></span>
                            <span class="min-w-0 truncate text-sm" x-text="mpLink(e.slice(2)).label"></span>
                        </a>
                    </div>
                </template>

                {{-- Pasta pessoal --}}
                <template x-if="e.startsWith('f:') && mpFolders[e.slice(2)]">
                    <div>
                        <span class="ptah-mp-tools" data-mp-tool>
                            <button type="button" class="ptah-mp-del" @click="mpDeleteFolder(e.slice(2))" :aria-label="mpW('delete_folder', mpFolders[e.slice(2)].name)" :title="mpW('delete_folder', mpFolders[e.slice(2)].name)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                            </button>
                            <button type="button" class="ptah-mp-grip" tabindex="-1" @pointerdown="mpGrip($event, e, 'fav')" :aria-label="mpW('drag', mpFolders[e.slice(2)].name)">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.4"/><circle cx="15" cy="6" r="1.4"/><circle cx="9" cy="12" r="1.4"/><circle cx="15" cy="12" r="1.4"/><circle cx="9" cy="18" r="1.4"/><circle cx="15" cy="18" r="1.4"/></svg>
                            </button>
                        </span>
                        <template x-if="mpEdit === e.slice(2)">
                            <div class="ptah-mp-folder-row flex items-center gap-2.5 px-3 py-1.5">
                                <i class="bx bx-folder text-base leading-none w-4 h-4 flex items-center justify-center"></i>
                                <input type="text" class="ptah-mp-folder-name" maxlength="40" :value="mpFolders[e.slice(2)].name"
                                    aria-label="{{ __('ptah::ui.menu_personal_folder_name') }}"
                                    @keydown.enter.prevent="$event.target.blur()"
                                    @keydown.escape.prevent.stop="$event.target.blur()"
                                    @blur="mpRename(e.slice(2), $event.target.value)">
                            </div>
                        </template>
                        <template x-if="mpEdit !== e.slice(2)">
                            <button type="button" class="ptah-nav-item ptah-mp-folder-row w-full flex items-center gap-2.5 px-3 py-2 rounded-lg"
                                :aria-expanded="(mpOrg || mpOpenF[e.slice(2)]) ? 'true' : 'false'"
                                @click="mpOrg ? (mpEdit = e.slice(2), $nextTick(() => { const i = mpEl.querySelector('.ptah-mp-folder-name'); if (i) { i.focus(); i.select(); } })) : (mpOpenF[e.slice(2)] = !mpOpenF[e.slice(2)])">
                                <i class="bx bx-folder text-base leading-none w-4 h-4 flex items-center justify-center"></i>
                                <span class="flex-1 min-w-0 truncate text-left text-sm" x-text="mpFolders[e.slice(2)].name"></span>
                                <svg x-show="!mpOrg" :class="mpOpenF[e.slice(2)] ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="w-3.5 h-3.5 flex-shrink-0 transition-transform duration-200"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                            </button>
                        </template>
                        <ul class="mt-0.5 ml-3 pl-3 border-l space-y-0.5 ptah-c-sidebar_subnav" x-show="mpOrg || mpOpenF[e.slice(2)]">
                            <li class="ptah-mp-empty" x-show="mpFolderItems(e.slice(2)).length === 0">{{ __('ptah::ui.menu_personal_folder_empty') }}</li>
                            <template x-for="k in mpFolderItems(e.slice(2))" :key="k">
                                <li class="relative" :data-mp-entry="'l:' + k" :data-mp-fav-list="e" :class="mpDrag && mpDrag.entry === k ? 'ptah-mp-dragging' : ''">
                                    <span class="ptah-mp-tools" data-mp-tool>
                                        <button type="button" class="ptah-mp-fold" @click="mpCycle(k, e.slice(2))" :aria-label="mpW('move_folder', mpLink(k).label)" :title="mpW('move_folder', mpLink(k).label)">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6.5A1.5 1.5 0 0 1 4.5 5H9l2 2.5h8.5A1.5 1.5 0 0 1 21 9v9.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5z"/></svg>
                                        </button>
                                        <button type="button" class="ptah-mp-grip" tabindex="-1" @pointerdown="mpGrip($event, k, e)" :aria-label="mpW('drag', mpLink(k).label)">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.4"/><circle cx="15" cy="6" r="1.4"/><circle cx="9" cy="12" r="1.4"/><circle cx="15" cy="12" r="1.4"/><circle cx="9" cy="18" r="1.4"/><circle cx="15" cy="18" r="1.4"/></svg>
                                        </button>
                                    </span>
                                    <a :href="mpLink(k).url" :target="mpLink(k).target" @click="mpGo($event, k)"
                                        :aria-current="mpActive(k) ? 'page' : null"
                                        class="ptah-nav-item flex items-center gap-2.5 px-3 py-2 rounded-lg transition-all duration-200"
                                        :class="mpActive(k) ? 'ptah-nav-active bg-primary-light text-primary font-semibold' : 'hover:text-primary'">
                                        <span class="flex-shrink-0 w-4 h-4 flex items-center justify-center text-sm"><i :class="mpLink(k).icon" class="text-xl leading-none w-5 h-5 flex-shrink-0 flex items-center justify-center"></i></span>
                                        <span class="min-w-0 truncate text-sm" x-text="mpLink(k).label"></span>
                                    </a>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </li>
        </template>
    </ul>
</div>
