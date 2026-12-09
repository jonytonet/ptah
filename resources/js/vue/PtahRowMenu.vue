<script setup lang="ts">
/**
 * The custom actions of a row behind one "⋯" button (1.64.0): a menu placed
 * fixed under it, so the table's overflow does not cut it on the last rows.
 * Mirrors React's RowActionsMenu. An action is handed to the screen (`run`),
 * which owns the confirm dialog; a link asks the browser, as PtahRowAction.
 */
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import type { RowAction } from '../core';
import { nextMenuIndex } from '../core/crud/screen';
import type { ScreenWords } from '../core/crud/screen';
import { useFloating } from './float';
import { Icon } from './icons';

defineProps<{ actions: RowAction[]; w: ScreenWords }>();
const emit = defineEmits<{ run: [action: RowAction] }>();

const id = useId();
const open = ref(false);
const wrap = ref<HTMLElement | null>(null);
const button = ref<HTMLButtonElement | null>(null);
const panel = ref<HTMLElement | null>(null);
useFloating(button, panel, () => open.value, () => false, { menu: true });

const items = () => Array.from(panel.value?.querySelectorAll<HTMLElement>('[role="menuitem"]:not([disabled])') ?? []);

const outside = (event: MouseEvent) => {
    if (!wrap.value?.contains(event.target as Node)) {
        open.value = false;
    }
};
watch(open, async (isOpen) => {
    if (!isOpen) {
        document.removeEventListener('mousedown', outside);

        return;
    }
    document.addEventListener('mousedown', outside);
    await nextTick();
    items()[0]?.focus();
});
onBeforeUnmount(() => document.removeEventListener('mousedown', outside));

const run = (action: RowAction) => {
    open.value = false;
    emit('run', action);
};
const onLink = (event: MouseEvent, action: RowAction) => {
    if (action.confirm && !window.confirm(action.confirm)) {
        event.preventDefault();
    }
    open.value = false;
};
const onKeyDown = (event: KeyboardEvent) => {
    if (event.key === 'Escape' && open.value) {
        event.preventDefault();
        event.stopPropagation();
        open.value = false;
        button.value?.focus();

        return;
    }
    const list = items();
    const to = open.value ? nextMenuIndex(event.key, list.indexOf(document.activeElement as HTMLElement), list.length) : null;
    if (to !== null) {
        event.preventDefault();
        list[to]?.focus();
    } else if (event.key === 'Tab') {
        open.value = false;
    } else if (event.key === 'ArrowDown' && !open.value) {
        event.preventDefault();
        open.value = true;
    }
};
const fallback = (action: RowAction) => action.label || (action.type === 'link' ? '→' : '▶');
</script>

<template>
    <span ref="wrap" class="pc-row-more" data-ptah-row-more @keydown="onKeyDown" @click.stop>
        <button ref="button" type="button" class="pc-act pc-act--more" aria-haspopup="menu" :aria-expanded="open" :aria-controls="id" :aria-label="w.rowActionsMore" :title="w.rowActionsMore" @click="open = !open">
            <Icon name="dots" />
        </button>
        <div v-if="open" :id="id" ref="panel" class="pc-dd pc-row-menu" role="menu" :aria-label="w.rowActionsMore">
            <template v-for="(action, index) in actions" :key="index">
                <button v-if="action.disabled" type="button" class="pc-dd-item" role="menuitem" tabindex="-1" disabled aria-disabled="true" :title="action.reason || action.label" @click.stop>
                    <i v-if="action.icon" :class="action.icon" aria-hidden="true" />{{ fallback(action) }}
                </button>
                <a v-else-if="action.type === 'link'" class="pc-dd-item" role="menuitem" tabindex="-1" :href="action.value" @click="onLink($event, action)">
                    <i v-if="action.icon" :class="action.icon" aria-hidden="true" />{{ fallback(action) }}
                </a>
                <button v-else type="button" class="pc-dd-item" role="menuitem" tabindex="-1" @click="run(action)">
                    <i v-if="action.icon" :class="action.icon" aria-hidden="true" />{{ fallback(action) }}
                </button>
            </template>
        </div>
    </span>
</template>
