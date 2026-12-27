<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    template: Object,
    stats: Object,
});

const periods = [
    { value: '7j', label: '7 j' },
    { value: '30j', label: '30 j' },
    { value: 'tout', label: 'Tout' },
];

const daily = computed(() => Object.entries(props.stats.daily || {}));
const maxDaily = computed(() => Math.max(1, ...daily.value.map(([, count]) => count)));
const funnelMax = computed(() => Math.max(1, props.stats.views || 0, props.stats.starts || 0, props.stats.completes || 0));
const devices = computed(() => {
    const entries = Object.entries(props.stats.devices || {});
    const total = entries.reduce((sum, [, count]) => sum + count, 0);
    return entries.map(([device, count]) => ({
        label: device || 'Inconnu',
        count,
        percent: total > 0 ? count / total : 0,
    }));
});

function pct(value) {
    if (value === null || value === undefined) return '—';
    return `${Math.round(value * 1000) / 10} %`;
}

function barWidth(count) {
    return `${Math.round((count / funnelMax.value) * 100)}%`;
}

function dayLabel(day) {
    const parts = String(day).split('-');
    if (parts.length < 3) return day;
    return `${parts[2]}/${parts[1]}`;
}

function seconds(value) {
    return value === null || value === undefined ? '—' : `${value} s`;
}
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Statistiques — ${template.title}`" />

        <template #header>
            <Link
                :href="route('templates.edit', template.id)"
                class="q-link inline-flex items-center gap-1.5 text-[13px] font-semibold leading-[18px]"
            >
                <AppIcon name="arrow-left" :size="16" />
                Retour à l’éditeur
            </Link>
            <h1 class="q-title mt-2">Statistiques — {{ template.title }}</h1>
        </template>

        <div class="q-shell q-page">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                <nav class="flex flex-wrap items-center gap-2" aria-label="Période">
                    <Link
                        v-for="period in periods"
                        :key="period.value"
                        :href="route('stats.show', { template: template.id, period: period.value })"
                        class="q-btn-secondary"
                        :class="stats.period === period.value ? 'border-[var(--accent)] text-[var(--ink)]' : ''"
                        :aria-current="stats.period === period.value ? 'page' : undefined"
                    >
                        {{ period.label }}
                    </Link>
                </nav>
                <p class="text-[13px] leading-[18px] text-[var(--muted)]">Mis à jour à {{ stats.updatedAt }}</p>
            </div>

            <div v-if="stats.empty" class="q-card mt-6 flex flex-col items-start gap-3">
                <AppIcon name="stats" :size="20" />
                <p class="q-hint">Pas encore de visites.</p>
            </div>

            <div v-else class="mt-6 space-y-5">
                <section class="q-card" aria-labelledby="stats-parcours">
                    <h2 id="stats-parcours" class="q-section">Parcours</h2>

                    <ul class="mt-4 space-y-3">
                        <li class="grid grid-cols-[110px_minmax(0,1fr)_56px] items-center gap-3 sm:grid-cols-[140px_minmax(0,1fr)_64px]">
                            <span class="text-[14px] leading-5 text-[var(--muted)]">Vues</span>
                            <span class="h-2 overflow-hidden rounded-full bg-[var(--surface-2)]" aria-hidden="true">
                                <span class="block h-full rounded-full bg-[var(--accent)]" :style="{ width: barWidth(stats.views) }"></span>
                            </span>
                            <span class="q-num text-right text-[16px] font-semibold leading-6">{{ stats.views }}</span>
                        </li>
                        <li class="grid grid-cols-[110px_minmax(0,1fr)_56px] items-center gap-3 sm:grid-cols-[140px_minmax(0,1fr)_64px]">
                            <span class="text-[14px] leading-5 text-[var(--muted)]">Démarrages</span>
                            <span class="h-2 overflow-hidden rounded-full bg-[var(--surface-2)]" aria-hidden="true">
                                <span class="block h-full rounded-full bg-[var(--accent)]" :style="{ width: barWidth(stats.starts) }"></span>
                            </span>
                            <span class="q-num text-right text-[16px] font-semibold leading-6">{{ stats.starts }}</span>
                        </li>
                        <li class="grid grid-cols-[110px_minmax(0,1fr)_56px] items-center gap-3 sm:grid-cols-[140px_minmax(0,1fr)_64px]">
                            <span class="text-[14px] leading-5 text-[var(--muted)]">Soumissions</span>
                            <span class="h-2 overflow-hidden rounded-full bg-[var(--surface-2)]" aria-hidden="true">
                                <span class="block h-full rounded-full bg-[var(--accent)]" :style="{ width: barWidth(stats.completes) }"></span>
                            </span>
                            <span class="q-num text-right text-[16px] font-semibold leading-6">{{ stats.completes }}</span>
                        </li>
                    </ul>

                    <dl class="q-divider mt-5 grid grid-cols-2 gap-x-6 gap-y-4 pt-5 sm:grid-cols-3">
                        <div>
                            <dt class="text-[13px] leading-[18px] text-[var(--muted)]">Visiteurs uniques</dt>
                            <dd class="q-num mt-1 text-[16px] font-semibold leading-6">{{ stats.uniqueVisitors }}</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] leading-[18px] text-[var(--muted)]">Vue vers démarrage</dt>
                            <dd class="q-num mt-1 text-[16px] font-semibold leading-6">{{ pct(stats.viewToStart) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] leading-[18px] text-[var(--muted)]">Taux de complétion</dt>
                            <dd class="q-num mt-1 text-[16px] font-semibold leading-6">{{ pct(stats.completionRate) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] leading-[18px] text-[var(--muted)]">Durée moyenne</dt>
                            <dd class="q-num mt-1 text-[16px] font-semibold leading-6">{{ seconds(stats.averageSeconds) }}</dd>
                        </div>
                        <div>
                            <dt class="text-[13px] leading-[18px] text-[var(--muted)]">Durée médiane</dt>
                            <dd class="q-num mt-1 text-[16px] font-semibold leading-6">{{ seconds(stats.medianSeconds) }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="q-card" aria-labelledby="stats-jour">
                    <h2 id="stats-jour" class="q-section">Soumissions par jour</h2>
                    <p v-if="daily.length === 0" class="q-hint mt-3">Aucune soumission sur la période.</p>
                    <ul v-else class="mt-4 space-y-2.5">
                        <li v-for="[day, count] in daily" :key="day" class="grid grid-cols-[52px_minmax(0,1fr)_40px] items-center gap-3">
                            <span class="q-num text-[13px] leading-[18px] text-[var(--muted)]">{{ dayLabel(day) }}</span>
                            <span class="h-2 overflow-hidden rounded-full bg-[var(--surface-2)]" aria-hidden="true">
                                <span
                                    class="block h-full rounded-full bg-[var(--accent)]"
                                    :style="{ width: `${Math.round((count / maxDaily) * 100)}%` }"
                                ></span>
                            </span>
                            <span class="q-num text-right text-[14px] font-semibold leading-5">{{ count }}</span>
                        </li>
                    </ul>
                </section>

                <section class="q-card" aria-labelledby="stats-abandon">
                    <h2 id="stats-abandon" class="q-section">Abandon par question</h2>
                    <p v-if="!stats.dropoff?.length" class="q-hint mt-3">Aucune donnée d’abandon.</p>
                    <div v-else class="q-table-wrap mt-4">
                        <table class="q-table">
                            <thead>
                                <tr>
                                    <th scope="col">Question</th>
                                    <th scope="col" class="q-table-num">Vues</th>
                                    <th scope="col" class="q-table-num">Réponses</th>
                                    <th scope="col" class="q-table-num">Abandons</th>
                                    <th scope="col" class="q-table-num">Taux</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in stats.dropoff" :key="row.id">
                                    <td>
                                        <Link :href="route('templates.edit', template.id)" class="q-link font-medium">
                                            {{ row.label }}
                                        </Link>
                                        <span
                                            v-if="row.id === stats.highestDropoffId && row.drops > 0"
                                            class="q-pill q-pill-accent mt-1.5"
                                        >
                                            Plus fort abandon
                                        </span>
                                    </td>
                                    <td class="q-table-num">{{ row.reached }}</td>
                                    <td class="q-table-num">{{ row.answered }}</td>
                                    <td class="q-table-num">{{ row.drops }}</td>
                                    <td class="q-table-num">{{ pct(row.rate) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="q-card" aria-labelledby="stats-reponses">
                    <h2 id="stats-reponses" class="q-section">Réponses</h2>
                    <p v-if="!stats.answers?.length" class="q-hint mt-3">Aucune réponse à résumer.</p>
                    <div v-else class="mt-4 space-y-6">
                        <div v-for="item in stats.answers" :key="item.id">
                            <h3 class="text-[14px] font-semibold leading-5 text-[var(--ink)]">{{ item.label }}</h3>

                            <p v-if="item.kind === 'average'" class="mt-1 text-[14px] leading-5 text-[var(--muted)]">
                                Moyenne <span class="q-num font-semibold text-[var(--ink)]">{{ item.average ?? '—' }}</span>
                                · <span class="q-num">{{ item.count }}</span> réponse(s)
                            </p>

                            <ul v-else class="mt-2 space-y-2">
                                <li
                                    v-for="option in item.options || []"
                                    :key="option.label"
                                    class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-1"
                                >
                                    <span class="min-w-0 break-words text-[14px] leading-5 text-[var(--ink)]">{{ option.label }}</span>
                                    <span class="q-num text-[13px] leading-[18px] text-[var(--muted)]">
                                        {{ option.count }} · {{ pct(option.percent) }}
                                    </span>
                                    <span class="col-span-2 h-1.5 overflow-hidden rounded-full bg-[var(--surface-2)]" aria-hidden="true">
                                        <span
                                            class="block h-full rounded-full bg-[var(--accent)]"
                                            :style="{ width: `${Math.round((option.percent || 0) * 100)}%` }"
                                        ></span>
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </section>

                <div class="grid gap-5 md:grid-cols-2">
                    <section class="q-card" aria-labelledby="stats-appareils">
                        <h2 id="stats-appareils" class="q-section">Appareils</h2>
                        <p v-if="devices.length === 0" class="q-hint mt-3">Aucun appareil enregistré.</p>
                        <ul v-else class="mt-3 space-y-1.5">
                            <li v-for="device in devices" :key="device.label" class="flex items-baseline justify-between gap-4 text-[14px] leading-5">
                                <span class="text-[var(--ink)]">{{ device.label }}</span>
                                <span class="q-num text-[var(--muted)]">{{ device.count }} · {{ pct(device.percent) }}</span>
                            </li>
                        </ul>
                    </section>

                    <section v-if="stats.countries" class="q-card" aria-labelledby="stats-pays">
                        <h2 id="stats-pays" class="q-section">Pays</h2>
                        <ul class="mt-3 space-y-1.5">
                            <li
                                v-for="(count, country) in stats.countries"
                                :key="country"
                                class="flex items-baseline justify-between gap-4 text-[14px] leading-5"
                            >
                                <span class="text-[var(--ink)]">{{ country }}</span>
                                <span class="q-num text-[var(--muted)]">{{ count }}</span>
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
