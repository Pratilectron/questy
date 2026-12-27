<script setup>
import AppDrawer from '@/Components/AppDrawer.vue';
import AppIcon from '@/Components/AppIcon.vue';
import AppModal from '@/Components/AppModal.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatNumber, plural, relativeTime } from '@/utils/format.js';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';
import ConfirmDeleteDialog from './Dashboard/parts/ConfirmDeleteDialog.vue';
import ModelPreviewDialog from './Dashboard/parts/ModelPreviewDialog.vue';
import TemplateCard from './Dashboard/parts/TemplateCard.vue';
import TrendChart from './Dashboard/parts/TrendChart.vue';

const props = defineProps({
    questionnaires: { type: Array, default: () => [] },
    models: { type: Array, default: () => [] },
    daily: { type: Array, default: () => [] },
    summary: {
        type: Object,
        default: () => ({
            total: 0,
            published: 0,
            drafts: 0,
            responses: 0,
            responsesLast7: 0,
            responsesPrev7: 0,
            responses30: 0,
            responsesPrev30: 0,
            views30: 0,
            uniqueVisitors30: 0,
            starts30: 0,
            completionRate: null,
        }),
    },
    activity: { type: Array, default: () => [] },
});

const page = usePage();

/* ---------- Filtres et tri ---------- */

const search = ref('');
const statusFilter = ref('tous');
const categoryFilter = ref('tous');
const sortBy = ref('recent');

function normalize(value) {
    return String(value || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '');
}

const categories = computed(() => {
    const unique = new Set(props.questionnaires.map((item) => item.category).filter(Boolean));
    return [...unique].sort((a, b) => a.localeCompare(b, 'fr'));
});

const statusCounts = computed(() => ({
    tous: props.questionnaires.length,
    publie: props.questionnaires.filter((item) => item.status === 'publie').length,
    brouillon: props.questionnaires.filter((item) => item.status !== 'publie').length,
}));

const statusOptions = computed(() => [
    { value: 'tous', label: 'Tous', count: statusCounts.value.tous },
    { value: 'publie', label: 'Publiés', count: statusCounts.value.publie },
    { value: 'brouillon', label: 'Brouillons', count: statusCounts.value.brouillon },
]);

const hasActiveFilters = computed(
    () => search.value.trim() !== '' || statusFilter.value !== 'tous' || categoryFilter.value !== 'tous',
);

const filtered = computed(() => {
    const needle = normalize(search.value.trim());
    const words = needle.split(/\s+/).filter(Boolean);
    const list = props.questionnaires.filter((item) => {
        if (statusFilter.value === 'publie' && item.status !== 'publie') return false;
        if (statusFilter.value === 'brouillon' && item.status === 'publie') return false;
        if (categoryFilter.value !== 'tous' && item.category !== categoryFilter.value) return false;
        if (words.length === 0) return true;
        const haystack = normalize(`${item.title} ${item.description} ${item.category}`);
        return words.every((word) => haystack.includes(word));
    });

    const time = (value) => {
        const date = value ? new Date(String(value).replace(' ', 'T')).getTime() : 0;
        return Number.isNaN(date) ? 0 : date;
    };

    return [...list].sort((a, b) => {
        if (sortBy.value === 'responses') {
            return (b.responses || 0) - (a.responses || 0) || time(b.updatedAt) - time(a.updatedAt);
        }
        if (sortBy.value === 'title') {
            return String(a.title).localeCompare(String(b.title), 'fr');
        }
        if (sortBy.value === 'created') {
            return time(b.createdAt) - time(a.createdAt);
        }
        return time(b.updatedAt) - time(a.updatedAt);
    });
});

function resetFilters() {
    search.value = '';
    statusFilter.value = 'tous';
    categoryFilter.value = 'tous';
}

/* ---------- Indicateurs ---------- */

function percent(value) {
    if (value === null || value === undefined) return '—';
    return `${Math.round(value * 1000) / 10} %`;
}

