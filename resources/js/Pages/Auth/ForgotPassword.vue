<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Mot de passe oublié" />

        <h1 class="q-title">Mot de passe oublié</h1>

        <p class="q-hint mt-2">
            Indiquez votre adresse e-mail. Nous vous enverrons un lien pour choisir un nouveau mot de passe.
        </p>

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

            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-55': form.processing }"
                :disabled="form.processing"
            >
                <AppIcon name="mail" :size="18" />
                Envoyer le lien
            </PrimaryButton>
        </form>

        <p class="mt-6">
            <Link :href="route('login')" class="q-link inline-flex items-center gap-1.5 text-sm font-medium">
                <AppIcon name="arrow-left" :size="18" />
                Retour à la connexion
            </Link>
        </p>
    </GuestLayout>
</template>
