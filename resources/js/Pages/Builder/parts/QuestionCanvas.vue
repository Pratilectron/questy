<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed, ref } from 'vue';
import { isQuestionVisible } from '../builder';
import QuestionBlock from './QuestionBlock.vue';

const props = defineProps({
    form: { type: Object, required: true },
    selectedId: { type: String, default: null },
    testAnswers: { type: Object, required: true },
});
const emit = defineEmits(['select', 'select-settings', 'add', 'duplicate', 'remove', 'move', 'reorder', 'reset-test']);

const questions = computed(() => props.form.schema.questions || []);
const settings = computed(() => props.form.schema.settings || {});

const answeredCount = computed(
    () =>
        Object.values(props.testAnswers).filter((value) => {
            if (value === undefined || value === null || value === '') return false;
            if (Array.isArray(value)) return value.length > 0;
            return true;
        }).length,
);
const testActive = computed(() => answeredCount.value > 0);
const hiddenIds = computed(() => {
    const hidden = new Set();
    if (!testActive.value) return hidden;
    for (const question of questions.value) {
        if (!isQuestionVisible(question, props.testAnswers)) hidden.add(question.id);
    }
    return hidden;
});
const visibleCount = computed(() => questions.value.filter((question) => !hiddenIds.value.has(question.id)).length);

const dragIndex = ref(null);

function onDragStart(index) {
    dragIndex.value = index;
}

function onDrop(index) {
    if (dragIndex.value === null || dragIndex.value === index) {
        dragIndex.value = null;
        return;
    }
    emit('reorder', dragIndex.value, index);
    dragIndex.value = null;
}

function onDragEnd() {
    dragIndex.value = null;
}
</script>

