<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed } from 'vue';

const props = defineProps({
    question: { type: Object, required: true },
    modelValue: { type: [String, Number, Array, null], default: null },
    error: { type: String, default: '' },
    labelledby: { type: String, default: null },
    inputId: { type: String, required: true },
});
const emit = defineEmits(['update:modelValue']);

const q = computed(() => props.question);
const type = computed(() => q.value.type || 'texte_court');
const value = computed(() => props.modelValue);
const describedBy = computed(() => {
    const ids = [];
    if (q.value.help) ids.push(`${props.inputId}-help`);
    if (props.error) ids.push(`${props.inputId}-error`);
    return ids.length ? ids.join(' ') : undefined;
});

const isText = computed(() => ['texte_court', 'email', 'nombre', 'date'].includes(type.value));
const htmlType = computed(() => {
    if (type.value === 'email') return 'email';
    if (type.value === 'nombre') return 'number';
    if (type.value === 'date') return 'date';
    return 'text';
});

const scaleMin = computed(() => Number(q.value.scale?.min ?? 1));
const scaleMax = computed(() => Number(q.value.scale?.max ?? 5));
const scaleSteps = computed(() => {
    const steps = [];
    for (let n = scaleMin.value; n <= scaleMax.value; n += 1) steps.push(n);
    return steps;
});

const multiValue = computed(() => (Array.isArray(value.value) ? value.value : []));

function update(next) {
    emit('update:modelValue', next);
}

function onInput(event) {
    update(event.target.value);
}

function toggleMulti(optionId) {
    const current = multiValue.value;
    update(current.includes(optionId) ? current.filter((id) => id !== optionId) : [...current, optionId]);
}

function isScaleSelected(n) {
    return value.value !== null && value.value !== '' && Number(value.value) === n;
}
</script>

<template>
    <div>
        <!-- Réponse courte, e-mail, nombre, date -->
        <input
            v-if="isText"
            :id="inputId"
            class="q-field"
            :type="htmlType"
            :value="value ?? ''"
            :inputmode="type === 'nombre' ? 'decimal' : type === 'email' ? 'email' : undefined"
            :autocomplete="type === 'email' ? 'email' : 'off'"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            :aria-labelledby="labelledby || undefined"
            :aria-required="q.required ? 'true' : undefined"
            @input="onInput"
        />

        <!-- Texte long -->
        <textarea
            v-else-if="type === 'texte_long'"
            :id="inputId"
            class="q-field"
            rows="5"
            :value="value ?? ''"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            :aria-labelledby="labelledby || undefined"
            :aria-required="q.required ? 'true' : undefined"
            @input="onInput"
        ></textarea>

        <!-- Oui / Non -->
        <div
            v-else-if="type === 'oui_non'"
            class="grid grid-cols-2 gap-3"
            role="group"
            :aria-labelledby="labelledby || undefined"
        >
            <button
                v-for="choice in [
                    { id: 'oui', label: 'Oui' },
                    { id: 'non', label: 'Non' },
                ]"
                :key="choice.id"
                type="button"
                class="inline-flex min-h-[52px] items-center justify-center gap-2 rounded-[var(--radius-control)] border px-4 text-[16px] font-semibold leading-6 transition-colors duration-150"
                :class="
                    value === choice.id
                        ? 'border-[var(--accent)] bg-[var(--accent)] text-[var(--accent-ink)]'
                        : 'border-[var(--line-strong)] bg-[var(--surface-2)] text-[var(--ink)] hover:border-[var(--muted)]'
                "
                :aria-pressed="value === choice.id"
                @click="update(choice.id)"
            >
                <AppIcon v-if="value === choice.id" name="check" :size="18" />
                {{ choice.label }}
            </button>
        </div>

        <!-- Choix unique -->
        <div
            v-else-if="type === 'choix_unique'"
            class="space-y-2"
            role="group"
            :aria-labelledby="labelledby || undefined"
        >
            <button
                v-for="option in q.options || []"
                :key="option.id"
                type="button"
                class="flex min-h-[48px] w-full items-center justify-between gap-3 rounded-[var(--radius-control)] border px-3.5 py-2.5 text-left text-[16px] leading-6 transition-colors duration-150"
                :class="
                    value === option.id
                        ? 'border-[var(--accent)] bg-[var(--surface-2)] font-semibold text-[var(--ink)]'
                        : 'border-[var(--line-strong)] bg-[var(--surface-2)] text-[var(--ink)] hover:border-[var(--muted)]'
                "
                :aria-pressed="value === option.id"
                @click="update(option.id)"
            >
                <span class="min-w-0 break-words">{{ option.label }}</span>
                <AppIcon v-if="value === option.id" name="check" :size="18" accent />
            </button>
        </div>

        <!-- Choix multiple -->
        <div
            v-else-if="type === 'choix_multiple'"
            class="space-y-2"
            role="group"
            :aria-labelledby="labelledby || undefined"
        >
            <label
                v-for="option in q.options || []"
                :key="option.id"
                class="q-check-label min-h-[48px] w-full items-center rounded-[var(--radius-control)] border border-[var(--line-strong)] bg-[var(--surface-2)] px-3.5 py-2.5 text-[16px] leading-6"
            >
                <input
                    type="checkbox"
                    class="q-check"
                    :checked="multiValue.includes(option.id)"
                    @change="toggleMulti(option.id)"
                />
                <span class="min-w-0 break-words">{{ option.label }}</span>
            </label>
        </div>

        <!-- Échelle -->
        <div v-else-if="type === 'echelle'" role="group" :aria-labelledby="labelledby || undefined">
            <div class="flex justify-between gap-3 text-[13px] leading-[18px] text-[var(--muted)]">
                <span>{{ q.scale?.minLabel }}</span>
                <span>{{ q.scale?.maxLabel }}</span>
            </div>
            <div class="mt-2 flex flex-wrap gap-2">
                <button
                    v-for="n in scaleSteps"
                    :key="n"
                    type="button"
                    class="q-num inline-flex min-h-[48px] min-w-[48px] items-center justify-center rounded-[var(--radius-control)] border px-3 text-[16px] font-semibold leading-6 transition-colors duration-150"
                    :class="
                        isScaleSelected(n)
                            ? 'border-[var(--accent)] bg-[var(--accent)] text-[var(--accent-ink)]'
                            : 'border-[var(--line-strong)] bg-[var(--surface-2)] text-[var(--ink)] hover:border-[var(--muted)]'
                    "
                    :aria-pressed="isScaleSelected(n)"
                    @click="update(n)"
                >
                    {{ n }}
                </button>
            </div>
        </div>

        <!-- Type inconnu : repli sur un champ texte -->
        <input
            v-else
            :id="inputId"
            class="q-field"
            type="text"
            :value="value ?? ''"
            :aria-invalid="error ? 'true' : undefined"
            :aria-describedby="describedBy"
            :aria-labelledby="labelledby || undefined"
            @input="onInput"
        />

        <p v-if="error" :id="`${inputId}-error`" class="mt-2 text-[14px] leading-5 text-[var(--danger)]" role="alert">
            {{ error }}
        </p>
    </div>
</template>
