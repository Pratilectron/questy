<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AccountModal from '@/Pages/Runtime/parts/AccountModal.vue';
import QuestionField from '@/Pages/Runtime/parts/QuestionField.vue';
import { designStyle, resolveQuestionnaireDesign, widthFor } from '@/design';
import { DEFAULT_THEME, applyTheme, isValidTheme, storedTheme } from '@/theme';
import { Head, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    mode: { type: String, default: 'public' },
    template: { type: Object, required: true },
    response: { type: Object, default: null },
    sessionId: { type: String, default: null },
    lastQuestionId: { type: String, default: null },
    account: {
        type: Object,
        default: () => ({
            authenticated: false,
            user: null,
            myResponsesUrl: null,
            loginUrl: '/login',
            registerUrl: '/register',
            passwordResetUrl: '/forgot-password',
        }),
    },
});

const page = usePage();
const settings = computed(() => props.template.schema?.settings || {});
const questions = computed(() => props.template.schema?.questions || []);
const displayMode = computed(() => {
    const mode = settings.value.displayMode;
    return mode === 'page' || mode === 'grid' ? mode : 'single';
});
const isAllQuestionsMode = computed(() => displayMode.value !== 'single');

/* ---------- Design propre au questionnaire ---------- */

const resolved = computed(() => resolveQuestionnaireDesign(settings.value));
const design = computed(() => resolved.value.design);
const rootStyle = computed(() => designStyle(resolved.value.theme, design.value));
const columnWidth = computed(() => `${widthFor(design.value, displayMode.value)}px`);

// Thème de l'application à restaurer en quittant le questionnaire.
let restoreTheme = null;

function appTheme() {
    const local = storedTheme();
    if (local) return local;
    const shared = page.props.theme;
    return isValidTheme(shared) ? shared : DEFAULT_THEME;
}

watch(
    () => resolved.value.theme,
    (theme) => {
        if (restoreTheme !== null) applyTheme(theme, { persist: false });
    },
);

const started = ref(false);
const done = ref(false);
const closing = ref('');
const token = ref(props.response?.token || '');
const answers = ref({ ...(props.response?.answers || {}) });
const index = ref(0);
const error = ref('');
const consent = ref(false);
const saving = ref('');
const submitting = ref(false);

const preview = computed(() => props.mode === 'preview');

/* ---------- Compte répondant ---------- */

const accountState = ref({ ...props.account });
const accountModal = ref({ open: false, tab: 'login', reason: '' });
const accountError = ref('');

function openAccount(tab = 'login', reason = '') {
    accountModal.value = { open: true, tab, reason };
}

function closeAccount() {
    accountModal.value = { ...accountModal.value, open: false };
}

function onAuthenticated(account) {
    accountState.value = account;
    accountError.value = '';
}

function csrf() {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function api(path, body) {
    const response = await fetch(path, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const err = new Error('request failed');
        err.status = response.status;
        err.payload = data;
        throw err;
    }
    return data;
}

async function logoutAccount() {
    accountError.value = '';
    try {
        const data = await api(`/q/${props.template.slug}/account/logout`, {});
        accountState.value = data.account;
    } catch {
        accountError.value = 'Déconnexion impossible pour le moment.';
    }
}

/* ---------- Logique d'affichage ---------- */

function isVisible(question) {
    const logic = question.logic;
    if (!logic?.whenQuestionId) return true;
    const source = answers.value[logic.whenQuestionId];
    let matched = false;
    if (logic.whenEquals !== undefined && logic.whenEquals !== '') {
        matched = Array.isArray(source) ? source.includes(logic.whenEquals) : String(source) === String(logic.whenEquals);
    } else if (Array.isArray(logic.whenIn)) {
        matched = logic.whenIn.some((expected) => (Array.isArray(source) ? source.includes(expected) : String(source) === String(expected)));
    }
    return logic.action === 'hide' ? !matched : matched;
}

function isEmpty(value) {
    return value === undefined || value === null || value === '' || (Array.isArray(value) && value.length === 0);
}

function validateQuestion(question, value) {
    if (question.required && isEmpty(value)) {
        return 'Cette question est obligatoire.';
    }
    if (isEmpty(value)) return '';
    if (question.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(value))) {
        return 'Indiquez une adresse e-mail valide.';
    }
    if (question.type === 'nombre' && Number.isNaN(Number(value))) {
        return 'Indiquez un nombre.';
    }
    return '';
}

