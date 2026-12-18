<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Lupa Kata Sandi',
        description:
            'Masukkan alamat email terdaftar untuk menerima tautan pengaturan ulang kata sandi.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Lupa Kata Sandi" />

    <div
        v-if="status"
        class="mb-4 rounded-xl border border-emerald-500/25 bg-emerald-500/10 p-3 text-center text-sm font-medium text-emerald-700 dark:text-emerald-400"
    >
        {{ status }}
    </div>

    <Form
        v-bind="email.form()"
        v-slot="{ errors, processing }"
        class="space-y-5"
    >
        <div class="grid gap-1.5">
            <Label
                for="email"
                class="text-xs font-medium text-foreground sm:text-sm"
            >
                Alamat Email
            </Label>
            <div class="relative">
                <Mail
                    class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    autofocus
                    placeholder="nama@contoh.com"
                    class="h-11 rounded-xl border-border/80 bg-input/40 pl-10 text-base transition-all placeholder:text-muted-foreground/60 focus-visible:ring-2 focus-visible:ring-blue-500/25 sm:text-sm dark:bg-[#131622]/80"
                />
            </div>
            <InputError :message="errors.email" />
        </div>

        <Button
            type="submit"
            class="flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border-0 bg-primary font-semibold text-primary-foreground transition-all duration-200 hover:bg-primary/90 active:scale-[0.99]"
            :disabled="processing"
            data-test="email-password-reset-link-button"
        >
            <Spinner v-if="processing" class="size-4" />
            <span>Kirim Tautan Reset Kata Sandi</span>
        </Button>

        <div class="pt-2 text-center text-xs text-muted-foreground sm:text-sm">
            <span>Ingat kata sandi Anda?</span>
            <TextLink
                :href="login()"
                class="ml-1 font-semibold text-blue-600 hover:text-blue-500 dark:text-blue-400"
            >
                Kembali ke halaman masuk
            </TextLink>
        </div>
    </Form>
</template>
