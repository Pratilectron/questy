<script setup>
import AppIcon from '@/Components/AppIcon.vue';

const props = defineProps({
    stats: { type: Object, required: true },
    checks: { type: Object, required: true },
    published: { type: Boolean, default: false },
    publishError: { type: String, default: '' },
});
const emit = defineEmits(['open-checklist', 'correct', 'export', 'import-file', 'shortcuts']);

function onFile(event) {
    const file = event.target.files?.[0];
    if (file) emit('import-file', file);
    event.target.value = '';
}

const rows = [
    ['Questions', 'questions'],
    ['Obligatoires', 'required'],
    ['Conditions', 'conditional'],
    ['Options au total', 'options'],
];
</script>

<template>
    <div class="space-y-4">
        <section class="q-card q-card-compact" aria-labelledby="summary-title">
            <div class="flex items-center justify-between gap-2">
                <h2 id="summary-title" class="q-section">Résumé</h2>
                <span class="q-pill" :class="published ? 'q-pill-ok' : ''">{{ published ? 'Publié' : 'Brouillon' }}</span>
            </div>
            <dl class="mt-3 divide-y divide-[var(--line)] rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)]">
                <div v-for="[label, key] in rows" :key="key" class="flex items-center justify-between gap-3 px-3 py-2">
                    <dt class="text-[13px] leading-[18px] text-[var(--muted)]">{{ label }}</dt>
                    <dd class="q-num text-[13px] font-semibold leading-[18px] text-[var(--ink)]">{{ stats[key] }}</dd>
                </div>
                <div class="flex items-center justify-between gap-3 px-3 py-2">
                    <dt class="text-[13px] leading-[18px] text-[var(--muted)]">Durée estimée</dt>
                    <dd class="q-num text-[13px] font-semibold leading-[18px] text-[var(--ink)]">≈ {{ stats.minutes }} min</dd>
                </div>
            </dl>
        </section>

        <section class="q-card q-card-compact" aria-labelledby="checklist-title">
            <h2 id="checklist-title" class="q-section">Avant publication</h2>

            <div v-if="publishError" class="q-alert q-alert-danger mt-3" role="alert">
                <AppIcon name="alert" :size="18" />
                <span>{{ publishError }}</span>
            </div>

            <ul v-if="checks.errors.length || checks.warnings.length" class="mt-3 space-y-2">
                <li v-for="(item, index) in checks.errors" :key="`e-${index}`" class="flex items-start gap-2 text-[13px] leading-[18px] text-[var(--ink)]">
                    <AppIcon name="alert" :size="16" class="mt-0.5 text-[var(--danger)]" />
                    <span class="min-w-0 flex-1 break-words">{{ item.text }}</span>
                    <button v-if="item.target" type="button" class="q-link flex-none text-[12px] font-semibold" @click="emit('correct', item.target)">Corriger</button>
                </li>
                <li v-for="(item, index) in checks.warnings" :key="`w-${index}`" class="flex items-start gap-2 text-[13px] leading-[18px] text-[var(--ink)]">
                    <AppIcon name="info" :size="16" class="mt-0.5" />
                    <span class="min-w-0 flex-1 break-words">{{ item.text }}</span>
                    <button v-if="item.target" type="button" class="q-link flex-none text-[12px] font-semibold" @click="emit('correct', item.target)">Corriger</button>
                </li>
            </ul>
            <div v-else class="q-alert q-alert-ok mt-3" role="status">
                <AppIcon name="check-circle" :size="18" />
                <span>Prêt à publier : aucun point bloquant.</span>
            </div>

            <button type="button" class="q-btn-secondary mt-3 w-full" @click="emit('open-checklist')">
                <AppIcon name="checklist" :size="18" />
                Vérifier avant de publier
            </button>
        </section>

        <section class="q-card q-card-compact" aria-labelledby="data-title">
            <h2 id="data-title" class="q-section">Données du modèle</h2>
            <div class="mt-3 flex flex-col gap-2">
                <button type="button" class="q-btn-secondary" @click="emit('export')">
                    <AppIcon name="download" :size="18" />
                    Exporter le JSON
                </button>
                <label class="q-btn-secondary cursor-pointer focus-within:outline focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--focus)]">
                    <AppIcon name="upload" :size="18" />
                    Importer le JSON
                    <input type="file" accept="application/json,.json" class="sr-only" @change="onFile" />
                </label>
                <button type="button" class="q-btn-ghost" @click="emit('shortcuts')">
                    <AppIcon name="keyboard" :size="18" />
                    Raccourcis clavier
                </button>
            </div>
            <p class="mt-2 text-[12px] leading-4 text-[var(--muted)]">
                L’import remplace le schéma du questionnaire par le fichier choisi.
            </p>
        </section>
    </div>
</template>
