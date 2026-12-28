<script setup lang="ts">
/**
 * The create/edit modal, as the Livewire one: title by gender and subtitle,
 * sections, focus on the first field, the page locked behind it, "discard
 * changes?" before closing a changed form (Cancel, ✕, Escape, a click
 * outside), and a loading state while the form is on its way — mounted with
 * `state.form || crud.formOpening`. Mirrors the React FormModal.
 */
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { CrudController, CrudState, Words } from '../core';
import { conflictSides, focusFirstField, formSections, formSubtitle, formTitle, lockBodyScroll, modalButton, needsDiscardConfirm, submitLabel } from '../core/crud/form';
import { PtahFormField, PtahFormSection } from './crud/form';
import { PtahCrudFormChanges, PtahCrudFormDraft, PtahCrudSaveAndNew } from './crud/extras';
import { PtahCrudRecordButtons } from './crud/records';
import { Icon } from './icons';
import { trapFocus } from '../core/focus';
import { useDialogDrag } from './drag';

const props = defineProps<{ crud: CrudController; state: CrudState; t: Words; locale?: string }>();

const titleId = computed(() => `pc-form-title-${props.crud.screen}`);
const dirty = ref(false);
const confirming = ref(false);
const body = ref<HTMLElement | null>(null);
const form = computed(() => props.state.form);
const editing = computed(() => (form.value ? form.value.mode === 'edit' : props.crud.formOpening === 'edit'));
const entries = computed(() => formSections(props.state.schema?.form ?? []));
const title = computed(() => {
    const schema = props.state.schema;
    if (!schema) {
        return '';
    }

    return form.value ? formTitle(form.value, schema, props.t) : `${editing.value ? props.t.editPrefix : props.t.newPrefix} ${schema.titleSingular}`;
});
const subtitle = computed(() => (form.value ? formSubtitle(form.value, props.t) : editing.value ? props.t.editSubtitle : props.t.createSubtitle));

// A new opening (also "save & new", a draft reverted) starts clean and focused.
// Two sources, each compared on its own: a new state object (every keystroke) is not a new opening.
watch(
    [() => form.value?.instance ?? 0, () => form.value === null],
    () => {
        dirty.value = false;
        confirming.value = false;
        if (form.value) {
            void nextTick(() => focusFirstField(body.value));
        }
    },
    { immediate: true },
);

// The confirmation opens on "Keep editing", the safe choice — and holds the Tab key (1.61.0).
const keepButton = ref<HTMLButtonElement | null>(null);
const mini = ref<HTMLElement | null>(null);
let releaseMini: (() => void) | null = null;
watch(confirming, (open) => {
    releaseMini?.();
    releaseMini = null;
    if (open) {
        void nextTick(() => {
            keepButton.value?.focus();
            if (mini.value) {
                releaseMini = trapFocus(mini.value);
            }
        });
    }
});

// A save that came back with errors: to the first one (1.61.0). In a long
// form it was out of sight and nothing seemed to happen.
watch(
    () => (form.value ? Object.keys(form.value.errors).join('|') : ''),
    (keys) => {
        if (keys === '') {
            return;
        }
        void nextTick(() => {
            const target = body.value?.querySelector<HTMLElement>('[aria-invalid="true"]') ?? body.value?.querySelector<HTMLElement>('[role="alert"]');
            target?.scrollIntoView?.({ block: 'center', behavior: 'smooth' });
            if (target && target.matches('input, select, textarea, [tabindex]')) {
                target.focus({ preventScroll: true });
            }
        });
    },
);

const touch = () => {
    dirty.value = true;
};

const tryClose = () => {
    if (needsDiscardConfirm(props.crud, dirty.value)) {
        confirming.value = true;
    } else {
        props.crud.closeForm();
    }
};

// The confirmation takes the Escape first; a panel over the form (history, attachments) too.
const onKey = (event: KeyboardEvent) => {
    // Ctrl+Enter (or Cmd+Enter) saves (1.61.0), as on the Livewire modal.
    if (event.key === 'Enter' && (event.ctrlKey || event.metaKey) && !confirming.value) {
        event.preventDefault();
        void props.crud.save();

        return;
    }
    if (event.key !== 'Escape') {
        return;
    }
    if (confirming.value) {
        confirming.value = false;
    } else if (!props.crud.getState().panel) {
        tryClose();
    }
};

// Tab stays in the modal and the focus goes back on close (1.61.0).
const panel = ref<HTMLElement | null>(null);
// The header drags the dialog, like _modal-form's forge-modal draggable (1.63.2).
const drag = useDialogDrag(panel);
let release: (() => void) | null = null;
let releaseTrap: (() => void) | null = null;
onMounted(() => {
    document.addEventListener('keydown', onKey);
    release = lockBodyScroll();
    if (panel.value) {
        releaseTrap = trapFocus(panel.value);
    }
});
onBeforeUnmount(() => {
    document.removeEventListener('keydown', onKey);
    release?.();
    releaseMini?.();
    releaseTrap?.();
});
</script>

