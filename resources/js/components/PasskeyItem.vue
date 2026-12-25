<script setup lang="ts">
import { KeyRound, Loader2, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import type { Passkey } from '@/types/auth';

const props = defineProps<{
    passkey: Passkey;
}>();

const emit = defineEmits<{
    remove: [id: number, onError: () => void];
}>();

const isDeleting = ref(false);

const handleDelete = () => {
    isDeleting.value = true;
    emit('remove', props.passkey.id, () => {
        isDeleting.value = false;
    });
};
</script>

<template>
    <div class="flex items-center justify-between gap-3 p-3.5 sm:p-4">
        <div class="flex min-w-0 items-center gap-3">
            <div
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                aria-hidden="true"
            >
                <KeyRound class="size-4.5" />
            </div>
            <div class="min-w-0 space-y-0.5">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="truncate text-sm font-semibold text-foreground">
                        {{ passkey.name }}
                    </p>
                    <span
                        v-if="passkey.authenticator"
                        class="inline-flex items-center rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground uppercase"
                    >
                        {{ passkey.authenticator }}
                    </span>
                </div>
                <p class="text-xs text-muted-foreground">
                    Ditambahkan {{ passkey.created_at_diff }}
                    <template v-if="passkey.last_used_at_diff">
                        <span class="mx-1">·</span>
                        Terakhir dipakai {{ passkey.last_used_at_diff }}
                    </template>
                </p>
            </div>
        </div>

        <Dialog>
            <DialogTrigger as-child>
                <Button
                    variant="ghost"
                    size="sm"
                    :aria-label="`Hapus passkey ${passkey.name}`"
                    class="size-10 shrink-0 text-muted-foreground hover:bg-destructive/10 hover:text-destructive sm:size-9"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                </Button>
            </DialogTrigger>

            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus passkey?</DialogTitle>
                    <DialogDescription class="text-pretty">
                        Yakin ingin menghapus passkey "{{ passkey.name }}"? Anda
                        tidak akan dapat menggunakannya lagi untuk masuk ke akun
                        ini.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <DialogClose as-child>
                        <Button
                            variant="outline"
                            class="min-h-11 w-full sm:min-h-10 sm:w-auto"
                        >
                            Batal
                        </Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        :disabled="isDeleting"
                        class="min-h-11 w-full gap-2 sm:min-h-10 sm:w-auto"
                        @click="handleDelete"
                    >
                        <Loader2
                            v-if="isDeleting"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        {{ isDeleting ? 'Menghapus...' : 'Hapus Passkey' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
