{{--
    As ferramentas de uma linha da sidebar no modo organizar (1.65.0): a
    estrela (so link) e a alça. Fora do modo ficam com display:none, entao nao
    entram no Tab. Recebe $mpKey, $mpLabel e $mpIsLink.
--}}
<span class="ptah-mp-tools" data-mp-tool>
    @if ($mpIsLink)
        <button type="button" class="ptah-mp-star"
            :class="mpIsFav({{ \Illuminate\Support\Js::from($mpKey) }}) ? 'ptah-mp-on' : ''"
            :aria-pressed="mpIsFav({{ \Illuminate\Support\Js::from($mpKey) }}) ? 'true' : 'false'"
            :aria-label="mpW(mpIsFav({{ \Illuminate\Support\Js::from($mpKey) }}) ? 'unpin' : 'pin', {{ \Illuminate\Support\Js::from($mpLabel) }})"
            @click="mpToggle({{ \Illuminate\Support\Js::from($mpKey) }})">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3.5 2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.9l-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/></svg>
        </button>
    @endif
    <button type="button" class="ptah-mp-grip" tabindex="-1"
        aria-label="{{ __('ptah::ui.menu_personal_drag', ['label' => $mpLabel]) }}"
        @pointerdown="mpGrip($event)">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="6" r="1.4"/><circle cx="15" cy="6" r="1.4"/><circle cx="9" cy="12" r="1.4"/><circle cx="15" cy="12" r="1.4"/><circle cx="9" cy="18" r="1.4"/><circle cx="15" cy="18" r="1.4"/></svg>
    </button>
</span>
