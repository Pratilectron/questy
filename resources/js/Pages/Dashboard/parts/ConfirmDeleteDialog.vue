<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { nextTick, onMounted, ref } from 'vue';

defineProps({
    template: { type: Object, required: true },
    processing: { type: Boolean, default: false },
});
const emit = defineEmits(['close', 'confirm']);

const dialogEl = ref(null);

onMounted(async () => {
    await nextTick();
    if (dialogEl.value && !dialogEl.value.open) dialogEl.value.showModal();
    dialogEl.value?.querySelector('[data-autofocus]')?.focus();
});

function onBackdrop(event) {
    if (event.target === dialogEl.value && !dialogEl.value.dataset.busy) emit('close');
}
</script>

<template>
    <dialog
        ref="dialogEl"
        class="q-dialog"
        aria-labelledby="delete-template-title"
        aria-describedby="delete-template-desc"
        :data-busy="processing ? 'true' : undefined"
        @close="emit('close')"
        @cancel.prevent="emit('close')"
        @click="onBackdrop"
    >
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="delete-template-title" class="q-section break-words">
                        Supprimer « {{ template.title }} » ?
                    </h2>
                    <p id="delete-template-desc" class="q-hint mt-2">
                        Le questionnaire et ses
                        {{ template.responses || 0 }} réponse{{ (template.responses || 0) > 1 ? 's' : '' }}
                        seront définitivement supprimés. Cette action est irréversible.
                    </p>
                </div>
                <button type="button" class="q-tool-btn -mr-1 -mt-1" aria-label="Fermer" @click="emit('close')">
                    <AppIcon name="close" :size="18" />
                </button>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <button type="button" class="q-btn-secondary" data-autofocus :disabled="processing" @click="emit('close')">
                    Annuler
                </button>
                <button type="button" class="q-btn q-btn-danger-solid" :disabled="processing" @click="emit('confirm')">
                    <AppIcon name="trash" :size="18" />
                    {{ processing ? 'Suppression…' : 'Supprimer définitivement' }}
                </button>
            </div>
        </div>
    </dialog>
</template>
