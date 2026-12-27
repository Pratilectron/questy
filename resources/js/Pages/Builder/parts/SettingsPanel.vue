<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { FONT_OPTIONS, RADIUS_OPTIONS, WIDTH_OPTIONS, resolveQuestionnaireDesign } from '@/design';
import { themeMeta } from '@/theme';
import { computed } from 'vue';

const props = defineProps({
    form: { type: Object, required: true },
});
const emit = defineEmits(['back', 'open-design']);

const settings = computed(() => props.form.schema.settings || {});
const displayMode = computed(() => {
    const mode = settings.value.displayMode;
    return mode === 'page' || mode === 'grid' ? mode : 'single';
});

const DISPLAY_MODES = [
    {
        value: 'single',
        label: 'Une question à la fois',
        description: 'Progression question par question, idéal pour les formulaires longs.',
    },
    {
        value: 'page',
        label: 'Toutes les questions sur une page',
        description: 'Le répondant voit tout le formulaire ; les questions conditionnelles apparaissent en direct.',
    },
    {
        value: 'grid',
        label: 'Grille',
        description: 'Les questions s’affichent côte à côte en colonnes, tout sur une seule page.',
    },
];

const resolved = computed(() => resolveQuestionnaireDesign(settings.value));
const activeTheme = computed(() => themeMeta(resolved.value.theme));
const designSummary = computed(() => {
    const design = resolved.value.design;
    const fontName = (id) => FONT_OPTIONS.find((font) => font.id === id)?.name || id;
    const radiusName = RADIUS_OPTIONS.find((option) => option.id === design.radius)?.name || design.radius;
    const widthName = WIDTH_OPTIONS.find((option) => option.id === design.width)?.name || design.width;
    return [
        design.accent ? `Accent ${design.accent}` : 'Accent du thème',
        `Titres : ${fontName(design.fontDisplay)}`,
        `Texte : ${fontName(design.fontSans)}`,
        radiusName,
        `Largeur ${widthName.toLowerCase()}`,
    ].join(' · ');
});

function setDisplayMode(mode) {
    settings.value.displayMode = mode;
}
</script>

