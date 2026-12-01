<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import type { PersonalCtx } from './usePersonalMenu';

/** A folder's name: Enter or leaving the field commits it. A new folder opens with it focused and selected. */
const props = defineProps<{ ctx: PersonalCtx; id: string; name: string }>();
const field = ref<HTMLInputElement | null>(null);

const focusIfEditing = () => {
    if (props.ctx.editing === props.id) {
        field.value?.focus();
        field.value?.select();
    }
};
onMounted(focusIfEditing);
watch(() => props.ctx.editing, focusIfEditing);

const commit = (event: FocusEvent) => {
    const input = event.target as HTMLInputElement;
    const value = input.value;
    if (value.trim() === '') {
        input.value = props.name;
    }
    props.ctx.act((editor) => editor.renameFolder(props.id, value));
};
const onKey = (event: KeyboardEvent) => {
    if (event.key === 'Enter' || event.key === 'Escape') {
        event.preventDefault();
        (event.target as HTMLInputElement).blur();
    }
};
</script>

<template>
    <input ref="field" type="text" class="pc-mp-name" :aria-label="ctx.t.personalFolderName" :value="name" maxlength="40" @blur="commit" @keydown="onKey" />
</template>
