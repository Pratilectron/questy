<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed, ref, watch } from 'vue';
import { QUESTION_TYPES, isChoiceType, logicSentence, logicValues, typeMeta, uid } from '../builder';

const props = defineProps({
    question: { type: Object, required: true },
    index: { type: Number, required: true },
    total: { type: Number, required: true },
    questions: { type: Array, required: true },
    initialTab: { type: String, default: 'content' },
});
const emit = defineEmits(['duplicate', 'remove']);

const meta = computed(() => typeMeta(props.question.type));
const isChoice = computed(() => isChoiceType(props.question.type));
const currentTab = ref(props.initialTab || 'content');
const showAdvanced = ref(false);

const tabs = computed(() => {
    const list = [{ id: 'content', label: 'Contenu' }];
    if (isChoice.value) list.push({ id: 'options', label: 'Options' });
    if (props.question.type === 'echelle') list.push({ id: 'scale', label: 'Échelle' });
    list.push({ id: 'logic', label: 'Règle' });
    return list;
});
const activeTab = computed(() => (tabs.value.some((tab) => tab.id === currentTab.value) ? currentTab.value : 'content'));

watch(
    () => props.initialTab,
    (tab) => {
        if (tab && tabs.value.some((entry) => entry.id === tab)) currentTab.value = tab;
    },
);

watch(
    () => props.question.id,
    () => {
        currentTab.value = 'content';
        showAdvanced.value = false;
    },
);

watch(
    () => [props.question.id, props.question.type],
    () => {
        if (props.question.type === 'echelle' && !props.question.scale) {
            props.question.scale = { min: 1, max: 5, minLabel: '', maxLabel: '' };
        }
        if (isChoiceType(props.question.type) && !Array.isArray(props.question.options)) {
            props.question.options = [];
        }
    },
    { immediate: true },
);

const typeItems = QUESTION_TYPES;

function setType(type) {
    if (type === props.question.type) return;
    props.question.type = type;
    if (isChoiceType(type) && (!props.question.options || props.question.options.length === 0)) {
        props.question.options = [
            { id: uid('opt'), label: 'Option 1' },
            { id: uid('opt'), label: 'Option 2' },
        ];
    }
    if (type === 'echelle' && !props.question.scale) {
        props.question.scale = { min: 1, max: 5, minLabel: '', maxLabel: '' };
    }
}

/* ---------- Options ---------- */

const options = computed(() => props.question.options || []);

function letter(position) {
    return position < 26 ? String.fromCharCode(65 + position) : String(position + 1);
}

function addOption() {
    if (!Array.isArray(props.question.options)) props.question.options = [];
    props.question.options.push({ id: uid('opt'), label: `Option ${props.question.options.length + 1}` });
}

function removeOption(optionIndex) {
    const [removed] = props.question.options.splice(optionIndex, 1);
    if (!removed) return;
    for (const other of props.questions) {
        if (other.logic?.whenQuestionId === props.question.id && String(other.logic.whenEquals ?? '') === String(removed.id)) {
            other.logic.whenEquals = '';
        }
    }
}

function moveOption(optionIndex, delta) {
    const next = optionIndex + delta;
    const list = props.question.options;
    if (!list || next < 0 || next >= list.length) return;
    const [item] = list.splice(optionIndex, 1);
    list.splice(next, 0, item);
}

/* ---------- Échelle ---------- */

function clampScale() {
    const scale = props.question.scale;
    if (!scale) return;
    let min = Math.round(Number(scale.min));
    let max = Math.round(Number(scale.max));
    if (!Number.isFinite(min)) min = 1;
    if (!Number.isFinite(max)) max = 5;
    min = Math.max(0, Math.min(9, min));
    max = Math.max(1, Math.min(10, max));
    if (max <= min) max = Math.min(10, min + 1);
    if (max - min > 10) min = max - 10;
    scale.min = min;
    scale.max = max;
}

watch(() => [props.question.scale?.min, props.question.scale?.max], clampScale, { immediate: true });

