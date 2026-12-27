<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { formatDateTime } from '@/utils/format.js';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    template: Object,
    responses: Array,
    inProgress: Number,
    filter: String,
    from: String,
    to: String,
});

const from = ref(props.from || '');
const to = ref(props.to || '');

const filters = [
    { value: '', label: 'Toutes' },
    { value: 'soumise', label: 'Soumises' },
    { value: 'brouillon', label: 'Incomplètes' },
];

function filterHref(status) {
    return route('inbox.index', {
        template: props.template.id,
        status: status || undefined,
        from: props.from || undefined,
        to: props.to || undefined,
    });
}

function applyDates() {
    router.get(route('inbox.index', props.template.id), {
        status: props.filter || undefined,
        from: from.value || undefined,
        to: to.value || undefined,
    });
}
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Réponses — ${template.title}`" />

        <template #header>
            <Link
                :href="route('templates.edit', template.id)"
                class="q-link inline-flex items-center gap-1.5 text-[13px] font-semibold leading-[18px]"
            >
                <AppIcon name="arrow-left" :size="16" />
                Retour à l’éditeur
            </Link>
            <h1 class="q-title mt-2">Réponses — {{ template.title }}</h1>
        </template>

        <div class="q-shell q-page">
            <p class="text-[14px] leading-5 text-[var(--muted)]">
                <span class="q-num">{{ inProgress }}</span> réponse(s) en cours
            </p>

            <div class="mt-5 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <nav class="flex flex-wrap items-center gap-2" aria-label="Filtrer par statut">
                    <Link
                        v-for="item in filters"
                        :key="item.value"
                        :href="filterHref(item.value)"
                        class="q-btn-secondary"
                        :class="(filter || '') === item.value ? 'border-[var(--accent)] text-[var(--ink)]' : ''"
                        :aria-current="(filter || '') === item.value ? 'page' : undefined"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="flex flex-wrap items-center gap-2" aria-label="Exports">
                    <a :href="route('inbox.csv', template.id)" class="q-btn-secondary">
                        <AppIcon name="download" :size="18" />
                        CSV
                    </a>
                    <a :href="route('inbox.csv', { template: template.id, partial: 1 })" class="q-btn-secondary">
                        <AppIcon name="download" :size="18" />
                        CSV incomplets
                    </a>
                    <a :href="route('inbox.json', template.id)" class="q-btn-secondary">
                        <AppIcon name="download" :size="18" />
                        JSON
                    </a>
                </div>
            </div>

            <form class="q-card q-card-compact mt-4 sm:p-5" @submit.prevent="applyDates">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="w-[calc(50%-6px)] min-w-[140px] sm:w-[180px]">
                        <label class="q-label" for="inbox-from">Du</label>
                        <input id="inbox-from" v-model="from" type="date" class="q-field mt-2" />
                    </div>
                    <div class="w-[calc(50%-6px)] min-w-[140px] sm:w-[180px]">
                        <label class="q-label" for="inbox-to">Au</label>
                        <input id="inbox-to" v-model="to" type="date" class="q-field mt-2" />
                    </div>
                    <button type="submit" class="q-btn">Filtrer</button>
                </div>
            </form>

            <section class="mt-6" aria-label="Liste des réponses">
                <div v-if="responses.length === 0" class="q-card flex flex-col items-start gap-3">
                    <AppIcon name="inbox" :size="20" />
                    <p class="q-hint">Aucune réponse pour le moment.</p>
                </div>

                <ul v-else class="space-y-3">
                    <li v-for="row in responses" :key="row.id" class="q-card q-card-compact sm:p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <span class="q-pill" :class="row.status === 'soumise' ? 'q-pill-ok' : ''">
                                    {{ row.status === 'soumise' ? 'Soumise' : 'En cours' }}
                                </span>
                                <p class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-[13px] leading-[18px] text-[var(--muted)]">
                                    <span v-if="row.startedAt">Début {{ formatDateTime(row.startedAt) }}</span>
                                    <span v-if="row.submittedAt">Soumission {{ formatDateTime(row.submittedAt) }}</span>
                                </p>
                            </div>
                            <Link :href="route('inbox.show', [template.id, row.id])" class="q-btn-secondary shrink-0 self-start sm:self-auto">
                                <AppIcon name="preview" :size="18" />
                                Ouvrir
                            </Link>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
