<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Calendar,
    Check,
    ChevronDown,
    Copy,
    FileText,
    Hash,
    Landmark,
    Loader2,
    Pencil,
    Sparkles,
    Tag,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    formatTransactionDate,
    getCategoryTintStyle,
    getSignedTransactionAmount,
    getTransactionSourceLabel,
    getTransactionTypeMeta,
} from '@/lib/transactions';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Transaksi', href: '/transactions' },
            { title: 'Detail Transaksi', href: '#' },
        ],
    },
});

const props = defineProps<{
    transaction: any;
}>();

const showDeleteModal = ref(false);
const isDeleting = ref(false);
const copiedId = ref(false);

const typeMeta = computed(() => getTransactionTypeMeta(props.transaction.type));
const isTransfer = computed(() => props.transaction.type === 'transfer');

const displayAmount = computed(() =>
    getSignedTransactionAmount(props.transaction),
);

const shouldShowSign = computed(() => typeMeta.value.sign !== 0);

const sourceAccount = computed(() => {
    const entries = props.transaction.entries ?? [];

    if (isTransfer.value) {
        return entries.find((e: any) => e.entry_type === 'debit')?.account;
    }

    return entries.find((e: any) => e.account_id !== null)?.account;
});

const destAccount = computed(() => {
    if (!isTransfer.value) {
        return null;
    }

    const entries = props.transaction.entries ?? [];

    return entries.find((e: any) => e.entry_type === 'credit')?.account;
});

const copyReferenceId = async () => {
    if (typeof navigator === 'undefined' || !navigator.clipboard) {
        return;
    }

    try {
        await navigator.clipboard.writeText(String(props.transaction.id));
        copiedId.value = true;
        setTimeout(() => {
            copiedId.value = false;
        }, 2000);
    } catch {
        // Ignore clipboard denial
    }
};

