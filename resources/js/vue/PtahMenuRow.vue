<script setup lang="ts">
import { computed } from 'vue';
import { fillWords } from '../core/menu-personal';
import { Icon } from './icons';
import type { PersonalCtx } from './usePersonalMenu';

/**
 * One row of the sidebar. At rest it is the row itself (the slot); while the
 * personal menu is organized it gets the grip, the star and the folder buttons
 * around it, and Alt+Up/Down moves it among its siblings.
 */
const props = defineProps<{
    ctx?: PersonalCtx;
    /** The list the row sits in: a parent's key, `_root`, or a favorites list. */
    list: string;
    entry: string;
    label: string;
    /** A link row: its key, for the star. */
    linkKey?: string;
    /** On a favorite, with folders around, the button that cycles its folder. */
    favorite?: boolean;
    /** A folder row: its delete button. */
    folder?: { id: string; name: string };
}>();

const on = computed(() => Boolean(props.ctx?.organizing) && props.entry !== '');
const id = computed(() => `${props.list}|${props.entry}`);
const starred = computed(() => props.linkKey !== undefined && Boolean(props.ctx?.starred.has(props.linkKey)));

const onKey = (event: KeyboardEvent) => {
    if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
        event.preventDefault();
        props.ctx?.act((editor) => editor.move(props.list, props.entry, event.key === 'ArrowUp' ? -1 : 1));
    }
};
const grip = (event: PointerEvent) => {
    const row = (event.currentTarget as HTMLElement).closest<HTMLElement>('[data-pm-list]');
    if (row) {
        props.ctx?.act((editor) => editor.startDrag(event, row));
    }
};
</script>

<template>
    <div v-if="ctx && on" :class="['pc-mp-row', { 'pc-mp-row--drag': ctx.dragging === id }]" :data-pm-id="id" :data-pm-list="list" :data-pm-entry="entry" @keydown="onKey">
        <!-- Out of the tab order: the keyboard moves the row itself (Alt + arrows). -->
        <button type="button" tabindex="-1" class="pc-mp-btn pc-mp-grip" :aria-label="fillWords(ctx.t.personalDrag, { label })" @pointerdown="grip">
            <Icon name="grip" :size="16" />
        </button>
        <slot />
        <template v-if="linkKey !== undefined">
            <button
                type="button"
                :class="['pc-mp-btn pc-mp-star', { 'is-on': starred }]"
                :aria-pressed="starred"
                :aria-label="fillWords(starred ? ctx.t.personalUnpin : ctx.t.personalPin, { label })"
                @click="ctx.act((editor) => editor.toggleFavorite(linkKey!))"
            >
                <Icon name="star" :size="16" />
            </button>
            <button v-if="favorite && ctx.hasFolders" type="button" class="pc-mp-btn" :aria-label="fillWords(ctx.t.personalMoveFolder, { label })" @click="ctx.act((editor) => editor.cycleFolder(linkKey!))">
                <Icon name="folder" :size="16" />
            </button>
        </template>
        <button v-if="folder" type="button" class="pc-mp-btn" :aria-label="fillWords(ctx.t.personalDeleteFolder, { name: folder.name })" @click="ctx.act((editor) => editor.deleteFolder(folder!.id))">
            <Icon name="x" :size="16" />
        </button>
    </div>
    <slot v-else />
</template>
