<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { resolveQuestionnaireDesign } from '@/design';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { createQuestion, typeLabel, typeMeta, uid } from './builder';
import AddQuestionDialog from './parts/AddQuestionDialog.vue';
import ChecklistDialog from './parts/ChecklistDialog.vue';
import DesignPanel from './parts/DesignPanel.vue';
import InspectorQuestion from './parts/InspectorQuestion.vue';
import InspectorSummary from './parts/InspectorSummary.vue';
import QuestionCanvas from './parts/QuestionCanvas.vue';
import QuestionsDrawer from './parts/QuestionsDrawer.vue';
import SettingsPanel from './parts/SettingsPanel.vue';
import ShortcutsDialog from './parts/ShortcutsDialog.vue';

const props = defineProps({
    template: { type: Object, required: true },
});

const page = usePage();

function clone(value) {
    return JSON.parse(JSON.stringify(value));
}

const form = reactive({
    title: props.template.title || '',
    description: props.template.description || '',
    category: props.template.category || '',
    retentionMonths: props.template.retentionMonths || 12,
    schema: clone(props.template.schema || { settings: {}, questions: [] }),
});

if (!form.schema.settings) form.schema.settings = {};
if (!Array.isArray(form.schema.questions)) form.schema.questions = [];

// Thème et design propres au questionnaire (valeurs normalisées avant l'historique).
function normalizeDesign(schema) {
    if (!schema.settings || typeof schema.settings !== 'object') schema.settings = {};
    const resolved = resolveQuestionnaireDesign(schema.settings);
    schema.settings.theme = resolved.theme;
    schema.settings.design = resolved.design;
    return schema;
}

normalizeDesign(form.schema);

const questions = computed(() => form.schema.questions);

const selectedId = ref(questions.value[0]?.id ?? null);
const panel = ref('question');
const selected = computed(() => questions.value.find((question) => question.id === selectedId.value) || null);
const selectedIndex = computed(() => questions.value.findIndex((question) => question.id === selectedId.value));
const published = computed(() => props.template.status === 'publie');

/* ---------- Enregistrement ---------- */

const saveState = ref('');
const saveText = computed(() => saveState.value || 'À jour');
let timer = null;
let dirty = false;

const publishError = computed(() => page.props.errors?.publish || '');
const otherErrors = computed(() =>
    Object.entries(page.props.errors || {})
        .filter(([key]) => key !== 'publish')
        .map(([, message]) => message),
);

const flashText = computed(() => page.props.flash?.success || '');
const flashHidden = ref('');

function markDirty() {
    dirty = true;
    saveState.value = 'Modifications non enregistrées';
}

function persist(onSuccess) {
    saveState.value = 'Enregistrement…';
    router.put(route('templates.update', props.template.id), form, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            dirty = false;
            saveState.value = 'Enregistré';
            onSuccess?.();
        },
        onError: () => {
            saveState.value = 'Échec de l’enregistrement';
        },
    });
}

function scheduleSave() {
    markDirty();
    clearTimeout(timer);
    timer = setTimeout(() => persist(), 1200);
}

function saveNow() {
    clearTimeout(timer);
    if (historyTimer) {
        clearTimeout(historyTimer);
        pushHistory();
    }
    persist();
}

/* ---------- Historique (annuler / rétablir) ---------- */

const history = ref([]);
const historyIndex = ref(-1);
let historyTimer = null;
let skipHistory = false;

function snapshot() {
    return JSON.stringify({
        title: form.title,
        description: form.description,
        category: form.category,
        retentionMonths: form.retentionMonths,
        schema: form.schema,
    });
}

function pushHistory() {
    historyTimer = null;
    const snap = snapshot();
    if (history.value[historyIndex.value] === snap) return;
    history.value.splice(historyIndex.value + 1);
    history.value.push(snap);
    if (history.value.length > 60) history.value.shift();
    historyIndex.value = history.value.length - 1;
}

function queueHistory() {
    clearTimeout(historyTimer);
    historyTimer = setTimeout(pushHistory, 450);
}

history.value = [snapshot()];
historyIndex.value = 0;

const canUndo = computed(() => historyIndex.value > 0);
const canRedo = computed(() => historyIndex.value < history.value.length - 1);

