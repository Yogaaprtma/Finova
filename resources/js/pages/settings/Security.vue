<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Check, KeyRound, Loader2, Save } from '@lucide/vue';
import { computed } from 'vue';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Label } from '@/components/ui/label';
import { edit as editProfile } from '@/routes/profile';
import { edit } from '@/routes/security';

type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan',
                href: editProfile(),
            },
            {
                title: 'Keamanan',
                href: edit(),
            },
        ],
    },
});

const fieldClass = 'min-h-11 text-base sm:min-h-10 sm:text-sm';

const showSummaryStrip = computed(() =>
    Boolean(props.canManageTwoFactor || props.canManagePasskeys),
);

const passkeyCount = computed(() => props.passkeys?.length ?? 0);
</script>

<template>
    <Head title="Pengaturan Keamanan" />

    <div class="space-y-5 lg:space-y-6">
        <!-- Ringkasan Status Keamanan -->
        <section
            v-if="showSummaryStrip"
            aria-label="Ringkasan status keamanan"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div
                class="grid grid-cols-2 gap-px bg-border"
                :class="
                    canManageTwoFactor && canManagePasskeys
                        ? '@md:grid-cols-3'
                        : '@md:grid-cols-2'
                "
            >
                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Kata Sandi
                    </p>
                    <p
                        class="mt-1 flex items-center gap-1.5 text-sm font-semibold text-emerald-600 sm:text-base dark:text-emerald-400"
                    >
                        <span
                            class="size-2 rounded-full bg-emerald-500"
                            aria-hidden="true"
                        />
                        Aktif
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Disarankan ganti berkala
                    </p>
                </div>

                <div
                    v-if="canManageTwoFactor"
                    class="bg-card px-4 py-3.5 sm:px-5"
                >
                    <p class="text-xs font-medium text-muted-foreground">
                        Autentikasi 2FA
                    </p>
                    <p
                        class="mt-1 flex items-center gap-1.5 text-sm font-semibold sm:text-base"
                        :class="
                            twoFactorEnabled
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-amber-600 dark:text-amber-400'
                        "
                    >
                        <span
                            class="size-2 rounded-full"
                            :class="
                                twoFactorEnabled
                                    ? 'bg-emerald-500'
                                    : 'bg-amber-500'
                            "
                            aria-hidden="true"
                        />
                        {{ twoFactorEnabled ? 'Aktif' : 'Belum Aktif' }}
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{
                            twoFactorEnabled
                                ? 'Lapisan keamanan tambahan aktif'
                                : 'Direkomendasikan untuk diaktifkan'
                        }}
                    </p>
                </div>

                <div
                    v-if="canManagePasskeys"
                    class="bg-card px-4 py-3.5 sm:px-5"
                    :class="
                        canManageTwoFactor ? 'col-span-2 @md:col-span-1' : ''
                    "
                >
                    <p class="text-xs font-medium text-muted-foreground">
                        Passkey
                    </p>
                    <p
                        class="mt-1 text-sm font-semibold tabular-nums sm:text-base"
                    >
                        {{ passkeyCount }} perangkat
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{
                            passkeyCount > 0
                                ? 'Masuk tanpa kata sandi siap dipakai'
                                : 'Belum ada perangkat terdaftar'
                        }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Perbarui Kata Sandi -->
        <section
            class="@container overflow-hidden rounded-xl border bg-card text-card-foreground"
        >
            <div class="flex items-start gap-3 border-b px-4 py-4 sm:px-6">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <KeyRound class="size-4.5" />
                </span>
                <div class="min-w-0">
                    <h2
                        class="text-base font-semibold tracking-tight text-balance"
                    >
                        Perbarui Kata Sandi
                    </h2>
                    <p
                        class="mt-0.5 text-xs text-pretty text-muted-foreground sm:text-sm"
                    >
                        Pastikan akun Anda menggunakan kata sandi yang panjang,
                        unik, dan sulit ditebak agar data keuangan tetap aman.
                    </p>
                </div>
            </div>

            <Form
                v-bind="SecurityController.update.form()"
                :options="{
                    preserveScroll: true,
                }"
                reset-on-success
                :reset-on-error="[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]"
                v-slot="{ errors, processing, recentlySuccessful }"
            >
                <div class="space-y-4 p-4 sm:p-6">
                    <div class="space-y-1.5">
                        <Label
                            for="current_password"
                            class="text-sm font-medium"
                        >
                            Kata Sandi Saat Ini
                        </Label>
                        <PasswordInput
                            id="current_password"
                            name="current_password"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini"
                            :class="fieldClass"
                        />
                        <InputError :message="errors.current_password" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 @md:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="password" class="text-sm font-medium">
                                Kata Sandi Baru
                            </Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                :passwordrules="props.passwordRules"
                                :class="fieldClass"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <div class="space-y-1.5">
                            <Label
                                for="password_confirmation"
                                class="text-sm font-medium"
                            >
                                Konfirmasi Kata Sandi Baru
                            </Label>
                            <PasswordInput
                                id="password_confirmation"
                                name="password_confirmation"
                                autocomplete="new-password"
                                placeholder="Ulangi kata sandi baru"
                                :passwordrules="props.passwordRules"
                                :class="fieldClass"
                            />
                            <InputError
                                :message="errors.password_confirmation"
                            />
                        </div>
                    </div>
                </div>

                <div
                    class="flex flex-col-reverse items-stretch justify-between gap-3 border-t px-4 py-3.5 sm:flex-row sm:items-center sm:px-6"
                >
                    <div
                        class="flex items-center justify-center sm:justify-start"
                    >
                        <Transition
                            enter-active-class="transition-opacity duration-150"
                            leave-active-class="transition-opacity duration-300"
                            enter-from-class="opacity-0"
                            leave-to-class="opacity-0"
                        >
                            <p
                                v-if="recentlySuccessful"
                                role="status"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-400"
                            >
                                <Check class="size-4" aria-hidden="true" />
                                Kata sandi berhasil diperbarui
                            </p>
                        </Transition>
                    </div>

                    <button
                        type="submit"
                        :disabled="processing"
                        data-test="update-password-button"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-10 sm:w-auto"
                    >
                        <Loader2
                            v-if="processing"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        <Save v-else class="size-4" aria-hidden="true" />
                        <span>{{
                            processing ? 'Menyimpan...' : 'Perbarui Kata Sandi'
                        }}</span>
                    </button>
                </div>
            </Form>
        </section>

        <!-- Autentikasi Dua Faktor (2FA) -->
        <ManageTwoFactor
            :can-manage-two-factor="canManageTwoFactor"
            :requires-confirmation="requiresConfirmation"
            :two-factor-enabled="twoFactorEnabled"
        />

        <!-- Passkeys -->
        <ManagePasskeys
            :can-manage-passkeys="canManagePasskeys"
            :passkeys="passkeys"
        />
    </div>
</template>