<template>
    <div>
        <div class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-2">
            <div class="flex min-w-0 items-center gap-2">
                <h2 class="q-label">Aperçu en direct</h2>
                <span class="q-hint text-[13px] leading-[18px]">Vos réponses de test ne sont jamais enregistrées.</span>
            </div>
            <div v-if="testActive" class="ml-auto flex items-center gap-2">
                <span class="q-pill q-pill-accent">
                    Test · {{ answeredCount }} réponse{{ answeredCount > 1 ? 's' : '' }} · {{ visibleCount }}/{{ questions.length }} visible{{ visibleCount > 1 ? 's' : '' }}
                </span>
                <button type="button" class="q-btn-ghost min-h-[36px] px-2" @click="emit('reset-test')">
                    <AppIcon name="refresh" :size="16" />
                    Réinitialiser
                </button>
            </div>
        </div>

        <div class="space-y-3">
            <!-- Écran d’accueil -->
            <article class="rounded-[14px] border border-[var(--line)] bg-[var(--surface)] transition-colors duration-150 hover:border-[var(--line-strong)]">
                <div class="flex items-center gap-2 border-b border-[var(--line)] px-2 py-1.5">
                    <span class="q-tool-btn pointer-events-none">
                        <AppIcon name="home" :size="16" />
                    </span>
                    <span class="text-[12px] font-semibold leading-4 text-[var(--muted)]">Écran d’accueil</span>
                    <button
                        type="button"
                        class="q-btn-ghost ml-auto min-h-[32px] px-2 text-[12px]"
                        @click="emit('select-settings')"
                    >
                        <AppIcon name="edit" :size="14" />
                        Modifier
                    </button>
                </div>
                <div class="px-4 py-4 sm:px-5">
                    <p class="text-[13px] font-semibold leading-[18px] text-[var(--muted)]">
                        {{ form.title || 'Titre du questionnaire' }}
                    </p>
                    <p class="q-title mt-1.5 text-[22px] leading-[30px]">
                        {{ settings.welcomeTitle || form.title || 'Titre d’accueil' }}
                    </p>
                    <p class="mt-2 text-[14px] leading-6 text-[var(--muted)]">
                        {{ settings.welcomeText || form.description || 'Ajoutez un texte d’accueil dans les paramètres du questionnaire.' }}
                    </p>
                    <span class="q-btn mt-4 opacity-90" aria-hidden="true">
                        <AppIcon name="play" :size="18" />
                        Commencer
                    </span>
                </div>
            </article>

            <!-- Empty state -->
            <div
                v-if="questions.length === 0"
                class="rounded-[14px] border border-dashed border-[var(--line-strong)] bg-[var(--surface)] px-5 py-10 text-center"
            >
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-[12px] border border-[var(--line)] bg-[var(--surface-2)]">
                    <AppIcon name="document" :size="22" accent />
                </span>
                <h3 class="q-section mt-4">Ce questionnaire n’a pas encore de question</h3>
                <p class="q-hint mx-auto mt-1 max-w-[420px]">
                    Ajoutez une première question : texte, choix, oui / non, échelle… Vous pourrez tout modifier ensuite.
                </p>
                <button type="button" class="q-btn mt-5" @click="emit('add', null)">
                    <AppIcon name="plus" :size="18" />
                    Ajouter une question
                </button>
            </div>

            <!-- Questions -->
            <template v-else>
                <QuestionBlock
                    v-for="(question, index) in questions"
                    :key="question.id"
                    :question="question"
                    :index="index"
                    :total="questions.length"
                    :selected="question.id === selectedId"
                    :dimmed="hiddenIds.has(question.id)"
                    :answers="testAnswers"
                    @select="emit('select', question.id)"
                    @duplicate="emit('duplicate', question)"
                    @remove="emit('remove', question)"
                    @move-up="emit('move', index, -1)"
                    @move-down="emit('move', index, 1)"
                    @insert-after="emit('add', question.id)"
                    @drag-start="onDragStart"
                    @drag-end="onDragEnd"
                    @drop-on="onDrop"
                />

                <button
                    type="button"
                    class="flex min-h-[52px] w-full items-center justify-center gap-2 rounded-[14px] border border-dashed border-[var(--line-strong)] bg-transparent px-4 text-[14px] font-semibold text-[var(--muted)] transition-colors duration-150 hover:border-[var(--accent)] hover:bg-[var(--surface)] hover:text-[var(--ink)]"
                    @click="emit('add', questions[questions.length - 1]?.id ?? null)"
                >
                    <AppIcon name="plus" :size="18" />
                    Ajouter une question à la fin
                </button>
            </template>

            <!-- Consentement et fin -->
            <article
                v-if="questions.length > 0"
                class="rounded-[14px] border border-[var(--line)] bg-[var(--surface)] transition-colors duration-150 hover:border-[var(--line-strong)]"
            >
                <div class="flex items-center gap-2 border-b border-[var(--line)] px-2 py-1.5">
                    <span class="q-tool-btn pointer-events-none">
                        <AppIcon name="check-circle" :size="16" />
                    </span>
                    <span class="text-[12px] font-semibold leading-4 text-[var(--muted)]">Consentement et fin</span>
                    <button
                        type="button"
                        class="q-btn-ghost ml-auto min-h-[32px] px-2 text-[12px]"
                        @click="emit('select-settings')"
                    >
                        <AppIcon name="edit" :size="14" />
                        Modifier
                    </button>
                </div>
                <div class="px-4 py-4 sm:px-5">
                    <p class="q-section text-[16px] leading-6">Consentement</p>
                    <p class="mt-1.5 text-[14px] leading-6 text-[var(--muted)]">
                        {{ settings.consentText || 'Ajoutez le texte de consentement dans les paramètres.' }}
                    </p>
                    <span class="q-check-label mt-3 items-center" aria-hidden="true">
                        <span class="q-check pointer-events-none"></span>
                        <span class="font-medium">J’accepte</span>
                    </span>
                    <div class="q-divider mt-4 pt-3">
                        <p class="text-[12px] font-semibold leading-4 text-[var(--muted)]">Texte de fin</p>
                        <p class="mt-1 text-[14px] leading-6 text-[var(--ink)]">
                            {{ settings.closingText || 'Merci.' }}
                        </p>
                    </div>
                </div>
            </article>
        </div>
    </div>
</template>
