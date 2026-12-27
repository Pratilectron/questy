<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { scaleSteps, typeMeta } from '../builder';

const props = defineProps({
    question: { type: Object, required: true },
    index: { type: Number, required: true },
    total: { type: Number, required: true },
    selected: { type: Boolean, default: false },
    dimmed: { type: Boolean, default: false },
    answers: { type: Object, required: true },
});

const emit = defineEmits([
    'select',
    'duplicate',
    'remove',
    'move-up',
    'move-down',
    'insert-after',
    'drag-start',
    'drag-end',
    'drop-on',
]);

const meta = computed(() => typeMeta(props.question.type));
const options = computed(() => props.question.options || []);
const steps = computed(() => scaleSteps(props.question));
const hasLogic = computed(() => Boolean(props.question.logic?.whenQuestionId));

const labelEl = ref(null);
const helpEl = ref(null);

function grow(el) {
    if (!el) return;
    el.style.height = 'auto';
    el.style.height = `${el.scrollHeight}px`;
}

function growAll() {
    grow(labelEl.value);
    grow(helpEl.value);
}

onMounted(() => nextTick(growAll));
watch(
    () => [props.question.label, props.question.help, props.question.id],
    () => nextTick(growAll),
);

function isMultiChecked(optionId) {
    const value = props.answers[props.question.id];
    return Array.isArray(value) && value.includes(optionId);
}

function toggleMulti(optionId) {
    const value = props.answers[props.question.id];
    const current = Array.isArray(value) ? [...value] : [];
    props.answers[props.question.id] = current.includes(optionId)
        ? current.filter((id) => id !== optionId)
        : [...current, optionId];
}

function onDragStart(event) {
    if (event.dataTransfer) {
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(props.index));
    }
    emit('drag-start', props.index);
}
</script>

