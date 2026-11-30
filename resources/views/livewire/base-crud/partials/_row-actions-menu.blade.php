{{--
    The "⋯" of the fixed actions column (1.64.0): the custom actions of a row
    when they do not fit as icons (past 4 icons in the cell, or an action with
    no icon). A menu button with role=menu items; arrows / Home / End move,
    Enter or Space run, Escape closes and gives the focus back to "⋯". The
    list is fixed to the button (ptah::partials.float), so the table's own
    horizontal scroll does not cut it on the last rows.

    Expects:
      $actions  the custom action columns allowed for this user
      $row      the current model
--}}
@php $raMenuId = 'ptah-ram-'.$crudTitle.'-'.($row->id ?? 0); @endphp
<div class="relative inline-flex"
     x-data="{
         open: false,
         show() {
             this.open = true;
             this.$nextTick(() => { const i = this.$refs.menu.querySelector('[role=menuitem]'); if (i) i.focus(); });
         },
         close(back) {
             this.open = false;
             if (back) this.$refs.btn.focus();
         },
         move(d) {
             const items = [...this.$refs.menu.querySelectorAll('[role=menuitem]')];
             const n = items.length;
             if (! n) return;
             const at = items.indexOf(document.activeElement);
             const next = d === 'first' ? 0 : (d === 'last' ? n - 1 : (at + d + n) % n);
             items[next].focus();
         },
     }"
     @click.outside="open = false"
     @keydown.escape.stop="if (open) close(true)">
    <button type="button" x-ref="btn" @click.stop="open ? close(false) : show()"
        aria-haspopup="menu" aria-expanded="false" :aria-expanded="open.toString()" aria-controls="{{ $raMenuId }}"
        aria-label="{{ __('ptah::ui.row_actions_more') }}" title="{{ __('ptah::ui.row_actions_more') }}"
        class="ptah-c-act_more p-2 rounded transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12h.01M12 12h.01M18 12h.01"/>
        </svg>
    </button>
    <div x-show="open" x-cloak x-ref="menu" id="{{ $raMenuId }}" role="menu" aria-label="{{ __('ptah::ui.row_actions_more') }}"
         x-init="@include('ptah::partials.float', ['open' => 'open', 'menu' => true])"
         @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
         @keydown.home.prevent="move('first')" @keydown.end.prevent="move('last')"
         @click.capture="close(false)" @click.stop
         class="ptah-c-dd ptah-c-act_menu absolute z-50 py-1 border rounded-md text-left">
        @foreach ($actions as $raCol)
            @include('ptah::livewire.base-crud.partials._row-action', ['col' => $raCol, 'row' => $row, 'mode' => 'menuitem'])
        @endforeach
    </div>
</div>
