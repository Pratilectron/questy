<script setup>
import { computed } from 'vue';
import AppIcon from '@/Components/AppIcon.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <GuestLayout>
        <Head title="Vérification de l’e-mail" />

        <h1 class="q-title">Vérification de l’e-mail</h1>

        <p class="q-hint mt-2">
            Merci pour votre inscription. Avant de continuer, confirmez votre adresse e-mail
            en cliquant sur le lien que nous venons de vous envoyer. Si vous n’avez pas reçu
            le message, nous pouvons vous en renvoyer un.
        </p>

        <div v-if="verificationLinkSent" class="q-alert q-alert-ok mt-4" role="status">
            Un nouveau lien de vérification a été envoyé à l’adresse e-mail indiquée lors de l’inscription.
        </div>

        <form class="mt-6 space-y-3" @submit.prevent="submit">
            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-55': form.processing }"
                :disabled="form.processing"
            >
                <AppIcon name="mail" :size="18" />
                Renvoyer l’e-mail
            </PrimaryButton>

            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="q-btn-ghost w-full"
            >
                <AppIcon name="logout" :size="18" />
                Déconnexion
            </Link>
        </form>
    </GuestLayout>
</template>