const executeDelete = () => {
    isDeleting.value = true;
    router.delete(`/transactions/${props.transaction.id}`, {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head :title="transaction.description || 'Detail Transaksi'" />

    <div
        class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header & Actions -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    href="/transactions"
                    aria-label="Kembali ke daftar transaksi"
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-9"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <h1
                        class="text-2xl font-semibold tracking-tight text-balance"
                    >
                        Detail Transaksi
                    </h1>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ formatTransactionDate(transaction.date) }}
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <Link
                    :href="`/transactions/${transaction.id}/edit`"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-input bg-card px-3.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                    Edit
                </Link>
                <button
                    type="button"
                    @click="showDeleteModal = true"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-card px-3.5 text-sm font-medium text-rose-600 transition-colors hover:bg-rose-50 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    Hapus
                </button>
            </div>
        </div>

        <!-- Receipt Detail Card -->
        <article class="@container overflow-hidden rounded-xl border bg-card">
            <!-- Hero Amount & Title -->
            <div class="p-5 sm:p-7">
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium"
                        :class="typeMeta.badgeClass"
                    >
                        <component
                            :is="typeMeta.icon"
                            class="size-3.5"
                            aria-hidden="true"
                        />
                        {{ typeMeta.label }}
                    </span>

                    <span
                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                    >
                        <Sparkles
                            v-if="transaction.source === 'ai_web'"
                            class="size-3"
                            aria-hidden="true"
                        />
                        {{ getTransactionSourceLabel(transaction.source) }}
                    </span>
                </div>

                <p
                    class="mt-4 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl"
                    :class="typeMeta.amountClass"
                >
                    <MoneyDisplay
                        :amount="displayAmount"
                        :currency="transaction.currency || 'IDR'"
                        :show-sign="shouldShowSign"
                    />
                </p>

                <h2
                    class="mt-2 text-base font-semibold text-balance break-words text-foreground sm:text-lg"
                >
                    {{ transaction.description || 'Tanpa Keterangan' }}
                </h2>
            </div>

            <!-- Metadata List -->
            <dl class="divide-y border-t">
                <!-- Tanggal -->
                <div
                    class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:items-center sm:px-6"
                >
                    <dt
                        class="flex items-center gap-2 text-xs font-medium text-muted-foreground sm:text-sm"
                    >
                        <Calendar class="size-4 shrink-0" aria-hidden="true" />
                        Tanggal
                    </dt>
                    <dd
                        class="text-sm font-medium text-foreground sm:col-span-2"
                    >
                        {{ formatTransactionDate(transaction.date) }}
                    </dd>
                </div>

                <!-- Kategori -->
                <div
                    v-if="!isTransfer"
                    class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:items-center sm:px-6"
                >
                    <dt
                        class="flex items-center gap-2 text-xs font-medium text-muted-foreground sm:text-sm"
                    >
                        <Tag class="size-4 shrink-0" aria-hidden="true" />
                        Kategori
                    </dt>
                    <dd
                        class="flex items-center gap-2.5 text-sm font-medium text-foreground sm:col-span-2"
                    >
                        <template v-if="transaction.category">
                            <span
                                class="flex size-7 shrink-0 items-center justify-center rounded-lg"
                                :style="
                                    getCategoryTintStyle(
                                        transaction.category.color,
                                    )
                                "
                                aria-hidden="true"
                            >
                                <CategoryIcon
                                    :icon="transaction.category.icon"
                                    class-name="size-4"
                                />
                            </span>
                            <span>{{ transaction.category.name }}</span>
                        </template>
                        <span v-else class="text-muted-foreground">
                            Tanpa kategori
                        </span>
                    </dd>
                </div>

                <!-- Source / Main Account -->
                <div
                    class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:items-center sm:px-6"
                >
                    <dt
                        class="flex items-center gap-2 text-xs font-medium text-muted-foreground sm:text-sm"
                    >
                        <Landmark class="size-4 shrink-0" aria-hidden="true" />
                        {{ isTransfer ? 'Dari Rekening' : 'Rekening' }}
                    </dt>
                    <dd
                        class="text-sm font-medium text-foreground sm:col-span-2"
                    >
                        <Link
                            v-if="sourceAccount?.id"
                            :href="`/accounts/${sourceAccount.id}`"
                            class="text-primary hover:underline"
                        >
                            {{ sourceAccount.name }}
                        </Link>
                        <span v-else class="text-muted-foreground">
                            Tidak diketahui
                        </span>
                    </dd>
                </div>

                <!-- Destination Account (Transfer) -->
                <div
                    v-if="isTransfer"
                    class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:items-center sm:px-6"
                >
                    <dt
                        class="flex items-center gap-2 text-xs font-medium text-muted-foreground sm:text-sm"
                    >
                        <Landmark class="size-4 shrink-0" aria-hidden="true" />
                        Ke Rekening
                    </dt>
                    <dd
                        class="text-sm font-medium text-foreground sm:col-span-2"
                    >
                        <Link
                            v-if="destAccount?.id"
                            :href="`/accounts/${destAccount.id}`"
                            class="text-primary hover:underline"
                        >
                            {{ destAccount.name }}
                        </Link>
                        <span v-else class="text-muted-foreground">
                            Tidak diketahui
                        </span>
                    </dd>
                </div>

                <!-- Notes -->
                <div
                    v-if="transaction.notes"
                    class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:items-start sm:px-6"
                >
                    <dt
                        class="flex items-center gap-2 text-xs font-medium text-muted-foreground sm:text-sm"
                    >
                        <FileText class="size-4 shrink-0" aria-hidden="true" />
                        Catatan
                    </dt>
                    <dd
                        class="text-sm leading-relaxed text-pretty whitespace-pre-wrap text-foreground sm:col-span-2"
                    >
                        {{ transaction.notes }}
                    </dd>
                </div>

                <!-- Reference ID -->
                <div
                    class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-3 sm:items-center sm:px-6"
                >
                    <dt
                        class="flex items-center gap-2 text-xs font-medium text-muted-foreground sm:text-sm"
                    >
                        <Hash class="size-4 shrink-0" aria-hidden="true" />
                        ID Referensi
                    </dt>
                    <dd class="flex flex-wrap items-center gap-2 sm:col-span-2">
                        <code
                            class="font-mono text-xs break-all text-muted-foreground"
                        >
                            {{ transaction.id }}
                        </code>
                        <button
                            type="button"
                            @click="copyReferenceId"
                            :aria-label="
                                copiedId
                                    ? 'ID referensi disalin'
                                    : 'Salin ID referensi'
                            "
                            class="inline-flex min-h-8 items-center gap-1 rounded-md border px-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                        >
                            <Check
                                v-if="copiedId"
                                class="size-3.5 text-emerald-600"
                                aria-hidden="true"
                            />
                            <Copy v-else class="size-3.5" aria-hidden="true" />
                            {{ copiedId ? 'Tersalin' : 'Salin' }}
                        </button>
                    </dd>
                </div>
            </dl>

            <!-- Collapsible Double-Entry Ledger Details -->
            <details
                v-if="transaction.entries && transaction.entries.length > 0"
                class="group border-t"
            >
                <summary
                    class="flex min-h-11 cursor-pointer list-none items-center justify-between px-5 py-3 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted/30 hover:text-foreground sm:px-6 [&::-webkit-details-marker]:hidden"
                >
                    <span>
                        Rincian Jurnal Pembukuan ({{
                            transaction.entries.length
                        }}
                        entri)
                    </span>
                    <ChevronDown
                        class="size-4 transition-transform group-open:rotate-180"
                        aria-hidden="true"
                    />
                </summary>
                <div class="divide-y border-t bg-background/60">
                    <div
                        v-for="entry in transaction.entries"
                        :key="entry.id"
                        class="flex items-center justify-between gap-3 px-5 py-3 text-xs sm:px-6"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <span
                                class="inline-flex shrink-0 rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                :class="
                                    entry.entry_type === 'credit'
                                        ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                        : 'bg-rose-500/10 text-rose-700 dark:text-rose-400'
                                "
                            >
                                {{
                                    entry.entry_type === 'credit'
                                        ? 'Kredit'
                                        : 'Debit'
                                }}
                            </span>
                            <span class="truncate font-medium text-foreground">
                                {{
                                    entry.account?.name ||
                                    'Akun Lawan (Virtual)'
                                }}
                            </span>
                        </div>
                        <span class="shrink-0 font-semibold tabular-nums">
                            <MoneyDisplay
                                :amount="entry.amount"
                                :currency="transaction.currency || 'IDR'"
                            />
                        </span>
                    </div>
                </div>
            </details>
        </article>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="showDeleteModal">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Transaksi Ini?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus
                        <strong>
                            "{{ transaction.description || 'transaksi ini' }}"
                        </strong>
                        ? Saldo pada semua rekening yang terpengaruh akan
                        otomatis dikembalikan seperti semula.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        @click="showDeleteModal = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-9"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        @click="executeDelete"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-destructive px-4 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-50 sm:min-h-9"
                    >
                        <Loader2
                            v-if="isDeleting"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        {{ isDeleting ? 'Menghapus...' : 'Ya, Hapus' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