const responseTrend = computed(() => {
    const last = props.summary.responsesLast7 || 0;
    const prev = props.summary.responsesPrev7 || 0;
    if (prev === 0 && last === 0) return { text: 'Aucune sur 7 jours', tone: 'neutral', icon: null };
    if (prev === 0) return { text: `+${formatNumber(last)} sur 7 jours`, tone: 'up', icon: 'trend-up' };
    const change = Math.round(((last - prev) / prev) * 100);
    if (change > 0) return { text: `+${change} % vs 7 jours précédents`, tone: 'up', icon: 'trend-up' };
    if (change < 0) return { text: `${change} % vs 7 jours précédents`, tone: 'down', icon: 'trend-down' };
    return { text: 'Stable vs 7 jours précédents', tone: 'neutral', icon: null };
});

/* ---------- Actions ---------- */

const deleting = ref(null);
const deleteProcessing = ref(false);
const previewModel = ref(null);
const toast = ref('');
const toastError = ref(false);
let toastTimer = null;

function announce(message, isError = false) {
    toast.value = message;
    toastError.value = isError;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = '';
    }, 3500);
}

onBeforeUnmount(() => clearTimeout(toastTimer));

function duplicate(id) {
    previewModel.value = null;
    router.post(route('templates.duplicate', id));
}

async function copyPublicLink(item) {
    if (!item.publicUrl) return;
    try {
        await navigator.clipboard.writeText(item.publicUrl);
        announce(`Lien public copié pour « ${item.title} ».`);
    } catch {
        announce("Copie impossible depuis ce navigateur. Ouvrez le lien public pour le copier.", true);
    }
}

function askDelete(item) {
    deleting.value = item;
}

function confirmDelete() {
    if (!deleting.value || deleteProcessing.value) return;
    deleteProcessing.value = true;
    router.delete(route('templates.destroy', deleting.value.id), {
        preserveScroll: true,
        onFinish: () => {
            deleteProcessing.value = false;
            deleting.value = null;
        },
    });
}

/* ---------- Prochaines étapes ---------- */

const nextSteps = computed(() => {
    const items = props.questionnaires;
    const published = items.filter((item) => item.status === 'publie');
    const withResponses = items.filter((item) => (item.responses || 0) > 0);
    const steps = [];

    if (items.length === 0) {
        steps.push({
            done: false,
            title: 'Créez votre premier questionnaire',
            hint: 'Choisissez un modèle, adaptez les questions puis publiez-le.',
            action: { label: 'Voir les modèles', href: '#modeles' },
        });
    } else if (published.length === 0) {
        steps.push({
            done: false,
            title: 'Publiez un questionnaire',
            hint: 'Un brouillon publié obtient un lien public à partager.',
            action: { label: "Ouvrir l'éditeur", href: route('templates.edit', items[0].id) },
        });
    } else {
        steps.push({
            done: true,
            title: 'Un questionnaire est publié',
            hint: plural(published.length, 'questionnaire accessible', 'questionnaires accessibles') + ' via un lien public.',
        });
    }

    if (withResponses.length > 0) {
        steps.push({
            done: true,
            title: 'Vous recevez des réponses',
            hint: `${plural(props.summary.responses || 0, 'réponse collectée', 'réponses collectées')} au total.`,
            action: { label: 'Voir les réponses', href: route('inbox.index', withResponses[0].id) },
        });
    } else if (published.length > 0) {
        steps.push({
            done: false,
            title: 'Partagez votre lien public',
            hint: 'Copiez le lien, intégrez le questionnaire ou envoyez des liens privés.',
            action: { label: 'Partager', href: route('templates.share', published[0].id) },
        });
    } else {
        steps.push({
            done: false,
            title: 'Partagez votre questionnaire',
            hint: 'Le partage devient disponible dès qu’un questionnaire est publié.',
        });
    }

    const first = withResponses[0] || items[0];
    if (first) {
        steps.push({
            done: withResponses.length > 0,
            title: 'Analysez les résultats',
            hint: 'Taux de complétion, abandon par question et répartition des réponses.',
            action: { label: 'Ouvrir les statistiques', href: route('stats.show', first.id) },
        });
    }

    return steps;
});

const nextStepsDone = computed(() => nextSteps.value.filter((step) => step.done).length);