const visible = computed(() => questions.value.filter((question) => isVisible(question)));
const current = computed(() => visible.value[index.value] || null);
const progress = computed(() =>
    visible.value.length ? Math.round(((index.value + 1) / visible.value.length) * 100) : 0,
);

/* ---------- Mode « une question à la fois » ---------- */

async function begin() {
    started.value = true;
    if (preview.value) return;
    try {
        const data = await api(`/q/${props.template.slug}/start`, {});
        token.value = data.token;
        answers.value = { ...(data.answers || {}) };
        if (data.status === 'soumise') {
            done.value = true;
            closing.value = settings.value.closingText || 'Merci.';
            return;
        }
        await markShown();
    } catch {
        error.value = 'Impossible de démarrer le questionnaire. Rechargez la page puis réessayez.';
    }
}

async function markShown() {
    if (preview.value || !current.value) return;
    await api(`/q/${props.template.slug}/shown`, { questionId: current.value.id }).catch(() => {});
}

async function persist(questionId = null) {
    if (preview.value || !token.value) return;
    saving.value = 'Enregistrement…';
    try {
        await api(`/q/${props.template.slug}/save`, {
            token: token.value,
            answers: answers.value,
            questionId: questionId || null,
        });
        saving.value = 'Enregistré';
    } catch {
        saving.value = 'Échec de l’enregistrement';
    }
}

let singleTimer = null;
let pendingSingleId = null;

function setSingleAnswer(value) {
    if (!current.value) return;
    const questionId = current.value.id;
    answers.value = { ...answers.value, [questionId]: value };
    error.value = '';
    if (saveTimer) {
        clearTimeout(saveTimer);
        saveTimer = null;
    }
    saving.value = 'Modifications en cours…';
    pendingSingleId = questionId;
    singleTimer = setTimeout(() => {
        singleTimer = null;
        const id = pendingSingleId;
        pendingSingleId = null;
        if (id) persist(id);
    }, 550);
}

function clearSingleTimer() {
    if (singleTimer) {
        clearTimeout(singleTimer);
        singleTimer = null;
    }
    pendingSingleId = null;
}

// Enregistre tout de suite une réponse encore en attente d'envoi (avant de passer
// à la question suivante, pour ne pas perdre la réponse en cas de reprise).
function flushSingleSave() {
    if (!singleTimer) return;
    clearTimeout(singleTimer);
    singleTimer = null;
    const id = pendingSingleId;
    pendingSingleId = null;
    if (id) persist(id);
}

function validateSingle(question) {
    return validateQuestion(question, answers.value[question.id]);
}

async function next() {
    error.value = '';
    const question = current.value;
    if (!question) return;
    const message = validateSingle(question);
    if (message) {
        error.value = message;
        return;
    }
    flushSingleSave();
    if (index.value < visible.value.length - 1) {
        index.value += 1;
        await markShown();
        return;
    }
    index.value = visible.value.length;
}

function previousSingle() {
    error.value = '';
    if (index.value > 0) index.value -= 1;
}

async function submitSingle() {
    error.value = '';
    if (!consent.value) {
        error.value = 'Le consentement est obligatoire.';
        return;
    }
    await finishSubmit();
}

/* ---------- Mode « page » ---------- */

const pageErrors = ref({});
const pageErrorSummary = ref('');
const consentError = ref('');
let saveTimer = null;
let pendingQuestionId = null;

const answeredCount = computed(() => visible.value.filter((question) => !isEmpty(answers.value[question.id])).length);
const pageProgress = computed(() =>
    visible.value.length ? Math.round((answeredCount.value / visible.value.length) * 100) : 0,
);
const consentText = computed(
    () =>
        settings.value.consentText ||
        'J’accepte que mes réponses soient enregistrées et utilisées pour traiter ce questionnaire.',
);

