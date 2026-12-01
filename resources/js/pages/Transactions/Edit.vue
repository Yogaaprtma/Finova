<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowLeft,
    ArrowLeftRight,
    ArrowRightLeft,
    ArrowUpRight,
    Eye,
    Loader2,
    Save,
} from '@lucide/vue';
import { computed } from 'vue';
import CategoryPicker from '@/components/CategoryPicker.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    formatAccountOptionLabel,
    getTransactionTypeMeta,
} from '@/lib/transactions';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Transaksi', href: '/transactions' },
            { title: 'Edit Transaksi', href: '#' },
        ],
    },
});

const props = defineProps<{
    transaction: {
        id: string;
        type: string;
        amount: number;
        date: string;
        description: string;
        category_id?: string | null;
        account_id?: string | null;
        source_account_id?: string | null;
        destination_account_id?: string | null;
        notes?: string | null;
    };
    accounts: Array<{
        id: string;
        name: string;
        currency?: string;
        current_balance?: number;
    }>;
    categories: any[];
    transactionTypes?: string[];
}>();

const form = useForm({
    type: props.transaction.type,
    amount: props.transaction.amount as number | null,
    date: props.transaction.date,
    description: props.transaction.description || '',
    category_id: props.transaction.category_id || '',
    account_id: props.transaction.account_id || '',
    source_account_id: props.transaction.source_account_id || '',
    destination_account_id: props.transaction.destination_account_id || '',
    notes: props.transaction.notes || '',
});

const typeOptions = [
    {
        value: 'expense',
        label: 'Pengeluaran',
        icon: ArrowDownRight,
        iconClass: 'text-rose-600 dark:text-rose-400',
        activeRing:
            'has-[:checked]:border-rose-500/60 has-[:checked]:bg-rose-500/[0.05] has-[:checked]:ring-1 has-[:checked]:ring-rose-500/50',
    },
    {
        value: 'income',
        label: 'Pemasukan',
        icon: ArrowUpRight,
        iconClass: 'text-emerald-600 dark:text-emerald-400',
        activeRing:
            'has-[:checked]:border-emerald-500/60 has-[:checked]:bg-emerald-500/[0.05] has-[:checked]:ring-1 has-[:checked]:ring-emerald-500/50',
    },
    {
        value: 'transfer',
        label: 'Transfer',
        icon: ArrowRightLeft,
        iconClass: 'text-sky-600 dark:text-sky-400',
        activeRing:
            'has-[:checked]:border-sky-500/60 has-[:checked]:bg-sky-500/[0.05] has-[:checked]:ring-1 has-[:checked]:ring-sky-500/50',
    },
] as const;

const isStandardType = computed(() =>
    ['expense', 'income', 'transfer'].includes(props.transaction.type),
);

const isTransfer = computed(() => form.type === 'transfer');

const currentTypeMeta = computed(() => getTransactionTypeMeta(form.type));

const activeCurrency = computed(() => {
    const targetId = isTransfer.value
        ? form.source_account_id
        : form.account_id;

    return props.accounts.find((a) => a.id === targetId)?.currency || 'IDR';
});

const onTypeChange = (newType: string) => {
    if (form.type !== newType) {
        form.type = newType;
        form.category_id = '';
    }
};

const swapTransferAccounts = () => {
    const prevSource = form.source_account_id;
    form.source_account_id = form.destination_account_id;
    form.destination_account_id = prevSource;
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        account_id: isTransfer.value ? '' : data.account_id,
        category_id: isTransfer.value ? '' : data.category_id,
        source_account_id: isTransfer.value ? data.source_account_id : '',
        destination_account_id: isTransfer.value
            ? data.destination_account_id
            : '',
    })).put(`/transactions/${props.transaction.id}`);
};
</script>