<template>
    <div v-if="state.schema && (form || crud.formOpening)" class="pc-root pc-fm-back" @mousedown.self="tryClose()">
        <div ref="panel" class="pc-fm-panel pc-fm" data-size="2xl" role="dialog" aria-modal="true" :aria-labelledby="titleId" :aria-busy="form ? undefined : true">
            <form novalidate @submit.prevent="crud.save()">
                <div :class="['pc-fm-head', drag.className]" v-on="drag.on">
                    <div>
                        <h3 :id="titleId" class="pc-fm-title">{{ title }}</h3>
                        <p class="pc-fm-sub">{{ subtitle }}</p>
                    </div>
                    <button type="button" class="pc-fm-close" :aria-label="t.close" :title="t.close" @click="tryClose()"><Icon name="x" :size="20" /></button>
                </div>
                <div ref="body" class="pc-fm-body">
                    <div v-if="!form" class="pc-fm-loading" role="status">
                        <span class="pc-fm-spin" aria-hidden="true" />
                        {{ t.formLoading }}
                    </div>
                    <template v-else>
                        <p v-if="form.errors._general" class="pc-alert" role="alert">{{ form.errors._general }}</p>
                        <ul v-if="form.conflicts?.length" class="pc-conflicts">
                            <li v-for="conflict in form.conflicts" :key="conflict.field" class="pc-conflict">
                                <strong>{{ conflict.label }}</strong>
                                <div v-for="side in conflictSides(conflict, t)" :key="side.keep" class="pc-conflict-side">
                                    <span class="pc-conflict-head">{{ side.heading }}</span>
                                    <span class="pc-conflict-value">{{ side.text }}</span>
                                    <button type="button" :class="modalButton('flat-primary', true)" :aria-label="`${side.button}: ${conflict.label}`" @click="touch(), crud.resolveConflict(conflict.field, side.keep)">{{ side.button }}</button>
                                </div>
                            </li>
                        </ul>
                        <p v-if="form.slow" class="pc-alert" role="alert">{{ t.saveSlow }}</p>
                        <PtahCrudFormDraft :crud="crud" :locale="locale" />
                        <PtahCrudFormChanges :crud="crud" />
                        <!-- Typing anywhere in the fields makes the form dirty, as the Blade's @input/@change. -->
                        <div class="pc-form" @input="touch" @change="touch">
                            <template v-for="entry in entries" :key="entry.field.field">
                                <PtahFormSection v-if="entry.heading !== null" :title="entry.heading" />
                                <PtahFormField :crud="crud" :form="form" :field="entry.field" :t="t" @touch="touch" />
                            </template>
                        </div>
                    </template>
                </div>
                <div class="pc-fm-foot">
                    <!-- Anexos (n) and Histórico of the record being edited; then the rest pushed right. -->
                    <PtahCrudRecordButtons v-if="form && form.mode === 'edit' && form.id !== null" :crud="crud" :row="{ id: form.id }" :locale="locale" />
                    <span class="pc-fm-push" aria-hidden="true" />
                    <button type="button" :class="modalButton('flat')" :disabled="form?.saving" @click="tryClose()">{{ t.cancel }}</button>
                    <PtahCrudSaveAndNew v-if="form" :crud="crud" :locale="locale" />
                    <button v-if="form" type="submit" :class="modalButton('primary')" :disabled="form.saving" :aria-busy="form.saving || undefined">
                        <span v-if="form.saving" class="pc-fm-spin" aria-hidden="true" />
                        {{ form.saving ? t.saving : submitLabel(form, t) }}
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div v-if="confirming" class="pc-root pc-fm-back pc-fm-back--top" @mousedown.self="confirming = false">
        <div ref="mini" class="pc-fm-mini" role="alertdialog" aria-modal="true" :aria-labelledby="`${titleId}-discard`" :aria-describedby="`${titleId}-discard-text`">
            <p :id="`${titleId}-discard`" class="pc-fm-mini-ttl">{{ t.unsavedTitle }}</p>
            <p :id="`${titleId}-discard-text`" class="pc-fm-mini-sub">{{ t.unsavedConfirm }}</p>
            <div class="pc-fm-mini-foot">
                <button ref="keepButton" type="button" :class="modalButton('flat')" @click="confirming = false">{{ t.unsavedKeep }}</button>
                <button type="button" :class="modalButton('danger')" @click="crud.closeForm()">{{ t.unsavedDiscard }}</button>
            </div>
        </div>
    </div>
</template>

