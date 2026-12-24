<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Check, Copy, ScanLine } from '@lucide/vue';
import { useClipboard } from '@vueuse/core';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';
import AlertError from '@/components/AlertError.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance } from '@/composables/useAppearance';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { confirm } from '@/routes/two-factor';
import type { TwoFactorConfigContent } from '@/types';

type Props = {
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
};

const { resolvedAppearance } = useAppearance();

const props = defineProps<Props>();
const isOpen = defineModel<boolean>('isOpen');

const { copy, copied } = useClipboard();
const { qrCodeSvg, manualSetupKey, clearSetupData, fetchSetupData, errors } =
    useTwoFactorAuth();

const showVerificationStep = ref(false);
const code = ref<string>('');

const pinInputContainerRef = useTemplateRef('pinInputContainerRef');

const modalConfig = computed<TwoFactorConfigContent>(() => {
    if (props.twoFactorEnabled) {
        return {
            title: 'Autentikasi dua faktor aktif',
            description:
                'Autentikasi dua faktor kini aktif. Pindai kode QR atau masukkan kunci pengaturan pada aplikasi autentikator Anda.',
            buttonText: 'Tutup',
        };
    }

    if (showVerificationStep.value) {
        return {
            title: 'Verifikasi kode autentikasi',
            description:
                'Masukkan 6 digit kode dari aplikasi autentikator di perangkat Anda.',
            buttonText: 'Lanjutkan',
        };
    }

    return {
        title: 'Aktifkan autentikasi dua faktor',
        description:
            'Pindai kode QR atau masukkan kunci pengaturan manual pada aplikasi autentikator untuk menyelesaikan aktivasi.',
        buttonText: 'Lanjutkan',
    };
});

const handleModalNextStep = () => {
    if (props.requiresConfirmation) {
        showVerificationStep.value = true;

        nextTick(() => {
            pinInputContainerRef.value?.querySelector('input')?.focus();
        });

        return;
    }

    clearSetupData();
    isOpen.value = false;
};

const resetModalState = () => {
    if (props.twoFactorEnabled) {
        clearSetupData();
    }

    showVerificationStep.value = false;
    code.value = '';
};

watch(
    () => isOpen.value,
    async (open) => {
        if (!open) {
            resetModalState();

            return;
        }

        if (!qrCodeSvg.value) {
            await fetchSetupData();
        }
    },
);
</script>

<template>
    <Dialog :open="isOpen" @update:open="isOpen = $event">
        <DialogContent class="sm:max-w-md">
            <DialogHeader class="flex flex-col items-center text-center">
                <div
                    class="mb-2 flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <ScanLine class="size-6" />
                </div>
                <DialogTitle>{{ modalConfig.title }}</DialogTitle>
                <DialogDescription class="text-center text-pretty">
                    {{ modalConfig.description }}
                </DialogDescription>
            </DialogHeader>

            <div
                class="relative flex w-full flex-col items-center justify-center space-y-5"
            >
                <template v-if="!showVerificationStep">
                    <AlertError v-if="errors?.length" :errors="errors" />
                    <template v-else>
                        <div
                            class="relative mx-auto flex aspect-square w-60 items-center justify-center overflow-hidden rounded-xl border border-border bg-background"
                        >
                            <div
                                v-if="!qrCodeSvg"
                                class="flex size-full animate-pulse items-center justify-center"
                            >
                                <Spinner class="size-6" />
                            </div>
                            <div v-else class="size-full p-4">
                                <div
                                    class="flex aspect-square size-full items-center justify-center"
                                    :style="{
                                        filter:
                                            resolvedAppearance === 'dark'
                                                ? 'invert(1) brightness(1.5)'
                                                : undefined,
                                    }"
                                    v-html="qrCodeSvg"
                                />
                            </div>
                        </div>

                        <Button
                            class="min-h-11 w-full sm:min-h-10"
                            @click="handleModalNextStep"
                        >
                            {{ modalConfig.buttonText }}
                        </Button>

                        <div
                            class="relative flex w-full items-center justify-center"
                        >
                            <div
                                class="absolute inset-x-0 top-1/2 h-px bg-border"
                            />
                            <span
                                class="relative bg-card px-2.5 text-xs text-muted-foreground"
                            >
                                atau masukkan kunci secara manual
                            </span>
                        </div>

                        <div
                            class="flex w-full items-stretch overflow-hidden rounded-lg border border-border"
                        >
                            <div
                                v-if="!manualSetupKey"
                                class="flex min-h-11 w-full items-center justify-center bg-muted p-3"
                            >
                                <Spinner />
                            </div>
                            <template v-else>
                                <input
                                    type="text"
                                    readonly
                                    aria-label="Kunci pengaturan manual 2FA"
                                    :value="manualSetupKey"
                                    class="min-h-11 w-full bg-background px-3 font-mono text-xs text-foreground sm:min-h-10 sm:text-sm"
                                />
                                <button
                                    type="button"
                                    :aria-label="
                                        copied
                                            ? 'Kunci disalin'
                                            : 'Salin kunci pengaturan'
                                    "
                                    class="flex min-w-11 items-center justify-center border-l border-border bg-card px-3 text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                                    @click="copy(manualSetupKey || '')"
                                >
                                    <Check
                                        v-if="copied"
                                        class="size-4 text-emerald-600"
                                        aria-hidden="true"
                                    />
                                    <Copy
                                        v-else
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </button>
                            </template>
                        </div>
                    </template>
                </template>

                <template v-else>
                    <Form
                        v-bind="confirm.form()"
                        error-bag="confirmTwoFactorAuthentication"
                        reset-on-error
                        class="w-full"
                        v-slot="{ errors: formErrors, processing }"
                        @finish="code = ''"
                        @success="isOpen = false"
                    >
                        <input type="hidden" name="code" :value="code" />
                        <div
                            ref="pinInputContainerRef"
                            class="relative w-full space-y-4"
                        >
                            <div
                                class="flex w-full flex-col items-center justify-center space-y-3 py-2"
                            >
                                <InputOTP
                                    id="otp"
                                    v-model="code"
                                    :maxlength="6"
                                    :disabled="processing"
                                    autofocus
                                >
                                    <InputOTPGroup>
                                        <InputOTPSlot
                                            v-for="index in 6"
                                            :key="index"
                                            :index="index - 1"
                                        />
                                    </InputOTPGroup>
                                </InputOTP>
                                <InputError :message="formErrors?.code" />
                            </div>

                            <div class="flex w-full items-center gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 flex-1 sm:min-h-10"
                                    :disabled="processing"
                                    @click="showVerificationStep = false"
                                >
                                    Kembali
                                </Button>
                                <Button
                                    type="submit"
                                    class="min-h-11 flex-1 sm:min-h-10"
                                    :disabled="processing || code.length < 6"
                                >
                                    Konfirmasi
                                </Button>
                            </div>
                        </div>
                    </Form>
                </template>
            </div>
        </DialogContent>
    </Dialog>
</template>