function applySnapshot(index) {
    clearTimeout(historyTimer);
    historyTimer = null;
    skipHistory = true;
    const data = JSON.parse(history.value[index]);
    form.title = data.title;
    form.description = data.description;
    form.category = data.category;
    form.retentionMonths = data.retentionMonths;
    form.schema = data.schema;
    historyIndex.value = index;
    if (panel.value === 'question' && selectedId.value && !form.schema.questions.some((entry) => entry.id === selectedId.value)) {
        selectedId.value = form.schema.questions[0]?.id ?? null;
    }
    nextTick(() => {
        skipHistory = false;
    });
}

function flushPendingHistory() {
    if (historyTimer) {
        clearTimeout(historyTimer);
        pushHistory();
    }
}

function undo() {
    flushPendingHistory();
    if (historyIndex.value > 0) applySnapshot(historyIndex.value - 1);
}

function redo() {
    flushPendingHistory();
    if (historyIndex.value < history.value.length - 1) applySnapshot(historyIndex.value + 1);
}

watch(
    form,
    () => {
        markDirty();
        if (skipHistory) {
            skipHistory = false;
        } else {
            queueHistory();
        }
        scheduleSave();
    },
    { deep: true },
);

/* ---------- Sélection ---------- */

function selectQuestion(id) {
    panel.value = 'question';
    selectedId.value = id;
    currentInspectorTab.value = null;
}

function selectSettings() {
    panel.value = 'settings';
}

function selectDesign() {
    panel.value = 'design';
}

function scrollToQuestion(id) {
    nextTick(() => {
        const element = document.getElementById(`block-${id}`);
        if (!element) return;
        const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches;
        element.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'nearest' });
    });
}

/* ---------- Tiroir « Questions » ---------- */

const questionsOpen = ref(false);

function pickFromDrawer(id) {
    selectQuestion(id);
    scrollToQuestion(id);
    if (window.matchMedia?.('(max-width: 1023px)')?.matches) {
        questionsOpen.value = false;
    }
}

function addFromDrawer() {
    questionsOpen.value = false;
    openAddDialog();
}

/* ---------- Questions ---------- */

const showAddDialog = ref(false);
const addAfterId = ref(null);
const addPosition = computed(() => {
    const index = questions.value.findIndex((question) => question.id === addAfterId.value);
    if (index >= 0) return `La nouvelle question sera insérée après la question ${index + 1}.`;
    if (questions.value.length > 0) return 'La nouvelle question sera ajoutée à la fin du questionnaire.';
    return 'Ce sera la première question du questionnaire.';
});

function openAddDialog(afterId = undefined) {
    addAfterId.value = afterId === undefined ? (panel.value === 'question' ? selectedId.value : null) : afterId;
    showAddDialog.value = true;
}

function addQuestion(type) {
    const question = createQuestion(type);
    const anchor = questions.value.findIndex((entry) => entry.id === addAfterId.value);
    if (anchor >= 0) {
        questions.value.splice(anchor + 1, 0, question);
    } else {
        questions.value.push(question);
    }
    showAddDialog.value = false;
    selectQuestion(question.id);
    scrollToQuestion(question.id);
    nextTick(() => {
        const field = document.getElementById('inspector-label');
        if (field) {
            field.focus();
            field.select?.();
        }
    });
}

function duplicateQuestion(question) {
    const copy = clone(question);
    copy.id = uid('q');
    if (Array.isArray(copy.options)) {
        copy.options = copy.options.map((option) => ({ ...option, id: uid('opt') }));
    }
    if (copy.logic) copy.logic = null;
    const index = questions.value.findIndex((entry) => entry.id === question.id);
    const insertAt = index >= 0 ? index + 1 : questions.value.length;
    questions.value.splice(insertAt, 0, copy);
    selectQuestion(copy.id);
}

function removeQuestion(question) {
    const index = questions.value.findIndex((entry) => entry.id === question.id);
    if (index < 0) return;
    form.schema.questions = form.schema.questions.filter((entry) => entry.id !== question.id);
    for (const other of form.schema.questions) {
        if (other.logic?.whenQuestionId === question.id) other.logic = null;
    }
    delete testAnswers.value[question.id];
    if (selectedId.value === question.id) {
        const next = form.schema.questions[index] || form.schema.questions[index - 1] || null;
        selectedId.value = next?.id ?? null;
    }
}

function moveQuestion(index, delta) {
    const next = index + delta;
    const list = questions.value;
    if (index < 0 || next < 0 || next >= list.length) return;
    const [item] = list.splice(index, 1);
    list.splice(next, 0, item);
    const movedId = item.id;
    scrollToQuestion(movedId);
}

