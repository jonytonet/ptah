<script setup lang="ts">
import { computed, reactive, watch } from 'vue';
import { hasActive, isActive, visible } from '../core';
import type { MenuItem, PersonalFavorite } from '../core';
import { FAVORITES, folderList, keyOf, ROOT } from '../core/menu-personal';
import { Icon } from './icons';
import PtahFolderName from './PtahFolderName.vue';
import PtahMenuRow from './PtahMenuRow.vue';
import type { PersonalCtx } from './usePersonalMenu';

const props = withDefaults(
    defineProps<{
        items?: MenuItem[];
        /** The favorites of the personal menu, drawn instead of `items` (links and folders). */
        favorites?: PersonalFavorite[];
        path: string;
        /** Only the icons are drawn: a group cannot be shown open. */
        iconOnly: boolean;
        /** With a router, a plain click is handled in the page; otherwise the link navigates by itself. */
        routed: boolean;
        nested?: boolean;
        /** The personal menu (1.65.0); absent when it is off for this user. */
        personal?: PersonalCtx;
        /** The list these rows sit in, for the organize mode: a parent's key, `_root`, or a favorites list. */
        list?: string;
    }>(),
    { items: () => [], favorites: undefined, personal: undefined, list: ROOT },
);
const emit = defineEmits<{ expand: []; follow: [url: string, target?: string] }>();

type Row = { kind: 'item'; key: string; item: MenuItem; entry: string } | { kind: 'folder'; key: string; id: string; name: string; items: MenuItem[] };

const rows = computed<Row[]>(() =>
    props.favorites
        ? props.favorites.map((favorite) =>
              favorite.type === 'link'
                  ? { kind: 'item', key: `l:${favorite.key}`, item: favorite.node, entry: `l:${favorite.key}` }
                  : { kind: 'folder', key: `f:${favorite.key}`, id: favorite.key, name: favorite.name, items: favorite.items },
          )
        : visible(props.items).map((item, index) => ({ kind: 'item', key: keyOf(item) || `${item.label}-${index}`, item, entry: keyOf(item) })),
);
const kids = (item: MenuItem) => visible(item.children ?? []);
const external = (item: MenuItem) => Boolean(item.target && item.target !== '_self');
const label = (item: MenuItem) => item.label || item.text || '';
const active = (row: Row) => (row.kind === 'folder' ? row.items.some((item) => hasActive(item, props.path)) : kids(row.item).length > 0 && hasActive(row.item, props.path));
const organizing = (row: Row) => Boolean(props.personal?.organizing) && (row.kind === 'folder' || row.entry !== '');
const rowId = (row: Row) => `${props.list}|${row.kind === 'folder' ? `f:${row.id}` : row.entry}`;
const isFavorite = computed(() => props.list === FAVORITES || props.list.startsWith('@f:'));

// A group starts open when the current page is inside it.
const open = reactive<Record<string, boolean>>({});
watch(
    rows,
    (list) => {
        list.forEach((row) => {
            if (!(row.key in open)) {
                open[row.key] = active(row);
            }
        });
    },
    { immediate: true },
);
// A page swapped in without a reload opens the group it lives in (the others stay as they were).
watch(
    () => props.path,
    () => {
        rows.value.forEach((row) => {
            if (active(row)) {
                open[row.key] = true;
            }
        });
    },
);

const toggle = (row: Row) => {
    if (organizing(row)) {
        return;
    }
    // On the rail: expand the sidebar and open the group, in one gesture.
    if (props.iconOnly) {
        emit('expand');
        open[row.key] = true;
    } else {
        open[row.key] = !open[row.key];
    }
};

const click = (event: MouseEvent, row: Row & { kind: 'item' }) => {
    if (organizing(row)) {
        event.preventDefault();
    } else if (props.routed && row.item.url && !external(row.item) && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
        event.preventDefault();
        emit('follow', row.item.url);
    }
};
const down = (event: PointerEvent, row: Row) => {
    if (props.personal?.canHold) {
        props.personal.press(event, rowId(row));
    }
};
const menu = (event: MouseEvent) => {
    if (props.personal?.canHold) {
        event.preventDefault();
    }
};
const pressing = (row: Row) => props.personal?.pressing === rowId(row);
</script>

