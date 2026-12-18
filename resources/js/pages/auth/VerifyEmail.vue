<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'Verifikasi Email',
        description:
            'Silakan verifikasi alamat email Anda dengan mengklik tautan yang baru kami kirim ke kotak masuk Anda.',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Verifikasi Email" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 rounded-xl border border-emerald-500/25 bg-emerald-500/10 p-3 text-center text-sm font-medium text-emerald-700 dark:text-emerald-400"
    >
        Tautan verifikasi baru telah dikirim ke alamat email yang Anda
        daftarkan.
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-5 text-center"
        v-slot="{ processing }"
    >
        <Button
            :disabled="processing"
            variant="secondary"
            class="min-h-11 w-full rounded-xl"
        >
            <Spinner v-if="processing" />
            Kirim Ulang Email Verifikasi
        </Button>

        <div
            class="flex items-center justify-center gap-4 text-sm text-muted-foreground"
        >
            <TextLink :href="editProfile().url"> Ubah Alamat Email </TextLink>
            <span aria-hidden="true">·</span>
            <TextLink :href="logout()" as="button"> Keluar </TextLink>
        </div>
    </Form>
</template>
