<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Créer un compte" />

        <h1 class="q-title">Créer un compte</h1>

        <form class="mt-6 space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="name" value="Nom" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-2"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                    :aria-invalid="form.errors.name ? 'true' : 'false'"
                    :aria-describedby="form.errors.name ? 'name-error' : undefined"
                />

                <InputError id="name-error" class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <InputLabel for="email" value="E-mail" />

                <TextInput
                    id="email"
                    type="email"
                    class="mt-2"
                    v-model="form.email"
                    required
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
                    autocomplete="new-password"
                    :aria-invalid="form.errors.password ? 'true' : 'false'"
                    :aria-describedby="form.errors.password ? 'password-error' : undefined"
                />

                <InputError id="password-error" class="mt-2" :message="form.errors.password" />
            </div>

            <div>
                <InputLabel for="password_confirmation" value="Confirmation" />

                <TextInput
                    id="password_confirmation"
                    type="password"
                    class="mt-2"
                    v-model="form.password_confirmation"
                    required
                    autocomplete="new-password"
                    :aria-invalid="form.errors.password_confirmation ? 'true' : 'false'"
                    :aria-describedby="
                        form.errors.password_confirmation ? 'password-confirmation-error' : undefined
                    "
                />

                <InputError
                    id="password-confirmation-error"
                    class="mt-2"
                    :message="form.errors.password_confirmation"
                />
            </div>

            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-55': form.processing }"
                :disabled="form.processing"
            >
                <AppIcon name="plus" :size="18" />
                Créer un compte
            </PrimaryButton>
        </form>

        <p class="mt-6 text-sm text-[var(--muted)]">
            Déjà un compte ?
            <Link :href="route('login')" class="q-link font-medium">
                Connexion
            </Link>
        </p>
    </GuestLayout>
</template>
