<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    wide: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const dialog = ref(null);
const body = ref(null);
const titleId = `modal-title-${useId()}`;
const descId = `modal-desc-${useId()}`;
let previousFocus = null;
let previousOverflow = '';

function focusFirst() {
    const root = body.value;
    if (!root) return;
    const target = root.querySelector(
        'input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])',
    );
    if (target) {
        target.focus({ preventScroll: true });
    } else {
        dialog.value?.focus({ preventScroll: true });
    }
}

function onBackdrop(event) {
    if (event.target === dialog.value) {
        emit('close');
    }
}

function onCancel(event) {
    event.preventDefault();
    emit('close');
}

watch(
    () => props.open,
    async (value) => {
        const el = dialog.value;
        if (!el) return;
        if (value) {
            previousFocus = document.activeElement;
            previousOverflow = document.body.style.overflow;
            document.body.style.overflow = 'hidden';
            if (!el.open) {
                el.showModal();
            }
            await nextTick();
            focusFirst();
        } else {
            if (el.open) {
                el.close();
            }
            document.body.style.overflow = previousOverflow;
            if (previousFocus && typeof previousFocus.focus === 'function') {
                previousFocus.focus({ preventScroll: true });
            }
            previousFocus = null;
        }
    },
);

onBeforeUnmount(() => {
    const el = dialog.value;
    if (el?.open) {
        el.close();
    }
    document.body.style.overflow = previousOverflow || '';
});
</script>

<template>
    <dialog
        ref="dialog"
        class="q-dialog"
        :class="{ 'q-dialog-wide': wide }"
        :aria-labelledby="titleId"
        :aria-describedby="description ? descId : undefined"
        tabindex="-1"
        @cancel="onCancel"
        @click="onBackdrop"
    >
        <div v-if="open" class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 :id="titleId" class="q-section">{{ title }}</h2>
                    <p v-if="description" :id="descId" class="q-hint mt-1">{{ description }}</p>
                    <slot name="subtitle" />
                </div>
                <button
                    type="button"
                    class="q-tool-btn h-11 w-11 flex-none"
                    aria-label="Fermer"
                    @click="emit('close')"
                >
                    <AppIcon name="close" :size="20" />
                </button>
            </div>

            <div ref="body" class="mt-4">
                <slot />
            </div>

            <div v-if="$slots.footer" class="q-divider mt-5 flex flex-wrap items-center justify-end gap-2 pt-4">
                <slot name="footer" />
            </div>
        </div>
    </dialog>
</template>
