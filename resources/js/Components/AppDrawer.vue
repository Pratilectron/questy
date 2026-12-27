<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
});
const emit = defineEmits(['close']);

const dialog = ref(null);
const body = ref(null);
const titleId = `drawer-title-${useId()}`;
const descId = `drawer-desc-${useId()}`;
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
        class="q-drawer z-50"
        :aria-labelledby="titleId"
        :aria-describedby="description ? descId : undefined"
        tabindex="-1"
        @cancel="onCancel"
        @click="onBackdrop"
    >
        <div v-if="open" class="flex min-h-0 flex-1 flex-col">
            <div class="q-drawer-head">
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

            <div ref="body" class="q-drawer-body">
                <slot />
            </div>

            <div v-if="$slots.footer" class="q-drawer-foot">
                <slot name="footer" />
            </div>
        </div>
    </dialog>
</template>
