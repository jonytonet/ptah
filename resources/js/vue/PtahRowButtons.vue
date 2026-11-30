<script setup lang="ts">
/**
 * Edit, duplicate, delete / restore as icon buttons — the sticky column of
 * the table (faded until the row is hovered) or the footer of a card, which
 * also carries the configured actions first (_table / _cards). In the table
 * the configured actions come first too in merged mode (1.64.0): inline, or
 * behind "⋯" when there are too many, then a divider. Mirrors React's
 * RowButtons. A configured action that asks for a confirmation is
 * handed to the screen (`run`), which owns the confirm dialog.
 */
import type { CrudController, Row, RowAction, Schema } from '../core';
import { computed } from 'vue';
import { defaultButtonCount, rowActionsOverflow } from '../core/crud/screen';
import type { ScreenWords } from '../core/crud/screen';
import PtahRowAction from './PtahRowAction.vue';
import PtahRowMenu from './PtahRowMenu.vue';
import { Icon } from './icons';

const props = defineProps<{
    crud: CrudController;
    row: Row;
    permissions: Schema['permissions'];
    w: ScreenWords;
    trashed: boolean;
    card?: boolean;
    merged?: boolean;
}>();

const emit = defineEmits<{ run: [action: RowAction] }>();

const customs = computed(() => (props.card || props.merged ? props.row.actions : []));
const defaults = computed(() => defaultButtonCount(props.permissions, props.trashed, props.row));
const overflow = computed(() => !props.card && rowActionsOverflow(customs.value, defaults.value));
</script>

<template>
    <div :class="card ? 'pc-card-btns' : 'pc-row-btns'">
        <PtahRowMenu v-if="overflow" :actions="customs" :w="w" @run="emit('run', $event)" />
        <template v-else>
            <PtahRowAction v-for="(action, index) in customs" :key="index" :action="action" @run="emit('run', action)" />
        </template>
        <span v-if="!card && customs.length > 0 && defaults > 0" class="pc-row-sep" aria-hidden="true" />
        <button v-if="permissions.canUpdate && !trashed" type="button" class="pc-act pc-act--edit" :title="w.edit" :aria-label="w.edit" @pointerenter="crud.intendEdit(row.id)" @pointerleave="crud.leaveEdit()" @focus="crud.intendEdit(row.id)" @blur="crud.leaveEdit()" @click.stop="crud.openEdit(row.id)">
            <Icon name="edit" />
        </button>
        <button v-if="permissions.canCreate && !trashed" type="button" class="pc-act pc-act--dup" :title="w.duplicate" :aria-label="w.duplicate" @click.stop="crud.duplicate(row.id)">
            <Icon name="duplicate" />
        </button>
        <template v-if="trashed && row.trashed">
            <button v-if="permissions.canRestore" type="button" class="pc-act pc-act--restore" :title="w.restore" :aria-label="w.restore" @click.stop="crud.restore(row.id)">
                <Icon name="refresh" />
            </button>
        </template>
        <button v-else-if="permissions.canDelete" type="button" class="pc-act pc-act--del" :title="w.delete" :aria-label="w.delete" @click.stop="crud.askDelete(row.id)">
            <Icon name="trash" />
        </button>
    </div>
</template>
