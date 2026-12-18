<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { Mail } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Atur Ulang Kata Sandi',
        description: 'Masukkan kata sandi baru Anda di bawah ini.',
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);
</script>

<template>
    <Head title="Atur Ulang Kata Sandi" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="space-y-4"
    >
        <div class="grid gap-3.5">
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
                        v-model="inputEmail"
                        type="email"
                        name="email"
                        autocomplete="email"
                        readonly
                        class="h-11 rounded-xl border-border/80 bg-muted/40 pl-10 text-base opacity-80 sm:text-sm"
                    />
                </div>
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-1.5">
                <Label
                    for="password"
                    class="text-xs font-medium text-foreground sm:text-sm"
                >
                    Kata Sandi Baru
                </Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    autofocus
                    placeholder="Masukkan kata sandi baru"
                    :passwordrules="passwordRules"
                    class="h-11 rounded-xl border-border/80 bg-input/40 text-base transition-all placeholder:text-muted-foreground/60 focus-visible:ring-2 focus-visible:ring-blue-500/25 sm:text-sm dark:bg-[#131622]/80"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-1.5">
                <Label
                    for="password_confirmation"
                    class="text-xs font-medium text-foreground sm:text-sm"
                >
                    Konfirmasi Kata Sandi
                </Label>
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi baru"
                    :passwordrules="passwordRules"
                    class="h-11 rounded-xl border-border/80 bg-input/40 text-base transition-all placeholder:text-muted-foreground/60 focus-visible:ring-2 focus-visible:ring-blue-500/25 sm:text-sm dark:bg-[#131622]/80"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 flex h-11 w-full cursor-pointer items-center justify-center gap-2 rounded-xl border-0 bg-primary font-semibold text-primary-foreground transition-all duration-200 hover:bg-primary/90 active:scale-[0.99]"
                :disabled="processing"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" class="size-4" />
                <span>Simpan Kata Sandi Baru</span>
            </Button>
        </div>
    </Form>
</template>
