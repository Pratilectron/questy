<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import InputError from '@/Components/InputError.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const form = useForm({
    name: user.value.name,
    email: user.value.email,
});

const emailChanged = computed(() => form.email.trim().toLowerCase() !== String(user.value.email || '').toLowerCase());
</script>

<template>
    <section aria-labelledby="profile-info-title">
        <header>
            <h2 id="profile-info-title" class="q-section">
                Informations du profil
            </h2>

            <p class="q-hint mt-1">
                Mettez à jour le nom et l’adresse e-mail de votre compte.
            </p>
        </header>

        <form
            class="mt-5 space-y-5"
            @submit.prevent="form.patch(route('profile.update'), { preserveScroll: true })"
        >
            <div>
                <label for="name" class="q-label">Nom</label>

                <input
                    id="name"
                    v-model="form.name"
                    type="text"
                    class="q-field mt-2 block w-full"
                    required
                    autocomplete="name"
                    :aria-invalid="form.errors.name ? 'true' : undefined"
                    aria-describedby="name-error"
                />

                <InputError id="name-error" class="mt-2" :message="form.errors.name" />
            </div>

            <div>
                <label for="email" class="q-label">E-mail</label>

                <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="q-field mt-2 block w-full"
                    required
                    autocomplete="username"
                    :aria-invalid="form.errors.email ? 'true' : undefined"
                    aria-describedby="email-hint email-error"
                />

                <p id="email-hint" class="q-hint mt-1.5 text-[13px] leading-[18px]">
                    <template v-if="emailChanged">
                        En changeant d’adresse e-mail, une nouvelle vérification sera nécessaire.
                    </template>
                    <template v-else>
                        Cette adresse sert à vous connecter et à recevoir les notifications du compte.
                    </template>
                </p>

                <InputError id="email-error" class="mt-2" :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="q-alert q-alert-accent">
                <AppIcon name="mail" :size="18" />
                <div class="min-w-0">
                    <p class="text-[14px] leading-5 text-[var(--ink)]">
                        Votre adresse e-mail n’est pas vérifiée.
                    </p>
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="q-link mt-1 text-[14px] font-semibold"
                    >
                        Renvoyer l’e-mail de vérification
                    </Link>

                    <p
                        v-if="status === 'verification-link-sent'"
                        class="mt-2 text-[13px] leading-[18px] text-[var(--ok)]"
                        role="status"
                    >
                        Un nouveau lien de vérification a été envoyé à votre adresse e-mail.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="q-btn" :disabled="form.processing || !form.isDirty">
                    <AppIcon name="check" :size="18" />
                    {{ form.processing ? 'Enregistrement…' : 'Enregistrer les modifications' }}
                </button>

                <button
                    v-if="form.isDirty"
                    type="button"
                    class="q-btn-ghost"
                    :disabled="form.processing"
                    @click="form.reset()"
                >
                    Annuler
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
                        Enregistré.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
