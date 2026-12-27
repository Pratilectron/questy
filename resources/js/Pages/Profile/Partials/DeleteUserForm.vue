<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import InputError from '@/Components/InputError.vue';
import { plural } from '@/utils/format.js';
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';

const props = defineProps({
    account: {
        type: Object,
        default: () => ({ templates: 0, published: 0, responses: 0 }),
    },
});

const confirmingUserDeletion = ref(false);
const confirmText = ref('');
const passwordInput = ref(null);
const dialogEl = ref(null);

const form = useForm({
    password: '',
});

const canDelete = computed(
    () => confirmText.value === 'SUPPRIMER' && form.password.length > 0 && !form.processing,
);

async function confirmUserDeletion() {
    confirmingUserDeletion.value = true;
    confirmText.value = '';
    form.reset();
    form.clearErrors();
    await nextTick();
    if (dialogEl.value && !dialogEl.value.open) dialogEl.value.showModal();
    passwordInput.value?.focus();
}

function closeModal() {
    if (form.processing) return;
    confirmingUserDeletion.value = false;
    if (dialogEl.value?.open) dialogEl.value.close();
    confirmText.value = '';
    form.clearErrors();
    form.reset();
}

function deleteUser() {
    if (!canDelete.value) return;
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            confirmingUserDeletion.value = false;
        },
        onError: () => passwordInput.value?.focus(),
        onFinish: () => {
            if (!confirmingUserDeletion.value) form.reset();
        },
    });
}

function onBackdrop(event) {
    if (event.target === dialogEl.value) closeModal();
}
</script>

<template>
    <section aria-labelledby="profile-delete-title">
        <header>
            <h2 id="profile-delete-title" class="q-section text-[var(--danger)]">
                Supprimer le compte
            </h2>

            <p class="q-hint mt-1 max-w-[62ch]">
                Une fois le compte supprimé, vos questionnaires, leurs réponses et vos données de compte seront définitivement effacés. Téléchargez au préalable les informations que vous souhaitez conserver.
            </p>
        </header>

        <button type="button" class="q-btn-danger mt-5" @click="confirmUserDeletion">
            <AppIcon name="trash" :size="18" />
            Supprimer mon compte
        </button>

        <dialog
            ref="dialogEl"
            class="q-dialog"
            aria-labelledby="delete-account-title"
            aria-describedby="delete-account-desc"
            @close="confirmingUserDeletion = false"
            @cancel.prevent="closeModal"
            @click="onBackdrop"
        >
            <div class="p-5 sm:p-6">
                <div class="flex items-start justify-between gap-3">
                    <h2 id="delete-account-title" class="q-section">Confirmer la suppression du compte</h2>
                    <button type="button" class="q-tool-btn -mr-1 -mt-1" aria-label="Fermer" :disabled="form.processing" @click="closeModal">
                        <AppIcon name="close" :size="18" />
                    </button>
                </div>

                <p id="delete-account-desc" class="q-hint mt-2">
                    Cette action est définitive et ne peut pas être annulée.
                </p>

                <div class="q-alert q-alert-danger mt-4">
                    <AppIcon name="alert" :size="18" />
                    <ul class="list-disc space-y-1 pl-4 text-[13px] leading-[18px]">
                        <li>{{ plural(props.account.templates || 0, 'questionnaire', 'questionnaires') }} et {{ plural(props.account.responses || 0, 'réponse', 'réponses') }} associés seront supprimés.</li>
                        <li>Vous serez immédiatement déconnecté et ne pourrez plus vous reconnecter à ce compte.</li>
                    </ul>
                </div>

                <form class="mt-5 space-y-4" @submit.prevent="deleteUser">
                    <div>
                        <label for="delete-password" class="q-label">Mot de passe</label>
                        <input
                            id="delete-password"
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            class="q-field mt-2 block w-full"
                            autocomplete="current-password"
                            :aria-invalid="form.errors.password ? 'true' : undefined"
                            aria-describedby="delete-password-error"
                        />
                        <InputError id="delete-password-error" class="mt-2" :message="form.errors.password" />
                    </div>

                    <div>
                        <label for="delete-confirm" class="q-label">
                            Saisissez <span class="font-mono text-[var(--danger)]">SUPPRIMER</span> pour confirmer
                        </label>
                        <input
                            id="delete-confirm"
                            v-model="confirmText"
                            type="text"
                            class="q-field mt-2 block w-full font-mono"
                            autocomplete="off"
                            autocapitalize="characters"
                            spellcheck="false"
                            placeholder="SUPPRIMER"
                            aria-describedby="delete-confirm-hint"
                        />
                        <p id="delete-confirm-hint" class="q-hint mt-1.5 text-[13px] leading-[18px]">
                            La suppression reste désactivée tant que le mot n’est pas saisi en majuscules.
                        </p>
                    </div>

                    <div class="mt-6 flex flex-wrap justify-end gap-2">
                        <button type="button" class="q-btn-secondary" :disabled="form.processing" @click="closeModal">
                            Annuler
                        </button>
                        <button type="submit" class="q-btn q-btn-danger-solid" :disabled="!canDelete">
                            <AppIcon name="trash" :size="18" />
                            {{ form.processing ? 'Suppression…' : 'Supprimer définitivement le compte' }}
                        </button>
                    </div>
                </form>
            </div>
        </dialog>
    </section>
</template>
