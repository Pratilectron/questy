<script setup>
import AppIcon from '@/Components/AppIcon.vue';
import InputError from '@/Components/InputError.vue';
import { formatDateTime, relativeTime } from '@/utils/format.js';
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';

const props = defineProps({
    sessions: { type: Array, default: () => [] },
});

const confirming = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const others = computed(() => props.sessions.filter((session) => !session.current).length);

function deviceIcon(device) {
    if (device === 'mobile') return 'device-mobile';
    if (device === 'tablette') return 'device-tablet';
    return 'device-desktop';
}

async function openConfirm() {
    confirming.value = true;
    await nextTick();
    passwordInput.value?.focus();
}

function cancelConfirm() {
    confirming.value = false;
    form.reset();
    form.clearErrors();
}

function submit() {
    form.delete(route('profile.sessions.destroy'), {
        preserveScroll: true,
        onSuccess: () => {
            confirming.value = false;
            form.reset();
        },
        onError: () => passwordInput.value?.focus(),
    });
}
</script>

<template>
    <section aria-labelledby="profile-sessions-title">
        <header>
            <h2 id="profile-sessions-title" class="q-section">Sessions actives</h2>
            <p class="q-hint mt-1">
                Appareils actuellement connectés à votre compte. La session actuelle reste active si vous déconnectez les autres.
            </p>
        </header>

        <ul v-if="sessions.length" class="mt-4 divide-y divide-[var(--line)] rounded-[12px] border border-[var(--line)]" role="list">
            <li v-for="session in sessions" :key="session.id" class="flex flex-wrap items-start gap-3 p-3 sm:flex-nowrap sm:items-center">
                <span class="flex h-10 w-10 flex-none items-center justify-center rounded-[10px] border border-[var(--line)] bg-[var(--surface-2)]">
                    <AppIcon :name="deviceIcon(session.device)" :size="18" :accent="session.current" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <p class="text-[14px] font-semibold leading-5 text-[var(--ink)]">
                            {{ session.browser }} sur {{ session.platform }}
                        </p>
                        <span v-if="session.current" class="q-pill q-pill-ok">Session actuelle</span>
                    </div>
                    <p class="mt-0.5 flex flex-wrap gap-x-3 gap-y-0.5 text-[13px] leading-[18px] text-[var(--muted)]">
                        <span v-if="session.ip" class="font-mono">IP {{ session.ip }}</span>
                        <span :title="formatDateTime(session.lastActivity)">
                            Activité {{ relativeTime(session.lastActivity) }}
                        </span>
                    </p>
                </div>
            </li>
        </ul>
        <p v-else class="q-hint mt-3">
            La liste des sessions n’est pas disponible pour le moment.
        </p>

        <div class="mt-4">
            <template v-if="!confirming">
                <button
                    type="button"
                    class="q-btn-secondary"
                    :disabled="others === 0"
                    @click="openConfirm"
                >
                    <AppIcon name="logout" :size="18" />
                    Déconnecter les autres sessions
                </button>
                <p v-if="others === 0 && sessions.length" class="q-hint mt-2 text-[13px] leading-[18px]">
                    Aucune autre session active n’a été détectée.
                </p>

                <Transition
                    enter-active-class="q-fade-enter-active"
                    enter-from-class="q-fade-enter-from"
                    leave-active-class="q-fade-leave-active"
                    leave-to-class="q-fade-leave-to"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="mt-3 text-[13px] leading-[18px] text-[var(--ok)]"
                        role="status"
                    >
                        Les autres sessions ont été déconnectées.
                    </p>
                </Transition>
            </template>

            <form
                v-else
                class="rounded-[12px] border border-[var(--line-strong)] bg-[var(--surface-2)] p-4"
                @submit.prevent="submit"
            >
                <p class="text-[14px] font-semibold leading-5 text-[var(--ink)]">
                    Confirmer la déconnexion des autres sessions
                </p>
                <p class="q-hint mt-1 text-[13px] leading-[18px]">
                    Saisissez votre mot de passe actuel. Tous les autres appareils devront se reconnecter.
                </p>

                <div class="mt-3 max-w-[360px]">
                    <label for="logout-others-password" class="q-label">Mot de passe actuel</label>
                    <input
                        id="logout-others-password"
                        ref="passwordInput"
                        v-model="form.password"
                        type="password"
                        class="q-field mt-2 block w-full"
                        autocomplete="current-password"
                        required
                        :aria-invalid="form.errors.password ? 'true' : undefined"
                        aria-describedby="logout-others-error"
                    />
                    <InputError id="logout-others-error" class="mt-2" :message="form.errors.password" />
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="submit" class="q-btn q-btn-danger-solid" :disabled="form.processing">
                        <AppIcon name="logout" :size="18" />
                        {{ form.processing ? 'Déconnexion…' : 'Déconnecter les autres sessions' }}
                    </button>
                    <button type="button" class="q-btn-secondary" :disabled="form.processing" @click="cancelConfirm">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </section>
</template>