function setPageAnswer(questionId, value) {
    answers.value = { ...answers.value, [questionId]: value };
    if (pageErrors.value[questionId]) {
        const nextErrors = { ...pageErrors.value };
        delete nextErrors[questionId];
        pageErrors.value = nextErrors;
    }
    pageErrorSummary.value = '';
    scheduleSave(questionId);
}

function scheduleSave(questionId) {
    pendingQuestionId = questionId;
    saving.value = 'Modifications en cours…';
    if (saveTimer) clearTimeout(saveTimer);
    saveTimer = setTimeout(() => {
        saveTimer = null;
        persist(pendingQuestionId);
    }, 700);
}

function clearPendingSave() {
    if (saveTimer) {
        clearTimeout(saveTimer);
        saveTimer = null;
    }
}

async function focusFirstError(errors) {
    await nextTick();
    const first = visible.value.find((question) => errors[question.id]);
    if (!first) return;
    const el = document.getElementById(`field-${first.id}`);
    if (el) {
        el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        el.focus({ preventScroll: true });
    }
}

async function submitPage() {
    pageErrorSummary.value = '';
    consentError.value = '';

    const errors = {};
    for (const question of visible.value) {
        const message = validateQuestion(question, answers.value[question.id]);
        if (message) errors[question.id] = message;
    }

    if (Object.keys(errors).length > 0) {
        pageErrors.value = errors;
        const count = Object.keys(errors).length;
        pageErrorSummary.value =
            count === 1
                ? 'Une question doit être corrigée avant l’envoi.'
                : `${count} questions doivent être corrigées avant l’envoi.`;
        await focusFirstError(errors);
        return;
    }

    pageErrors.value = {};

    if (!consent.value) {
        consentError.value = 'Le consentement est obligatoire pour envoyer vos réponses.';
        await nextTick();
        document.getElementById('runtime-consent')?.focus();
        return;
    }

    await finishSubmit();
}

/* ---------- Envoi ---------- */

async function finishSubmit() {
    if (submitting.value) return;
    clearPendingSave();

    clearSingleTimer();

    if (preview.value) {
        done.value = true;
        closing.value = 'Aperçu terminé. Aucune réponse n’a été enregistrée.';
        return;
    }

    submitting.value = true;
    const payload = {};
    for (const [key, value] of Object.entries(answers.value)) {
        if (value !== undefined) payload[key] = value;
    }

    try {
        const data = await api(`/q/${props.template.slug}/submit`, {
            token: token.value,
            answers: payload,
            consent: true,
        });
        done.value = true;
        closing.value = data.closingText || settings.value.closingText || 'Merci.';
    } catch (e) {
        const keyed = e.payload?.errors && typeof e.payload.errors === 'object' ? e.payload.errors : {};
        if (isAllQuestionsMode.value) {
            const next = {};
            for (const [key, message] of Object.entries(keyed)) {
                if (key === 'consent') {
                    consentError.value = Array.isArray(message) ? message[0] : String(message);
                } else if (key !== 'answers' || typeof message === 'string') {
                    next[key] = Array.isArray(message) ? message[0] : String(message);
                }
            }
            pageErrors.value = next;
            const firstKey = Object.keys(next)[0];
            pageErrorSummary.value = firstKey
                ? next[firstKey]
                : 'L’envoi a échoué. Vérifiez vos réponses puis réessayez.';
            if (firstKey) await focusFirstError(next);
        } else {
            const first = keyed && typeof keyed === 'object' ? Object.values(keyed)[0] : null;
            error.value = (Array.isArray(first) ? first[0] : first) || 'Envoi impossible.';
        }
    } finally {
        submitting.value = false;
    }
}

/* ---------- Initialisation ---------- */

