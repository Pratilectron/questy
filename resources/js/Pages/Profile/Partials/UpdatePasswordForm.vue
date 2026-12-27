<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import InputError from '@/Components/InputError.vue';
import { useForm } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const inputs = {};

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const show = reactive({
    current_password: false,
    password: false,
    password_confirmation: false,
});

const fields = [
    {
        key: 'current_password',
        id: 'current_password',
        label: 'Mot de passe actuel',
        autocomplete: 'current-password',
    },
    {
        key: 'password',
        id: 'password',
        label: 'Nouveau mot de passe',
        autocomplete: 'new-password',
    },
    {
        key: 'password_confirmation',
        id: 'password_confirmation',
        label: 'Confirmation du nouveau mot de passe',
        autocomplete: 'new-password',
    },
];

const criteria = computed(() => {
    const value = form.password || '';
    return [
        { label: 'Au moins 8 caractères', met: value.length >= 8 },
        { label: '12 caractères ou plus', met: value.length >= 12 },
        { label: 'Majuscules et minuscules', met: /[a-z]/.test(value) && /[A-Z]/.test(value) },
        { label: 'Chiffre et caractère spécial', met: /\d/.test(value) && /[^A-Za-z0-9]/.test(value) },
    ];
});

const score = computed(() => criteria.value.filter((item) => item.met).length);

const strength = computed(() => {
    const labels = ['Très faible', 'Faible', 'Moyen', 'Bon', 'Excellent'];
    return {
        label: labels[score.value],
        tone: score.value <= 1 ? 'bg-[var(--danger)]' : score.value >= 4 ? 'bg-[var(--ok)]' : 'bg-[var(--accent)]',
        text: score.value <= 1 ? 'text-[var(--danger)]' : score.value >= 4 ? 'text-[var(--ok)]' : 'text-[var(--accent-text)]',
    };
});

const mismatch = computed(
    () => form.password_confirmation.length > 0 && form.password !== form.password_confirmation,
);

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            show.current_password = false;
            show.password = false;
            show.password_confirmation = false;
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                inputs.password?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                inputs.current_password?.focus();
            }
        },
    });
};
</script>

<template>
    <section aria-labelledby="profile-password-title">
        <header>
            <h2 id="profile-password-title" class="q-section">
                Modifier le mot de passe
            </h2>

            <p class="q-hint mt-1">
                Utilisez un mot de passe long et unique pour protéger votre compte.
            </p>
        </header>

        <form class="mt-5 max-w-[480px] space-y-5" @submit.prevent="updatePassword">
            <div v-for="field in fields" :key="field.key">
                <label :for="field.id" class="q-label">{{ field.label }}</label>

                <div class="relative mt-2">
                    <input
                        :id="field.id"
                        :ref="(el) => (inputs[field.key] = el)"
                        v-model="form[field.key]"
                        :type="show[field.key] ? 'text' : 'password'"
                        class="q-field block w-full pr-12"
                        :autocomplete="field.autocomplete"
                        :aria-invalid="form.errors[field.key] ? 'true' : undefined"
                        :aria-describedby="`${field.id}-error`"
                    />
                    <button
                        type="button"
                        class="q-tool-btn absolute right-1.5 top-1/2 -translate-y-1/2"
                        :aria-label="show[field.key] ? `Masquer ${field.label.toLowerCase()}` : `Afficher ${field.label.toLowerCase()}`"
                        :aria-pressed="show[field.key] ? 'true' : 'false'"
                        @click="show[field.key] = !show[field.key]"
                    >
                        <AppIcon :name="show[field.key] ? 'eye-off' : 'preview'" :size="18" />
                    </button>
                </div>

                <InputError :id="`${field.id}-error`" class="mt-2" :message="form.errors[field.key]" />
            </div>

            <div v-if="form.password" aria-live="polite">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[13px] leading-[18px] text-[var(--muted)]">Force du mot de passe</span>
                    <span class="text-[13px] font-semibold leading-[18px]" :class="strength.text">{{ strength.label }}</span>
                </div>
                <div class="mt-2 grid grid-cols-4 gap-1.5" aria-hidden="true">
                    <span
                        v-for="index in 4"
                        :key="index"
                        class="h-1.5 rounded-full transition-colors duration-150"
                        :class="index <= score ? strength.tone : 'bg-[var(--surface-2)]'"
                    ></span>
                </div>
                <ul class="mt-3 grid gap-1.5 sm:grid-cols-2">
                    <li
                        v-for="item in criteria"
                        :key="item.label"
                        class="flex items-center gap-2 text-[13px] leading-[18px]"
                        :class="item.met ? 'text-[var(--ink)]' : 'text-[var(--muted)]'"
                    >
                        <AppIcon :name="item.met ? 'check-circle' : 'radio'" :size="15" :class="item.met ? 'text-[var(--ok)]' : ''" />
                        {{ item.label }}
                    </li>
                </ul>
            </div>

            <p v-if="mismatch" class="flex items-start gap-2 text-[13px] leading-[18px] text-[var(--danger)]" role="alert">
                <AppIcon name="alert" :size="16" />
                Les deux mots de passe ne correspondent pas.
            </p>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="q-btn" :disabled="form.processing">
                    <AppIcon name="check" :size="18" />
                    {{ form.processing ? 'Enregistrement…' : 'Mettre à jour le mot de passe' }}
                </button>

                <Transition
                    enter-active-class="q-fade-enter-active"
                    enter-from-class="q-fade-enter-from"
                    leave-active-class="q-fade-leave-active"
                    leave-to-class="q-fade-leave-to"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-[13px] leading-[18px] text-[var(--ok)]"
                        role="status"
                    >
                        Mot de passe mis à jour.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
