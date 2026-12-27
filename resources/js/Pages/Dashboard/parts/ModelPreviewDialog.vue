<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { typeLabel } from '@/Pages/Builder/builder';
import { nextTick, onMounted, ref } from 'vue';

defineProps({
    model: { type: Object, required: true },
});
const emit = defineEmits(['close', 'use']);

const dialogEl = ref(null);

onMounted(async () => {
    await nextTick();
    if (dialogEl.value && !dialogEl.value.open) dialogEl.value.showModal();
    dialogEl.value?.querySelector('button[autofocus], [data-autofocus]')?.focus();
});

function onBackdrop(event) {
    if (event.target === dialogEl.value) emit('close');
}
</script>

<template>
    <dialog
        ref="dialogEl"
        class="q-dialog q-dialog-wide"
        aria-labelledby="model-preview-title"
        @close="emit('close')"
        @cancel.prevent="emit('close')"
        @click="onBackdrop"
    >
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <span v-if="model.category" class="q-pill">{{ model.category }}</span>
                    <h2 id="model-preview-title" class="q-section mt-2 break-words">{{ model.title }}</h2>
                    <p v-if="model.description" class="q-hint mt-1">{{ model.description }}</p>
                </div>
                <button type="button" class="q-tool-btn -mr-1 -mt-1" aria-label="Fermer" data-autofocus @click="emit('close')">
                    <AppIcon name="close" :size="18" />
                </button>
            </div>

            <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-1 text-[13px] leading-[18px] text-[var(--muted)]">
                <span class="q-num">{{ model.questionCount }} question{{ model.questionCount > 1 ? 's' : '' }}</span>
                <span>Modèle prêt à l'emploi</span>
            </div>

            <ol v-if="model.questions?.length" class="mt-4 max-h-[46vh] space-y-2 overflow-y-auto pr-1">
                <li
                    v-for="(question, index) in model.questions"
                    :key="question.id || index"
                    class="flex items-start gap-3 rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] px-3 py-2.5"
                >
                    <span class="q-num mt-0.5 flex h-6 w-6 flex-none items-center justify-center rounded-full border border-[var(--line-strong)] text-[12px] font-semibold text-[var(--muted)]">
                        {{ index + 1 }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block break-words text-[14px] leading-5 text-[var(--ink)]">{{ question.label }}</span>
                        <span class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span class="q-pill">{{ typeLabel(question.type) }}</span>
                            <span v-if="question.required" class="q-pill q-pill-accent">Obligatoire</span>
                        </span>
                    </span>
                </li>
            </ol>
            <p v-else class="q-hint mt-4">Ce modèle ne contient aucune question.</p>

            <div class="mt-6 flex flex-wrap justify-end gap-2">
                <button type="button" class="q-btn-secondary" @click="emit('close')">Fermer</button>
                <button type="button" class="q-btn" @click="emit('use', model)">
                    <AppIcon name="duplicate" :size="18" />
                    Utiliser ce modèle
                </button>
            </div>
        </div>
    </dialog>
</template>
