<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDateTime } from '@/utils/format.js';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    template: Object,
    response: Object,
    synthesis: Object,
});

const questions = computed(() => props.template.schema?.questions || []);

const themeEntries = computed(() => Object.entries(props.synthesis?.themeScores || {}));
const keyAnswers = computed(() => props.synthesis?.keyAnswers || []);
const verbatim = computed(() => props.synthesis?.verbatim || []);
const rawEntries = computed(() => Object.entries(props.response?.answers || {}));

function questionFor(id) {
    return questions.value.find((question) => question.id === id);
}

function questionLabel(id) {
    return questionFor(id)?.label || id;
}

function formatValue(id, value) {
    const question = questionFor(id);
    const display = (item) => {
        if (question?.type === 'oui_non') {
            return item === 'oui' ? 'Oui' : item === 'non' ? 'Non' : String(item);
        }
        if (question?.options) {
            const option = question.options.find((candidate) => candidate.id === item);
            if (option) return option.label;
        }
        return String(item);
    };
    if (Array.isArray(value)) {
        return value.length ? value.map(display).join(', ') : '—';
    }
    if (value === null || value === undefined || value === '') return '—';
    return display(value);
}

function printPage() {
    window.print();
}

function destroy() {
    if (confirm('Supprimer cette réponse ?')) {
        router.delete(route('inbox.destroy', [props.template.id, props.response.id]));
    }
}
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Synthèse" />

        <template #header>
            <Link
                :href="route('inbox.index', template.id)"
                class="q-link inline-flex items-center gap-1.5 text-[13px] font-semibold leading-[18px]"
            >
                <AppIcon name="arrow-left" :size="16" />
                Réponses
            </Link>
            <h1 class="q-title mt-2">Synthèse</h1>
            <p class="mt-1 text-[14px] leading-5 text-[var(--muted)]">
                {{ template.title }}
                <span v-if="response.submittedAt"> · {{ formatDateTime(response.submittedAt) }}</span>
            </p>
        </template>

        <div class="q-shell q-page">
            <div class="q-reading q-print-page">
                <div class="q-print-hide mb-7 flex flex-wrap items-center gap-2 print:hidden">
                    <button type="button" class="q-btn-secondary" @click="printPage">
                        <AppIcon name="print" :size="18" />
                        Imprimer
                    </button>
                    <button type="button" class="q-btn-danger" @click="destroy">
                        <AppIcon name="trash" :size="18" />
                        Supprimer
                    </button>
                    <Link :href="route('inbox.index', template.id)" class="q-btn-ghost">
                        Retour
                    </Link>
                </div>

                <p class="text-[17px] leading-7 text-[var(--ink)]">{{ synthesis.summary }}</p>

                <section class="q-divider mt-8 pt-6">
                    <h2 class="q-section">Scores par thème</h2>
                    <p v-if="themeEntries.length === 0" class="q-hint mt-2">Aucun score disponible.</p>
                    <dl v-else class="mt-3">
                        <div
                            v-for="[theme, score] in themeEntries"
                            :key="theme"
                            class="flex items-baseline justify-between gap-4 border-b border-[var(--line)] py-2.5"
                        >
                            <dt class="text-[16px] leading-6 text-[var(--ink)]">{{ theme }}</dt>
                            <dd class="q-num text-[16px] font-semibold leading-6 text-[var(--ink)]">{{ score }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="mt-8">
                    <h2 class="q-section">Réponses clés</h2>
                    <p v-if="keyAnswers.length === 0" class="q-hint mt-2">Aucune réponse clé.</p>
                    <dl v-else class="mt-3 space-y-4">
                        <div v-for="item in keyAnswers" :key="item.question">
                            <dt class="q-label">{{ item.question }}</dt>
                            <dd class="mt-1 text-[16px] leading-6 text-[var(--ink)]">{{ item.answer }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="mt-8">
                    <h2 class="q-section">Verbatim</h2>
                    <p v-if="verbatim.length === 0" class="q-hint mt-2">Aucun verbatim.</p>
                    <blockquote
                        v-for="item in verbatim"
                        :key="item.text"
                        class="mt-4 border-l-2 border-[var(--accent)] pl-4"
                    >
                        <p class="text-[13px] leading-[18px] text-[var(--muted)]">{{ item.question }}</p>
                        <p class="mt-1 text-[16px] leading-7 text-[var(--ink)]">{{ item.text }}</p>
                    </blockquote>
                </section>

                <section class="mt-8">
                    <h2 class="q-section">Réponses brutes</h2>
                    <p v-if="rawEntries.length === 0" class="q-hint mt-2">Aucune réponse enregistrée.</p>
                    <dl v-else class="mt-3 space-y-3">
                        <div v-for="[key, value] in rawEntries" :key="key">
                            <dt class="q-label">{{ questionLabel(key) }}</dt>
                            <dd class="mt-0.5 break-words text-[14px] leading-5 text-[var(--ink)]">{{ formatValue(key, value) }}</dd>
                        </div>
                    </dl>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