<template>
    <ul :class="nested ? 'pl-nav pl-subnav' : 'pl-nav'">
        <li v-for="row in rows" :key="row.key">
            <!-- A personal folder: a collapsible group whose children are links. -->
            <template v-if="row.kind === 'folder'">
                <PtahMenuRow :ctx="personal" :list="list" :entry="`f:${row.id}`" :label="row.name" :folder="{ id: row.id, name: row.name }">
                    <div v-if="personal && organizing(row)" class="pl-item pc-mp-folder">
                        <span class="pl-item-icon" aria-hidden="true"><Icon name="folder" :size="20" /></span>
                        <PtahFolderName :ctx="personal" :id="row.id" :name="row.name" />
                    </div>
                    <button
                        v-else
                        type="button"
                        :class="['pl-item', { 'pl-item--group-active': active(row), 'pc-mp-pressing': pressing(row) }]"
                        :aria-expanded="Boolean(open[row.key])"
                        aria-haspopup="true"
                        :aria-label="row.name"
                        :title="iconOnly ? row.name : undefined"
                        @click="toggle(row)"
                        @pointerdown="down($event, row)"
                        @contextmenu="menu"
                    >
                        <span class="pl-item-icon" aria-hidden="true"><Icon name="folder" :size="20" /></span>
                        <span class="pl-item-label">{{ row.name }}</span>
                        <Icon name="chevronDown" :size="14" class-name="pl-caret" />
                    </button>
                </PtahMenuRow>
                <template v-if="(open[row.key] || organizing(row)) && !iconOnly">
                    <PtahNav
                        v-if="row.items.length > 0"
                        :items="row.items"
                        :path="path"
                        :icon-only="iconOnly"
                        :routed="routed"
                        :personal="personal"
                        :list="folderList(row.id)"
                        nested
                        @expand="emit('expand')"
                        @follow="(url, target) => emit('follow', url, target)"
                    />
                    <p v-else class="pc-mp-empty">{{ personal?.t.personalFolderEmpty }}</p>
                </template>
            </template>

            <template v-else>
                <PtahMenuRow :ctx="personal" :list="list" :entry="row.entry" :label="label(row.item)" :link-key="kids(row.item).length === 0 && row.item.type !== 'menuGroup' && keyOf(row.item) !== '' ? keyOf(row.item) : undefined" :favorite="isFavorite">
                    <button
                        v-if="kids(row.item).length > 0"
                        type="button"
                        :class="['pl-item', { 'pl-item--group-active': active(row), 'pc-mp-pressing': pressing(row) }]"
                        :aria-expanded="Boolean(open[row.key]) || organizing(row)"
                        aria-haspopup="true"
                        :aria-label="label(row.item)"
                        :title="iconOnly ? label(row.item) : undefined"
                        @click="toggle(row)"
                        @pointerdown="down($event, row)"
                        @contextmenu="menu"
                    >
                        <span class="pl-item-icon" aria-hidden="true"><i :class="row.item.icon?.trim() ? row.item.icon : 'bx bx-circle'" /></span>
                        <span class="pl-item-label">{{ label(row.item) }}</span>
                        <Icon name="chevronDown" :size="14" class-name="pl-caret" />
                    </button>
                    <!-- A group with nothing inside: a label that goes nowhere, as in forge-sidebar. -->
                    <div v-else-if="row.item.type === 'menuGroup'" class="pl-item pl-item--empty" :title="iconOnly ? label(row.item) : undefined">
                        <span class="pl-item-icon" aria-hidden="true"><i :class="row.item.icon?.trim() ? row.item.icon : 'bx bx-circle'" /></span>
                        <span class="pl-item-label">{{ label(row.item) }}</span>
                    </div>
                    <a
                        v-else
                        :class="[nested ? 'pl-item pl-item--child' : 'pl-item', { 'pc-mp-pressing': pressing(row) }]"
                        :href="row.item.url ?? '#'"
                        :title="iconOnly ? label(row.item) : undefined"
                        :target="external(row.item) ? row.item.target : undefined"
                        :rel="row.item.target === '_blank' ? 'noopener noreferrer' : undefined"
                        :aria-current="isActive(row.item, path) ? 'page' : undefined"
                        @click="click($event, row)"
                        @pointerdown="down($event, row)"
                        @contextmenu="menu"
                    >
                        <span class="pl-item-icon" aria-hidden="true"><i :class="row.item.icon?.trim() ? row.item.icon : 'bx bx-circle'" /></span>
                        <span class="pl-item-label">{{ label(row.item) }}</span>
                    </a>
                </PtahMenuRow>
                <PtahNav
                    v-if="kids(row.item).length > 0 && (open[row.key] || organizing(row)) && !iconOnly"
                    :items="kids(row.item)"
                    :path="path"
                    :icon-only="iconOnly"
                    :routed="routed"
                    :personal="personal"
                    :list="row.entry"
                    nested
                    @expand="emit('expand')"
                    @follow="(url, target) => emit('follow', url, target)"
                />
            </template>
        </li>
    </ul>
</template>
