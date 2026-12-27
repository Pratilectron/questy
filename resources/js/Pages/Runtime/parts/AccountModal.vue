<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import { computed, nextTick, ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    initialTab: { type: String, default: 'login' },
    account: { type: Object, required: true },
    slug: { type: String, required: true },
    token: { type: String, default: '' },
    reason: { type: String, default: '' },
});
const emit = defineEmits(['close', 'authenticated']);

const dialog = ref(null);
const firstField = ref(null);
const tab = ref('login');
const busy = ref(false);
const formError = ref('');
const fieldErrors = ref({});
const login = ref({ email: '', password: '', remember: true });
const register = ref({ name: '', email: '', password: '', password_confirmation: '' });

const isClaim = computed(() => props.reason === 'claim');

watch(
    () => props.open,
    async (value) => {
        if (value) {
            tab.value = props.initialTab === 'register' ? 'register' : 'login';
            formError.value = '';
            fieldErrors.value = {};
            if (!dialog.value?.open) dialog.value?.showModal();
            await nextTick();
            firstField.value?.focus?.();
        } else if (dialog.value?.open) {
            dialog.value.close();
        }
    },
);

function csrf() {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

function close() {
    if (!busy.value) emit('close');
}

function onCancel(event) {
    event.preventDefault();
    close();
}

function onBackdrop(event) {
    if (event.target === dialog.value) close();
}

function switchTab(next) {
    tab.value = next;
    formError.value = '';
    fieldErrors.value = {};
}

async function send(action) {
    busy.value = true;
    formError.value = '';
    fieldErrors.value = {};

    const payload = {
        ...(action === 'login' ? login.value : register.value),
        token: props.token || undefined,
    };

    try {
        const response = await fetch(`/q/${props.slug}/account/${action}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status === 419) {
                formError.value = 'Votre session a expiré. Rechargez la page puis réessayez.';
            } else if (data.errors && typeof data.errors === 'object') {
                fieldErrors.value = data.errors;
                const first = Object.values(data.errors)[0];
                formError.value = (Array.isArray(first) ? first[0] : first) || 'Vérifiez les informations saisies.';
            } else if (data.message) {
                formError.value = data.message;
            } else {
                formError.value = 'Connexion impossible pour le moment. Réessayez.';
            }
            return;
        }

        emit('authenticated', data.account);
        emit('close');
    } catch {
        formError.value = 'Le serveur est injoignable. Vérifiez votre connexion puis réessayez.';
    } finally {
        busy.value = false;
    }
}

function submitLogin() {
    send('login');
}

function submitRegister() {
    send('register');
}

function errorFor(key) {
    const value = fieldErrors.value?.[key];
    return Array.isArray(value) ? value[0] : value || '';
}
</script>

<template>
    <dialog
        ref="dialog"
        class="q-dialog"
        aria-labelledby="account-modal-title"
        @cancel="onCancel"
        @click="onBackdrop"
    >
        <div v-if="open" class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 id="account-modal-title" class="q-section text-[20px] leading-[28px]">
                        {{
                            isClaim
                                ? tab === 'login'
                                    ? 'Se connecter pour conserver cette réponse'
                                    : 'Créer un compte pour conserver cette réponse'
                                : 'Votre compte'
                        }}
                    </h2>
                    <p class="q-hint mt-1">
                        {{
                            isClaim
                                ? 'Votre réponse sera rattachée au compte et vous la retrouverez dans « Mes réponses ».'
                                : 'Retrouvez vos réponses et reprenez vos brouillons où que vous soyez.'
                        }}
                    </p>
                </div>
                <button type="button" class="q-tool-btn h-11 w-11 flex-none" aria-label="Fermer" @click="close">
                    <AppIcon name="close" :size="20" />
                </button>
            </div>

            <div v-if="!isClaim" class="q-seg mt-4" role="tablist" aria-label="Connexion ou création de compte">
                <button
                    type="button"
                    role="tab"
                    class="q-seg-item"
                    :aria-selected="tab === 'login' ? 'true' : 'false'"
                    @click="switchTab('login')"
                >
                    Connexion
                </button>
                <button
                    type="button"
                    role="tab"
                    class="q-seg-item"
                    :aria-selected="tab === 'register' ? 'true' : 'false'"
                    @click="switchTab('register')"
                >
                    Créer un compte
                </button>
            </div>

            <p
                v-if="formError"
                class="q-alert q-alert-danger mt-4 text-[14px]"
                role="alert"
                aria-live="assertive"
            >
                <AppIcon name="alert" :size="18" />
                <span>{{ formError }}</span>
            </p>

            <!-- Connexion -->
            <form v-if="tab === 'login'" class="mt-4 space-y-4" novalidate @submit.prevent="submitLogin">
                <div>
                    <label class="q-label" for="account-login-email">Adresse e-mail</label>
                    <input
                        id="account-login-email"
                        ref="firstField"
                        v-model.trim="login.email"
                        class="q-field mt-2"
                        type="email"
                        autocomplete="email"
                        required
                        :aria-invalid="errorFor('email') ? 'true' : undefined"
                    />
                    <p v-if="errorFor('email')" class="mt-1.5 text-[14px] leading-5 text-[var(--danger)]">{{ errorFor('email') }}</p>
                </div>
                <div>
                    <label class="q-label" for="account-login-password">Mot de passe</label>
                    <input
                        id="account-login-password"
                        v-model="login.password"
                        class="q-field mt-2"
                        type="password"
                        autocomplete="current-password"
                        required
                        :aria-invalid="errorFor('password') ? 'true' : undefined"
                    />
                    <p v-if="errorFor('password')" class="mt-1.5 text-[14px] leading-5 text-[var(--danger)]">{{ errorFor('password') }}</p>
                </div>
                <label class="q-check-label">
                    <input v-model="login.remember" type="checkbox" class="q-check" />
                    <span>Se souvenir de moi</span>
                </label>
                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <a :href="account.passwordResetUrl" class="q-link text-[13px]">Mot de passe oublié ?</a>
                    <button type="submit" class="q-btn" :disabled="busy">
                        <AppIcon name="login" :size="18" />
                        {{ busy ? 'Connexion…' : 'Se connecter' }}
                    </button>
                </div>
                <p v-if="isClaim" class="text-center text-[13px] leading-[18px] text-[var(--muted)]">
                    Pas encore de compte ?
                    <button type="button" class="q-link font-semibold" @click="switchTab('register')">Créer un compte</button>
                </p>
            </form>

            <!-- Création de compte -->
            <form v-else class="mt-4 space-y-4" novalidate @submit.prevent="submitRegister">
                <div>
                    <label class="q-label" for="account-register-name">Nom</label>
                    <input
                        id="account-register-name"
                        ref="firstField"
                        v-model.trim="register.name"
                        class="q-field mt-2"
                        type="text"
                        autocomplete="name"
                        required
                        :aria-invalid="errorFor('name') ? 'true' : undefined"
                    />
                    <p v-if="errorFor('name')" class="mt-1.5 text-[14px] leading-5 text-[var(--danger)]">{{ errorFor('name') }}</p>
                </div>
                <div>
                    <label class="q-label" for="account-register-email">Adresse e-mail</label>
                    <input
                        id="account-register-email"
                        v-model.trim="register.email"
                        class="q-field mt-2"
                        type="email"
                        autocomplete="email"
                        required
                        :aria-invalid="errorFor('email') ? 'true' : undefined"
                    />
                    <p v-if="errorFor('email')" class="mt-1.5 text-[14px] leading-5 text-[var(--danger)]">{{ errorFor('email') }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="q-label" for="account-register-password">Mot de passe</label>
                        <input
                            id="account-register-password"
                            v-model="register.password"
                            class="q-field mt-2"
                            type="password"
                            autocomplete="new-password"
                            required
                            aria-describedby="account-register-password-hint"
                            :aria-invalid="errorFor('password') ? 'true' : undefined"
                        />
                        <p id="account-register-password-hint" class="mt-1.5 text-[12px] leading-4 text-[var(--muted)]">
                            10 caractères minimum.
                        </p>
                        <p v-if="errorFor('password')" class="mt-1.5 text-[14px] leading-5 text-[var(--danger)]">{{ errorFor('password') }}</p>
                    </div>
                    <div>
                        <label class="q-label" for="account-register-password-confirmation">Confirmation</label>
                        <input
                            id="account-register-password-confirmation"
                            v-model="register.password_confirmation"
                            class="q-field mt-2"
                            type="password"
                            autocomplete="new-password"
                            required
                        />
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-3 pt-1">
                    <button type="submit" class="q-btn" :disabled="busy">
                        <AppIcon name="user" :size="18" />
                        {{ busy ? 'Création…' : isClaim ? 'Créer mon compte' : 'Créer mon compte' }}
                    </button>
                </div>
                <p class="text-center text-[13px] leading-[18px] text-[var(--muted)]">
                    Déjà un compte ?
                    <button type="button" class="q-link font-semibold" @click="switchTab('login')">Se connecter</button>
                </p>
            </form>
        </div>
    </dialog>
</template>
