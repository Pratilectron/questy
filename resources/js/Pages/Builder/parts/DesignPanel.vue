<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import {
    ACCENT_PRESETS,
    DEFAULT_DESIGN,
    FONT_OPTIONS,
    RADIUS_OPTIONS,
    WIDTH_OPTIONS,
    accentTokens,
    designStyle,
    isDefaultDesign,
    normalizeHex,
    resolveQuestionnaireDesign,
    widthFor,
} from '@/design';
import { DEFAULT_THEME, THEMES, themeMeta } from '@/theme';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    form: { type: Object, required: true },
});
const emit = defineEmits(['back']);

const settings = computed(() => props.form.schema.settings || {});
const resolved = computed(() => resolveQuestionnaireDesign(settings.value));
const theme = computed(() => resolved.value.theme);
const design = computed(() => resolved.value.design);
const displayMode = computed(() => {
    const mode = settings.value.displayMode;
    return mode === 'page' || mode === 'grid' ? mode : 'single';
});
const displayModeLabel = computed(() =>
    displayMode.value === 'grid' ? 'mode grille' : displayMode.value === 'page' ? 'mode page' : 'une question à la fois',
);

const previewStyle = computed(() => designStyle(theme.value, design.value));
const previewWidth = computed(() => Math.min(widthFor(design.value, displayMode.value), 820));
const themeAccent = computed(() => themeMeta(theme.value).swatches[2]);
const customAccent = computed(() => Boolean(design.value.accent));
const isDefault = computed(() => isDefaultDesign(theme.value, design.value));
const activeTheme = computed(() => themeMeta(theme.value));

function ensureDesign() {
    const source = props.form.schema.settings;
    if (!source.design || typeof source.design !== 'object') {
        source.design = { ...DEFAULT_DESIGN };
    }
    return source.design;
}

function setDesign(key, value) {
    ensureDesign()[key] = value;
}

function chooseTheme(id) {
    props.form.schema.settings.theme = id;
}

/* ---------- Couleur d'accent ---------- */

const hexInput = ref(design.value.accent || themeAccent.value);
const hexError = ref('');

watch(
    () => design.value.accent,
    (value) => {
        hexInput.value = value || themeAccent.value;
        hexError.value = '';
    },
);
watch(themeAccent, (value) => {
    if (!design.value.accent) hexInput.value = value;
});

function setAccentMode(mode) {
    if (mode === 'custom') {
        if (!design.value.accent) {
            ensureDesign().accent = normalizeHex(hexInput.value) || themeAccent.value;
        }
    } else {
        ensureDesign().accent = null;
    }
}

function chooseAccent(hex) {
    const value = normalizeHex(hex);
    if (!value) return;
    ensureDesign().accent = value;
    hexInput.value = value;
    hexError.value = '';
}

function onColorInput(event) {
    chooseAccent(event.target.value);
}

function commitHex() {
    const raw = hexInput.value.trim();
    if (raw === '') {
        ensureDesign().accent = null;
        hexError.value = '';
        return;
    }
    const value = normalizeHex(raw);
    if (!value) {
        hexError.value = 'Format attendu : #C46A4A (3 ou 6 chiffres hexadécimaux).';
        return;
    }
    chooseAccent(value);
}

function resetAccent() {
    ensureDesign().accent = null;
    hexError.value = '';
}

/* ---------- Réinitialisation ---------- */

function resetDesign() {
    const source = props.form.schema.settings;
    source.theme = DEFAULT_THEME;
    source.design = { ...DEFAULT_DESIGN };
}

/* ---------- Aperçus ---------- */

function themeModeLabel(mode) {
    return mode === 'light' ? 'Clair' : 'Sombre';
}

function radiusPreview(option) {
    if (option.card === null) return '12px';
    return option.control >= 999 ? '999px' : `${option.card}px`;
}

function fontStack(id) {
    return FONT_OPTIONS.find((font) => font.id === id)?.stack || null;
}

const displayFontPreview = computed(() => fontStack(design.value.fontDisplay));
const sansFontPreview = computed(() => fontStack(design.value.fontSans));