const stepsCount = computed(() => {
    const scale = props.question.scale;
    if (!scale) return 0;
    return Math.max(0, Math.min(12, Number(scale.max) - Number(scale.min) + 1));
});

/* ---------- Logique ---------- */

const previousQuestions = computed(() => props.questions.slice(0, props.index));
const sourceQuestion = computed(() => previousQuestions.value.find((item) => item.id === props.question.logic?.whenQuestionId) || null);
const valueOptions = computed(() => logicValues(sourceQuestion.value));
const sentence = computed(() => logicSentence(props.question, props.questions));

function addLogic() {
    const first = previousQuestions.value[0];
    if (!first) return;
    const values = logicValues(first);
    props.question.logic = {
        action: 'show',
        whenQuestionId: first.id,
        whenEquals: values[0]?.value ?? '',
    };
}

function removeLogic() {
    props.question.logic = null;
}

function setLogicSource(id) {
    if (!id) {
        props.question.logic = null;
        return;
    }
    const source = previousQuestions.value.find((item) => item.id === id) || null;
    const values = logicValues(source);
    const current = String(props.question.logic?.whenEquals ?? '');
    let nextValue = current;
    if (values.length > 0) {
        nextValue = values.some((entry) => entry.value === current) ? current : values[0].value;
    }
    props.question.logic = {
        action: props.question.logic?.action === 'hide' ? 'hide' : 'show',
        whenQuestionId: id,
        whenEquals: nextValue,
    };
}

function setLogicAction(action) {
    if (!props.question.logic) return;
    props.question.logic.action = action;
}

function setLogicValue(value) {
    if (!props.question.logic) return;
    props.question.logic.whenEquals = value;
}

/* ---------- Thèmes ---------- */

const themes = computed(() => {
    const found = new Set();
    for (const item of props.questions) {
        if (item.theme) found.add(item.theme);
        for (const option of item.options || []) {
            if (option.theme) found.add(option.theme);
        }
    }
    return [...found];
});

const scalePreview = computed(() => {
    const scale = props.question.scale;
    if (!scale) return '';
    return `${scale.min} → ${scale.max} · ${stepsCount.value} cran${stepsCount.value > 1 ? 's' : ''}`;
});
</script>

