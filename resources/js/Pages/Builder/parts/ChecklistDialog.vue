<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    errors: { type: Array, default: () => [] },
    warnings: { type: Array, default: () => [] },
    published: { type: Boolean, default: false },
});
const emit = defineEmits(['close', 'correct', 'publish']);

const dialogEl = ref(null);
const ready = computed(() => props.errors.length === 0);
const total = computed(() => props.errors.length + props.warnings.length);

watch(
    () => props.open,
    async (open) => {
        if (open) {
            await nextTick();
            if (dialogEl.value && !dialogEl.value.open) dialogEl.value.showModal();
        } else if (dialogEl.value?.open) {
            dialogEl.value.close();
        }
    },
);

function onBackdrop(event) {
    if (event.target === dialogEl.value) emit('close');
}
</script>

<template>
    <dialog
        ref="dialogEl"
        class="q-dialog"
        aria-labelledby="checklist-title"
        @close="emit('close')"
        @cancel.prevent="emit('close')"
        @click="onBackdrop"
    >
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="checklist-title" class="q-section">Vérifier avant de publier</h2>
                    <p class="q-hint mt-1">
                        {{ published ? 'Le questionnaire est déjà en ligne. Publier applique les modifications au lien public.' : 'Quelques contrôles sont effectués sur le contenu du questionnaire.' }}
                    </p>
                </div>
                <button type="button" class="q-tool-btn -mr-1 -mt-1" aria-label="Fermer" @click="emit('close')">
                    <AppIcon name="close" :size="18" />
                </button>
            </div>

            <div v-if="total === 0" class="q-alert q-alert-ok mt-5" role="status">
                <AppIcon name="check-circle" :size="18" />
                <span>Tout est prêt : le questionnaire peut être publié.</span>
            </div>

            <div v-if="errors.length" class="mt-5">
                <h3 class="q-label text-[var(--danger)]">À corriger avant de publier ({{ errors.length }})</h3>
                <ul class="mt-2 space-y-2">
                    <li
                        v-for="(item, index) in errors"
                        :key="`e-${index}`"
                        class="flex flex-wrap items-start justify-between gap-2 rounded-[10px] border border-[rgba(224,138,122,0.5)] bg-[var(--surface-2)] px-3 py-2.5"
                    >
                        <span class="flex min-w-0 flex-1 items-start gap-2 text-[13px] leading-[18px] text-[var(--ink)]">
                            <AppIcon name="alert" :size="16" class="mt-0.5 text-[var(--danger)]" />
                            <span class="min-w-0 break-words">{{ item.text }}</span>
                        </span>
                        <button v-if="item.target" type="button" class="q-btn-secondary !min-h-[36px]" @click="emit('correct', item.target)">
                            <AppIcon name="edit" :size="16" />
                            Corriger
                        </button>
                    </li>
                </ul>
            </div>

            <div v-if="warnings.length" class="mt-5">
                <h3 class="q-label">Points à vérifier ({{ warnings.length }})</h3>
                <ul class="mt-2 space-y-2">
                    <li
                        v-for="(item, index) in warnings"
                        :key="`w-${index}`"
                        class="flex flex-wrap items-start justify-between gap-2 rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] px-3 py-2.5"
                    >
                        <span class="flex min-w-0 flex-1 items-start gap-2 text-[13px] leading-[18px] text-[var(--ink)]">
                            <AppIcon name="info" :size="16" class="mt-0.5" />
                            <span class="min-w-0 break-words">{{ item.text }}</span>
                        </span>
                        <button v-if="item.target" type="button" class="q-btn-secondary !min-h-[36px]" @click="emit('correct', item.target)">
                            <AppIcon name="edit" :size="16" />
                            Corriger
                        </button>
                    </li>
                </ul>
            </div>

            <div class="q-divider mt-6 flex flex-wrap items-center justify-end gap-2 pt-5">
                <button type="button" class="q-btn-secondary" @click="emit('close')">
                    {{ ready ? 'Annuler' : 'Fermer' }}
                </button>
                <button v-if="ready" type="button" class="q-btn" @click="emit('publish')">
                    <AppIcon name="webhook" :size="18" />
                    {{ published ? 'Publier les modifications' : 'Publier' }}
                </button>
            </div>
        </div>
    </dialog>
</template>
