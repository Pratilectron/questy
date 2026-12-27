<script setup>
import AppDrawer from '@/Components/AppDrawer.vue';
import AppIcon from '@/Components/AppIcon.vue';
import { computed, ref, watch } from 'vue';
import { typeLabel, typeMeta } from '../builder';

const props = defineProps({
    open: { type: Boolean, default: false },
    questions: { type: Array, required: true },
    selectedId: { type: String, default: null },
    panel: { type: String, default: 'question' },
});
const emit = defineEmits(['close', 'select', 'add']);

const search = ref('');

watch(
    () => props.open,
    (value) => {
        if (value) search.value = '';
    },
);

function fold(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

const filtered = computed(() => {
    const needle = fold(search.value);
    return props.questions
        .map((question, index) => ({ question, index }))
        .filter(({ question }) => {
            if (!needle) return true;
            return fold(question.label).includes(needle) || fold(typeLabel(question.type)).includes(needle);
        });
});

function pick(id) {
    emit('select', id);
}

function add() {
    emit('add');
}
</script>

<template>
    <AppDrawer
        :open="open"
        :title="`Questions (${questions.length})`"
        description="Parcourez, recherchez et sélectionnez une question."
        @close="emit('close')"
    >
        <label class="sr-only" for="drawer-question-search">Rechercher une question</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center" aria-hidden="true">
                <AppIcon name="search" :size="18" />
            </span>
            <input
                id="drawer-question-search"
                v-model="search"
                type="search"
                class="q-field pl-10"
                placeholder="Rechercher par libellé ou type…"
                autocomplete="off"
            />
        </div>

        <p class="mt-3 text-[12px] leading-4 text-[var(--muted)]" role="status" aria-live="polite">
            {{ filtered.length }} question{{ filtered.length > 1 ? 's' : '' }} affichée{{ filtered.length > 1 ? 's' : '' }}
        </p>

        <ol v-if="filtered.length" class="mt-3 space-y-2">
            <li v-for="{ question, index } in filtered" :key="question.id">
                <button
                    type="button"
                    class="flex min-h-[52px] w-full items-start gap-3 rounded-[var(--radius-control)] border px-3 py-2.5 text-left transition-colors duration-150"
                    :class="
                        panel === 'question' && question.id === selectedId
                            ? 'border-[var(--accent)] bg-[var(--surface-2)]'
                            : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--line-strong)] hover:bg-[var(--surface-2)]'
                    "
                    :aria-current="panel === 'question' && question.id === selectedId ? 'true' : undefined"
                    @click="pick(question.id)"
                >
                    <span
                        class="q-num mt-0.5 inline-flex h-6 w-6 flex-none items-center justify-center rounded-[7px] text-[11px] font-semibold"
                        :class="
                            panel === 'question' && question.id === selectedId
                                ? 'bg-[var(--accent)] text-[var(--accent-ink)]'
                                : 'bg-[var(--surface-2)] text-[var(--muted)]'
                        "
                    >
                        {{ index + 1 }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span
                            class="block break-words text-[14px] font-semibold leading-5"
                            :class="question.label ? 'text-[var(--ink)]' : 'text-[var(--muted)]'"
                        >
                            {{ question.label || 'Question sans libellé' }}
                        </span>
                        <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] leading-4 text-[var(--muted)]">
                            <span class="inline-flex items-center gap-1">
                                <AppIcon :name="typeMeta(question.type).icon" :size="14" />
                                {{ typeLabel(question.type) }}
                            </span>
                            <span v-if="question.required" class="q-pill q-pill-accent">Obligatoire</span>
                            <span v-if="question.logic?.whenQuestionId" class="q-pill">
                                <AppIcon name="funnel" :size="12" />
                                Condition
                            </span>
                        </span>
                    </span>
                </button>
            </li>
        </ol>

        <div v-else class="mt-6 rounded-[var(--radius-control)] border border-dashed border-[var(--line-strong)] px-4 py-8 text-center">
            <AppIcon name="search" :size="22" class="mx-auto" />
            <p class="mt-2 text-[14px] leading-5 text-[var(--muted)]">
                {{
                    questions.length === 0
                        ? 'Aucune question pour le moment. Ajoutez la première.'
                        : 'Aucune question ne correspond à votre recherche.'
                }}
            </p>
        </div>

        <template #footer>
            <button type="button" class="q-btn w-full" @click="add">
                <AppIcon name="plus" :size="18" />
                Ajouter une question
            </button>
        </template>
    </AppDrawer>
</template>