function restoreIndex() {
    // Reprend à la première question sans réponse ; si tout est déjà rempli, on
    // arrive directement sur l'écran de consentement.
    const lastId = props.lastQuestionId || props.response?.lastQuestionId;
    const found = lastId ? visible.value.findIndex((question) => question.id === lastId) : -1;

    if (found >= 0 && isEmpty(answers.value[lastId])) {
        index.value = found;
        return;
    }

    const start = found >= 0 ? found + 1 : 0;
    const nextUnanswered = visible.value.findIndex(
        (question, i) => i >= start && isEmpty(answers.value[question.id]),
    );
    if (nextUnanswered >= 0) {
        index.value = nextUnanswered;
        return;
    }

    const firstUnanswered = visible.value.findIndex((question) => isEmpty(answers.value[question.id]));
    if (firstUnanswered >= 0) {
        index.value = firstUnanswered;
        return;
    }

    index.value = visible.value.length;
}

onMounted(() => {
    // Le thème du questionnaire s'applique à la page sans être enregistré comme
    // thème de l'application ; il est restauré au démontage.
    restoreTheme = appTheme();
    applyTheme(resolved.value.theme, { persist: false });

    if (props.response?.token) {
        localStorage.setItem(`templanta_${props.template.slug}`, props.response.token);
    }
    if (props.response?.status === 'brouillon') {
        started.value = true;
        restoreIndex();
        markShown();
    }
    if (props.response?.status === 'soumise') {
        done.value = true;
        closing.value = settings.value.closingText || 'Merci.';
    }
});

onBeforeUnmount(() => {
    if (saveTimer) {
        clearTimeout(saveTimer);
        saveTimer = null;
    }
    clearSingleTimer();
    if (restoreTheme !== null) {
        applyTheme(restoreTheme, { persist: false });
        restoreTheme = null;
    }
});
</script>