<template>
    <article
        :id="`block-${question.id}`"
        class="rounded-[14px] border bg-[var(--surface)] transition-colors duration-150"
        :class="selected ? 'border-[var(--accent)]' : 'border-[var(--line)] hover:border-[var(--line-strong)]'"
        :aria-label="`Question ${index + 1}`"
        @click="emit('select')"
        @focusin="emit('select')"
        @dragover.prevent
        @drop.prevent="emit('drop-on', index)"
    >
        <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1 border-b border-[var(--line)] px-2 py-1.5">
            <span
                class="q-drag"
                draggable="true"
                role="img"
                title="Glisser pour réordonner"
                aria-label="Poignée de déplacement"
                @dragstart="onDragStart"
                @dragend="emit('drag-end')"
            >
                <AppIcon name="grip" :size="16" />
            </span>
            <span class="q-num inline-flex h-7 w-7 flex-none items-center justify-center rounded-[8px] bg-[var(--surface-2)] text-[12px] font-semibold text-[var(--ink)]">
                {{ index + 1 }}
            </span>
            <span class="q-pill">
                <AppIcon :name="meta.icon" :size="14" />
                {{ meta.label }}
            </span>
            <span v-if="question.required" class="q-pill q-pill-accent">Obligatoire</span>
            <span v-if="hasLogic" class="q-pill" title="Cette question dépend d’une réponse précédente">
                <AppIcon name="funnel" :size="14" />
                Conditionnelle
            </span>
            <span v-if="dimmed" class="q-pill">Masquée en test</span>

            <span class="ml-auto flex flex-none items-center gap-0.5" @click.stop>
                <button
                    type="button"
                    class="q-tool-btn"
                    :disabled="index === 0"
                    :aria-label="`Monter la question ${index + 1}`"
                    title="Monter (Alt+↑)"
                    @click="emit('move-up')"
                >
                    <AppIcon name="chevron-up" :size="16" />
                </button>
                <button
                    type="button"
                    class="q-tool-btn"
                    :disabled="index === total - 1"
                    :aria-label="`Descendre la question ${index + 1}`"
                    title="Descendre (Alt+↓)"
                    @click="emit('move-down')"
                >
                    <AppIcon name="chevron-down" :size="16" />
                </button>
                <button
                    type="button"
                    class="q-tool-btn"
                    :aria-label="`Insérer une question après la question ${index + 1}`"
                    title="Insérer une question après"
                    @click="emit('insert-after')"
                >
                    <AppIcon name="plus" :size="16" />
                </button>
                <button
                    type="button"
                    class="q-tool-btn"
                    :aria-label="`Dupliquer la question ${index + 1}`"
                    title="Dupliquer (Ctrl+D)"
                    @click="emit('duplicate')"
                >
                    <AppIcon name="duplicate" :size="16" />
                </button>
                <button
                    type="button"
                    class="q-tool-btn q-tool-btn-danger"
                    :aria-label="`Supprimer la question ${index + 1}`"
                    title="Supprimer"
                    @click="emit('remove')"
                >
                    <AppIcon name="trash" :size="16" />
                </button>
            </span>
        </div>

        <div class="px-4 py-4 transition-opacity duration-150 sm:px-5" :class="dimmed ? 'opacity-55' : ''">
            <div>
                <label class="sr-only" :for="`block-label-${question.id}`">Libellé de la question {{ index + 1 }}</label>
                <textarea
                    :id="`block-label-${question.id}`"
                    ref="labelEl"
                    v-model="question.label"
                    rows="1"
                    class="q-inline-field text-[18px] font-semibold leading-[26px] text-[var(--ink)]"
                    placeholder="Libellé de la question"
                    @input="grow($event.target)"
                ></textarea>
            </div>
            <div class="mt-1">
                <label class="sr-only" :for="`block-help-${question.id}`">Aide de la question {{ index + 1 }}</label>
                <textarea
                    :id="`block-help-${question.id}`"
                    ref="helpEl"
                    v-model="question.help"
                    rows="1"
                    class="q-inline-field text-[14px] leading-5 text-[var(--muted)]"
                    placeholder="Ajouter une aide (facultatif)"
                    @input="grow($event.target)"
                ></textarea>
            </div>

            <div class="mt-4">
                <input
                    v-if="['texte_court', 'email', 'nombre', 'date'].includes(question.type)"
                    class="q-field"
                    tabindex="-1"
                    :type="question.type === 'email' ? 'email' : question.type === 'nombre' ? 'number' : question.type === 'date' ? 'date' : 'text'"
                    :value="answers[question.id] ?? ''"
                    :placeholder="question.type === 'email' ? 'nom@exemple.fr' : question.type === 'date' ? '' : 'Réponse du répondant'"
                    @input="answers[question.id] = $event.target.value"
                />
                <textarea
                    v-else-if="question.type === 'texte_long'"
                    class="q-field"
                    rows="3"
                    tabindex="-1"
                    :value="answers[question.id] ?? ''"
                    placeholder="Réponse du répondant"
                    @input="answers[question.id] = $event.target.value"
                ></textarea>

                <div v-else-if="question.type === 'oui_non'" class="grid grid-cols-2 gap-3">
                    <button
                        v-for="choice in [{ value: 'oui', label: 'Oui' }, { value: 'non', label: 'Non' }]"
                        :key="choice.value"
                        type="button"
                        class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-[10px] border px-4 text-[16px] font-semibold leading-6 transition-colors duration-150"
                        :class="
                            answers[question.id] === choice.value
                                ? 'border-[var(--accent)] bg-[var(--accent)] text-[var(--accent-ink)]'
                                : 'border-[var(--line-strong)] bg-[var(--surface-2)] text-[var(--ink)] hover:border-[var(--muted)]'
                        "
                        :aria-pressed="answers[question.id] === choice.value"
                        @click="answers[question.id] = choice.value"
                    >
                        <AppIcon v-if="answers[question.id] === choice.value" name="check" :size="18" />
                        {{ choice.label }}
                    </button>
                </div>

                <div v-else-if="question.type === 'choix_unique'" class="space-y-2">
                    <button
                        v-for="(option, optionIndex) in options"
                        :key="option.id || optionIndex"
                        type="button"
                        class="flex min-h-[46px] w-full items-center justify-between gap-3 rounded-[10px] border px-3.5 py-2.5 text-left text-[15px] leading-6 transition-colors duration-150"
                        :class="
                            answers[question.id] === option.id
                                ? 'border-[var(--accent)] bg-[var(--surface-2)] font-semibold text-[var(--ink)]'
                                : 'border-[var(--line-strong)] bg-[var(--surface-2)] text-[var(--ink)] hover:border-[var(--muted)]'
                        "
                        :aria-pressed="answers[question.id] === option.id"
                        @click="answers[question.id] = option.id"
                    >
                        <span class="min-w-0 break-words" :class="option.label ? '' : 'text-[var(--muted)]'">
                            {{ option.label || 'Option sans libellé' }}
                        </span>
                        <AppIcon v-if="answers[question.id] === option.id" name="check" :size="18" accent />
                    </button>
                    <p v-if="options.length === 0" class="q-hint">Aucune option pour le moment. Ajoutez-en dans l’inspecteur.</p>
                </div>

                <div v-else-if="question.type === 'choix_multiple'" class="space-y-2">
                    <label
                        v-for="(option, optionIndex) in options"
                        :key="option.id || optionIndex"
                        class="q-check-label min-h-[46px] w-full items-center rounded-[10px] border border-[var(--line-strong)] bg-[var(--surface-2)] px-3.5 py-2.5 text-[15px] leading-6"
                    >
                        <input type="checkbox" class="q-check" :checked="isMultiChecked(option.id)" @change="toggleMulti(option.id)" />
                        <span class="min-w-0 break-words" :class="option.label ? '' : 'text-[var(--muted)]'">
                            {{ option.label || 'Option sans libellé' }}
                        </span>
                    </label>
                    <p v-if="options.length === 0" class="q-hint">Aucune option pour le moment. Ajoutez-en dans l’inspecteur.</p>
                </div>

                <div v-else-if="question.type === 'echelle'">
                    <div class="flex justify-between gap-3 text-[13px] leading-[18px] text-[var(--muted)]">
                        <span>{{ question.scale?.minLabel || ' ' }}</span>
                        <span>{{ question.scale?.maxLabel || ' ' }}</span>
                    </div>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <button
                            v-for="value in steps"
                            :key="value"
                            type="button"
                            class="q-num inline-flex min-h-[46px] min-w-[46px] items-center justify-center rounded-[10px] border px-3 text-[16px] font-semibold leading-6 transition-colors duration-150"
                            :class="
                                Number(answers[question.id]) === value
                                    ? 'border-[var(--accent)] bg-[var(--accent)] text-[var(--accent-ink)]'
                                    : 'border-[var(--line-strong)] bg-[var(--surface-2)] text-[var(--ink)] hover:border-[var(--muted)]'
                            "
                            :aria-pressed="Number(answers[question.id]) === value"
                            @click="answers[question.id] = value"
                        >
                            {{ value }}
                        </button>
                    </div>
                </div>

                <p v-else class="q-hint">Type de question non pris en charge par l’aperçu.</p>
            </div>
        </div>
    </article>
</template>