function reorderQuestions(from, to) {
    const list = questions.value;
    if (from === to || from < 0 || to < 0 || from >= list.length || to >= list.length) return;
    const [item] = list.splice(from, 1);
    list.splice(to, 0, item);
}

function removeSelected() {
    if (selected.value) removeQuestion(selected.value);
}

function duplicateSelected() {
    if (selected.value) duplicateQuestion(selected.value);
}

function moveSelected(delta) {
    if (panel.value !== 'question' || selectedIndex.value < 0) return;
    moveQuestion(selectedIndex.value, delta);
}

/* ---------- Test en direct ---------- */

const testAnswers = ref({});

function resetTest() {
    testAnswers.value = {};
}

/* ---------- Vérifications avant publication ---------- */

const checks = computed(() => {
    const errors = [];
    const warnings = [];
    const list = questions.value;

    if (!form.title.trim()) {
        errors.push({ text: 'Le titre est obligatoire.', target: { panel: 'settings' } });
    }
    if (list.length === 0) {
        errors.push({ text: 'Ajoutez au moins une question.', target: { panel: 'add' } });
    }

    const indexById = new Map(list.map((question, index) => [question.id, index]));
    const labels = new Map();

    list.forEach((question, index) => {
        const number = index + 1;
        const target = { panel: 'question', questionId: question.id, tab: 'content' };
        const label = (question.label || '').trim();

        if (!label) {
            warnings.push({ text: `Question ${number} : le libellé est vide.`, target });
        } else {
            const key = label.toLowerCase();
            if (labels.has(key)) {
                warnings.push({ text: `Questions ${labels.get(key)} et ${number} : le libellé est identique.`, target });
            } else {
                labels.set(key, number);
            }
        }

        if (question.type === 'choix_unique' || question.type === 'choix_multiple') {
            const options = question.options || [];
            if (options.length < 2) {
                errors.push({
                    text: `Question ${number} : au moins deux options sont nécessaires pour publier.`,
                    target: { panel: 'question', questionId: question.id, tab: 'options' },
                });
            } else if (options.some((option) => !(option.label || '').trim())) {
                warnings.push({
                    text: `Question ${number} : une option n’a pas de libellé.`,
                    target: { panel: 'question', questionId: question.id, tab: 'options' },
                });
            }
        }

        const logic = question.logic;
        if (logic?.whenQuestionId) {
            const sourceIndex = indexById.get(logic.whenQuestionId);
            if (sourceIndex === undefined || sourceIndex >= index) {
                errors.push({
                    text: `Question ${number} : la condition doit viser une question précédente.`,
                    target: { panel: 'question', questionId: question.id, tab: 'logic' },
                });
            } else if ((logic.action || 'show') !== 'hide' && (logic.whenEquals === undefined || logic.whenEquals === '')) {
                warnings.push({
                    text: `Question ${number} : aucune valeur n’est choisie pour la condition, elle ne s’affichera jamais.`,
                    target: { panel: 'question', questionId: question.id, tab: 'logic' },
                });
            }
        }
    });

    return { errors, warnings };
});

const stats = computed(() => {
    const list = questions.value;
    let options = 0;
    let minutes = 0;
    const types = new Set();
    for (const question of list) {
        types.add(question.type);
        if (Array.isArray(question.options)) options += question.options.length;
        if (question.type === 'texte_long') minutes += 0.5;
        else if (question.type === 'choix_multiple') minutes += 0.4;
        else if (question.type === 'echelle') minutes += 0.3;
        else minutes += 0.25;
    }
    return {
        questions: list.length,
        required: list.filter((question) => question.required).length,
        conditional: list.filter((question) => question.logic?.whenQuestionId).length,
        options,
        types: types.size,
        minutes: Math.max(1, Math.round(minutes)),
    };
});

/* ---------- Dialogues ---------- */

const showChecklist = ref(false);
const showShortcuts = ref(false);
let pendingPublish = false;

function requestPublish() {
    clearTimeout(timer);
    pendingPublish = true;
    showChecklist.value = true;
}