<template>
    <Head :title="`Edit ${transaction.description || 'Transaksi'}`" />

    <div
        class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6 lg:gap-5 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-3">
                <Link
                    :href="`/transactions/${transaction.id}`"
                    aria-label="Kembali ke detail transaksi"
                    class="mt-0.5 inline-flex size-11 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-9"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <h1
                        class="text-2xl font-semibold tracking-tight text-balance"
                    >
                        Edit Transaksi
                    </h1>
                    <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                        Perbarui nominal, rekening, kategori, atau catatan.
                        Saldo rekening akan disesuaikan otomatis.
                    </p>
                </div>
            </div>

            <Link
                :href="`/transactions/${transaction.id}`"
                class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-input bg-background px-3.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9"
            >
                <Eye class="size-4" aria-hidden="true" />
                Lihat Detail
            </Link>
        </div>

        <!-- Error Summary -->
        <div
            v-if="form.hasErrors"
            role="alert"
            class="rounded-xl border border-destructive/40 bg-destructive/10 p-4 text-sm text-destructive"
        >
            <p class="font-semibold">Mohon periksa kesalahan berikut:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-xs">
                <li
                    v-for="(errorMsg, fieldName) in form.errors"
                    :key="fieldName"
                >
                    {{ errorMsg }}
                </li>
            </ul>
        </div>

        <!-- Form Card -->
        <form
            @submit.prevent="submit"
            class="divide-y rounded-xl border bg-card"
        >
            <!-- Section 1: Jenis & Nominal -->
            <div class="space-y-5 p-5 sm:p-6">
                <fieldset v-if="isStandardType">
                    <legend class="mb-2 text-sm font-medium text-foreground">
                        Jenis Transaksi
                    </legend>
                    <div class="grid grid-cols-3 gap-2">
                        <label
                            v-for="opt in typeOptions"
                            :key="opt.value"
                            class="flex min-h-12 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-border bg-background px-2 py-2.5 text-center transition-colors hover:bg-accent/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring/40 sm:min-h-11 sm:flex-row sm:gap-2"
                            :class="opt.activeRing"
                        >
                            <input
                                type="radio"
                                name="edit_transaction_type"
                                :value="opt.value"
                                :checked="form.type === opt.value"
                                class="sr-only"
                                @change="onTypeChange(opt.value)"
                            />
                            <component
                                :is="opt.icon"
                                class="size-4 shrink-0"
                                :class="opt.iconClass"
                                aria-hidden="true"
                            />
                            <span
                                class="text-xs font-semibold text-foreground sm:text-sm"
                            >
                                {{ opt.label }}
                            </span>
                        </label>
                    </div>
                </fieldset>

                <!-- Non-standard type badge -->
                <div
                    v-else
                    class="flex items-center gap-3 rounded-xl border bg-background p-3.5"
                >
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                        :class="currentTypeMeta.badgeClass"
                    >
                        <component
                            :is="currentTypeMeta.icon"
                            class="size-5"
                            aria-hidden="true"
                        />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-foreground">
                            {{ currentTypeMeta.label }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            Tipe transaksi khusus tidak dapat diubah.
                        </p>
                    </div>
                </div>

                <div>
                    <label
                        for="edit-tx-amount"
                        class="mb-2 block text-center text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        Nominal Transaksi
                    </label>
                    <MoneyInput
                        id="edit-tx-amount"
                        v-model="form.amount"
                        :currency="activeCurrency"
                        size="lg"
                        required
                    />
                    <p
                        v-if="form.errors.amount"
                        class="mt-1.5 text-center text-xs text-destructive"
                    >
                        {{ form.errors.amount }}
                    </p>
                </div>
            </div>

            <!-- Section 2: Rincian & Rekening -->
            <div class="space-y-5 p-5 sm:p-6">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label
                            for="edit-tx-description"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Keterangan
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="edit-tx-description"
                            v-model="form.description"
                            type="text"
                            required
                            maxlength="255"
                            :aria-invalid="Boolean(form.errors.description)"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.description"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="edit-tx-date"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Tanggal
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="edit-tx-date"
                            v-model="form.date"
                            type="date"
                            required
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.date"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.date }}
                        </p>
                    </div>
                </div>

                <!-- Single Account -->
                <div v-if="!isTransfer">
                    <label
                        for="edit-tx-account"
                        class="mb-1.5 block text-sm font-medium text-foreground"
                    >
                        Rekening
                        <span class="text-destructive">*</span>
                    </label>
                    <select
                        id="edit-tx-account"
                        v-model="form.account_id"
                        required
                        class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                    >
                        <option value="" disabled>Pilih rekening</option>
                        <option
                            v-for="acc in accounts"
                            :key="acc.id"
                            :value="acc.id"
                        >
                            {{ formatAccountOptionLabel(acc) }}
                        </option>
                    </select>
                    <p
                        v-if="form.errors.account_id"
                        class="mt-1.5 text-xs text-destructive"
                    >
                        {{ form.errors.account_id }}
                    </p>
                </div>

                <!-- Transfer Accounts -->
                <div v-else class="space-y-3">
                    <div
                        class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[1fr_auto_1fr]"
                    >
                        <div>
                            <label
                                for="edit-tx-source"
                                class="mb-1.5 block text-sm font-medium text-foreground"
                            >
                                Dari Rekening (Sumber)
                                <span class="text-destructive">*</span>
                            </label>
                            <select
                                id="edit-tx-source"
                                v-model="form.source_account_id"
                                required
                                class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                            >
                                <option value="" disabled>
                                    Pilih rekening asal
                                </option>
                                <option
                                    v-for="acc in accounts"
                                    :key="acc.id"
                                    :value="acc.id"
                                >
                                    {{ formatAccountOptionLabel(acc) }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.source_account_id"
                                class="mt-1.5 text-xs text-destructive"
                            >
                                {{ form.errors.source_account_id }}
                            </p>
                        </div>

                        <button
                            type="button"
                            aria-label="Tukar rekening asal dan tujuan"
                            @click="swapTransferAccounts"
                            class="inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg border border-input bg-background px-3 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-10 sm:w-10 sm:px-0"
                        >
                            <ArrowLeftRight class="size-4" aria-hidden="true" />
                            <span class="sm:hidden">Tukar Rekening</span>
                        </button>

                        <div>
                            <label
                                for="edit-tx-dest"
                                class="mb-1.5 block text-sm font-medium text-foreground"
                            >
                                Ke Rekening (Tujuan)
                                <span class="text-destructive">*</span>
                            </label>
                            <select
                                id="edit-tx-dest"
                                v-model="form.destination_account_id"
                                required
                                class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                            >
                                <option value="" disabled>
                                    Pilih rekening tujuan
                                </option>
                                <option
                                    v-for="acc in accounts"
                                    :key="acc.id"
                                    :value="acc.id"
                                    :disabled="
                                        acc.id === form.source_account_id
                                    "
                                >
                                    {{ formatAccountOptionLabel(acc) }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.destination_account_id"
                                class="mt-1.5 text-xs text-destructive"
                            >
                                {{ form.errors.destination_account_id }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Category Picker -->
                <div v-if="!isTransfer && isStandardType" class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-medium text-foreground">
                            Kategori
                            <span
                                class="ml-1 text-xs font-normal text-muted-foreground"
                            >
                                (Opsional)
                            </span>
                        </span>
                        <Link
                            href="/categories"
                            class="text-xs font-medium text-muted-foreground transition-colors hover:text-primary"
                        >
                            Kelola kategori
                        </Link>
                    </div>
                    <CategoryPicker
                        v-model="form.category_id"
                        :categories="categories"
                        :type="form.type"
                    />
                    <p
                        v-if="form.errors.category_id"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.category_id }}
                    </p>
                </div>
            </div>

            <!-- Section 3: Catatan -->
            <div class="space-y-4 p-5 sm:p-6">
                <div>
                    <label
                        for="edit-tx-notes"
                        class="mb-1.5 flex items-center justify-between text-sm font-medium text-foreground"
                    >
                        <span>Catatan Tambahan</span>
                        <span class="text-xs font-normal text-muted-foreground">
                            Opsional
                        </span>
                    </label>
                    <textarea
                        id="edit-tx-notes"
                        v-model="form.notes"
                        rows="3"
                        placeholder="Tambahkan keterangan atau catatan tambahan..."
                        class="w-full rounded-lg border border-input bg-background px-3.5 py-2.5 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:text-sm"
                    ></textarea>
                    <p
                        v-if="form.errors.notes"
                        class="mt-1.5 text-xs text-destructive"
                    >
                        {{ form.errors.notes }}
                    </p>
                </div>
            </div>

            <!-- Footer Actions -->
            <div
                class="flex flex-col-reverse gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6"
            >
                <Link
                    :href="`/transactions/${transaction.id}`"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 sm:min-h-10"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Save v-else class="size-4" aria-hidden="true" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                </button>
            </div>
        </form>
    </div>
</template>