<template>
    <div>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <h2 class="q-section">Paramètres du questionnaire</h2>
                <p class="q-hint mt-0.5">Titre, textes affichés au répondant et conservation des réponses.</p>
            </div>
            <button type="button" class="q-btn-secondary" @click="emit('back')">
                <AppIcon name="arrow-left" :size="18" />
                Retour à l’aperçu
            </button>
        </div>

        <div class="space-y-4">
            <section class="q-card q-card-compact" aria-labelledby="settings-general">
                <h3 id="settings-general" class="q-label">Informations générales</h3>
                <div class="mt-3 space-y-4">
                    <div>
                        <label class="q-label" for="template-title">Titre</label>
                        <input id="template-title" v-model="form.title" class="q-field mt-2" placeholder="Titre du questionnaire" />
                        <p class="mt-1.5 text-[12px] leading-4 text-[var(--muted)]">Affiché dans le tableau de bord et en haut de l’écran d’accueil.</p>
                    </div>
                    <div>
                        <label class="q-label" for="template-description">Description</label>
                        <textarea id="template-description" v-model="form.description" rows="4" class="q-field mt-2" placeholder="À quoi sert ce questionnaire ?"></textarea>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="q-label" for="template-category">Catégorie</label>
                            <input id="template-category" v-model="form.category" class="q-field mt-2" placeholder="Ex. sondage" />
                        </div>
                        <div>
                            <label class="q-label" for="retention-months">Conservation (mois)</label>
                            <input id="retention-months" v-model.number="form.retentionMonths" type="number" min="1" max="120" class="q-field mt-2" />
                        </div>
                    </div>
                    <p class="text-[12px] leading-4 text-[var(--muted)]">
                        Les réponses sont conservées {{ form.retentionMonths || 1 }} mois, puis supprimées automatiquement.
                    </p>
                </div>
            </section>

            <section class="q-card q-card-compact" aria-labelledby="settings-welcome">
                <h3 id="settings-welcome" class="q-label">Écran d’accueil</h3>
                <div class="mt-3 space-y-4">
                    <div>
                        <label class="q-label" for="welcome-title">Titre d’accueil</label>
                        <input id="welcome-title" v-model="settings.welcomeTitle" class="q-field mt-2" placeholder="Ex. Votre avis compte" />
                    </div>
                    <div>
                        <label class="q-label" for="welcome-text">Texte d’accueil</label>
                        <textarea id="welcome-text" v-model="settings.welcomeText" rows="4" class="q-field mt-2" placeholder="Durée estimée, objectif, contexte…"></textarea>
                    </div>
                </div>
            </section>

            <section class="q-card q-card-compact" aria-labelledby="settings-flow">
                <h3 id="settings-flow" class="q-label">Déroulé</h3>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    Choisissez comment les questions sont présentées aux répondants.
                </p>
                <div class="mt-3 grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3" role="group" aria-labelledby="settings-flow">
                    <button
                        v-for="mode in DISPLAY_MODES"
                        :key="mode.value"
                        type="button"
                        class="rounded-[var(--radius-control)] border p-3 text-left transition-colors duration-150"
                        :class="
                            displayMode === mode.value
                                ? 'border-[var(--accent)] bg-[var(--surface-2)] shadow-[inset_0_0_0_1px_var(--accent)]'
                                : 'border-[var(--line-strong)] bg-[var(--surface)] hover:border-[var(--muted)]'
                        "
                        :aria-pressed="displayMode === mode.value ? 'true' : 'false'"
                        @click="setDisplayMode(mode.value)"
                    >
                        <span class="flex items-center gap-2 text-[14px] font-semibold leading-5 text-[var(--ink)]">
                            <span
                                class="flex h-5 w-5 flex-none items-center justify-center rounded-full border"
                                :class="displayMode === mode.value ? 'border-[var(--accent)] bg-[var(--accent)] text-[var(--accent-ink)]' : 'border-[var(--line-strong)]'"
                                aria-hidden="true"
                            >
                                <AppIcon v-if="displayMode === mode.value" name="check" :size="12" />
                            </span>
                            {{ mode.label }}
                        </span>
                        <span class="mt-1.5 block text-[13px] leading-[18px] text-[var(--muted)]">
                            {{ mode.description }}
                        </span>
                    </button>
                </div>
                <p class="mt-2.5 text-[12px] leading-4 text-[var(--muted)]">
                    Le consentement reste affiché à la fin, dans les trois modes.
                </p>
            </section>

            <section class="q-card q-card-compact" aria-labelledby="settings-consent">
                <h3 id="settings-consent" class="q-label">Consentement et fin</h3>
                <div class="mt-3 space-y-4">
                    <div>
                        <label class="q-label" for="consent-text">Texte de consentement</label>
                        <textarea id="consent-text" v-model="settings.consentText" rows="5" class="q-field mt-2" placeholder="Finalité, durée de conservation, droits des répondants…"></textarea>
                    </div>
                    <div>
                        <label class="q-label" for="closing-text">Texte de fin</label>
                        <textarea id="closing-text" v-model="settings.closingText" rows="3" class="q-field mt-2" placeholder="Ex. Merci pour votre réponse."></textarea>
                    </div>
                </div>
            </section>

            <section class="q-card q-card-compact" aria-labelledby="settings-design">
                <h3 id="settings-design" class="q-label">Apparence du questionnaire</h3>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    Thème, couleur d’accent, polices, arrondis et largeur propres à ce questionnaire.
                </p>
                <div class="mt-3 flex items-center gap-3 rounded-[var(--radius-control)] border border-[var(--line)] bg-[var(--surface-2)] p-3">
                    <span
                        class="flex h-10 w-10 flex-none flex-wrap overflow-hidden rounded-[8px] border border-[var(--line-strong)]"
                        aria-hidden="true"
                    >
                        <span
                            v-for="(color, i) in activeTheme.swatches"
                            :key="i"
                            class="h-1/2 w-1/2"
                            :style="{ backgroundColor: color }"
                        ></span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-[14px] font-semibold leading-5 text-[var(--ink)]">
                            {{ activeTheme.name }}
                            <span class="font-normal text-[var(--muted)]">· {{ activeTheme.mode === 'light' ? 'Clair' : 'Sombre' }}</span>
                        </p>
                        <p class="mt-0.5 text-[12px] leading-4 text-[var(--muted)]">{{ designSummary }}</p>
                    </div>
                </div>
                <button type="button" class="q-btn-secondary mt-3" @click="emit('open-design')">
                    <AppIcon name="palette" :size="18" />
                    Ouvrir l’éditeur de design
                </button>
                <p class="mt-2 text-[12px] leading-4 text-[var(--muted)]">
                    Ce design est enregistré avec le questionnaire et s’applique à ses pages publiques. Le thème de votre espace reste utilisé pour le tableau de bord et les autres pages.
                </p>
            </section>
        </div>
    </div>
</template>
