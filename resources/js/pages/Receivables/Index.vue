<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Calendar,
    Check,
    CheckCircle2,
    Copy,
    HandCoins,
    Loader2,
    MessageCircle,
    Plus,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    buildWhatsappReminderText,
    buildWhatsappUrl,
    formatReceivableDate,
    RECEIVABLE_STATUS_META,
    RECEIVABLE_TYPE_META,
} from '@/lib/receivables';
import type {
    ReceivableItem,
    ReceivableStatus,
    ReceivableSummary,
} from '@/lib/receivables';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Piutang & Patungan', href: '/receivables' }],
    },
});

const props = defineProps<{
    receivables: ReceivableItem[];
    summary: ReceivableSummary;
    accounts: Array<{
        id: string;
        name: string;
        type: string;
    }>;
}>();

const activeTab = ref<'all' | ReceivableStatus>('all');
const payTarget = ref<ReceivableItem | null>(null);
const copiedId = ref<string | null>(null);

const tabs = computed(() => [
    { id: 'all' as const, label: 'Semua', count: props.receivables.length },
    {
        id: 'open' as const,
        label: 'Belum Lunas',
        count: props.receivables.filter((r) => r.status === 'open').length,
    },
    {
        id: 'partial' as const,
        label: 'Sebagian',
        count: props.receivables.filter((r) => r.status === 'partial').length,
    },
    {
        id: 'paid' as const,
        label: 'Lunas',
        count: props.receivables.filter((r) => r.status === 'paid').length,
    },
]);

const filteredItems = computed(() => {
    if (activeTab.value === 'all') {
        return props.receivables;
    }

    return props.receivables.filter((r) => r.status === activeTab.value);
});

const payForm = useForm({
    amount: null as number | null,
    account_id: '',
    date: new Date().toISOString().slice(0, 10),
    notes: '',
});

const openPayModal = (item: ReceivableItem) => {
    payTarget.value = item;
    payForm.reset();
    payForm.clearErrors();
    payForm.amount = item.remaining_amount;
    payForm.date = new Date().toISOString().slice(0, 10);
};

const closePayModal = () => {
    payTarget.value = null;
};

const submitPayment = () => {
    if (!payTarget.value) {
        return;
    }

    payForm.post(`/receivables/${payTarget.value.id}/pay`, {
        preserveScroll: true,
        onSuccess: () => {
            closePayModal();
        },
    });
};

const copyReminder = async (item: ReceivableItem) => {
    try {
        await navigator.clipboard.writeText(buildWhatsappReminderText(item));
        copiedId.value = item.id;
        setTimeout(() => {
            if (copiedId.value === item.id) {
                copiedId.value = null;
            }
        }, 2000);
    } catch {
        // Clipboard unavailable
    }
};
</script>

