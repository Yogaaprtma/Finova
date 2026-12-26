<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Fingerprint, KeyRound } from '@lucide/vue';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import PasskeyItem from '@/components/PasskeyItem.vue';
import PasskeyRegister from '@/components/PasskeyRegister.vue';
import type { Passkey } from '@/types/auth';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

withDefaults(defineProps<Props>(), {
    canManagePasskeys: false,
    passkeys: () => [],
});

const handleDelete = (id: number, onError: () => void) => {
    router.delete(destroy.url(id), {
        preserveScroll: true,
        onError,
    });
};

const handleRegisterSuccess = () => {
    router.reload();
};
</script>

<template>
    <section
        v-if="canManagePasskeys"
        class="overflow-hidden rounded-xl border bg-card text-card-foreground"
    >
        <div
            class="flex flex-wrap items-start justify-between gap-3 border-b px-4 py-4 sm:px-6"
        >
            <div class="flex min-w-0 items-start gap-3">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <Fingerprint class="size-4.5" />
                </span>
                <div class="min-w-0">
                    <h2
                        class="text-base font-semibold tracking-tight text-balance"
                    >
                        Passkey
                    </h2>
                    <p
                        class="mt-0.5 text-xs text-pretty text-muted-foreground sm:text-sm"
                    >
                        Masuk lebih cepat dan aman menggunakan Face ID, Touch
                        ID, atau kunci keamanan perangkat tanpa kata sandi.
                    </p>
                </div>
            </div>

            <span
                class="inline-flex shrink-0 items-center rounded-md bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground tabular-nums"
            >
                {{ passkeys.length }} terdaftar
            </span>
        </div>

        <div class="space-y-4 p-4 sm:p-6">
            <div
                v-if="passkeys.length"
                class="divide-y divide-border overflow-hidden rounded-xl border bg-background"
            >
                <PasskeyItem
                    v-for="passkey in passkeys"
                    :key="passkey.id"
                    :passkey="passkey"
                    @remove="handleDelete"
                />
            </div>

            <div
                v-else
                class="flex flex-col items-center justify-center rounded-xl border border-dashed px-4 py-8 text-center"
            >
                <div
                    class="flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                    aria-hidden="true"
                >
                    <KeyRound class="size-5" />
                </div>
                <p class="mt-3 text-sm font-medium text-foreground">
                    Belum ada passkey terdaftar
                </p>
                <p
                    class="mt-1 max-w-xs text-xs text-pretty text-muted-foreground"
                >
                    Tambahkan passkey pada perangkat ini agar bisa masuk tanpa
                    mengetik kata sandi.
                </p>
            </div>

            <PasskeyRegister @success="handleRegisterSuccess" />
        </div>
    </section>
</template>