function widthBar(option) {
    const max = 900;
    return `${Math.round((option.single / max) * 100)}%`;
}

const previewAccentChip = computed(() => accentTokens(design.value.accent, themeMeta(theme.value).mode));
</script>

<template>
    <div>
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <h2 class="q-section">Design du questionnaire</h2>
                <p class="q-hint mt-0.5">
                    Ce design est enregistré avec le questionnaire et s’applique à l’aperçu et aux pages publiques, quel que soit le thème de votre espace.
                </p>
            </div>
            <button type="button" class="q-btn-secondary" @click="emit('back')">
                <AppIcon name="arrow-left" :size="18" />
                Retour à l’aperçu
            </button>
        </div>

        <div class="space-y-4">
            <!-- Aperçu en direct -->
            <section class="q-card q-card-compact" aria-labelledby="design-preview-title">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 id="design-preview-title" class="q-label">Aperçu en direct</h3>
                    <span class="q-pill">{{ activeTheme.name }} · {{ themeModeLabel(activeTheme.mode) }}</span>
                </div>

                <div
                    class="q-app-bg q-theme-scope q-design-preview mt-3 rounded-[var(--radius-card)] border border-[var(--line)] bg-[var(--canvas)] p-4 sm:p-6"
                    :class="{ 'q-custom-accent': customAccent }"
                    :data-theme="theme"
                    :style="previewStyle"
                >
                    <div class="relative mx-auto w-full transition-[max-width] duration-200" :style="{ maxWidth: `${previewWidth}px` }">
                        <div class="q-card q-card-compact sm:p-5">
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="text-[12px] font-semibold leading-4 text-[var(--muted)]">Question 2 sur 4</p>
                                <p class="q-num text-[12px] leading-4 text-[var(--muted)]">50 %</p>
                            </div>
                            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-[var(--surface-2)]">
                                <div class="h-full w-1/2 rounded-full bg-[var(--accent)]"></div>
                            </div>

                            <h4 class="q-title mt-4 text-[20px] leading-[28px]">
                                Quelle ambiance préférez-vous&nbsp;?
                            </h4>
                            <p class="mt-1.5 text-[13px] leading-[18px] text-[var(--muted)]">
                                Choisissez l’option qui vous correspond le mieux.
                            </p>

                            <div class="mt-4 space-y-2" aria-hidden="true">
                                <div
                                    class="flex items-center gap-2.5 rounded-[var(--radius-field)] border border-[var(--accent)] bg-[rgb(var(--accent-rgb)/0.12)] px-3 py-2.5 text-[14px] font-medium leading-5 text-[var(--ink)]"
                                >
                                    <span class="flex h-5 w-5 flex-none items-center justify-center rounded-full bg-[var(--accent)] text-[var(--accent-ink)]">
                                        <AppIcon name="check" :size="12" />
                                    </span>
                                    Une ambiance chaleureuse
                                </div>
                                <div
                                    class="flex items-center gap-2.5 rounded-[var(--radius-field)] border border-[var(--line-strong)] px-3 py-2.5 text-[14px] font-medium leading-5 text-[var(--ink)]"
                                >
                                    <span class="h-5 w-5 flex-none rounded-full border border-[var(--line-strong)]"></span>
                                    Une ambiance sobre et minimaliste
                                </div>
                            </div>

                            <div class="mt-5 flex flex-wrap items-center justify-between gap-2" aria-hidden="true">
                                <button type="button" class="q-btn-ghost" tabindex="-1">
                                    <AppIcon name="arrow-left" :size="18" />
                                    Précédent
                                </button>
                                <button type="button" class="q-btn" tabindex="-1">
                                    Suivant
                                    <AppIcon name="arrow-right" :size="18" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <p class="mt-2 text-[12px] leading-4 text-[var(--muted)]">
                    Largeur {{ WIDTH_OPTIONS.find((option) => option.id === design.width)?.name || 'Standard' }}
                    ({{ widthFor(design, displayMode) }} px en {{ displayModeLabel }}).
                    L’aperçu est décoratif : les boutons ne réagissent pas.
                </p>
            </section>

            <!-- Thème -->
            <section class="q-card q-card-compact" aria-labelledby="design-theme">
                <h3 id="design-theme" class="q-label">Thème</h3>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    Le thème donne le ton général : fonds, surfaces, textes, ombres et décor éventuel.
                </p>
                <div class="mt-3 grid gap-2.5 sm:grid-cols-2" role="group" aria-labelledby="design-theme">
                    <button
                        v-for="item in THEMES"
                        :key="item.id"
                        type="button"
                        class="flex items-start gap-3 rounded-[var(--radius-control)] border p-2.5 text-left transition-colors duration-150"
                        :class="
                            theme === item.id
                                ? 'border-[var(--accent)] bg-[var(--surface-2)] shadow-[inset_0_0_0_1px_var(--accent)]'
                                : 'border-[var(--line-strong)] bg-[var(--surface)] hover:border-[var(--muted)]'
                        "
                        :aria-pressed="theme === item.id ? 'true' : 'false'"
                        @click="chooseTheme(item.id)"
                    >
                        <span
                            class="flex h-11 w-11 flex-none flex-wrap overflow-hidden rounded-[8px] border border-[var(--line-strong)]"
                            aria-hidden="true"
                        >
                            <span
                                v-for="(color, i) in item.swatches"
                                :key="i"
                                class="h-1/2 w-1/2"
                                :style="{ backgroundColor: color }"
                            ></span>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate text-[14px] font-semibold leading-5 text-[var(--ink)]">{{ item.name }}</span>
                                <span class="flex flex-none items-center gap-1.5">
                                    <span class="text-[11px] font-medium leading-4 text-[var(--muted)]">{{ themeModeLabel(item.mode) }}</span>
                                    <span
                                        v-if="theme === item.id"
                                        class="flex h-5 w-5 items-center justify-center rounded-full bg-[var(--accent)] text-[var(--accent-ink)]"
                                        aria-hidden="true"
                                    >
                                        <AppIcon name="check" :size="12" />
                                    </span>
                                </span>
                            </span>
                            <span class="mt-0.5 block text-[12px] leading-4 text-[var(--muted)]">{{ item.tagline }}</span>
                        </span>
                    </button>
                </div>
            </section>

            <!-- Couleur d'accent -->
            <section class="q-card q-card-compact" aria-labelledby="design-accent">
                <h3 id="design-accent" class="q-label">Couleur d’accent</h3>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    Utilisée pour les boutons principaux, la progression et les éléments sélectionnés.
                </p>

                <div class="mt-3 q-seg" role="group" aria-label="Origine de la couleur d’accent">
                    <button
                        type="button"
                        class="q-seg-item"
                        :aria-pressed="!customAccent ? 'true' : 'false'"
                        @click="setAccentMode('theme')"
                    >
                        Couleur du thème
                    </button>
                    <button
                        type="button"
                        class="q-seg-item"
                        :aria-pressed="customAccent ? 'true' : 'false'"
                        @click="setAccentMode('custom')"
                    >
                        Couleur personnalisée
                    </button>
                </div>

                <div v-if="!customAccent" class="mt-3 flex flex-wrap items-center gap-3">
                    <span
                        class="h-10 w-10 flex-none rounded-[10px] border border-[var(--line-strong)]"
                        :style="{ backgroundColor: themeAccent }"
                        aria-hidden="true"
                    ></span>
                    <div class="min-w-0">
                        <p class="text-[13px] font-medium leading-[18px] text-[var(--ink)]">
                            Accent du thème {{ activeTheme.name }}
                        </p>
                        <p class="q-num text-[12px] leading-4 text-[var(--muted)]">{{ themeAccent }}</p>
                    </div>
                </div>

                <div v-else class="mt-3 space-y-3">
                    <div class="flex flex-wrap items-start gap-3">
                        <div class="flex-none">
                            <label class="sr-only" for="design-accent-picker">Choisir une couleur d’accent</label>
                            <input
                                id="design-accent-picker"
                                type="color"
                                class="h-11 w-14 cursor-pointer rounded-[10px] border border-[var(--line-strong)] bg-[var(--surface)] p-1"
                                :value="design.accent"
                                @input="onColorInput"
                            />
                        </div>
                        <div class="min-w-[160px] flex-1">
                            <label class="q-label" for="design-accent-hex">Code hexadécimal</label>
                            <input
                                id="design-accent-hex"
                                v-model="hexInput"
                                class="q-field q-num mt-1.5"
                                maxlength="7"
                                placeholder="#C46A4A"
                                autocomplete="off"
                                spellcheck="false"
                                :aria-invalid="hexError ? 'true' : undefined"
                                aria-describedby="design-accent-hex-help"
                                @change="commitHex"
                                @keydown.enter.prevent="commitHex"
                            />
                        </div>
                    </div>
                    <p v-if="hexError" id="design-accent-hex-help" class="text-[13px] leading-[18px] text-[var(--danger)]" role="alert">
                        {{ hexError }}
                    </p>
                    <p v-else id="design-accent-hex-help" class="text-[12px] leading-4 text-[var(--muted)]">
                        Les teintes de survol, de focus et de texte sont calculées automatiquement à partir de cette couleur.
                    </p>

                    <div>
                        <p class="q-label">Couleurs prédéfinies</p>
                        <div class="mt-2 flex flex-wrap gap-2" role="group" aria-label="Couleurs prédéfinies">
                            <button
                                v-for="preset in ACCENT_PRESETS"
                                :key="preset.hex"
                                type="button"
                                class="flex h-9 w-9 items-center justify-center rounded-full border transition-transform duration-150 hover:scale-105"
                                :class="design.accent === preset.hex ? 'border-[var(--ink)]' : 'border-[var(--line-strong)]'"
                                :style="{ backgroundColor: preset.hex }"
                                :title="`${preset.name} (${preset.hex})`"
                                :aria-label="`${preset.name} ${preset.hex}`"
                                :aria-pressed="design.accent === preset.hex ? 'true' : 'false'"
                                @click="chooseAccent(preset.hex)"
                            >
                                <AppIcon
                                    v-if="design.accent === preset.hex"
                                    name="check"
                                    :size="14"
                                    :style="{ color: previewAccentChip['--accent-ink'] || '#ffffff' }"
                                />
                            </button>
                        </div>
                    </div>

                    <button type="button" class="q-btn-ghost -ml-2" @click="resetAccent">
                        <AppIcon name="refresh" :size="16" />
                        Revenir à la couleur du thème
                    </button>
                </div>
            </section>

            <!-- Typographie -->
            <section class="q-card q-card-compact" aria-labelledby="design-type">
                <h3 id="design-type" class="q-label">Typographie</h3>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    Par défaut, le questionnaire reprend les polices du thème. Vous pouvez les remplacer séparément pour les titres et le texte.
                </p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="q-label" for="design-font-display">Police des titres</label>
                        <select
                            id="design-font-display"
                            class="q-field mt-1.5"
                            :value="design.fontDisplay"
                            @change="setDesign('fontDisplay', $event.target.value)"
                        >
                            <option v-for="font in FONT_OPTIONS" :key="font.id" :value="font.id">{{ font.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="q-label" for="design-font-sans">Police du texte</label>
                        <select
                            id="design-font-sans"
                            class="q-field mt-1.5"
                            :value="design.fontSans"
                            @change="setDesign('fontSans', $event.target.value)"
                        >
                            <option v-for="font in FONT_OPTIONS" :key="font.id" :value="font.id">{{ font.name }}</option>
                        </select>
                    </div>
                </div>

                <div
                    class="q-theme-scope mt-3 rounded-[var(--radius-control)] border border-[var(--line)] bg-[var(--surface-2)] p-3"
                    :data-theme="theme"
                    :style="previewStyle"
                    aria-label="Exemple de typographie"
                >
                    <p class="q-title text-[20px] leading-[28px]" :style="displayFontPreview ? { fontFamily: displayFontPreview } : {}">
                        Votre avis compte
                    </p>
                    <p
                        class="mt-1 text-[14px] leading-5 text-[var(--muted)]"
                        :style="sansFontPreview ? { fontFamily: sansFontPreview } : {}"
                    >
                        Les questions et les réponses s’affichent dans cette police pour les répondants.
                    </p>
                </div>
                <p class="mt-2 text-[12px] leading-4 text-[var(--muted)]">
                    Les polices disponibles sont chargées avec Templanta : aucun réglage n’est nécessaire chez le répondant.
                </p>
            </section>

            <!-- Arrondis -->
            <section class="q-card q-card-compact" aria-labelledby="design-radius">
                <h3 id="design-radius" class="q-label">Arrondi des formes</h3>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    S’applique aux cartes, aux champs et aux boutons du questionnaire.
                </p>
                <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-5" role="group" aria-labelledby="design-radius">
                    <button
                        v-for="option in RADIUS_OPTIONS"
                        :key="option.id"
                        type="button"
                        class="flex flex-col items-center gap-2 rounded-[var(--radius-control)] border px-2 py-3 text-center transition-colors duration-150"
                        :class="
                            design.radius === option.id
                                ? 'border-[var(--accent)] bg-[var(--surface-2)] shadow-[inset_0_0_0_1px_var(--accent)]'
                                : 'border-[var(--line-strong)] bg-[var(--surface)] hover:border-[var(--muted)]'
                        "
                        :aria-pressed="design.radius === option.id ? 'true' : 'false'"
                        @click="setDesign('radius', option.id)"
                    >
                        <span
                            class="block h-7 w-7 border-2 border-[var(--muted)]"
                            :style="{ borderRadius: radiusPreview(option) }"
                            aria-hidden="true"
                        ></span>
                        <span class="text-[12px] font-medium leading-4 text-[var(--ink)]">{{ option.name }}</span>
                    </button>
                </div>
            </section>

            <!-- Largeur -->
            <section class="q-card q-card-compact" aria-labelledby="design-width">
                <h3 id="design-width" class="q-label">Largeur du questionnaire</h3>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    Largeur de la colonne centrale sur les pages publiques et dans l’aperçu.
                </p>
                <div class="mt-3 grid gap-2.5 sm:grid-cols-3" role="group" aria-labelledby="design-width">
                    <button
                        v-for="option in WIDTH_OPTIONS"
                        :key="option.id"
                        type="button"
                        class="rounded-[var(--radius-control)] border p-3 text-left transition-colors duration-150"
                        :class="
                            design.width === option.id
                                ? 'border-[var(--accent)] bg-[var(--surface-2)] shadow-[inset_0_0_0_1px_var(--accent)]'
                                : 'border-[var(--line-strong)] bg-[var(--surface)] hover:border-[var(--muted)]'
                        "
                        :aria-pressed="design.width === option.id ? 'true' : 'false'"
                        @click="setDesign('width', option.id)"
                    >
                        <span class="flex h-8 items-center justify-center rounded-[6px] bg-[var(--surface-2)]" aria-hidden="true">
                            <span class="block h-3 rounded-[3px] bg-[var(--muted)]" :style="{ width: widthBar(option) }"></span>
                        </span>
                        <span class="mt-2 block text-[13px] font-semibold leading-[18px] text-[var(--ink)]">{{ option.name }}</span>
                        <span class="block text-[12px] leading-4 text-[var(--muted)]">
                            {{ option.single }} px · {{ option.page }} px en page
                        </span>
                    </button>
                </div>
            </section>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="q-hint text-[13px] leading-[18px]">
                    Les modifications sont enregistrées automatiquement avec le questionnaire.
                </p>
                <button type="button" class="q-btn-secondary" :disabled="isDefault" @click="resetDesign">
                    <AppIcon name="refresh" :size="18" />
                    Réinitialiser le design
                </button>
            </div>
        </div>
    </div>
</template>
