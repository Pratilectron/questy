<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Confirmer le mot de passe" />

        <h1 class="q-title">Confirmer le mot de passe</h1>

        <p class="q-hint mt-2">
            Cette zone est protégée. Confirmez votre mot de passe avant de continuer.
        </p>

        <form class="mt-6 space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="password" value="Mot de passe" />

                <TextInput
                    id="password"
                    type="password"
                    class="mt-2"
                    v-model="form.password"
                    required
                    autocomplete="current-password"
                    autofocus
                    :aria-invalid="form.errors.password ? 'true' : 'false'"
                    :aria-describedby="form.errors.password ? 'password-error' : undefined"
                />

                <InputError id="password-error" class="mt-2" :message="form.errors.password" />
            </div>

            <PrimaryButton
                class="w-full"
                :class="{ 'opacity-55': form.processing }"
                :disabled="form.processing"
            >
                <AppIcon name="lock" :size="18" />
                Confirmer
            </PrimaryButton>
        </form>
    </GuestLayout>
</template>
