<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed, nextTick, ref, watch } from 'vue';
import { QUESTION_TYPES } from '../builder';

const props = defineProps({
    open: { type: Boolean, default: false },
    position: { type: String, default: '' },
});
const emit = defineEmits(['close', 'select']);

const dialogEl = ref(null);
const searchEl = ref(null);
const query = ref('');

function normalize(value) {
    return String(value || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
}

const filtered = computed(() => {
    const needle = normalize(query.value.trim());
    if (!needle) return QUESTION_TYPES;
    const words = needle.split(/\s+/);
    return QUESTION_TYPES.filter((type) => {
        const haystack = normalize(`${type.label} ${type.description} ${type.keywords}`);
        return words.every((word) => haystack.includes(word));
    });
});

watch(
    () => props.open,
    async (open) => {
        if (open) {
            query.value = '';
            await nextTick();
            if (dialogEl.value && !dialogEl.value.open) dialogEl.value.showModal();
            searchEl.value?.focus();
        } else if (dialogEl.value?.open) {
            dialogEl.value.close();
        }
    },
);

function choose(type) {
    if (!type) return;
    emit('select', type);
}

function onSearchKey(event) {
    if (event.key === 'Enter') {
        event.preventDefault();
        choose(filtered.value[0]?.value);
    }
}

function onBackdrop(event) {
    if (event.target === dialogEl.value) emit('close');
}
</script>

<template>
    <dialog
        ref="dialogEl"
        class="q-dialog"
        aria-labelledby="add-question-title"
        @close="emit('close')"
        @cancel.prevent="emit('close')"
        @click="onBackdrop"
    >
        <div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="add-question-title" class="q-section">Ajouter une question</h2>
                    <p class="q-hint mt-1">
                        {{ position || 'Choisissez un type de réponse. Vous pourrez le modifier ensuite.' }}
                    </p>
                </div>
                <button type="button" class="q-tool-btn -mr-1 -mt-1" aria-label="Fermer" @click="emit('close')">
                    <AppIcon name="close" :size="18" />
                </button>
            </div>

            <div class="mt-4">
                <label class="sr-only" for="add-question-search">Rechercher un type de question</label>
                <input
                    id="add-question-search"
                    ref="searchEl"
                    v-model="query"
                    type="search"
                    class="q-field"
                    placeholder="Rechercher : choix, échelle, e-mail…"
                    autocomplete="off"
                    @keydown="onSearchKey"
                />
            </div>

            <ul v-if="filtered.length" class="mt-4 grid gap-2 sm:grid-cols-2" role="list">
                <li v-for="type in filtered" :key="type.value">
                    <button
                        type="button"
                        class="flex h-full min-h-[64px] w-full items-start gap-3 rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] p-3 text-left transition-colors duration-150 hover:border-[var(--accent)]"
                        @click="choose(type.value)"
                    >
                        <span class="mt-0.5 flex h-9 w-9 flex-none items-center justify-center rounded-[8px] border border-[var(--line)] bg-[var(--surface)]">
                            <AppIcon :name="type.icon" :size="18" accent />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-[14px] font-semibold leading-5 text-[var(--ink)]">{{ type.label }}</span>
                            <span class="mt-0.5 block text-[12px] leading-4 text-[var(--muted)]">{{ type.description }}</span>
                        </span>
                    </button>
                </li>
            </ul>
            <div v-else class="mt-4 rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] p-4">
                <p class="q-hint">Aucun type ne correspond à « {{ query }} ».</p>
                <button type="button" class="q-btn-secondary mt-3" @click="query = ''">Effacer la recherche</button>
            </div>

            <p class="q-hint mt-4 text-[12px] leading-4">Entrée ajoute le premier type affiché. Échap ferme cette fenêtre.</p>
        </div>
    </dialog>
</template>