const activityStyles = {
    response: { icon: 'inbox', chip: 'border-[var(--accent)] text-[var(--accent-text)]' },
    webhook_ok: { icon: 'check-circle', chip: 'border-[var(--ok)] text-[var(--ok)]' },
    webhook_error: { icon: 'alert', chip: 'border-[var(--danger)] text-[var(--danger)]' },
};

function activityStyle(kind) {
    return activityStyles[kind] || activityStyles.response;
}

/* ---------- Liste « Mes questionnaires » (modale) ---------- */

const listOpen = ref(false);
const LIST_PAGE_SIZE = 8;
const listPage = ref(1);
const listTop = ref(null);

const listPageCount = computed(() => Math.max(1, Math.ceil(filtered.value.length / LIST_PAGE_SIZE)));

const pagedQuestionnaires = computed(() => {
    const start = (listPage.value - 1) * LIST_PAGE_SIZE;
    return filtered.value.slice(start, start + LIST_PAGE_SIZE);
});

const listRangeLabel = computed(() => {
    const total = filtered.value.length;
    if (total === 0) return '0 questionnaire';
    const start = (listPage.value - 1) * LIST_PAGE_SIZE + 1;
    const end = Math.min(total, listPage.value * LIST_PAGE_SIZE);
    return start === end ? `${end} sur ${total}` : `${start}–${end} sur ${total}`;
});

// Toute recherche, tout filtre ou tri change la liste : on revient en première page.
watch([search, statusFilter, categoryFilter, sortBy], () => {
    listPage.value = 1;
});

// Après une suppression par exemple, la page courante peut ne plus exister.
watch(listPageCount, (count) => {
    if (listPage.value > count) listPage.value = count;
});

watch(listOpen, (open) => {
    if (open) listPage.value = 1;
});

async function goToPage(next) {
    listPage.value = Math.min(Math.max(1, next), listPageCount.value);
    await nextTick();
    listTop.value?.closest('dialog')?.scrollTo({ top: 0, behavior: 'smooth' });
}

/* ---------- Tiroir « Activité » ---------- */

const activityOpen = ref(false);
const activityFilter = ref('all');

// La carte du tableau de bord reste compacte : 5 entrées, le tiroir montre tout.
const inlineActivity = computed(() => props.activity.slice(0, 5));

const activityCounts = computed(() => ({
    all: props.activity.length,
    response: props.activity.filter((item) => item.kind === 'response').length,
    webhook: props.activity.filter((item) => item.kind !== 'response').length,
}));

const activityOptions = computed(() => [
    { value: 'all', label: 'Tout', count: activityCounts.value.all },
    { value: 'response', label: 'Réponses', count: activityCounts.value.response },
    { value: 'webhook', label: 'Webhooks', count: activityCounts.value.webhook },
]);