<template>
    <Head title="Piutang & Patungan" />

    <div
        class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Piutang &amp; Patungan
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Catat uang talangan, patungan makan, dan pinjaman ke teman
                    agar tidak pernah terlupa.
                </p>
            </div>
            <Link
                href="/receivables/create"
                class="finova-pressable inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-xs transition-colors hover:bg-primary/90 sm:min-h-10"
            >
                <Plus class="size-4" aria-hidden="true" />
                Catat Piutang
            </Link>
        </div>

        <!-- Hairline 4-Metric Summary Strip -->
        <section
            aria-label="Ringkasan piutang"
            class="grid grid-cols-2 divide-y overflow-hidden rounded-xl border bg-card sm:grid-cols-4 sm:divide-x sm:divide-y-0"
        >
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Belum Kembali
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight text-foreground tabular-nums sm:text-xl"
                >
                    <MoneyDisplay :amount="summary.total_outstanding" />
                </p>
            </div>
            <div class="border-l p-4 sm:border-l-0 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Sudah Diterima
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-xl dark:text-emerald-400"
                >
                    <MoneyDisplay :amount="summary.total_paid" />
                </p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Tagihan Aktif
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight text-foreground tabular-nums sm:text-xl"
                >
                    {{ summary.open_count }}
                    <span class="text-xs font-normal text-muted-foreground">
                        / {{ receivables.length }} catatan
                    </span>
                </p>
            </div>
            <div class="border-l p-4 sm:border-l-0 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Lewat Jatuh Tempo
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight tabular-nums sm:text-xl"
                    :class="
                        summary.overdue_count > 0
                            ? 'text-destructive'
                            : 'text-foreground'
                    "
                >
                    {{ summary.overdue_count }}
                    <span class="text-xs font-normal text-muted-foreground">
                        tagihan
                    </span>
                </p>
            </div>
        </section>

        <!-- Filter Tabs -->
        <div
            class="finova-scroll-fade flex items-center gap-1.5 border-b pb-3"
            role="tablist"
            aria-label="Filter status piutang"
        >
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                role="tab"
                :aria-selected="activeTab === tab.id"
                class="inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm font-medium transition-colors"
                :class="
                    activeTab === tab.id
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                "
                @click="activeTab = tab.id"
            >
                <span>{{ tab.label }}</span>
                <span
                    class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums"
                    :class="
                        activeTab === tab.id
                            ? 'bg-primary-foreground/20 text-primary-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    {{ tab.count }}
                </span>
            </button>
        </div>

        <!-- Empty State -->
        <div
            v-if="filteredItems.length === 0"
            class="finova-panel-in flex flex-col items-center justify-center rounded-xl border bg-card px-6 py-14 text-center"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-muted text-muted-foreground"
            >
                <HandCoins class="size-6" aria-hidden="true" />
            </div>
            <h2 class="mt-4 text-base font-semibold text-foreground">
                {{
                    receivables.length === 0
                        ? 'Belum ada catatan piutang atau patungan'
                        : 'Tidak ada piutang di kategori ini'
                }}
            </h2>
            <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                {{
                    receivables.length === 0
                        ? 'Mulai catat tagihan teman, talangan kantor, atau patungan agar arus kas pribadi tetap akurat.'
                        : 'Pilih tab status lain atau tambahkan catatan piutang baru.'
                }}
            </p>
            <Link
                v-if="receivables.length === 0"
                href="/receivables/create"
                class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 sm:min-h-10"
            >
                <Plus class="size-4" aria-hidden="true" />
                Catat Piutang Pertama
            </Link>
        </div>

        <!-- Receivables Grid -->
        <div
            v-else
            :key="activeTab"
            class="finova-panel-in grid grid-cols-1 gap-4 md:grid-cols-2"
        >
            <article
                v-for="item in filteredItems"
                :key="item.id"
                class="flex flex-col justify-between rounded-xl border bg-card p-5 transition-colors hover:border-foreground/20"
            >
                <div>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-medium"
                                    :class="
                                        RECEIVABLE_STATUS_META[item.status]
                                            .className
                                    "
                                >
                                    {{
                                        RECEIVABLE_STATUS_META[item.status]
                                            .label
                                    }}
                                </span>
                                <span
                                    class="text-xs font-medium text-muted-foreground"
                                >
                                    {{ RECEIVABLE_TYPE_META[item.type].label }}
                                </span>
                                <span
                                    v-if="item.is_overdue"
                                    class="inline-flex items-center gap-1 rounded-md bg-destructive/10 px-2 py-0.5 text-[11px] font-medium text-destructive"
                                >
                                    <AlertCircle
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    Terlambat
                                </span>
                            </div>

                            <h2
                                class="mt-2 truncate text-base font-semibold text-foreground"
                            >
                                {{ item.debtor_name }}
                            </h2>
                            <p class="truncate text-sm text-muted-foreground">
                                {{ item.title }}
                            </p>
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="text-[11px] text-muted-foreground">
                                {{
                                    item.status === 'paid'
                                        ? 'Total Lunas'
                                        : 'Sisa Tagihan'
                                }}
                            </p>
                            <p
                                class="mt-0.5 text-base font-semibold tabular-nums"
                                :class="
                                    item.status === 'paid'
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-foreground'
                                "
                            >
                                <MoneyDisplay
                                    :amount="
                                        item.status === 'paid'
                                            ? item.total_amount
                                            : item.remaining_amount
                                    "
                                />
                            </p>
                        </div>
                    </div>

                    <!-- Progress -->
                    <div class="mt-4">
                        <div
                            class="mb-1.5 flex items-center justify-between text-xs text-muted-foreground tabular-nums"
                        >
                            <span>
                                Terbayar
                                <MoneyDisplay :amount="item.paid_amount" /> dari
                                <MoneyDisplay :amount="item.total_amount" />
                            </span>
                            <span class="font-medium text-foreground">
                                {{ item.progress_percentage }}%
                            </span>
                        </div>
                        <progress
                            class="finova-progress block h-2 w-full"
                            :style="{
                                '--progress-fill':
                                    item.status === 'paid'
                                        ? '#10b981'
                                        : 'var(--primary)',
                            }"
                            :value="item.paid_amount"
                            :max="item.total_amount"
                            :aria-label="`Progres pembayaran ${item.debtor_name}`"
                        />
                    </div>

                    <div
                        class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted-foreground"
                    >
                        <span class="inline-flex items-center gap-1.5">
                            <Calendar class="size-3.5" aria-hidden="true" />
                            {{ formatReceivableDate(item.due_date) }}
                        </span>
                        <span v-if="item.payments_count > 0">
                            {{ item.payments_count }} kali pembayaran
                        </span>
                    </div>
                </div>

                <!-- Actions -->
                <div
                    class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t pt-3.5"
                >
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-if="item.status !== 'paid'"
                            type="button"
                            class="finova-pressable inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                            @click="openPayModal(item)"
                        >
                            <CheckCircle2 class="size-3.5" aria-hidden="true" />
                            Catat Bayar
                        </button>

                        <a
                            v-if="item.status !== 'paid'"
                            :href="buildWhatsappUrl(item)"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border bg-card px-2.5 py-1.5 text-xs font-medium text-foreground transition-colors hover:bg-accent"
                            title="Kirim pengingat lewat WhatsApp"
                        >
                            <MessageCircle
                                class="size-3.5 text-emerald-600 dark:text-emerald-400"
                                aria-hidden="true"
                            />
                            WhatsApp
                        </a>

                        <button
                            v-if="item.status !== 'paid'"
                            type="button"
                            class="inline-flex min-h-10 items-center gap-1 rounded-lg border bg-card px-2.5 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                            :aria-label="`Salin pesan pengingat untuk ${item.debtor_name}`"
                            @click="copyReminder(item)"
                        >
                            <Check
                                v-if="copiedId === item.id"
                                class="size-3.5 text-emerald-600"
                                aria-hidden="true"
                            />
                            <Copy v-else class="size-3.5" aria-hidden="true" />
                            <span>{{
                                copiedId === item.id ? 'Tersalin' : 'Salin'
                            }}</span>
                        </button>
                    </div>

                    <Link
                        :href="`/receivables/${item.id}`"
                        class="inline-flex min-h-10 items-center gap-1 rounded-lg px-2 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
                    >
                        Detail
                        <ArrowRight class="size-3.5" aria-hidden="true" />
                    </Link>
                </div>
            </article>
        </div>

        <!-- Record Payment Modal -->
        <Dialog
            :open="payTarget !== null"
            @update:open="(open) => !open && closePayModal()"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Catat Pembayaran Piutang</DialogTitle>
                    <DialogDescription v-if="payTarget">
                        Terima pembayaran dari
                        <strong>{{ payTarget.debtor_name }}</strong> untuk
                        {{ payTarget.title }}. Sisa tagihan:
                        <MoneyDisplay
                            :amount="payTarget.remaining_amount"
                            disable-mask
                        />.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4 py-2" @submit.prevent="submitPayment">
                    <div class="space-y-1.5">
                        <label
                            for="pay-amount"
                            class="text-sm font-medium text-foreground"
                        >
                            Nominal Diterima
                        </label>
                        <MoneyInput
                            id="pay-amount"
                            v-model="payForm.amount"
                            required
                            placeholder="0"
                        />
                        <div
                            v-if="payTarget"
                            class="flex flex-wrap gap-1.5 pt-1"
                        >
                            <button
                                type="button"
                                class="rounded-md border px-2 py-1 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                                @click="
                                    payForm.amount = payTarget.remaining_amount
                                "
                            >
                                Lunasi Semua
                            </button>
                            <button
                                v-if="payTarget.remaining_amount >= 2000"
                                type="button"
                                class="rounded-md border px-2 py-1 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                                @click="
                                    payForm.amount = Math.round(
                                        payTarget.remaining_amount / 2,
                                    )
                                "
                            >
                                Bayar 50%
                            </button>
                        </div>
                        <InputError :message="payForm.errors.amount" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label
                                for="pay-date"
                                class="text-sm font-medium text-foreground"
                            >
                                Tanggal Terima
                            </label>
                            <input
                                id="pay-date"
                                v-model="payForm.date"
                                type="date"
                                class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                            />
                            <InputError :message="payForm.errors.date" />
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="pay-account"
                                class="flex items-center gap-1.5 text-sm font-medium text-foreground"
                            >
                                <Wallet
                                    class="size-3.5 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                Rekening (Opsional)
                            </label>
                            <select
                                id="pay-account"
                                v-model="payForm.account_id"
                                class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                            >
                                <option value="">Tanpa rekening</option>
                                <option
                                    v-for="acc in accounts"
                                    :key="acc.id"
                                    :value="acc.id"
                                >
                                    {{ acc.name }}
                                </option>
                            </select>
                            <InputError :message="payForm.errors.account_id" />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="pay-notes"
                            class="text-sm font-medium text-foreground"
                        >
                            Catatan (Opsional)
                        </label>
                        <input
                            id="pay-notes"
                            v-model="payForm.notes"
                            type="text"
                            placeholder="Mis. Transfer BCA atau tunai"
                            class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                        />
                        <InputError :message="payForm.errors.notes" />
                    </div>

                    <DialogFooter>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border bg-card px-4 py-2 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                            @click="closePayModal"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="payForm.processing"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10"
                        >
                            <Loader2
                                v-if="payForm.processing"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            Simpan Pembayaran
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
