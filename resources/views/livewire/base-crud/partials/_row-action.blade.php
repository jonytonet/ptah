{{--
    One configured `action` column, for one row.

    Extracted from _table.blade.php so the card view can render the same thing.
    It could not before: _cards only ever emitted edit / duplicate / restore /
    delete, and ignored `colsTipo === 'action'` entirely. That was a gap while
    cards were an opt-in alternative; it became a real hole in 1.25.0, when cards
    became the DEFAULT view on a phone — every custom action an integrator had
    configured was simply unreachable on mobile, with nothing on screen to say so.

    Shared rather than copied, deliberately. The two views drifting is exactly how
    this happened, and the copy would have to carry the `javascript:`/`data:` href
    guard below too — a security check is the last thing that should exist twice.

    Expects:
      $col   the action column's config
      $row   the current model
      $mode  (1.64.0) 'inline' (default: its own column, the cards) |
             'cell' (an icon button of the fixed actions column, 32x32 like the
             default ones, named by aria-label) | 'menuitem' (a row of the "⋯" menu)
--}}
@php
    $actionType = $col['actionType'] ?? 'javascript';
    $actionValue = $col['actionValue'] ?? ($col['actionCall'] ?? '');
    // `?? '' ?:` and not the original `?:` alone. The inherited line assumed
    // the key was always present and only guarded against it being empty, so a
    // configured action WITHOUT an icon raised "Undefined array key" — which
    // Laravel promotes to an ErrorException, i.e. a 500 on the whole listing.
    // An icon-less action is a legitimate config: the branches below already
    // fall back to printing the label.
    $actionIcon = \Ptah\Support\IconClass::normalize((string) (($col['actionIcon'] ?? '') ?: ($col['actionIcone'] ?? '')));
    $actionColor = $col['actionColor'] ?? 'primary';
    $rowId = $row->id ?? 0;
    $actionStr = str_replace(['%id%', '"id%'], [$rowId, $rowId], $actionValue);

    // %field% (1.50.0) — only in a LINK, URL-encoded. In a livewire/javascript
    // action the value would land inside a JS expression, so those keep %id%
    // only. A denied column or a $hidden attribute is never substituted.
    if ($actionType === 'link') {
        $actionNever = array_merge($this->deniedColumns, $this->hiddenModelAttributes());
        $actionStr = preg_replace_callback('/%([A-Za-z_][A-Za-z0-9_]*)%/', function ($m) use ($row, $actionNever) {
            if (in_array($m[1], $actionNever, true)) {
                return '';
            }
            $v = \Ptah\Support\Scalar::of(data_get($row, $m[1]));

            return is_scalar($v) ? rawurlencode((string) $v) : '';
        }, $actionStr) ?? $actionStr;
    }

    // Blocks dangerous URL schemes on link actions. HTML escaping does NOT
    // neutralise javascript:/data:/vbscript: inside an href, and the value comes
    // from crud_configs — editable through the visual modal.
    // Mesmo normalizador do renderer `link` e da sidebar: a regex antiga nao
    // lia a URL como o navegador (TAB/LF removidos de qualquer posicao).
    $isUnsafeHref = ($actionType === 'link')
        && ! \Ptah\Support\SafeUrl::isSafe($actionStr);

    if ($isUnsafeHref) {
        $actionStr = '#';
    }

    $actionTitle = $col['colsNomeLogico'] ?? '';

    // actionPermission / actionConfirm: gravados desde sempre, lidos so a partir
    // da 1.41.1 (antes toda acao aparecia para todos e rodava sem confirmar).
    $actionConfirm = $this->rowActionConfirm($col);

    // How it is drawn (1.64.0).
    $raMode = $mode ?? 'inline';
    $raLabel = $actionTitle !== '' ? $actionTitle : __('ptah::ui.col_default_action');
    $raColor = in_array($actionColor, ['primary', 'success', 'danger', 'warn', 'warning', 'info', 'dark'], true) ? $actionColor : 'primary';
    $raClass = match ($raMode) {
        'cell' => 'ptah-c-act_custom p-2 rounded transition-colors',
        'menuitem' => 'ptah-c-act_menuitem flex w-full items-center gap-2 px-3 py-2 text-sm text-left',
        // ptah-c-act_inline (1.68.0): a painted row gives it its ink (ptah-components.css).
        default => 'ptah-c-act_inline transition-colors text-'.$actionColor.' hover:opacity-75',
    };
    $raIconHtml = $actionIcon !== '' ? '<i class="'.e($actionIcon).' text-base" aria-hidden="true"></i>' : '';
    $raInner = match ($raMode) {
        'cell' => $raIconHtml !== '' ? $raIconHtml : e($raLabel),
        'menuitem' => ($raIconHtml !== '' ? '<span class="ptah-c-act_menuicon" data-color="'.e($raColor).'">'.$raIconHtml.'</span>' : '<span class="ptah-c-act_menuicon"></span>').'<span>'.e($raLabel).'</span>',
        default => $actionIcon !== '' ? '<i class="'.e($actionIcon).' text-base"></i>' : null,
    };
    $raAttrs = $raMode === 'inline'
        ? ''
        : ($raMode === 'menuitem' ? 'role="menuitem" tabindex="-1"' : 'aria-label="'.e($raLabel).'" data-color="'.e($raColor).'"');

    // actionVisibleWhen (1.70.0): the row decides whether the action shows,
    // shows disabled (actionWhenHidden: disable) or not at all.
    $raState = $this->rowActionState($col, $row);
@endphp

@if ($actionStr && $this->rowActionAllowed($col) && $raState !== \Ptah\Support\ActionVisibility::HIDE)
    @if ($raState === \Ptah\Support\ActionVisibility::DISABLE)
        @php $raReason = \Ptah\Support\ActionVisibility::reason($col); @endphp
        <button type="button" disabled aria-disabled="true"
            @click.stop
            class="{{ $raClass }} ptah-c-act_disabled opacity-40 cursor-not-allowed" {!! $raAttrs !!}
            title="{{ $raReason }}">
            @if ($raInner !== null)
                {!! $raInner !!}
            @else
                {{ $actionTitle ?: '▶' }}
            @endif
            <span class="sr-only">{{ $raReason }}</span>
        </button>
    @elseif ($actionType === 'link')
        <a href="{{ $actionStr }}"
            @click.stop
            @if ($actionConfirm !== null) onclick="return confirm({{ json_encode($actionConfirm) }})" @endif
            class="{{ $raClass }}" {!! $raAttrs !!}
            title="{{ $actionTitle }}">
            @if ($raInner !== null)
                {!! $raInner !!}
            @else
                {{ $actionTitle ?: '→' }}
            @endif
        </a>
    @elseif ($actionType === 'livewire')
        <button wire:click="{{ $actionStr }}"
            @if ($actionConfirm !== null) wire:confirm="{{ $actionConfirm }}" @endif
            @click.stop
            class="{{ $raClass }}" {!! $raAttrs !!}
            title="{{ $actionTitle }}">
            @if ($raInner !== null)
                {!! $raInner !!}
            @else
                {{ $actionTitle ?: '▶' }}
            @endif
        </button>
    @else
        {{-- javascript (default) --}}
        <button onclick="{{ $actionConfirm !== null ? 'if (!confirm('.json_encode($actionConfirm).')) return false; ' : '' }}{{ $actionStr }}"
            @click.stop
            class="{{ $raClass }}" {!! $raAttrs !!}
            title="{{ $actionTitle }}">
            @if ($raInner !== null)
                {!! $raInner !!}
            @else
                {{ $actionTitle ?: '▶' }}
            @endif
        </button>
    @endif
@endif