const filteredActivity = computed(() => {
    if (activityFilter.value === 'response') return props.activity.filter((item) => item.kind === 'response');
    if (activityFilter.value === 'webhook') return props.activity.filter((item) => item.kind !== 'response');
    return props.activity;
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Tableau de bord" />

        <template #header>
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div class="min-w-0">
                    <h1 class="q-title">Tableau de bord</h1>
                    <p class="q-hint mt-1">Vue d’ensemble de vos questionnaires et des réponses reçues.</p>
                </div>
                <a href="#modeles" class="q-btn-secondary">
                    <AppIcon name="plus" :size="18" />
                    Nouveau questionnaire
                </a>
            </div>
        </template>

        <Transition
            enter-active-class="q-fade-enter-active"
            enter-from-class="q-fade-enter-from"
            leave-active-class="q-fade-leave-active"
            leave-to-class="q-fade-leave-to"
        >
            <div v-if="page.props.flash?.success" class="q-shell pt-4">
                <div class="q-alert q-alert-ok" role="status">
                    <AppIcon name="check-circle" :size="18" />
                    <span>{{ page.props.flash.success }}</span>
                </div>
            </div>
        </Transition>

        <div class="q-shell q-page">
            <!-- Indicateurs clés -->
            <section aria-label="Indicateurs clés">
                <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div class="q-card q-card-compact sm:p-5">
                        <dt class="flex items-center gap-2 text-[13px] leading-[18px] text-[var(--muted)]">
                            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-[8px] border border-[var(--line)] bg-[var(--surface-2)]">
                                <AppIcon name="document" :size="16" />
                            </span>
                            Questionnaires
                        </dt>
                        <dd class="mt-3">
                            <span class="q-kpi block">{{ formatNumber(summary.total) }}</span>
                            <span class="mt-1 block text-[13px] leading-[18px] text-[var(--muted)]">
                                {{ summary.published }} publié{{ summary.published > 1 ? 's' : '' }} · {{ summary.drafts }} brouillon{{ summary.drafts > 1 ? 's' : '' }}
                            </span>
                        </dd>
                    </div>

                    <div class="q-card q-card-compact sm:p-5">
                        <dt class="flex items-center gap-2 text-[13px] leading-[18px] text-[var(--muted)]">
                            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-[8px] border border-[var(--line)] bg-[var(--surface-2)]">
                                <AppIcon name="inbox" :size="16" />
                            </span>
                            Réponses reçues
                        </dt>
                        <dd class="mt-3">
                            <span class="q-kpi block">{{ formatNumber(summary.responses) }}</span>
                            <span
                                class="mt-1 flex items-center gap-1 text-[13px] leading-[18px]"
                                :class="responseTrend.tone === 'up' ? 'text-[var(--ok)]' : responseTrend.tone === 'down' ? 'text-[var(--danger)]' : 'text-[var(--muted)]'"
                            >
                                <AppIcon v-if="responseTrend.icon" :name="responseTrend.icon" :size="15" />
                                {{ responseTrend.text }}
                            </span>
                        </dd>
                    </div>

                    <div class="q-card q-card-compact sm:p-5">
                        <dt class="flex items-center gap-2 text-[13px] leading-[18px] text-[var(--muted)]">
                            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-[8px] border border-[var(--line)] bg-[var(--surface-2)]">
                                <AppIcon name="check-circle" :size="16" />
                            </span>
                            Taux de complétion
                        </dt>
                        <dd class="mt-3">
                            <span class="q-kpi block">{{ percent(summary.completionRate) }}</span>
                            <span class="mt-1 block text-[13px] leading-[18px] text-[var(--muted)]">
                                30 derniers jours · {{ formatNumber(summary.starts30) }} démarrage{{ summary.starts30 > 1 ? 's' : '' }}
                            </span>
                        </dd>
                    </div>

                    <div class="q-card q-card-compact sm:p-5">
                        <dt class="flex items-center gap-2 text-[13px] leading-[18px] text-[var(--muted)]">
                            <span class="flex h-7 w-7 flex-none items-center justify-center rounded-[8px] border border-[var(--line)] bg-[var(--surface-2)]">
                                <AppIcon name="preview" :size="16" />
                            </span>
                            Vues
                        </dt>
                        <dd class="mt-3">
                            <span class="q-kpi block">{{ formatNumber(summary.views30) }}</span>
                            <span class="mt-1 block text-[13px] leading-[18px] text-[var(--muted)]">
                                30 derniers jours · {{ formatNumber(summary.uniqueVisitors30) }} visiteur{{ summary.uniqueVisitors30 > 1 ? 's' : '' }} unique{{ summary.uniqueVisitors30 > 1 ? 's' : '' }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </section>

            <div class="mt-5 grid gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
                <!-- Colonne principale -->
                <div class="min-w-0 space-y-5">
                    <TrendChart :daily="daily" />

                    <section id="questionnaires" class="scroll-mt-6" aria-labelledby="mes-questionnaires">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                            <h2 id="mes-questionnaires" class="q-section">Mes questionnaires</h2>
                            <p class="q-num text-[13px] leading-[18px] text-[var(--muted)]" role="status">
                                <template v-if="hasActiveFilters">
                                    {{ filtered.length }} sur {{ questionnaires.length }} questionnaire{{ questionnaires.length > 1 ? 's' : '' }}
                                </template>
                                <template v-else>
                                    {{ plural(questionnaires.length, 'questionnaire', 'questionnaires') }}
                                </template>
                            </p>
                        </div>

                        <template v-if="questionnaires.length === 0">
                            <div class="q-card mt-4">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)]">
                                        <AppIcon name="document" :size="20" accent />
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-[16px] font-semibold leading-6 text-[var(--ink)]">
                                            Créez votre premier questionnaire
                                        </h3>
                                        <p class="q-hint mt-1 max-w-[60ch]">
                                            Aucun questionnaire pour le moment. Choisissez un modèle ci-dessous, adaptez-le à votre besoin, puis publiez-le pour recevoir vos premières réponses.
                                        </p>
                                    </div>
                                </div>
                                <ol class="mt-5 grid gap-3 sm:grid-cols-3">
                                    <li class="rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] p-3">
                                        <span class="q-num text-[12px] font-semibold text-[var(--accent-text)]">Étape 1</span>
                                        <p class="mt-1 text-[14px] font-semibold leading-5 text-[var(--ink)]">Choisir un modèle</p>
                                        <p class="mt-1 text-[13px] leading-[18px] text-[var(--muted)]">Satisfaction, candidature, quiz ou questionnaire vierge.</p>
                                    </li>
                                    <li class="rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] p-3">
                                        <span class="q-num text-[12px] font-semibold text-[var(--accent-text)]">Étape 2</span>
                                        <p class="mt-1 text-[14px] font-semibold leading-5 text-[var(--ink)]">Personnaliser et publier</p>
                                        <p class="mt-1 text-[13px] leading-[18px] text-[var(--muted)]">Questions, logique conditionnelle, apparence et consentement.</p>
                                    </li>
                                    <li class="rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] p-3">
                                        <span class="q-num text-[12px] font-semibold text-[var(--accent-text)]">Étape 3</span>
                                        <p class="mt-1 text-[14px] font-semibold leading-5 text-[var(--ink)]">Partager et analyser</p>
                                        <p class="mt-1 text-[13px] leading-[18px] text-[var(--muted)]">Lien public, iframe, liens privés, statistiques et export.</p>
                                    </li>
                                </ol>
                                <a href="#modeles" class="q-btn mt-5">
                                    <AppIcon name="grid" :size="18" />
                                    Parcourir les modèles
                                </a>
                            </div>
                        </template>

                        <template v-else>
                            <div class="q-card q-card-compact mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                                <div class="flex min-w-0 items-start gap-3">
                                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)]">
                                        <AppIcon name="document" :size="20" accent />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[14px] font-semibold leading-5 text-[var(--ink)]">
                                            {{ statusCounts.publie }} publié{{ statusCounts.publie > 1 ? 's' : '' }} · {{ statusCounts.brouillon }} brouillon{{ statusCounts.brouillon > 1 ? 's' : '' }}
                                        </p>
                                        <p class="q-hint mt-0.5">Recherchez, filtrez et gérez vos questionnaires dans une fenêtre dédiée.</p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    class="q-btn-secondary flex-none"
                                    aria-haspopup="dialog"
                                    @click="listOpen = true"
                                >
                                    <AppIcon name="list" :size="18" />
                                    Voir la liste
                                </button>
                            </div>
                        </template>
                    </section>
                </div>

                <!-- Colonne latérale -->
                <aside class="min-w-0 space-y-5" aria-label="Activité et prochaines étapes">
                    <section class="q-card q-card-compact sm:p-5" aria-labelledby="activity-title">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h2 id="activity-title" class="q-section">Activité récente</h2>
                                <p class="q-hint mt-0.5">Dernières réponses et livraisons de webhooks.</p>
                            </div>
                            <button
                                v-if="activity.length > 0"
                                type="button"
                                class="q-btn-ghost min-h-[36px] flex-none px-2 text-[var(--accent-text)]"
                                aria-haspopup="dialog"
                                @click="activityOpen = true"
                            >
                                Tout voir
                                <AppIcon name="arrow-right" :size="16" />
                            </button>
                        </div>

                        <ul v-if="inlineActivity.length" class="mt-4 space-y-1" role="list">
                            <li v-for="item in inlineActivity" :key="item.id">
                                <Link
                                    :href="item.href"
                                    class="flex items-start gap-3 rounded-[10px] px-2 py-2.5 -mx-2 transition-colors duration-150 hover:bg-[var(--surface-2)]"
                                >
                                    <span
                                        class="mt-0.5 flex h-8 w-8 flex-none items-center justify-center rounded-[8px] border bg-[var(--surface-2)]"
                                        :class="activityStyle(item.kind).chip"
                                    >
                                        <AppIcon :name="activityStyle(item.kind).icon" :size="16" />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[13px] font-semibold leading-[18px] text-[var(--ink)]">{{ item.title }}</span>
                                        <span class="mt-0.5 block truncate text-[13px] leading-[18px] text-[var(--ink)]">{{ item.templateTitle }}</span>
                                        <span class="mt-0.5 block text-[12px] leading-4 text-[var(--muted)]">
                                            {{ item.meta }} · {{ relativeTime(item.at) }}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        </ul>
                        <p v-else class="q-hint mt-3">
                            Aucune activité récente. Les nouvelles réponses et les livraisons de webhooks apparaîtront ici.
                        </p>
                    </section>

                    <section class="q-card q-card-compact sm:p-5" aria-labelledby="steps-title">
                        <div class="flex items-baseline justify-between gap-3">
                            <h2 id="steps-title" class="q-section">Prochaines étapes</h2>
                            <span class="q-num q-pill">{{ nextStepsDone }}/{{ nextSteps.length }}</span>
                        </div>

                        <ol class="mt-4 space-y-4">
                            <li v-for="(step, index) in nextSteps" :key="index" class="flex items-start gap-3">
                                <span
                                    class="mt-0.5 flex h-6 w-6 flex-none items-center justify-center rounded-full border"
                                    :class="step.done ? 'border-[var(--accent)] bg-[var(--accent)] text-[var(--accent-ink)]' : 'border-[var(--line-strong)] text-[var(--muted)]'"
                                >
                                    <AppIcon :name="step.done ? 'check' : 'clock'" :size="14" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[14px] font-semibold leading-5" :class="step.done ? 'text-[var(--muted)]' : 'text-[var(--ink)]'">
                                        {{ step.title }}
                                    </p>
                                    <p class="q-hint mt-0.5 text-[13px] leading-[18px]">{{ step.hint }}</p>
                                    <component
                                        :is="step.action.href.startsWith('#') ? 'a' : Link"
                                        v-if="step.action"
                                        :href="step.action.href"
                                        class="q-link mt-1.5 inline-flex text-[13px] font-semibold leading-[18px]"
                                    >
                                        {{ step.action.label }}
                                        <AppIcon name="arrow-right" :size="15" class="ml-1" />
                                    </component>
                                </div>
                            </li>
                        </ol>
                    </section>
                </aside>
            </div>

            <!-- Modèles -->
            <section id="modeles" class="mt-12 scroll-mt-6" aria-labelledby="modeles-titre">
                <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                    <h2 id="modeles-titre" class="q-section">Modèles</h2>
                    <p class="q-hint">Dupliquez un modèle pour créer un questionnaire en quelques secondes.</p>
                </div>

                <p v-if="models.length === 0" class="q-hint mt-3">Aucun modèle disponible.</p>

                <div v-else class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <article v-for="item in models" :key="item.id" class="q-card q-card-compact flex flex-col sm:p-5">
                        <div class="flex items-center gap-2">
                            <span v-if="item.category" class="q-pill">{{ item.category }}</span>
                            <span class="q-num text-[12px] leading-4 text-[var(--muted)]">
                                {{ item.questionCount }} question{{ item.questionCount > 1 ? 's' : '' }}
                            </span>
                        </div>
                        <h3 class="mt-2 text-[16px] font-semibold leading-6 text-[var(--ink)]">{{ item.title }}</h3>
                        <p class="q-clamp-2 mt-1.5 flex-1 text-sm leading-5 text-[var(--muted)]">{{ item.description }}</p>
                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <button type="button" class="q-btn-secondary" @click="previewModel = item">
                                <AppIcon name="preview" :size="18" />
                                Aperçu
                            </button>
                            <button type="button" class="q-btn" @click="duplicate(item.id)">
                                <AppIcon name="duplicate" :size="18" />
                                Dupliquer
                            </button>
                        </div>
                    </article>
                </div>
            </section>
        </div>

        <ModelPreviewDialog
            v-if="previewModel"
            :model="previewModel"
            @close="previewModel = null"
            @use="(model) => duplicate(model.id)"
        />

        <ConfirmDeleteDialog
            v-if="deleting"
            :template="deleting"
            :processing="deleteProcessing"
            @close="deleting = null"
            @confirm="confirmDelete"
        />

        <AppDrawer
            :open="activityOpen"
            title="Activité"
            description="Toutes les réponses reçues et livraisons de webhooks, les plus récentes d’abord."
            @close="activityOpen = false"
        >
            <div class="q-seg" role="group" aria-label="Filtrer l’activité">
                <button
                    v-for="option in activityOptions"
                    :key="option.value"
                    type="button"
                    class="q-seg-item"
                    :aria-pressed="activityFilter === option.value ? 'true' : 'false'"
                    @click="activityFilter = option.value"
                >
                    {{ option.label }}
                    <span class="q-num text-[11px] opacity-80">{{ option.count }}</span>
                </button>
            </div>

            <p class="mt-3 text-[12px] leading-4 text-[var(--muted)]" role="status" aria-live="polite">
                {{ filteredActivity.length }} entrée{{ filteredActivity.length > 1 ? 's' : '' }} affichée{{ filteredActivity.length > 1 ? 's' : '' }}
            </p>

            <ul v-if="filteredActivity.length" class="mt-3 space-y-1" role="list">
                <li v-for="item in filteredActivity" :key="item.id">
                    <Link
                        :href="item.href"
                        class="q-list-row -mx-2 flex items-start gap-3 rounded-[10px] px-2 py-2.5"
                        @click="activityOpen = false"
                    >
                        <span
                            class="mt-0.5 flex h-8 w-8 flex-none items-center justify-center rounded-[8px] border bg-[var(--surface-2)]"
                            :class="activityStyle(item.kind).chip"
                        >
                            <AppIcon :name="activityStyle(item.kind).icon" :size="16" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[13px] font-semibold leading-[18px] text-[var(--ink)]">{{ item.title }}</span>
                            <span class="mt-0.5 block break-words text-[13px] leading-[18px] text-[var(--ink)]">{{ item.templateTitle }}</span>
                            <span class="mt-0.5 block text-[12px] leading-4 text-[var(--muted)]">
                                {{ item.meta }} · {{ relativeTime(item.at) }}
                            </span>
                        </span>
                    </Link>
                </li>
            </ul>

            <div v-else class="mt-6 rounded-[var(--radius-control)] border border-dashed border-[var(--line-strong)] px-4 py-8 text-center">
                <AppIcon name="inbox" :size="22" class="mx-auto" />
                <p class="mt-2 text-[14px] leading-5 text-[var(--muted)]">Aucune activité pour ce filtre.</p>
            </div>
        </AppDrawer>

        <!-- Modale « Mes questionnaires » -->
        <AppModal
            :open="listOpen"
            wide
            title="Mes questionnaires"
            description="Recherchez, filtrez et gérez vos questionnaires."
            @close="listOpen = false"
        >
            <p ref="listTop" class="text-[13px] leading-[18px] text-[var(--muted)]" role="status">
                <template v-if="hasActiveFilters">
                    {{ filtered.length }} sur {{ questionnaires.length }} questionnaire{{ questionnaires.length > 1 ? 's' : '' }}
                </template>
                <template v-else>
                    {{ plural(questionnaires.length, 'questionnaire', 'questionnaires') }}
                </template>
            </p>

            <div class="mt-3 space-y-3">
                <div class="relative">
                    <label for="dashboard-search" class="sr-only">Rechercher un questionnaire</label>
                    <AppIcon name="search" :size="18" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        id="dashboard-search"
                        v-model="search"
                        type="search"
                        class="q-field pl-10 pr-10"
                        placeholder="Rechercher par titre, description ou catégorie…"
                        autocomplete="off"
                    />
                    <button
                        v-if="search"
                        type="button"
                        class="q-tool-btn absolute right-1 top-1/2 -translate-y-1/2"
                        aria-label="Effacer la recherche"
                        @click="search = ''"
                    >
                        <AppIcon name="close" :size="16" />
                    </button>
                </div>

                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <span id="status-filter-label" class="q-label mb-1.5">Statut</span>
                        <div class="q-seg" role="group" aria-labelledby="status-filter-label">
                            <button
                                v-for="option in statusOptions"
                                :key="option.value"
                                type="button"
                                class="q-seg-item"
                                :aria-pressed="statusFilter === option.value ? 'true' : 'false'"
                                @click="statusFilter = option.value"
                            >
                                {{ option.label }}
                                <span class="q-num text-[11px] opacity-80">{{ option.count }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-2">
                        <div v-if="categories.length > 1">
                            <label for="dashboard-category" class="q-label mb-1.5">Catégorie</label>
                            <select id="dashboard-category" v-model="categoryFilter" class="q-field min-h-[40px] w-[150px] py-2 text-[13px]">
                                <option value="tous">Toutes</option>
                                <option v-for="category in categories" :key="category" :value="category">{{ category }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="dashboard-sort" class="q-label mb-1.5">Trier par</label>
                            <select id="dashboard-sort" v-model="sortBy" class="q-field min-h-[40px] w-[170px] py-2 text-[13px]">
                                <option value="recent">Activité récente</option>
                                <option value="responses">Nombre de réponses</option>
                                <option value="created">Création récente</option>
                                <option value="title">Titre (A → Z)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <p v-if="toast" class="text-[13px] leading-[18px]" :class="toastError ? 'text-[var(--danger)]' : 'text-[var(--ok)]'" role="status">
                    {{ toast }}
                </p>
            </div>

            <div v-if="filtered.length === 0" class="mt-4 rounded-[var(--radius-control)] border border-dashed border-[var(--line-strong)] px-4 py-8 text-center">
                <AppIcon name="search" :size="22" class="mx-auto" />
                <p class="mt-2 text-[14px] leading-5 text-[var(--muted)]">Aucun questionnaire ne correspond à ces critères.</p>
                <button type="button" class="q-btn-secondary mt-3" @click="resetFilters">
                    <AppIcon name="refresh" :size="18" />
                    Réinitialiser les filtres
                </button>
            </div>

            <template v-else>
                <ul class="mt-4 space-y-3" role="list">
                    <li v-for="item in pagedQuestionnaires" :key="item.id">
                        <TemplateCard
                            :item="item"
                            @duplicate="duplicate"
                            @remove="askDelete"
                            @copy="copyPublicLink"
                        />
                    </li>
                </ul>

                <nav
                    v-if="listPageCount > 1"
                    class="q-divider mt-4 flex flex-wrap items-center justify-between gap-3 pt-4"
                    aria-label="Pagination des questionnaires"
                >
                    <p class="q-num text-[13px] leading-[18px] text-[var(--muted)]">
                        {{ listRangeLabel }}
                    </p>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="q-btn-secondary min-h-[36px] px-3"
                            :disabled="listPage <= 1"
                            @click="goToPage(listPage - 1)"
                        >
                            <AppIcon name="arrow-left" :size="16" />
                            Précédent
                        </button>
                        <span class="q-num min-w-[84px] text-center text-[13px] leading-[18px] text-[var(--ink)]" aria-live="polite">
                            Page {{ listPage }} / {{ listPageCount }}
                        </span>
                        <button
                            type="button"
                            class="q-btn-secondary min-h-[36px] px-3"
                            :disabled="listPage >= listPageCount"
                            @click="goToPage(listPage + 1)"
                        >
                            Suivant
                            <AppIcon name="arrow-right" :size="16" />
                        </button>
                    </div>
                </nav>
            </template>
        </AppModal>
    </AuthenticatedLayout>
</template>
