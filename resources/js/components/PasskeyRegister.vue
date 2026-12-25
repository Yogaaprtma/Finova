<script setup lang="ts">
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { Loader2, Plus } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const emit = defineEmits<{
    success: [];
}>();

const getDefaultPasskeyName = () => {
    if (typeof navigator === 'undefined') {
        return '';
    }

    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    return [browser, os].filter(Boolean).join(' di ') || '';
};

const name = ref(getDefaultPasskeyName());
const showForm = ref(false);

const { register, isLoading, error, isSupported } = usePasskeyRegister({
    onSuccess: () => {
        name.value = getDefaultPasskeyName();
        showForm.value = false;
        emit('success');
    },
});

const handleSubmit = async (event: Event) => {
    event.preventDefault();

    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};

const handleCancel = () => {
    showForm.value = false;
    name.value = getDefaultPasskeyName();
};
</script>

<template>
    <div v-if="!isSupported" class="text-sm text-muted-foreground">
        Passkey belum didukung pada peramban ini.
    </div>

    <Button
        v-else-if="!showForm"
        variant="outline"
        class="min-h-11 w-full gap-1.5 sm:min-h-10 sm:w-auto"
        @click="showForm = true"
    >
        <Plus class="size-4" aria-hidden="true" />
        Tambah Passkey
    </Button>

    <form
        v-else
        class="space-y-4 rounded-xl border bg-background p-4"
        @submit="handleSubmit"
    >
        <div class="space-y-1.5">
            <Label for="passkey-name" class="text-sm font-medium">
                Nama Perangkat / Passkey
            </Label>
            <Input
                id="passkey-name"
                v-model="name"
                type="text"
                placeholder="cth. MacBook Pro, iPhone 16"
                class="min-h-11 text-base sm:min-h-10 sm:text-sm"
                autofocus
            />
            <p class="text-xs text-muted-foreground">
                Nama ini membantu Anda mengenali perangkat yang terdaftar.
            </p>
        </div>

        <InputError v-if="error" :message="error" />

        <div
            class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-start"
        >
            <Button
                type="button"
                variant="outline"
                class="min-h-11 w-full sm:min-h-10 sm:w-auto"
                @click="handleCancel"
            >
                Batal
            </Button>
            <Button
                type="submit"
                :disabled="isLoading || !name.trim()"
                class="min-h-11 w-full gap-1.5 sm:min-h-10 sm:w-auto"
            >
                <Loader2
                    v-if="isLoading"
                    class="size-4 animate-spin"
                    aria-hidden="true"
                />
                {{ isLoading ? 'Mendaftarkan...' : 'Daftarkan Passkey' }}
            </Button>
        </div>
    </form>
</template>