<template>
    <div
        class="q-app-bg q-theme-scope flex min-h-screen flex-col bg-[var(--canvas)] text-[var(--ink)]"
        :class="[mode === 'embed' ? 'px-3 py-4' : 'px-4 py-8 sm:py-12', { 'q-custom-accent': design.accent }]"
        :data-theme="resolved.theme"
        :style="rootStyle"
    >
        <Head :title="template.title" />

        <main class="mx-auto w-full" :style="{ maxWidth: columnWidth }">
            <div v-if="preview" class="q-alert q-alert-accent mb-4" role="status">
                <AppIcon name="preview" :size="18" />
                <span>Aperçu — aucune réponse n’est enregistrée</span>
            </div>

            <div class="q-card sm:p-8">
                <!-- Écran final -->
                <div v-if="done" class="py-4 text-center">
                    <AppIcon name="check-circle" :size="28" accent class="mx-auto" />
                    <h1 class="q-title mt-4">{{ closing }}</h1>

                    <div v-if="!preview" class="mx-auto mt-6 max-w-[420px] text-left">
                        <div v-if="accountState.authenticated" class="q-alert q-alert-ok">
                            <AppIcon name="user" :size="18" />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold">Réponse enregistrée dans votre compte</p>
                                <p class="mt-0.5 text-[13px] leading-[18px] text-[var(--muted)]">
                                    Retrouvez-la à tout moment dans « Mes réponses ».
                                </p>
                                <a :href="accountState.myResponsesUrl" class="q-btn-secondary mt-3">
                                    <AppIcon name="inbox" :size="18" />
                                    Voir mes réponses
                                </a>
                            </div>
                        </div>
                        <div v-else class="q-alert">
                            <AppIcon name="user" :size="18" />
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-[var(--ink)]">Conserver cette réponse</p>
                                <p class="mt-0.5 text-[13px] leading-[18px] text-[var(--muted)]">
                                    Créez un compte ou connectez-vous pour la retrouver dans « Mes réponses ».
                                </p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <button type="button" class="q-btn-secondary" @click="openAccount('register', 'claim')">
                                        <AppIcon name="user" :size="18" />
                                        Créer un compte
                                    </button>
                                    <button type="button" class="q-btn-ghost" @click="openAccount('login', 'claim')">
                                        J’ai déjà un compte
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p v-if="accountError" class="mt-2 text-[13px] leading-[18px] text-[var(--danger)]" role="alert">
                            {{ accountError }}
                        </p>
                    </div>
                </div>

                <!-- Écran d'accueil -->
                <div v-else-if="!started">
                    <p v-if="settings.welcomeTitle" class="text-[13px] font-semibold leading-[18px] text-[var(--muted)]">
                        {{ template.title }}
                    </p>
                    <h1 class="q-title" :class="settings.welcomeTitle ? 'mt-2' : ''">
                        {{ settings.welcomeTitle || template.title }}
                    </h1>
                    <p class="mt-3 text-[16px] leading-7 text-[var(--muted)]">
                        {{ settings.welcomeText || template.description }}
                    </p>
                    <p v-if="visible.length" class="mt-3 text-[13px] leading-[18px] text-[var(--muted)]">
                        {{ visible.length }} question{{ visible.length > 1 ? 's' : '' }}
                        <template v-if="displayMode === 'page'"> sur une seule page</template>
                        <template v-else-if="displayMode === 'grid'"> en grille sur une seule page</template>
                        <template v-else> à votre rythme</template>
                    </p>

                    <button type="button" class="q-btn mt-7" @click="begin">
                        <AppIcon name="play" :size="18" />
                        Commencer
                    </button>

                    <!-- Encart compte -->
                    <div v-if="!preview" class="q-divider mt-7 pt-5">
                        <div v-if="accountState.authenticated" class="flex flex-wrap items-center justify-between gap-3">
                            <p class="flex min-w-0 items-center gap-2 text-[14px] leading-5 text-[var(--ink)]">
                                <AppIcon name="user" :size="18" accent />
                                <span class="truncate">
                                    Connecté en tant que <strong class="font-semibold">{{ accountState.user?.name }}</strong>
                                </span>
                            </p>
                            <div class="flex flex-wrap items-center gap-2">
                                <a :href="accountState.myResponsesUrl" class="q-btn-ghost">Mes réponses</a>
                                <button type="button" class="q-btn-ghost" @click="logoutAccount">Se déconnecter</button>
                            </div>
                        </div>
                        <div v-else class="flex flex-wrap items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[14px] font-semibold leading-5 text-[var(--ink)]">Vous avez un compte ?</p>
                                <p class="mt-0.5 text-[13px] leading-[18px] text-[var(--muted)]">
                                    Connectez-vous pour retrouver vos réponses. Vous pouvez aussi répondre sans compte.
                                </p>
                            </div>
                            <button type="button" class="q-btn-secondary" @click="openAccount('login')">
                                <AppIcon name="login" :size="18" />
                                Se connecter ou créer un compte
                            </button>
                        </div>
                        <p v-if="accountError" class="mt-2 text-[13px] leading-[18px] text-[var(--danger)]" role="alert">
                            {{ accountError }}
                        </p>
                    </div>
                </div>

                <!-- Modes page et grille : toutes les questions sur une page -->
                <form
                    v-else-if="isAllQuestionsMode"
                    novalidate
                    @submit.prevent="submitPage"
                >
                    <div class="flex flex-wrap items-baseline justify-between gap-3">
                        <div>
                            <p v-if="settings.welcomeTitle" class="text-[13px] font-semibold leading-[18px] text-[var(--muted)]">
                                {{ template.title }}
                            </p>
                            <h1 class="q-section text-[20px] leading-[28px]" :class="settings.welcomeTitle ? 'mt-1' : ''">
                                {{ settings.welcomeTitle || template.title }}
                            </h1>
                        </div>
                        <p class="q-num text-[13px] leading-[18px] text-[var(--muted)]" aria-live="polite">
                            {{ answeredCount }} / {{ visible.length }} répondue{{ answeredCount > 1 ? 's' : '' }}
                        </p>
                    </div>

                    <div
                        class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[var(--surface-2)]"
                        role="progressbar"
                        :aria-valuenow="answeredCount"
                        aria-valuemin="0"
                        :aria-valuemax="visible.length"
                        :aria-label="`${answeredCount} réponses sur ${visible.length}`"
                    >
                        <div
                            class="h-full rounded-full bg-[var(--accent)] transition-[width] duration-200 ease-out"
                            :style="{ width: `${pageProgress}%` }"
                        ></div>
                    </div>

                    <div
                        v-if="pageErrorSummary"
                        class="q-alert q-alert-danger mt-4 text-[14px]"
                        role="alert"
                        aria-live="assertive"
                        tabindex="-1"
                    >
                        <AppIcon name="alert" :size="18" />
                        <span>{{ pageErrorSummary }}</span>
                    </div>

                    <div v-if="visible.length === 0" class="q-alert mt-5">
                        <AppIcon name="info" :size="18" />
                        <span>Aucune question ne s’applique à votre situation. Vous pouvez envoyer le formulaire.</span>
                    </div>

                    <ol
                        v-else
                        :class="displayMode === 'grid' ? 'mt-5 grid items-start gap-4 sm:grid-cols-2' : 'mt-5 space-y-5'"
                    >
                        <li
                            v-for="(question, i) in visible"
                            :key="question.id"
                            :id="`field-${question.id}`"
                            tabindex="-1"
                            class="rounded-[var(--radius-card)] border p-4 transition-colors duration-150 focus:outline-none sm:p-5"
                            :class="[
                                pageErrors[question.id]
                                    ? 'border-[var(--danger)] bg-[var(--surface)]'
                                    : 'border-[var(--line)] bg-[var(--surface)]',
                                displayMode === 'grid' && question.type === 'texte_long' ? 'sm:col-span-2' : '',
                            ]"
                        >
                            <label
                                :id="`label-${question.id}`"
                                :for="`q-${question.id}`"
                                class="flex items-start gap-2 text-[16px] font-semibold leading-6 text-[var(--ink)]"
                            >
                                <span class="q-num mt-0.5 flex h-6 w-6 flex-none items-center justify-center rounded-full border border-[var(--line-strong)] text-[12px] font-semibold text-[var(--muted)]" aria-hidden="true">
                                    {{ i + 1 }}
                                </span>
                                <span class="min-w-0 break-words">
                                    {{ question.label }}
                                    <span v-if="question.required" class="text-[var(--accent)]" aria-hidden="true">*</span>
                                    <span v-if="question.required" class="sr-only">(obligatoire)</span>
                                </span>
                            </label>
                            <p v-if="question.help" :id="`q-${question.id}-help`" class="mt-1.5 pl-8 text-[14px] leading-5 text-[var(--muted)]">
                                {{ question.help }}
                            </p>
                            <div class="mt-3 sm:pl-8">
                                <QuestionField
                                    :question="question"
                                    :model-value="answers[question.id] ?? null"
                                    :error="pageErrors[question.id] || ''"
                                    :labelledby="`label-${question.id}`"
                                    :input-id="`q-${question.id}`"
                                    @update:model-value="(value) => setPageAnswer(question.id, value)"
                                />
                            </div>
                        </li>
                    </ol>

                    <div class="q-divider mt-6 pt-5">
                        <p class="text-[14px] leading-6 text-[var(--muted)]">{{ consentText }}</p>
                        <label class="q-check-label mt-3" for="runtime-consent">
                            <input
                                id="runtime-consent"
                                v-model="consent"
                                type="checkbox"
                                class="q-check"
                                :aria-invalid="consentError ? 'true' : undefined"
                                aria-describedby="runtime-consent-error"
                                @change="consentError = ''"
                            />
                            <span class="font-medium">J’accepte</span>
                        </label>
                        <p
                            v-if="consentError"
                            id="runtime-consent-error"
                            class="mt-2 text-[14px] leading-5 text-[var(--danger)]"
                            role="alert"
                        >
                            {{ consentError }}
                        </p>

                        <div class="mt-5 flex flex-wrap items-center justify-end gap-3">
                            <span v-if="saving" class="text-[13px] leading-[18px] text-[var(--muted)]" role="status" aria-live="polite">
                                {{ saving }}
                            </span>
                            <button type="submit" class="q-btn" :disabled="submitting">
                                <AppIcon name="check" :size="18" />
                                {{ submitting ? 'Envoi…' : 'Envoyer' }}
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Mode une question à la fois -->
                <div v-else-if="current">
                    <div class="flex items-baseline justify-between gap-3">
                        <p class="text-[13px] font-semibold leading-[18px] text-[var(--muted)]">
                            Question {{ index + 1 }} sur {{ visible.length }}
                        </p>
                        <p class="q-num text-[13px] leading-[18px] text-[var(--muted)]">{{ progress }} %</p>
                    </div>
                    <div
                        class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-[var(--surface-2)]"
                        role="progressbar"
                        :aria-valuenow="index + 1"
                        aria-valuemin="1"
                        :aria-valuemax="visible.length"
                        :aria-label="`Question ${index + 1} sur ${visible.length}`"
                    >
                        <div class="h-full rounded-full bg-[var(--accent)] transition-[width] duration-200 ease-out" :style="{ width: `${progress}%` }"></div>
                    </div>

                    <Transition name="q-step" mode="out-in">
                        <div :key="current.id" class="mt-6">
                            <h1 id="runtime-question-title" class="q-section text-[20px] leading-[28px]">
                                {{ current.label }}
                                <span v-if="current.required" class="text-[var(--accent)]" aria-hidden="true">*</span>
                            </h1>
                            <p v-if="current.help" id="q-current-help" class="mt-2 text-[14px] leading-5 text-[var(--muted)]">
                                {{ current.help }}
                            </p>

                            <div class="mt-4">
                                <QuestionField
                                    :question="current"
                                    :model-value="answers[current.id] ?? null"
                                    :error="error"
                                    labelledby="runtime-question-title"
                                    input-id="q-current"
                                    @update:model-value="setSingleAnswer"
                                />
                            </div>

                            <div class="mt-7 flex flex-wrap items-center justify-between gap-3">
                                <button
                                    type="button"
                                    class="q-btn-ghost"
                                    :disabled="index === 0"
                                    @click="previousSingle"
                                >
                                    <AppIcon name="arrow-left" :size="18" />
                                    Précédent
                                </button>
                                <div class="flex items-center gap-3">
                                    <span v-if="saving" class="text-[13px] leading-[18px] text-[var(--muted)]" role="status" aria-live="polite">{{ saving }}</span>
                                    <button type="button" class="q-btn" @click="next">
                                        Suivant
                                        <AppIcon name="arrow-right" :size="18" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </Transition>
                </div>

                <!-- Mode une question : consentement -->
                <div v-else>
                    <h1 class="q-section text-[20px] leading-[28px]">Consentement</h1>
                    <p class="mt-3 text-[15px] leading-6 text-[var(--muted)]">{{ consentText }}</p>

                    <label class="q-check-label q-divider mt-5 pt-5" for="runtime-consent">
                        <input id="runtime-consent" v-model="consent" type="checkbox" class="q-check" @change="error = ''" />
                        <span class="font-medium">J’accepte</span>
                    </label>

                    <p v-if="error" class="mt-3 text-[14px] leading-5 text-[var(--danger)]" role="alert">{{ error }}</p>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <button type="button" class="q-btn-ghost" :disabled="!visible.length" @click="index = Math.max(0, visible.length - 1)">
                            <AppIcon name="arrow-left" :size="18" />
                            Précédent
                        </button>
                        <button type="button" class="q-btn" :disabled="submitting" @click="submitSingle">
                            <AppIcon name="check" :size="18" />
                            {{ submitting ? 'Envoi…' : 'Envoyer' }}
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <AccountModal
            v-if="!preview"
            :open="accountModal.open"
            :initial-tab="accountModal.tab"
            :account="accountState"
            :slug="template.slug"
            :token="token"
            :reason="accountModal.reason"
            @close="closeAccount"
            @authenticated="onAuthenticated"
        />
    </div>
</template>
