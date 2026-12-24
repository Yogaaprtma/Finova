<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Check, Copy, Eye, EyeOff, LockKeyhole, RefreshCw } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { nextTick, onMounted, ref, useTemplateRef } from 'vue';
import AlertError from '@/components/AlertError.vue';
import { Button } from '@/components/ui/button';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { regenerateRecoveryCodes } from '@/routes/two-factor';

const { recoveryCodesList, fetchRecoveryCodes, errors } = useTwoFactorAuth();
const { copy, copied } = useClipboard();
const isRecoveryCodesVisible = ref<boolean>(false);
const recoveryCodeSectionRef = useTemplateRef('recoveryCodeSectionRef');

const toggleRecoveryCodesVisibility = async () => {
    if (!isRecoveryCodesVisible.value && !recoveryCodesList.value.length) {
        await fetchRecoveryCodes();
    }

    isRecoveryCodesVisible.value = !isRecoveryCodesVisible.value;

    if (isRecoveryCodesVisible.value) {
        await nextTick();
        recoveryCodeSectionRef.value?.scrollIntoView({ behavior: 'smooth' });
    }
};

const copyAllCodes = () => {
    if (!recoveryCodesList.value.length) {
        return;
    }

    copy(recoveryCodesList.value.join('\n'));
};

onMounted(async () => {
    if (!recoveryCodesList.value.length) {
        await fetchRecoveryCodes();
    }
});
</script>

<template>
    <div class="rounded-xl border bg-background p-4 sm:p-5">
        <div class="flex items-start gap-3">
            <LockKeyhole
                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <div class="min-w-0 flex-1">
                <h3 class="text-sm font-semibold text-foreground">
                    Kode Pemulihan 2FA
                </h3>
                <p class="mt-0.5 text-xs text-pretty text-muted-foreground">
                    Simpan kode pemulihan ini di pengelola sandi yang aman agar
                    Anda tetap bisa mengakses akun jika kehilangan perangkat
                    2FA.
                </p>

                <div
                    class="mt-3.5 flex flex-wrap items-center gap-2 select-none"
                >
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="min-h-10 gap-1.5 sm:min-h-9"
                        @click="toggleRecoveryCodesVisibility"
                    >
                        <component
                            :is="isRecoveryCodesVisible ? EyeOff : Eye"
                            class="size-4"
                            aria-hidden="true"
                        />
                        {{
                            isRecoveryCodesVisible
                                ? 'Sembunyikan Kode'
                                : 'Lihat Kode Pemulihan'
                        }}
                    </Button>

                    <Button
                        v-if="
                            isRecoveryCodesVisible && recoveryCodesList.length
                        "
                        type="button"
                        variant="outline"
                        size="sm"
                        class="min-h-10 gap-1.5 sm:min-h-9"
                        @click="copyAllCodes"
                    >
                        <Check
                            v-if="copied"
                            class="size-4 text-emerald-600"
                            aria-hidden="true"
                        />
                        <Copy v-else class="size-4" aria-hidden="true" />
                        {{ copied ? 'Tersalin' : 'Salin Semua' }}
                    </Button>

                    <Form
                        v-if="
                            isRecoveryCodesVisible && recoveryCodesList.length
                        "
                        v-bind="regenerateRecoveryCodes.form()"
                        method="post"
                        :options="{ preserveScroll: true }"
                        #default="{ processing }"
                        @success="fetchRecoveryCodes"
                    >
                        <Button
                            variant="secondary"
                            size="sm"
                            type="submit"
                            :disabled="processing"
                            class="min-h-10 gap-1.5 sm:min-h-9"
                        >
                            <RefreshCw
                                class="size-3.5"
                                :class="{ 'animate-spin': processing }"
                                aria-hidden="true"
                            />
                            Buat Ulang Kode
                        </Button>
                    </Form>
                </div>

                <div v-if="isRecoveryCodesVisible" class="mt-4">
                    <AlertError v-if="errors?.length" :errors="errors" />

                    <div v-else class="space-y-2.5">
                        <div
                            ref="recoveryCodeSectionRef"
                            class="grid grid-cols-1 gap-1.5 rounded-lg border bg-card p-3.5 font-mono text-xs tabular-nums sm:grid-cols-2 sm:text-sm"
                        >
                            <template v-if="!recoveryCodesList.length">
                                <div
                                    v-for="n in 8"
                                    :key="n"
                                    class="h-5 animate-pulse rounded bg-muted"
                                />
                            </template>
                            <div
                                v-for="(code, index) in recoveryCodesList"
                                v-else
                                :key="index"
                                class="rounded px-2 py-1 text-foreground"
                            >
                                {{ code }}
                            </div>
                        </div>

                        <p class="text-xs text-pretty text-muted-foreground">
                            Setiap kode pemulihan hanya dapat digunakan satu
                            kali. Klik
                            <span class="font-medium text-foreground">
                                Buat Ulang Kode
                            </span>
                            jika Anda memerlukan daftar baru.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