<template>
    <section class="q-card q-card-compact" aria-label="Inspecteur de la question">
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[12px] font-semibold leading-4 text-[var(--muted)]">Question {{ index + 1 }} sur {{ total }}</p>
                <h2 class="q-section mt-0.5">Inspecteur</h2>
            </div>
            <span class="q-pill flex-none">
                <AppIcon :name="meta.icon" :size="14" />
                {{ meta.label }}
            </span>
        </div>

        <div class="q-seg mt-3 flex w-full flex-wrap" role="tablist" aria-label="Sections de la question">
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                role="tab"
                class="q-seg-item flex-1"
                :aria-selected="activeTab === tab.id ? 'true' : 'false'"
                @click="currentTab = tab.id"
            >
                {{ tab.label }}
            </button>
        </div>

        <!-- Contenu -->
        <div v-if="activeTab === 'content'" class="mt-4" role="tabpanel">
            <div>
                <label class="q-label" for="inspector-label">Libellé</label>
                <textarea
                    id="inspector-label"
                    v-model="question.label"
                    rows="2"
                    class="q-field mt-2"
                    placeholder="Libellé de la question"
                ></textarea>
            </div>

            <div class="mt-4">
                <label class="q-label" for="inspector-help">Aide</label>
                <textarea
                    id="inspector-help"
                    v-model="question.help"
                    rows="2"
                    class="q-field mt-2"
                    placeholder="Texte d’aide affiché sous la question"
                ></textarea>
            </div>

            <div class="mt-4 flex items-start justify-between gap-3 rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] px-3 py-2.5">
                <div class="min-w-0">
                    <p id="required-label" class="text-[13px] font-semibold leading-[18px] text-[var(--ink)]">Réponse obligatoire</p>
                    <p class="mt-0.5 text-[12px] leading-4 text-[var(--muted)]">Le répondant ne peut pas passer la question.</p>
                </div>
                <button
                    type="button"
                    role="switch"
                    class="q-switch mt-0.5"
                    :aria-checked="question.required ? 'true' : 'false'"
                    aria-labelledby="required-label"
                    @click="question.required = !question.required"
                ></button>
            </div>

            <div class="mt-4">
                <label class="q-label" for="inspector-theme">Thème</label>
                <input
                    id="inspector-theme"
                    v-model="question.theme"
                    class="q-field mt-2"
                    list="builder-themes"
                    placeholder="Ex. satisfaction"
                />
                <datalist id="builder-themes">
                    <option v-for="theme in themes" :key="theme" :value="theme"></option>
                </datalist>
                <p class="mt-1.5 text-[12px] leading-4 text-[var(--muted)]">
                    Utilisé pour regrouper les scores par thème dans la synthèse.
                </p>
            </div>

            <div class="q-divider mt-5 pt-4">
                <h3 class="q-label">Type de réponse</h3>
                <div class="mt-2 grid grid-cols-3 gap-1.5" role="group" aria-label="Type de réponse">
                    <button
                        v-for="item in typeItems"
                        :key="item.value"
                        type="button"
                        class="flex min-h-[62px] flex-col items-center justify-center gap-1 rounded-[10px] border px-1 py-2 text-center text-[11px] font-semibold leading-[14px] transition-colors duration-150"
                        :class="
                            question.type === item.value
                                ? 'border-[var(--accent)] bg-[var(--surface-2)] text-[var(--ink)]'
                                : 'border-[var(--line)] bg-transparent text-[var(--muted)] hover:border-[var(--line-strong)] hover:text-[var(--ink)]'
                        "
                        :aria-pressed="question.type === item.value"
                        :title="item.description"
                        @click="setType(item.value)"
                    >
                        <AppIcon :name="item.icon" :size="18" :accent="question.type === item.value" />
                        {{ item.label }}
                    </button>
                </div>
                <p class="mt-2 text-[12px] leading-4 text-[var(--muted)]">
                    Changer de type conserve le libellé et l’aide. Les options et l’échelle sont réinitialisées si elles manquent.
                </p>
            </div>
        </div>

        <!-- Options -->
        <div v-else-if="activeTab === 'options'" class="mt-4" role="tabpanel">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="q-label">Options ({{ options.length }})</h3>
                <label class="q-check-label items-center text-[12px] leading-4 text-[var(--muted)]" for="options-advanced">
                    <input id="options-advanced" v-model="showAdvanced" type="checkbox" class="q-check h-[16px] w-[16px] rounded-[4px]" />
                    <span>Score et thème</span>
                </label>
            </div>

            <ol v-if="options.length" class="mt-3 space-y-2">
                <li v-for="(option, optionIndex) in options" :key="option.id || optionIndex" class="rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] p-2">
                    <div class="flex items-center gap-1">
                        <span class="q-num w-5 flex-none text-center text-[12px] font-semibold text-[var(--muted)]" aria-hidden="true">{{ letter(optionIndex) }}</span>
                        <label class="sr-only" :for="`option-label-${option.id}`">Libellé de l’option {{ optionIndex + 1 }}</label>
                        <input
                            :id="`option-label-${option.id}`"
                            v-model="option.label"
                            class="q-field min-h-[40px] flex-1 px-2.5 py-2"
                            placeholder="Libellé de l’option"
                        />
                        <button
                            type="button"
                            class="q-tool-btn"
                            :disabled="optionIndex === 0"
                            :aria-label="`Monter l’option ${optionIndex + 1}`"
                            title="Monter l’option"
                            @click="moveOption(optionIndex, -1)"
                        >
                            <AppIcon name="chevron-up" :size="16" />
                        </button>
                        <button
                            type="button"
                            class="q-tool-btn"
                            :disabled="optionIndex === options.length - 1"
                            :aria-label="`Descendre l’option ${optionIndex + 1}`"
                            title="Descendre l’option"
                            @click="moveOption(optionIndex, 1)"
                        >
                            <AppIcon name="chevron-down" :size="16" />
                        </button>
                        <button
                            type="button"
                            class="q-tool-btn q-tool-btn-danger"
                            :aria-label="`Supprimer l’option ${optionIndex + 1}`"
                            title="Supprimer l’option"
                            @click="removeOption(optionIndex)"
                        >
                            <AppIcon name="trash" :size="16" />
                        </button>
                    </div>
                    <div v-if="showAdvanced" class="mt-2 flex items-center gap-2 pl-6">
                        <div class="w-[86px] flex-none">
                            <label class="sr-only" :for="`option-score-${option.id}`">Score de l’option {{ optionIndex + 1 }}</label>
                            <input
                                :id="`option-score-${option.id}`"
                                v-model.number="option.score"
                                type="number"
                                class="q-field min-h-[40px] px-2.5 py-2"
                                placeholder="Score"
                            />
                        </div>
                        <div class="min-w-0 flex-1">
                            <label class="sr-only" :for="`option-theme-${option.id}`">Thème de l’option {{ optionIndex + 1 }}</label>
                            <input
                                :id="`option-theme-${option.id}`"
                                v-model="option.theme"
                                class="q-field min-h-[40px] px-2.5 py-2"
                                list="builder-themes"
                                placeholder="Thème"
                            />
                        </div>
                    </div>
                </li>
            </ol>
            <p v-else class="q-hint mt-3">Aucune option pour le moment.</p>

            <p v-if="options.length < 2" class="mt-2 text-[12px] leading-4 text-[var(--danger)]" role="status">
                Ajoutez au moins deux options pour pouvoir publier.
            </p>

            <button type="button" class="q-btn-secondary mt-3 w-full" @click="addOption">
                <AppIcon name="plus" :size="18" />
                Ajouter une option
            </button>
        </div>

        <!-- Échelle -->
        <div v-else-if="activeTab === 'scale'" class="mt-4" role="tabpanel">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="q-label" for="scale-min">Minimum</label>
                    <input
                        id="scale-min"
                        :value="question.scale?.min"
                        type="number"
                        min="0"
                        max="9"
                        class="q-field mt-2"
                        @change="question.scale && (question.scale.min = Number($event.target.value))"
                    />
                </div>
                <div>
                    <label class="q-label" for="scale-max">Maximum</label>
                    <input
                        id="scale-max"
                        :value="question.scale?.max"
                        type="number"
                        min="2"
                        max="10"
                        class="q-field mt-2"
                        @change="question.scale && (question.scale.max = Number($event.target.value))"
                    />
                </div>
            </div>

            <div class="mt-4">
                <label class="q-label" for="scale-min-label">Libellé du minimum</label>
                <input id="scale-min-label" v-model="question.scale.minLabel" class="q-field mt-2" placeholder="Ex. Pas du tout satisfait" />
            </div>
            <div class="mt-4">
                <label class="q-label" for="scale-max-label">Libellé du maximum</label>
                <input id="scale-max-label" v-model="question.scale.maxLabel" class="q-field mt-2" placeholder="Ex. Tout à fait satisfait" />
            </div>

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <span v-for="step in stepsCount" :key="step" class="q-num inline-flex h-8 w-8 items-center justify-center rounded-[8px] border border-[var(--line-strong)] bg-[var(--surface-2)] text-[13px] font-semibold text-[var(--ink)]">
                    {{ (question.scale?.min ?? 1) + step - 1 }}
                </span>
            </div>
            <p class="mt-2 text-[12px] leading-4 text-[var(--muted)]">Échelle {{ scalePreview }}. Le minimum va de 0 à 9, le maximum de 2 à 10.</p>
        </div>

        <!-- Règle -->
        <div v-else class="mt-4" role="tabpanel">
            <div v-if="!question.logic">
                <p class="q-hint">
                    {{ previousQuestions.length
                        ? 'Cette question est toujours visible. Ajoutez une condition pour l’afficher ou la masquer selon une réponse précédente.'
                        : 'Cette question est toujours visible. Ajoutez d’abord une question avant celle-ci pour créer une condition.' }}
                </p>
                <button type="button" class="q-btn-secondary mt-3 w-full" :disabled="previousQuestions.length === 0" @click="addLogic">
                    <AppIcon name="funnel" :size="18" />
                    Ajouter une condition
                </button>
            </div>

            <div v-else>
                <div>
                    <span id="logic-action-label" class="q-label">Comportement</span>
                    <div class="q-seg mt-2 flex w-full" role="group" aria-labelledby="logic-action-label">
                        <button
                            type="button"
                            class="q-seg-item flex-1"
                            :aria-pressed="question.logic.action !== 'hide'"
                            @click="setLogicAction('show')"
                        >
                            Afficher si
                        </button>
                        <button
                            type="button"
                            class="q-seg-item flex-1"
                            :aria-pressed="question.logic.action === 'hide'"
                            @click="setLogicAction('hide')"
                        >
                            Masquer si
                        </button>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="q-label" for="logic-source">Question de référence</label>
                    <select id="logic-source" class="q-field mt-2" :value="question.logic.whenQuestionId || ''" @change="setLogicSource($event.target.value)">
                        <option v-for="item in previousQuestions" :key="item.id" :value="item.id">
                            {{ item.label || 'Question sans libellé' }}
                        </option>
                    </select>
                    <p v-if="!sourceQuestion" class="mt-1.5 text-[12px] leading-4 text-[var(--danger)]" role="status">
                        La question de référence n’existe plus. Choisissez-en une autre ou supprimez la condition.
                    </p>
                </div>

                <div class="mt-4">
                    <label class="q-label" for="logic-value">
                        {{ question.logic.action === 'hide' ? 'Masquer quand la réponse vaut' : 'Afficher quand la réponse vaut' }}
                    </label>
                    <select
                        v-if="valueOptions.length"
                        id="logic-value"
                        class="q-field mt-2"
                        :value="String(question.logic.whenEquals ?? '')"
                        @change="setLogicValue($event.target.value)"
                    >
                        <option value="">Choisir une valeur…</option>
                        <option v-for="entry in valueOptions" :key="entry.value" :value="entry.value">{{ entry.label }}</option>
                    </select>
                    <input
                        v-else
                        id="logic-value"
                        class="q-field mt-2"
                        :value="question.logic.whenEquals ?? ''"
                        placeholder="Valeur attendue"
                        @input="setLogicValue($event.target.value)"
                    />
                    <p class="mt-1.5 text-[12px] leading-4 text-[var(--muted)]">
                        {{ valueOptions.length ? 'Les valeurs proposées viennent des options de la question de référence.' : 'Saisissez la valeur exacte attendue (texte ou nombre).' }}
                    </p>
                </div>

                <p class="mt-4 rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)] px-3 py-2.5 text-[13px] leading-[18px] text-[var(--ink)]" aria-live="polite">
                    {{ sentence }}
                </p>

                <button type="button" class="q-btn-danger mt-3 w-full" @click="removeLogic">
                    <AppIcon name="trash" :size="18" />
                    Supprimer la condition
                </button>
            </div>
        </div>

        <div class="q-divider mt-5 grid grid-cols-2 gap-2 pt-4">
            <button type="button" class="q-btn-secondary" @click="emit('duplicate')">
                <AppIcon name="duplicate" :size="18" />
                Dupliquer
            </button>
            <button type="button" class="q-btn-danger" @click="emit('remove')">
                <AppIcon name="trash" :size="18" />
                Supprimer
            </button>
        </div>
        <p class="mt-2 text-[12px] leading-4 text-[var(--muted)]">Une suppression ou un changement de type s’annule avec Ctrl+Z.</p>
    </section>
</template>
