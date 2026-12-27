<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

const props = defineProps({
    responses: { type: Array, default: () => [] },
});

const page = usePage();

/* ---------- Filtres et recherche ---------- */

const statusFilter = ref('all');
const search = ref('');

function fold(value) {
    return String(value || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

const counts = computed(() => ({
    all: props.responses.length,
    soumise: props.responses.filter((item) => item.status === 'soumise').length,
    brouillon: props.responses.filter((item) => item.status !== 'soumise').length,
}));

const filters = computed(() => [
    { value: 'all', label: 'Toutes', count: counts.value.all },
    { value: 'soumise', label: 'Soumises', count: counts.value.soumise },
    { value: 'brouillon', label: 'Brouillons', count: counts.value.brouillon },
]);

const filtered = computed(() => {
    const needle = fold(search.value);
    return props.responses.filter((item) => {
        if (statusFilter.value === 'soumise' && item.status !== 'soumise') return false;
        if (statusFilter.value === 'brouillon' && item.status === 'soumise') return false;
        if (!needle) return true;
        return fold(item.questionnaire?.title).includes(needle);
    });
});

function resetFilters() {
    search.value = '';
    statusFilter.value = 'all';
}

/* ---------- Mise en forme ---------- */

function formatDate(value) {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return '—';
    try {
        return new Intl.DateTimeFormat('fr-FR', { dateStyle: 'medium', timeStyle: 'short' }).format(date);
    } catch {
        return date.toLocaleString();
    }
}

function statusLabel(item) {
    return item.status === 'soumise' ? 'Soumise' : 'Brouillon';
}

function dateLabel(item) {
    return item.status === 'soumise'
        ? `Soumise le ${formatDate(item.submittedAt)}`
        : `Démarrée le ${formatDate(item.startedAt)}`;
}

/* ---------- Modale de détail ---------- */

const detailDialog = ref(null);
const deleteDialog = ref(null);
const active = ref(null);
const deleting = ref(false);
let lastFocus = null;

function openDetail(item) {
    active.value = item;
    lastFocus = document.activeElement;
    document.body.style.overflow = 'hidden';
    nextTick(() => {
        if (detailDialog.value && !detailDialog.value.open) detailDialog.value.showModal();
    });
}

function closeDetail() {
    if (deleting.value) return;
    if (detailDialog.value?.open) detailDialog.value.close();
    active.value = null;
    document.body.style.overflow = '';
    if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus({ preventScroll: true });
    lastFocus = null;
}

function onDetailBackdrop(event) {
    if (event.target === detailDialog.value) closeDetail();
}

function openDelete() {
    deleting.value = false;
    nextTick(() => {
        if (deleteDialog.value && !deleteDialog.value.open) deleteDialog.value.showModal();
    });
}

function closeDelete() {
    if (deleting.value) return;
    if (deleteDialog.value?.open) deleteDialog.value.close();
    if (detailDialog.value && !detailDialog.value.open && active.value) {
        // Le détail est toujours ouvert derrière : on rend le focus à la modale de détail.
        detailDialog.value.showModal();
    }
}

function onDeleteBackdrop(event) {
    if (event.target === deleteDialog.value) closeDelete();
}

function confirmDelete() {
    if (!active.value || deleting.value) return;
    const target = active.value;
    deleting.value = true;
    router.delete(route('my-responses.destroy', target.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (deleteDialog.value?.open) deleteDialog.value.close();
            if (detailDialog.value?.open) detailDialog.value.close();
            active.value = null;
            document.body.style.overflow = '';
            deleting.value = false;
        },
        onError: () => {
            deleting.value = false;
        },
        onFinish: () => {
            deleting.value = false;
        },
    });
}

watch(
    () => props.responses,
    () => {
        if (active.value) {
            const still = props.responses.find((item) => item.id === active.value.id);
            if (!still) {
                if (detailDialog.value?.open) detailDialog.value.close();
                active.value = null;
                document.body.style.overflow = '';
            }
        }
    },
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Mes réponses" />

        <template #header>
            <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div class="min-w-0">
                    <h1 class="q-title">Mes réponses</h1>
                    <p class="q-hint mt-1">Retrouvez les questionnaires auxquels vous avez répondu et reprenez vos brouillons.</p>
                </div>
                <Link :href="route('dashboard')" class="q-btn-secondary">
                    <AppIcon name="home" :size="18" />
                    Tableau de bord
                </Link>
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
            <!-- État vide : aucune réponse -->
            <section v-if="responses.length === 0" class="q-card mx-auto max-w-[560px] text-center" aria-labelledby="empty-title">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-[12px] border border-[var(--line)] bg-[var(--surface-2)]">
                    <AppIcon name="inbox" :size="22" accent />
                </span>
                <h2 id="empty-title" class="q-section mt-4">Aucune réponse pour le moment</h2>
                <p class="q-hint mx-auto mt-2 max-w-[44ch]">
                    Les questionnaires auxquels vous répondez en étant connecté apparaissent ici, avec vos brouillons en cours.
                </p>
                <Link :href="route('dashboard')" class="q-btn mt-5">
                    <AppIcon name="home" :size="18" />
                    Aller au tableau de bord
                </Link>
            </section>

            <template v-else>
                <!-- Filtres -->
                <div class="space-y-4 rounded-[var(--radius-card)] border border-[var(--line)] bg-[var(--surface)] p-3 sm:p-4">
                    <div class="relative">
                        <label for="responses-search" class="sr-only">Rechercher un questionnaire</label>
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center" aria-hidden="true">
                            <AppIcon name="search" :size="18" />
                        </span>
                        <input
                            id="responses-search"
                            v-model="search"
                            type="search"
                            class="q-field pl-10 pr-10"
                            placeholder="Rechercher par titre de questionnaire…"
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

                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span id="responses-filter-label" class="q-label mb-1.5">Statut</span>
                            <div class="q-seg" role="group" aria-labelledby="responses-filter-label">
                                <button
                                    v-for="option in filters"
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
                        <p class="q-num text-[13px] leading-[18px] text-[var(--muted)]" role="status" aria-live="polite">
                            {{ filtered.length }} réponse{{ filtered.length > 1 ? 's' : '' }} affichée{{ filtered.length > 1 ? 's' : '' }}
                        </p>
                    </div>
                </div>

                <!-- Recherche sans résultat -->
                <div v-if="filtered.length === 0" class="q-card mt-4 flex flex-col items-start gap-3">
                    <AppIcon name="search" :size="20" />
                    <p class="q-hint">Aucune réponse ne correspond à ces critères.</p>
                    <button type="button" class="q-btn-secondary" @click="resetFilters">
                        <AppIcon name="refresh" :size="18" />
                        Réinitialiser les filtres
                    </button>
                </div>

                <!-- Liste -->
                <ul v-else class="mt-4 space-y-3" role="list">
                    <li v-for="item in filtered" :key="item.id" class="q-card q-card-compact sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="q-pill" :class="item.status === 'soumise' ? 'q-pill-ok' : 'q-pill-accent'">
                                        <AppIcon :name="item.status === 'soumise' ? 'check-circle' : 'clock'" :size="13" />
                                        {{ statusLabel(item) }}
                                    </span>
                                    <span class="q-num text-[12px] leading-4 text-[var(--muted)]">
                                        {{ item.answered }} / {{ item.total }} réponse{{ item.total > 1 ? 's' : '' }}
                                    </span>
                                </div>
                                <h2 class="mt-2 break-words text-[16px] font-semibold leading-6 text-[var(--ink)]">
                                    {{ item.questionnaire.title }}
                                </h2>
                                <p class="mt-1 text-[13px] leading-[18px] text-[var(--muted)]">
                                    <time :datetime="item.status === 'soumise' ? item.submittedAt : item.startedAt">{{ dateLabel(item) }}</time>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" class="q-btn-secondary" @click="openDetail(item)">
                                    <AppIcon name="preview" :size="18" />
                                    Voir le détail
                                </button>
                                <a v-if="item.resumeUrl" :href="item.resumeUrl" class="q-btn">
                                    <AppIcon name="play" :size="18" />
                                    Reprendre
                                </a>
                                <a
                                    v-else-if="item.questionnaire.published && item.questionnaire.publicUrl"
                                    :href="item.questionnaire.publicUrl"
                                    class="q-btn-ghost"
                                >
                                    <AppIcon name="external" :size="18" />
                                    Ouvrir le questionnaire
                                </a>
                            </div>
                        </div>
                    </li>
                </ul>
            </template>
        </div>

        <!-- Modale de détail -->
        <dialog
            ref="detailDialog"
            class="q-dialog q-dialog-wide"
            aria-labelledby="response-detail-title"
            @cancel.prevent="closeDetail"
            @click="onDetailBackdrop"
        >
            <div v-if="active" class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="q-pill" :class="active.status === 'soumise' ? 'q-pill-ok' : 'q-pill-accent'">
                                {{ statusLabel(active) }}
                            </span>
                            <span class="q-num text-[12px] leading-4 text-[var(--muted)]">
                                {{ active.answered }} / {{ active.total }} réponse{{ active.total > 1 ? 's' : '' }}
                            </span>
                        </div>
                        <h2 id="response-detail-title" class="q-section mt-2 break-words text-[20px] leading-[28px]">
                            {{ active.questionnaire.title }}
                        </h2>
                        <p class="q-hint mt-1 text-[13px] leading-[18px]">{{ dateLabel(active) }}</p>
                    </div>
                    <button type="button" class="q-tool-btn h-11 w-11 flex-none" aria-label="Fermer" @click="closeDetail">
                        <AppIcon name="close" :size="20" />
                    </button>
                </div>

                <ol v-if="active.items.length" class="mt-5 space-y-4">
                    <li v-for="(entry, index) in active.items" :key="entry.id" class="q-divider pt-4 first:border-t-0 first:pt-0">
                        <p class="text-[14px] font-semibold leading-5 text-[var(--ink)]">
                            <span class="q-num mr-1.5 text-[12px] text-[var(--muted)]">{{ index + 1 }}.</span>
                            {{ entry.label }}
                        </p>
                        <p
                            class="mt-1.5 whitespace-pre-line break-words text-[15px] leading-6"
                            :class="entry.answered ? 'text-[var(--ink)]' : 'text-[var(--muted)]'"
                        >
                            {{ entry.answer }}
                        </p>
                    </li>
                </ol>
                <p v-else class="q-hint mt-5">Ce questionnaire ne contient aucune question.</p>

                <div class="q-divider mt-6 flex flex-wrap items-center justify-between gap-2 pt-4">
                    <button type="button" class="q-btn-danger" @click="openDelete">
                        <AppIcon name="trash" :size="18" />
                        Supprimer
                    </button>
                    <div class="flex flex-wrap items-center gap-2">
                        <a v-if="active.resumeUrl" :href="active.resumeUrl" class="q-btn">
                            <AppIcon name="play" :size="18" />
                            Reprendre
                        </a>
                        <a
                            v-else-if="active.questionnaire.published && active.questionnaire.publicUrl"
                            :href="active.questionnaire.publicUrl"
                            class="q-btn-secondary"
                        >
                            <AppIcon name="external" :size="18" />
                            Ouvrir le questionnaire
                        </a>
                        <button type="button" class="q-btn-secondary" @click="closeDetail">Fermer</button>
                    </div>
                </div>
            </div>
        </dialog>

        <!-- Confirmation de suppression -->
        <dialog
            ref="deleteDialog"
            class="q-dialog"
            aria-labelledby="response-delete-title"
            @cancel.prevent="closeDelete"
            @click="onDeleteBackdrop"
        >
            <div class="p-5 sm:p-6">
                <h2 id="response-delete-title" class="q-section text-[18px] leading-6">Supprimer cette réponse ?</h2>
                <p class="q-hint mt-2">
                    Votre réponse à « {{ active?.questionnaire?.title }} » sera définitivement supprimée de votre compte.
                    Cette action est irréversible.
                </p>
                <div class="mt-5 flex flex-wrap items-center justify-end gap-2">
                    <button type="button" class="q-btn-secondary" :disabled="deleting" @click="closeDelete">Annuler</button>
                    <button type="button" class="q-btn-danger-solid" :disabled="deleting" @click="confirmDelete">
                        <AppIcon name="trash" :size="18" />
                        {{ deleting ? 'Suppression…' : 'Supprimer' }}
                    </button>
                </div>
            </div>
        </dialog>
    </AuthenticatedLayout>
</template>
