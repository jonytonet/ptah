{{--
    forge-input — Ptah Forge
    Props:
      - label      : string (label acima do campo)
      - placeholder: string
      - type       : text | email | password | number | date | ...  (default: text)
      - state      : normal | success | danger | warn
      - iconAfter  : HTML string — rendered raw (unescaped). SECURITY: pass only
                     trusted, developer-authored markup (e.g. an <svg>). NEVER
                     pass user-controlled data here — it would enable XSS.
      - iconBefore : HTML string — rendered raw (unescaped). Same warning as iconAfter.
      - disabled   : boolean
      - loading    : boolean
      - message    : string
      - required   : boolean
      - error      : string|null  (overrides state to danger and shows message)
      - value      : the input's value (a plain form; with wire:model, Livewire sets it).
                     With `name` and no wire:model, old(name) wins over it and
                     $errors->first(name) fills `error` when not given (1.55.0).
      - name       : consumed internally (not leaked to $attributes)
--}}
@props([
    'label'       => '',
    'placeholder' => '',
    'type'        => 'text',
    'state'       => 'normal',
    'iconAfter'   => null,
    'iconBefore'  => null,
    'disabled'    => false,
    'loading'     => false,
    'message'     => '',
    'required'    => false,
    'error'       => null,
    'value'       => null,
    'name'        => null,
])

@php
    // A plain form (1.55.0): with `name` and no wire:model, old() and $errors
    // are read here — every field needed :value="old('x', …)" and
    // :error="$errors->first('x')". old() wins over `value` (Laravel's
    // old('x', $default)); an explicit `error` wins over $errors. `items[0][qty]`
    // is read as `items.0.qty`.
    $__plainField = ($name !== null && $name !== '' && $attributes->whereStartsWith('wire:model')->isEmpty())
        ? trim(str_replace(['[]', '[', ']'], ['', '.', ''], (string) $name), '.')
        : null;
    if ($__plainField !== null && $error === null && isset($errors) && $errors->has($__plainField)) {
        $error = $errors->first($__plainField);
    }
    if ($__plainField !== null && $type !== 'password' && old($__plainField) !== null) {
        $value = old($__plainField);
    }

    $resolvedState   = $error ? 'danger' : $state;
    $resolvedMessage = $error ?? $message;

    $borderClass = match($resolvedState) {
        'success' => 'border-green-400 focus:border-green-500 focus:ring-green-200',
        'danger'  => 'border-red-400 focus:border-red-500 focus:ring-red-200',
        'warn'    => 'border-yellow-400 focus:border-yellow-500 focus:ring-yellow-200',
        default   => 'border-gray-300 focus:border-primary focus:ring-primary/20',
    };
    $messageColor = match($resolvedState) {
        'success' => 'text-green-600',
        // text-red-500 measured 3.76:1 against white — below the 4.5:1 text floor.
        // .ptah-c-field_err (ptah-components.css) fixes it in both scopes.
        'danger'  => 'ptah-c-field_err',
        'warn'    => 'text-yellow-600',
        default   => 'text-gray-400',
    };
    $disabledClass  = $disabled ? 'opacity-50 cursor-not-allowed' : '';
    $paddingLeft    = $iconBefore ? 'pl-9' : 'pl-3';
    $isPassword     = $type === 'password';
    $paddingRight   = ($iconAfter || $loading || $isPassword) ? 'pr-9' : 'pr-3';

    // Morph-stable id: o DOM-diff do Livewire usa `el.id` como chave quando não há
    // wire:id/wire:key, então um id aleatório por render faz o morph REMOVER e
    // recriar o input — perdendo o foco durante a digitação com wire:model.live.
    // Só inputs COM label precisam de id (para o <label for>), e ele é derivado da
    // identidade do campo, portanto igual em todo render.
    $wireModel = collect($attributes->whereStartsWith('wire:model')->getAttributes())->first() ?? '';
    $inputId   = $attributes->get('id')
        ?: ($label !== ''
            ? 'forge-input-'.substr(md5($label.'|'.($name ?? '').'|'.$type.'|'.$wireModel), 0, 12)
            : null);

    // Same morph-stable derivation as $inputId (own prefix, so the two ids never
    // collide) — deterministic across renders, which is what lets aria-describedby
    // keep pointing at the right <p> instead of a stale/regenerated one.
    $messageId = $resolvedMessage !== ''
        ? 'forge-input-msg-'.substr(md5($label.'|'.($name ?? '').'|'.$type.'|'.$wireModel), 0, 12)
        : null;
    // aria-invalid/aria-describedby only fire for a REAL validation error ($error),
    // not for state="danger" used purely for styling without a message to describe.
    $isInvalid = $error !== null && $error !== '';
@endphp

<div{{ \Ptah\Support\CssFramework::hostScope($attributes) }} class="ptah-input-wrapper w-full" @if($isPassword) x-data="{ _show: false }" @endif>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-xs font-medium mb-1">
            {{ $label }}@if ($required) <span class="text-red-500 ml-0.5">*</span>@endif
        </label>
    @endif

    <div class="relative">
        @if ($iconBefore)
            <span class="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
                {!! $iconBefore !!}
            </span>
        @endif

        <input
            @if ($inputId) id="{{ $inputId }}" @endif
            @if ($isInvalid) aria-invalid="true" @endif
            @if ($isInvalid && $messageId) aria-describedby="{{ $messageId }}" @endif
            {{ $attributes->merge([
                'type'        => $type,
                'placeholder' => $placeholder,
                // A field without a label is named by its placeholder (1.71.0):
                // a placeholder alone is not an accessible name for every
                // screen reader and audit.
                'aria-label'  => ($label === '' || $label === null) && ! $attributes->has('aria-label') && ! $attributes->has('aria-labelledby') && (string) $placeholder !== '' ? $placeholder : null,
                'name'        => $name,
                // Written since 1.53.0 — the prop was consumed and dropped, so a
                // plain (non-Livewire) form never showed its current value.
                'value'       => $value,
                'required'    => $required ?: null,
                'class'       => "block w-full rounded-md border {$borderClass} outline-none {$paddingLeft} {$paddingRight} py-2.5 text-sm {$disabledClass} transition-colors duration-150 focus:ring-2",
                'disabled'    => $disabled,
            ]) }}
            @if($isPassword) :type="_show ? 'text' : 'password'" @endif
        />

        @if ($loading)
            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"/>
                </svg>
            </span>
        @elseif ($isPassword)
            <button type="button" @click="_show = !_show"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 transition-colors focus:outline-none"
                :title="_show ? @js(__('ptah::ui.input_hide_password')) : @js(__('ptah::ui.input_show_password'))"
                :aria-label="_show ? @js(__('ptah::ui.input_hide_password')) : @js(__('ptah::ui.input_show_password'))"
                tabindex="-1">
                {{-- Olho aberto --}}
                <svg x-show="!_show" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7
                             -1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                {{-- Olho fechado --}}
                <svg x-show="_show" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M13.875 18.825A10.05 10.05 0 0112 19c-4.477 0-8.268-2.943-9.542-7
                             a9.97 9.97 0 012.626-4.236M9.88 9.88a3 3 0 104.243 4.243
                             M3 3l18 18" />
                </svg>
            </button>
        @elseif ($iconAfter)
            <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
                {!! $iconAfter !!}
            </span>
        @endif
    </div>

    @if ($resolvedMessage)
        <p @if ($messageId) id="{{ $messageId }}" @endif class="mt-1 text-xs {{ $messageColor }}">{{ $resolvedMessage }}</p>
    @endif
</div>
