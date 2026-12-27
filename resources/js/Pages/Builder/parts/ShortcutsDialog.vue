<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { nextTick, ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
});
const emit = defineEmits(['close']);

const dialogEl = ref(null);
const closeEl = ref(null);

watch(
    () => props.open,
    async (open) => {
        if (open) {
            await nextTick();
            if (dialogEl.value && !dialogEl.value.open) dialogEl.value.showModal();
            closeEl.value?.focus();
        } else if (dialogEl.value?.open) {
            dialogEl.value.close();
        }
    },
);

const groups = [
    {
        title: 'Édition',
        items: [
            { keys: ['Ctrl', 'Z'], label: 'Annuler la dernière modification' },
            { keys: ['Ctrl', 'Maj', 'Z'], label: 'Rétablir la modification annulée' },
            { keys: ['Ctrl', 'Y'], label: 'Rétablir (raccourci alternatif)' },
            { keys: ['Ctrl', 'S'], label: 'Enregistrer immédiatement' },
        ],
    },
    {
        title: 'Questions',
        items: [
            { keys: ['Alt', '↑'], label: 'Déplacer la question sélectionnée vers le haut' },
            { keys: ['Alt', '↓'], label: 'Déplacer la question sélectionnée vers le bas' },
            { keys: ['Ctrl', 'D'], label: 'Dupliquer la question sélectionnée' },
            { keys: ['/'], label: 'Ajouter une question' },
        ],
    },
    {
        title: 'Aide',
        items: [{ keys: ['?'], label: 'Afficher cette liste de raccourcis' }],
    },
];

function onBackdrop(event) {
    if (event.target === dialogEl.value) emit('close');
}
</script>

<template>
    <dialog
        ref="dialogEl"
        class="q-dialog"
        aria-labelledby="shortcuts-title"
        @close="emit('close')"
        @cancel.prevent="emit('close')"
        @click="onBackdrop"
    >
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="shortcuts-title" class="q-section">Raccourcis clavier</h2>
                    <p class="q-hint mt-1">
                        Les raccourcis d’édition restent natifs lorsque le curseur est dans un champ de texte.
                    </p>
                </div>
                <button ref="closeEl" type="button" class="q-tool-btn -mr-1 -mt-1" aria-label="Fermer" @click="emit('close')">
                    <AppIcon name="close" :size="18" />
                </button>
            </div>

            <div v-for="group in groups" :key="group.title" class="mt-5">
                <h3 class="q-label">{{ group.title }}</h3>
                <dl class="mt-2 divide-y divide-[var(--line)] rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)]">
                    <div v-for="item in group.items" :key="item.label" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-3 py-2.5">
                        <dt class="text-[13px] leading-[18px] text-[var(--ink)]">{{ item.label }}</dt>
                        <dd class="flex flex-none items-center gap-1">
                            <template v-for="(key, keyIndex) in item.keys" :key="key">
                                <span v-if="keyIndex > 0" class="text-[12px] text-[var(--muted)]" aria-hidden="true">+</span>
                                <kbd class="q-num rounded-[6px] border border-[var(--line-strong)] bg-[var(--surface)] px-1.5 py-0.5 text-[12px] font-semibold leading-4 text-[var(--ink)]">{{ key }}</kbd>
                            </template>
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </dialog>
</template>
