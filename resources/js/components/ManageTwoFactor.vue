<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Loader2, ShieldAlert, ShieldCheck } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { Button } from '@/components/ui/button';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <section
        v-if="canManageTwoFactor"
        class="overflow-hidden rounded-xl border bg-card text-card-foreground"
    >
        <div
            class="flex flex-wrap items-start justify-between gap-3 border-b px-4 py-4 sm:px-6"
        >
            <div class="flex min-w-0 items-start gap-3">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                    :class="
                        twoFactorEnabled
                            ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'
                            : 'bg-primary/10 text-primary'
                    "
                    aria-hidden="true"
                >
                    <ShieldCheck v-if="twoFactorEnabled" class="size-4.5" />
                    <ShieldAlert v-else class="size-4.5" />
                </span>
                <div class="min-w-0">
                    <h2
                        class="text-base font-semibold tracking-tight text-balance"
                    >
                        Autentikasi Dua Faktor (2FA)
                    </h2>
                    <p
                        class="mt-0.5 text-xs text-pretty text-muted-foreground sm:text-sm"
                    >
                        Tambahkan verifikasi kode OTP 6 digit dari aplikasi
                        autentikator setiap kali masuk.
                    </p>
                </div>
            </div>

            <span
                class="inline-flex shrink-0 items-center rounded-md px-2.5 py-1 text-xs font-medium"
                :class="
                    twoFactorEnabled
                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                        : 'bg-muted text-muted-foreground'
                "
            >
                {{ twoFactorEnabled ? 'Aktif' : 'Belum Aktif' }}
            </span>
        </div>

        <div class="space-y-5 p-4 sm:p-6">
            <div v-if="!twoFactorEnabled" class="space-y-4">
                <p class="text-sm text-pretty text-muted-foreground">
                    Saat 2FA diaktifkan, Anda akan diminta memasukkan kode PIN
                    keamanan saat login. Kode ini dapat diakses lewat aplikasi
                    TOTP seperti Google Authenticator, 1Password, atau Authy di
                    ponsel Anda.
                </p>

                <div>
                    <Button
                        v-if="hasSetupData"
                        class="min-h-11 w-full gap-2 sm:min-h-10 sm:w-auto"
                        @click="showSetupModal = true"
                    >
                        <ShieldCheck class="size-4" aria-hidden="true" />
                        Lanjutkan Pengaturan
                    </Button>
                    <Form
                        v-else
                        v-bind="enable.form()"
                        #default="{ processing }"
                        @success="showSetupModal = true"
                    >
                        <Button
                            type="submit"
                            :disabled="processing"
                            class="min-h-11 w-full gap-2 sm:min-h-10 sm:w-auto"
                        >
                            <Loader2
                                v-if="processing"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            <ShieldCheck
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                            Aktifkan 2FA
                        </Button>
                    </Form>
                </div>
            </div>

            <div v-else class="space-y-5">
                <div
                    class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center"
                >
                    <p
                        class="text-sm text-pretty text-muted-foreground sm:max-w-lg"
                    >
                        Autentikasi dua faktor aktif. Anda akan diminta
                        memasukkan kode PIN dari aplikasi autentikator saat
                        masuk ke akun Anda.
                    </p>

                    <Form
                        v-bind="disable.form()"
                        class="w-full shrink-0 sm:w-auto"
                        #default="{ processing }"
                    >
                        <Button
                            variant="destructive"
                            type="submit"
                            :disabled="processing"
                            class="min-h-11 w-full gap-2 sm:min-h-10 sm:w-auto"
                        >
                            <Loader2
                                v-if="processing"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            Nonaktifkan 2FA
                        </Button>
                    </Form>
                </div>

                <TwoFactorRecoveryCodes />
            </div>
        </div>

        <TwoFactorSetupModal
            v-model:is-open="showSetupModal"
            :requires-confirmation="requiresConfirmation"
            :two-factor-enabled="twoFactorEnabled"
        />
    </section>
</template>
