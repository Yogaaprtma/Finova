<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Loader2, Save } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import { RECEIVABLE_TYPE_META } from '@/lib/receivables';
import type { ReceivableType } from '@/lib/receivables';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Piutang & Patungan', href: '/receivables' },
            { title: 'Catat Piutang', href: '/receivables/create' },
        ],
    },
});

const typeOptions = Object.entries(RECEIVABLE_TYPE_META) as Array<
    [ReceivableType, { label: string; description: string }]
>;

const form = useForm({
    debtor_name: '',
    debtor_phone: '',
    title: '',
    type: 'split_bill' as ReceivableType,
    total_amount: null as number | null,
    paid_amount: 0 as number | null,
    due_date: '',
    notes: '',
});

const submit = () => {
    form.post('/receivables');
};
</script>

<template>
    <Head title="Catat Piutang & Patungan" />

    <div
        class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <div class="flex items-start gap-3">
            <Link
                href="/receivables"
                aria-label="Kembali ke daftar piutang"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Catat Piutang &amp; Patungan
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Simpan detail tagihan teman, pinjaman, atau reimburse agar
                    mudah ditagih dan dipantau.
                </p>
            </div>
        </div>

        <form
            class="overflow-hidden rounded-xl border bg-card"
            @submit.prevent="submit"
        >
            <div class="space-y-5 p-4 sm:p-6">
                <!-- Type Radio Cards -->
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

                <!-- Debtor Name & Phone -->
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
                            placeholder="Mis. Budi Santoso"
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
                            placeholder="081234567890"
                            class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                        />
                        <InputError :message="form.errors.debtor_phone" />
                    </div>
                </div>

                <!-- Title -->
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
                        placeholder="Mis. Patungan makan malam, Tiket konser, atau Talangan kantor"
                        class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                    />
                    <InputError :message="form.errors.title" />
                </div>

                <!-- Amounts -->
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
                            placeholder="0"
                        />
                        <InputError :message="form.errors.total_amount" />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="paid_amount"
                            class="text-sm font-medium text-foreground"
                        >
                            Sudah Dibayar (Opsional)
                        </label>
                        <MoneyInput
                            id="paid_amount"
                            v-model="form.paid_amount"
                            placeholder="0"
                        />
                        <InputError :message="form.errors.paid_amount" />
                    </div>
                </div>

                <!-- Due Date -->
                <div class="space-y-1.5">
                    <label
                        for="due_date"
                        class="text-sm font-medium text-foreground"
                    >
                        Tanggal Jatuh Tempo (Opsional)
                    </label>
                    <input
                        id="due_date"
                        v-model="form.due_date"
                        type="date"
                        class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                    />
                    <InputError :message="form.errors.due_date" />
                </div>

                <!-- Notes -->
                <div class="space-y-1.5">
                    <label
                        for="notes"
                        class="text-sm font-medium text-foreground"
                    >
                        Catatan Tambahan (Opsional)
                    </label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        placeholder="Mis. Nomor rekening tujuan atau rincian item patungan"
                        class="flex w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:text-sm"
                    />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <div
                class="flex flex-col-reverse gap-2 border-t bg-muted/20 px-4 py-3.5 sm:flex-row sm:justify-end sm:px-6"
            >
                <Link
                    href="/receivables"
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
                    Simpan Piutang
                </button>
            </div>
        </form>
    </div>
</template>
