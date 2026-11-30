{{-- The header of a dragging dialog (see ptah::partials.drag-panel). --}}
@pointerdown="_dragStart($event)" @pointermove.window="_dragMove($event)" @pointerup="_dragEnd()" @pointerup.window="_dragEnd()" @pointercancel="_dragEnd()" style="touch-action: none"
