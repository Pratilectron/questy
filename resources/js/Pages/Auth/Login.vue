<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Connexion" />

        <h1 class="q-title">Connexion</h1>

        <div v-if="status" class="q-alert q-alert-ok mt-4" role="status">
            {{ status }}
        </div>

        <form class="mt-6 space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="E-mail" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-2"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                    :aria-invalid="form.errors.email ? 'true' : 'false'"
                    :aria-describedby="form.errors.email ? 'email-error' : undefined"
                />

                <InputError id="email-error" class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <InputLabel for="password" value="Mot de passe" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-2"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                    :aria-invalid="form.errors.password ? 'true' : 'false'"
                    :aria-describedby="form.errors.password ? 'password-error' : undefined"
                />

                <InputError id="password-error" class="mt-2" :message="form.errors.password" />
            </div>

            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <label class="q-check-label" for="remember">
                    <Checkbox id="remember" name="remember" v-model:checked="form.remember" />
                    <span>Se souvenir de moi</span>
                </label>

                <Link
                    v-if="canResetPassword"
                    :href="route('password.request')"
                    class="q-link text-[13px] font-medium"
                >
                    Mot de passe oublié ?
                </Link>
            </div>

            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-55': form.processing }"
                :disabled="form.processing"
            >
                <AppIcon name="login" :size="18" />
                Connexion
            </PrimaryButton>
        </form>

        <p class="mt-6 text-sm text-[var(--muted)]">
            Pas encore de compte ?
            <Link :href="route('register')" class="q-link font-medium">
                Créer un compte
            </Link>
        </p>
    </GuestLayout>
</template>
