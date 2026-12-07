<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Loader2, Save, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { RECEIVABLE_TYPE_META } from '@/lib/receivables';
import type { ReceivableItem, ReceivableType } from '@/lib/receivables';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Piutang & Patungan', href: '/receivables' },
            { title: 'Edit Piutang', href: '#' },
        ],
    },
});

const props = defineProps<{
    receivable: ReceivableItem;
}>();

const typeOptions = Object.entries(RECEIVABLE_TYPE_META) as Array<
    [ReceivableType, { label: string; description: string }]
>;

const form = useForm({
    debtor_name: props.receivable.debtor_name,
    debtor_phone: props.receivable.debtor_phone ?? '',
    title: props.receivable.title,
    type: props.receivable.type,
    total_amount: props.receivable.total_amount as number | null,
    due_date: props.receivable.due_date ?? '',
    notes: props.receivable.notes ?? '',
});

const confirmDeleteOpen = ref(false);
const isDeleting = ref(false);

const submit = () => {
    form.put(`/receivables/${props.receivable.id}`);
};

const handleDelete = () => {
    isDeleting.value = true;
    router.delete(`/receivables/${props.receivable.id}`, {
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Edit Piutang — ${receivable.debtor_name}`" />

    <div
        class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <Link
                    :href="`/receivables/${receivable.id}`"
                    aria-label="Kembali ke detail piutang"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <h1
                        class="text-2xl font-semibold tracking-tight text-balance"
                    >
                        Edit Piutang
                    </h1>
                    <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                        Perbarui informasi tagihan atas nama
                        {{ receivable.debtor_name }}.
                    </p>
                </div>
            </div>

            <button
                type="button"
                class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-lg border border-destructive/30 px-3 py-2 text-xs font-medium text-destructive transition-colors hover:bg-destructive/10"
                @click="confirmDeleteOpen = true"
            >
                <Trash2 class="size-3.5" aria-hidden="true" />
                Hapus
            </button>
        </div>

        <form
            class="overflow-hidden rounded-xl border bg-card"
            @submit.prevent="submit"
        >
            <div class="space-y-5 p-4 sm:p-6">
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium text-foreground">
                        Jenis Catatan
                    </legend>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <label
                            v-for="[value, meta] in typeOptions"
                            :key="value"
                            class="finova-choice-card flex cursor-pointer items-start gap-3 rounded-xl border bg-card p-3.5"
                        >
                            <input
                                v-model="form.type"
                                type="radio"
                                name="type"
                                :value="value"
                                class="mt-0.5 accent-primary"
                            />
                            <span class="min-w-0">
                                <span
                                    class="block text-sm font-medium text-foreground"
                                >
                                    {{ meta.label }}
                                </span>
                                <span
                                    class="mt-0.5 block text-xs text-muted-foreground"
                                >
                                    {{ meta.description }}
                                </span>
                            </span>
                        </label>
                    </div>
                    <InputError :message="form.errors.type" />
                </fieldset>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label
                            for="debtor_name"
                            class="text-sm font-medium text-foreground"
                        >
                            Nama Pihak / Teman
                        </label>
                        <input
                            id="debtor_name"
                            v-model="form.debtor_name"
                            type="text"
                            required
                            class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                        />
                        <InputError :message="form.errors.debtor_name" />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="debtor_phone"
                            class="text-sm font-medium text-foreground"
                        >
                            Nomor WhatsApp (Opsional)
                        </label>
                        <input
                            id="debtor_phone"
                            v-model="form.debtor_phone"
                            type="tel"
                            inputmode="tel"
                            class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                        />
                        <InputError :message="form.errors.debtor_phone" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label
                        for="title"
                        class="text-sm font-medium text-foreground"
                    >
                        Keterangan / Keperluan
                    </label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        required
                        class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label
                            for="total_amount"
                            class="text-sm font-medium text-foreground"
                        >
                            Total Tagihan
                        </label>
                        <MoneyInput
                            id="total_amount"
                            v-model="form.total_amount"
                            required
                        />
                        <InputError :message="form.errors.total_amount" />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="due_date"
                            class="text-sm font-medium text-foreground"
                        >
                            Tanggal Jatuh Tempo
                        </label>
                        <input
                            id="due_date"
                            v-model="form.due_date"
                            type="date"
                            class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                        />
                        <InputError :message="form.errors.due_date" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label
                        for="notes"
                        class="text-sm font-medium text-foreground"
                    >
                        Catatan Tambahan
                    </label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        class="flex w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:text-sm"
                    />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-2 border-t bg-muted/20 px-4 py-3.5 sm:flex-row sm:justify-end sm:px-6"
            >
                <Link
                    :href="`/receivables/${receivable.id}`"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border bg-card px-4 py-2 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="finova-pressable inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Save v-else class="size-4" aria-hidden="true" />
                    Simpan Perubahan
                </button>
            </div>
        </form>

        <!-- Confirm Delete Dialog -->
        <Dialog v-model:open="confirmDeleteOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Catatan Piutang?</DialogTitle>
                    <DialogDescription>
                        Catatan piutang
                        <strong>{{ receivable.debtor_name }}</strong> ({{
                            receivable.title
                        }}) beserta riwayat pembayarannya akan dihapus dari
                        daftar aktif.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border bg-card px-4 py-2 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                        @click="confirmDeleteOpen = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-destructive px-4 py-2 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-50 sm:min-h-10"
                        @click="handleDelete"
                    >
                        <Loader2
                            v-if="isDeleting"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        Ya, Hapus
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