function correctTarget(target) {
    showChecklist.value = false;
    nextTick(() => {
        if (target.panel === 'settings') {
            selectSettings();
        } else if (target.panel === 'add') {
            openAddDialog(null);
        } else if (target.panel === 'question' && target.questionId) {
            selectQuestion(target.questionId);
            if (target.tab) currentInspectorTab.value = target.tab;
            scrollToQuestion(target.questionId);
        }
    });
}

const currentInspectorTab = ref(null);

function confirmPublish() {
    showChecklist.value = false;
    const wantsPublish = pendingPublish;
    pendingPublish = false;
    if (!wantsPublish) return;
    clearTimeout(timer);
    if (historyTimer) {
        clearTimeout(historyTimer);
        pushHistory();
    }
    persist(() => router.post(route('templates.publish', props.template.id), {}, { preserveScroll: true }));
}

function closeChecklist() {
    pendingPublish = false;
    showChecklist.value = false;
}

function unpublish() {
    menuOpen.value = false;
    router.post(route('templates.unpublish', props.template.id), {}, { preserveScroll: true });
}

/* ---------- Menu « Plus d’actions » ---------- */

const menuOpen = ref(false);
const menuWrap = ref(null);
const fileInput = ref(null);

function onDocumentClick(event) {
    if (menuOpen.value && menuWrap.value && !menuWrap.value.contains(event.target)) {
        menuOpen.value = false;
    }
}

function exportJson() {
    menuOpen.value = false;
    window.location.href = route('templates.export', props.template.id);
}

function triggerImport() {
    menuOpen.value = false;
    fileInput.value?.click();
}

function applyTemplate(template) {
    skipHistory = true;
    clearTimeout(timer);
    clearTimeout(historyTimer);
    historyTimer = null;
    form.title = template.title || '';
    form.description = template.description || '';
    form.category = template.category || '';
    form.retentionMonths = template.retentionMonths || 12;
    form.schema = clone(template.schema || { settings: {}, questions: [] });
    if (!form.schema.settings) form.schema.settings = {};
    if (!Array.isArray(form.schema.questions)) form.schema.questions = [];
    normalizeDesign(form.schema);
    testAnswers.value = {};
    panel.value = 'question';
    selectedId.value = form.schema.questions[0]?.id ?? null;
    currentInspectorTab.value = null;
    nextTick(() => {
        skipHistory = false;
        clearTimeout(timer);
        historyTimer = null;
        history.value = [snapshot()];
        historyIndex.value = 0;
        dirty = false;
        saveState.value = '';
    });
}

function importJson(event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    const reader = new FileReader();
    reader.onload = () => {
        try {
            const parsed = JSON.parse(String(reader.result));
            const schema = parsed.schema || parsed;
            router.post(
                route('templates.import', props.template.id),
                { schema },
                {
                    preserveScroll: true,
                    onSuccess: (page) => {
                        if (page.props.template) applyTemplate(page.props.template);
                    },
                },
            );
        } catch {
            saveState.value = 'Échec de l’enregistrement';
        }
    };
    reader.readAsText(file);
}

/* ---------- Raccourcis clavier ---------- */

function isTyping(target) {
    if (!target || !(target instanceof HTMLElement)) return false;
    const tag = target.tagName;
    return tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || target.isContentEditable;
}

function onGlobalKey(event) {
    const mod = event.ctrlKey || event.metaKey;
    const key = (event.key || '').toLowerCase();
    const typing = isTyping(event.target);

    if (mod && key === 's') {
        event.preventDefault();
        saveNow();
        return;
    }

    if (showAddDialog.value || showChecklist.value || showShortcuts.value || questionsOpen.value) return;

    if (event.key === 'Escape' && menuOpen.value) {
        menuOpen.value = false;
        return;
    }

    if (mod && key === 'z') {
        if (typing && !event.shiftKey) return;
        event.preventDefault();
        if (event.shiftKey) redo();
        else undo();
        return;
    }

    if (mod && key === 'y') {
        if (typing) return;
        event.preventDefault();
        redo();
        return;
    }

    if (mod && key === 'd') {
        if (typing) return;
        if (selected.value) {
            event.preventDefault();
            duplicateSelected();
        }
        return;
    }

    if (event.altKey && !mod && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
        if (panel.value === 'question' && selectedIndex.value >= 0) {
            event.preventDefault();
            moveSelected(event.key === 'ArrowUp' ? -1 : 1);
        }
        return;
    }

    if (typing || mod || event.altKey) return;

    if (key === '/') {
        event.preventDefault();
        openAddDialog();
    } else if (event.key === '?') {
        event.preventDefault();
        showShortcuts.value = true;
    }
}

