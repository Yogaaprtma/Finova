<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: 'Konfirmasi Kata Sandi',
        description:
            'Ini adalah area keamanan akun. Masukkan kata sandi Anda terlebih dahulu sebelum melanjutkan.',
    },
});
</script>

<template>
    <Head title="Konfirmasi Kata Sandi" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        label="Konfirmasi dengan Passkey"
        loading-label="Memverifikasi..."
        separator="Atau konfirmasi dengan kata sandi"
    />

    <Form
        v-bind="store.form()"
        reset-on-success
        v-slot="{ errors, processing }"
    >
        <div class="space-y-5">
            <div class="grid gap-1.5">
                <Label for="password" class="text-sm font-medium">
                    Kata Sandi
                </Label>
                <PasswordInput
                    id="password"
                    name="password"
                    placeholder="Masukkan kata sandi Anda"
                    class="min-h-11 text-base sm:text-sm"
                    required
                    autocomplete="current-password"
                    autofocus
                />
                <InputError :message="errors.password" />
            </div>

            <Button
                class="min-h-11 w-full rounded-xl"
                :disabled="processing"
                data-test="confirm-password-button"
            >
                <Spinner v-if="processing" />
                Konfirmasi Kata Sandi
            </Button>
        </div>
    </Form>
</template>