/* ---------- Cycle de vie ---------- */

function onLeave(event) {
    if (dirty) {
        event.preventDefault();
        event.returnValue = '';
    }
}

onMounted(() => {
    window.addEventListener('beforeunload', onLeave);
    window.addEventListener('keydown', onGlobalKey);
    document.addEventListener('click', onDocumentClick);
});

onBeforeUnmount(() => {
    window.removeEventListener('beforeunload', onLeave);
    window.removeEventListener('keydown', onGlobalKey);
    document.removeEventListener('click', onDocumentClick);
    clearTimeout(timer);
    clearTimeout(historyTimer);
});
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="form.title || 'Questionnaire'" />

        <!-- Barre d’outils -->
        <div class="border-b border-[var(--line)] bg-[var(--surface)] sm:sticky sm:top-0 sm:z-30 sm:shadow-[var(--shadow)]">
            <div class="mx-auto flex w-full max-w-[1440px] flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5 sm:px-6 lg:px-8">
                <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1 sm:flex-nowrap">
                    <Link
                        :href="route('dashboard')"
                        class="q-btn-ghost flex-none px-2"
                        title="Retour au tableau de bord"
                        aria-label="Retour au tableau de bord"
                    >
                        <AppIcon name="arrow-left" :size="18" />
                        <span class="hidden md:inline">Tableau de bord</span>
                    </Link>
                    <span class="hidden h-6 w-px flex-none bg-[var(--line)] md:block" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1 md:max-w-[280px]">
                        <label class="sr-only" for="toolbar-title">Titre du questionnaire</label>
                        <input
                            id="toolbar-title"
                            v-model="form.title"
                            class="q-inline-field truncate text-[15px] font-semibold leading-6 text-[var(--ink)]"
                            placeholder="Titre du questionnaire"
                            autocomplete="off"
                        />
                    </div>
                    <span class="q-pill flex-none" :class="published ? 'q-pill-ok' : ''">
                        {{ published ? 'Publié' : 'Brouillon' }}
                    </span>
                    <span
                        class="flex-none text-[12px] font-medium leading-4"
                        :class="
                            saveState === 'Échec de l’enregistrement'
                                ? 'text-[var(--danger)]'
                                : saveState === 'Enregistré'
                                  ? 'text-[var(--ok)]'
                                  : 'text-[var(--muted)]'
                        "
                        role="status"
                        aria-live="polite"
                    >
                        {{ saveText }}
                    </span>
                </div>

                <div class="flex w-full min-w-0 flex-wrap items-center gap-1.5 sm:w-auto sm:flex-none">
                    <button
                        type="button"
                        class="q-btn-secondary px-2.5"
                        aria-haspopup="dialog"
                        aria-label="Ouvrir la liste des questions"
                        title="Liste des questions"
                        @click="questionsOpen = true"
                    >
                        <AppIcon name="list" :size="18" />
                        <span class="hidden md:inline">Questions</span>
                    </button>
                    <span class="mx-0.5 hidden h-6 w-px bg-[var(--line)] sm:block" aria-hidden="true"></span>
                    <button
                        type="button"
                        class="q-tool-btn"
                        :disabled="!canUndo"
                        aria-label="Annuler"
                        :title="canUndo ? 'Annuler (Ctrl+Z)' : 'Rien à annuler'"
                        @click="undo"
                    >
                        <AppIcon name="undo" :size="18" />
                    </button>
                    <button
                        type="button"
                        class="q-tool-btn"
                        :disabled="!canRedo"
                        aria-label="Rétablir"
                        :title="canRedo ? 'Rétablir (Ctrl+Maj+Z)' : 'Rien à rétablir'"
                        @click="redo"
                    >
                        <AppIcon name="redo" :size="18" />
                    </button>
                    <span class="mx-0.5 hidden h-6 w-px bg-[var(--line)] sm:block" aria-hidden="true"></span>
                    <Link :href="route('templates.preview', template.id)" class="q-btn-secondary">
                        <AppIcon name="preview" :size="18" />
                        Aperçu
                    </Link>
                    <button type="button" class="q-btn-secondary" @click="saveNow">
                        <AppIcon name="check" :size="18" />
                        Enregistrer
                    </button>
                    <button type="button" class="q-btn" @click="requestPublish">
                        <AppIcon name="webhook" :size="18" />
                        {{ published ? 'Publier les modifications' : 'Publier' }}
                    </button>
                    <div ref="menuWrap" class="relative">
                        <button
                            type="button"
                            class="q-btn-secondary px-2.5"
                            aria-haspopup="menu"
                            :aria-expanded="menuOpen ? 'true' : 'false'"
                            aria-label="Plus d’actions"
                            title="Plus d’actions"
                            @click="menuOpen = !menuOpen"
                        >
                            <AppIcon name="more" :size="18" />
                        </button>

                        <div
                            v-if="menuOpen"
                            class="absolute right-0 z-40 mt-2 w-[252px] rounded-[12px] border border-[var(--line-strong)] bg-[var(--surface)] p-1.5 shadow-[var(--shadow)]"
                            role="menu"
                            aria-label="Plus d’actions"
                        >
                            <Link
                                :href="route('templates.share', template.id)"
                                class="flex min-h-[40px] w-full items-center gap-2 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium text-[var(--ink)] transition-colors duration-150 hover:bg-[var(--surface-2)]"
                                role="menuitem"
                            >
                                <AppIcon name="share" :size="16" />
                                Partager le questionnaire
                            </Link>
                            <a
                                v-if="published && template.slug"
                                :href="route('runtime.show', template.slug)"
                                target="_blank"
                                rel="noopener"
                                class="flex min-h-[40px] w-full items-center gap-2 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium text-[var(--ink)] transition-colors duration-150 hover:bg-[var(--surface-2)]"
                                role="menuitem"
                                @click="menuOpen = false"
                            >
                                <AppIcon name="external" :size="16" />
                                Ouvrir le lien public
                            </a>
                            <div class="my-1.5 border-t border-[var(--line)]" role="separator"></div>
                            <button
                                type="button"
                                class="flex min-h-[40px] w-full items-center gap-2 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium text-[var(--ink)] transition-colors duration-150 hover:bg-[var(--surface-2)]"
                                role="menuitem"
                                @click="exportJson"
                            >
                                <AppIcon name="download" :size="16" />
                                Exporter le JSON
                            </button>
                            <button
                                type="button"
                                class="flex min-h-[40px] w-full items-center gap-2 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium text-[var(--ink)] transition-colors duration-150 hover:bg-[var(--surface-2)]"
                                role="menuitem"
                                @click="triggerImport"
                            >
                                <AppIcon name="upload" :size="16" />
                                Importer le JSON
                            </button>
                            <button
                                type="button"
                                class="flex min-h-[40px] w-full items-center gap-2 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium text-[var(--ink)] transition-colors duration-150 hover:bg-[var(--surface-2)]"
                                role="menuitem"
                                @click="menuOpen = false; showShortcuts = true"
                            >
                                <AppIcon name="keyboard" :size="16" />
                                Raccourcis clavier
                            </button>
                            <template v-if="published">
                                <div class="my-1.5 border-t border-[var(--line)]" role="separator"></div>
                                <button
                                    type="button"
                                    class="flex min-h-[40px] w-full items-center gap-2 rounded-[8px] px-2.5 py-2 text-left text-[13px] font-medium text-[var(--danger)] transition-colors duration-150 hover:bg-[var(--danger-hover)]"
                                    role="menuitem"
                                    @click="unpublish"
                                >
                                    <AppIcon name="lock" :size="16" class="text-[var(--danger)]" />
                                    Dépublier
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <input
            ref="fileInput"
            type="file"
            accept="application/json,.json"
            class="sr-only"
            tabindex="-1"
            aria-hidden="true"
            @change="importJson"
        />

        <!-- Espace de travail -->
        <div class="mx-auto w-full max-w-[1440px] px-4 pb-24 pt-5 sm:px-6 lg:px-8">
            <div v-if="flashText && flashText !== flashHidden" class="q-alert q-alert-ok mb-4" role="status">
                <AppIcon name="check-circle" :size="18" />
                <span class="min-w-0 flex-1">{{ flashText }}</span>
                <button type="button" class="q-tool-btn -my-1.5 -mr-1.5" aria-label="Masquer le message" @click="flashHidden = flashText">
                    <AppIcon name="close" :size="16" />
                </button>
            </div>
            <div v-if="publishError" class="q-alert q-alert-danger mb-4" role="alert">
                <AppIcon name="alert" :size="18" />
                <span>{{ publishError }}</span>
            </div>
            <div v-if="otherErrors.length" class="q-alert q-alert-danger mb-4" role="alert">
                <AppIcon name="alert" :size="18" />
                <span>{{ otherErrors.join(' ') }}</span>
            </div>

            <div class="grid items-start gap-5 lg:grid-cols-[256px_minmax(0,1fr)] xl:grid-cols-[280px_minmax(0,1fr)_340px]">
                <!-- Colonne structure -->
                <aside
                    class="q-card q-card-compact min-w-0 lg:row-span-2 xl:sticky xl:top-[77px] xl:row-span-1 xl:max-h-[calc(100vh-100px)] xl:overflow-y-auto"
                    aria-label="Structure du questionnaire"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="q-label">Structure</h2>
                        <span class="q-pill">
                            {{ stats.questions }} question{{ stats.questions > 1 ? 's' : '' }}
                        </span>
                    </div>
                    <p class="q-hint mt-1 text-[12px] leading-4">
                        {{ stats.required }} obligatoire{{ stats.required > 1 ? 's' : '' }} · {{ stats.conditional }} condition{{ stats.conditional > 1 ? 's' : '' }} · ≈ {{ stats.minutes }} min
                    </p>

                    <ol class="mt-3 flex gap-1.5 overflow-x-auto pb-1 lg:flex-col lg:overflow-visible lg:pb-0" aria-label="Questions du questionnaire">
                        <li v-for="(question, index) in questions" :key="question.id" class="flex-none lg:w-full">
                            <button
                                type="button"
                                class="flex min-h-[44px] w-full items-center gap-2 rounded-[10px] border px-2 py-2 text-left transition-colors duration-150 lg:items-start lg:gap-2.5 lg:px-2.5"
                                :class="
                                    panel === 'question' && question.id === selectedId
                                        ? 'border-[var(--accent)] bg-[var(--surface-2)]'
                                        : 'border-[var(--line)] bg-transparent hover:border-[var(--line-strong)] hover:bg-[var(--surface-2)]'
                                "
                                :aria-current="panel === 'question' && question.id === selectedId ? 'true' : undefined"
                                :aria-label="`Question ${index + 1} : ${question.label || 'sans libellé'}`"
                                @click="selectQuestion(question.id); scrollToQuestion(question.id)"
                            >
                                <span
                                    class="q-num inline-flex h-6 w-6 flex-none items-center justify-center rounded-[7px] text-[11px] font-semibold"
                                    :class="
                                        panel === 'question' && question.id === selectedId
                                            ? 'bg-[var(--accent)] text-[var(--accent-ink)]'
                                            : 'bg-[var(--surface-2)] text-[var(--muted)]'
                                    "
                                >
                                    {{ index + 1 }}
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[13px] font-medium leading-[18px] lg:hidden" :class="question.label ? 'text-[var(--ink)]' : 'text-[var(--muted)]'">
                                        {{ question.label || 'Question sans libellé' }}
                                    </span>
                                    <span class="q-clamp-2 hidden text-[13px] font-medium leading-[18px] lg:block" :class="question.label ? 'text-[var(--ink)]' : 'text-[var(--muted)]'">
                                        {{ question.label || 'Question sans libellé' }}
                                    </span>
                                    <span class="mt-1 hidden flex-wrap items-center gap-x-1.5 gap-y-0.5 text-[12px] leading-4 text-[var(--muted)] lg:flex">
                                        <AppIcon :name="typeMeta(question.type).icon" :size="14" />
                                        {{ typeLabel(question.type) }}
                                        <span v-if="question.required" class="text-[var(--accent-text)]">· Obligatoire</span>
                                        <span v-if="question.logic?.whenQuestionId" class="inline-flex items-center gap-1">
                                            · <AppIcon name="funnel" :size="14" /> Condition
                                        </span>
                                    </span>
                                </span>
                            </button>
                        </li>
                    </ol>
                    <p v-if="questions.length === 0" class="q-hint mt-3">Aucune question pour le moment.</p>

                    <div class="mt-3 flex flex-col gap-2">
                        <button type="button" class="q-btn-secondary w-full" @click="openAddDialog()">
                            <AppIcon name="plus" :size="18" />
                            Ajouter une question
                        </button>
                        <button
                            type="button"
                            class="flex min-h-[44px] w-full items-center gap-2 rounded-[10px] border px-2.5 py-2 text-left text-[13px] font-medium transition-colors duration-150"
                            :class="
                                panel === 'settings'
                                    ? 'border-[var(--accent)] bg-[var(--surface-2)] text-[var(--ink)]'
                                    : 'border-[var(--line)] text-[var(--ink)] hover:border-[var(--line-strong)] hover:bg-[var(--surface-2)]'
                            "
                            :aria-current="panel === 'settings' ? 'true' : undefined"
                            @click="selectSettings()"
                        >
                            <AppIcon name="settings" :size="18" :accent="panel === 'settings'" />
                            Paramètres du questionnaire
                        </button>
                        <button
                            type="button"
                            class="flex min-h-[44px] w-full items-center gap-2 rounded-[10px] border px-2.5 py-2 text-left text-[13px] font-medium transition-colors duration-150"
                            :class="
                                panel === 'design'
                                    ? 'border-[var(--accent)] bg-[var(--surface-2)] text-[var(--ink)]'
                                    : 'border-[var(--line)] text-[var(--ink)] hover:border-[var(--line-strong)] hover:bg-[var(--surface-2)]'
                            "
                            :aria-current="panel === 'design' ? 'true' : undefined"
                            @click="selectDesign()"
                        >
                            <AppIcon name="palette" :size="18" :accent="panel === 'design'" />
                            Design du questionnaire
                        </button>
                    </div>

                    <p class="q-hint mt-4 hidden text-[12px] leading-4 xl:block">
                        Glissez les questions pour les réordonner, ou utilisez Alt+↑ / Alt+↓. Appuyez sur « / » pour ajouter une question.
                    </p>
                </aside>

                <!-- Colonne centrale -->
                <section class="min-w-0" aria-label="Éditeur du questionnaire">
                    <SettingsPanel
                        v-if="panel === 'settings'"
                        :form="form"
                        @back="panel = 'question'"
                        @open-design="selectDesign"
                    />
                    <DesignPanel v-else-if="panel === 'design'" :form="form" @back="panel = 'question'" />
                    <QuestionCanvas
                        v-else
                        :form="form"
                        :selected-id="selectedId"
                        :test-answers="testAnswers"
                        @select="selectQuestion"
                        @select-settings="selectSettings"
                        @add="openAddDialog"
                        @duplicate="duplicateQuestion"
                        @remove="removeQuestion"
                        @move="moveQuestion"
                        @reorder="reorderQuestions"
                        @reset-test="resetTest"
                    />
                </section>

                <!-- Colonne inspecteur -->
                <aside
                    class="min-w-0 lg:col-start-2 xl:sticky xl:top-[77px] xl:col-start-3 xl:row-start-1 xl:max-h-[calc(100vh-100px)] xl:overflow-y-auto"
                    aria-label="Inspecteur"
                >
                    <InspectorQuestion
                        v-if="panel === 'question' && selected"
                        :key="selected.id"
                        :question="selected"
                        :initial-tab="currentInspectorTab || 'content'"
                        :index="selectedIndex"
                        :total="questions.length"
                        :questions="questions"
                        @duplicate="duplicateSelected"
                        @remove="removeSelected"
                    />
                    <InspectorSummary
                        v-else
                        :stats="stats"
                        :checks="checks"
                        :published="published"
                        :publish-error="publishError"
                        @open-checklist="requestPublish"
                        @correct="correctTarget"
                        @export="exportJson"
                        @import-file="(file) => importJson({ target: { files: [file], value: '' } })"
                        @shortcuts="showShortcuts = true"
                    />
                </aside>
            </div>
        </div>

        <AddQuestionDialog :open="showAddDialog" :position="addPosition" @close="showAddDialog = false" @select="addQuestion" />
        <ChecklistDialog
            :open="showChecklist"
            :errors="checks.errors"
            :warnings="checks.warnings"
            :published="published"
            @close="closeChecklist"
            @correct="correctTarget"
            @publish="confirmPublish"
        />
        <ShortcutsDialog :open="showShortcuts" @close="showShortcuts = false" />
        <QuestionsDrawer
            :open="questionsOpen"
            :questions="questions"
            :selected-id="selectedId"
            :panel="panel"
            @close="questionsOpen = false"
            @select="pickFromDrawer"
            @add="addFromDrawer"
        />
    </AuthenticatedLayout>
</template>
