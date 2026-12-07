<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowLeft,
    Calendar,
    Check,
    CheckCircle2,
    Copy,
    Loader2,
    MessageCircle,
    Pencil,
    Phone,
    Wallet,
} from '@lucide/vue';
import { ref } from 'vue';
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
import type { ReceivableItem, ReceivablePaymentItem } from '@/lib/receivables';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Piutang & Patungan', href: '/receivables' },
            { title: 'Detail Piutang', href: '#' },
        ],
    },
});

const props = defineProps<{
    receivable: ReceivableItem;
    payments: ReceivablePaymentItem[];
    accounts: Array<{ id: string; name: string; type: string }>;
}>();

const payModalOpen = ref(false);
const copied = ref(false);

const payForm = useForm({
    amount: props.receivable.remaining_amount as number | null,
    account_id: '',
    date: new Date().toISOString().slice(0, 10),
    notes: '',
});

const openPayModal = () => {
    payForm.reset();
    payForm.clearErrors();
    payForm.amount = props.receivable.remaining_amount;
    payForm.date = new Date().toISOString().slice(0, 10);
    payModalOpen.value = true;
};

const submitPayment = () => {
    payForm.post(`/receivables/${props.receivable.id}/pay`, {
        preserveScroll: true,
        onSuccess: () => {
            payModalOpen.value = false;
        },
    });
};

const copyReminder = async () => {
    try {
        await navigator.clipboard.writeText(
            buildWhatsappReminderText(props.receivable),
        );
        copied.value = true;
        setTimeout(() => {
            copied.value = false;
        }, 2000);
    } catch {
        // Ignore clipboard errors
    }
};
</script>

<template>
    <Head :title="`Piutang — ${receivable.debtor_name}`" />

    <div
        class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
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
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-medium"
                            :class="
                                RECEIVABLE_STATUS_META[receivable.status]
                                    .className
                            "
                        >
                            {{
                                RECEIVABLE_STATUS_META[receivable.status].label
                            }}
                        </span>
                        <span class="text-xs font-medium text-muted-foreground">
                            {{ RECEIVABLE_TYPE_META[receivable.type].label }}
                        </span>
                        <span
                            v-if="receivable.is_overdue"
                            class="inline-flex items-center gap-1 rounded-md bg-destructive/10 px-2 py-0.5 text-[11px] font-medium text-destructive"
                        >
                            <AlertCircle class="size-3" aria-hidden="true" />
                            Terlambat
                        </span>
                    </div>
                    <h1
                        class="mt-1.5 text-2xl font-semibold tracking-tight text-balance"
                    >
                        {{ receivable.debtor_name }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ receivable.title }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link
                    :href="`/receivables/${receivable.id}/edit`"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border bg-card px-3.5 py-2 text-sm font-medium text-foreground transition-colors hover:bg-accent"
                >
                    <Pencil class="size-3.5" aria-hidden="true" />
                    Edit
                </Link>
                <button
                    v-if="receivable.status !== 'paid'"
                    type="button"
                    class="finova-pressable inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                    @click="openPayModal"
                >
                    <CheckCircle2 class="size-4" aria-hidden="true" />
                    Catat Pembayaran
                </button>
            </div>
        </div>

        <!-- Overview Card with Circular Progress Ring -->
        <section
            class="grid grid-cols-1 gap-6 rounded-xl border bg-card p-5 sm:grid-cols-[auto_1fr] sm:items-center sm:p-6"
        >
            <div class="flex justify-center">
                <div class="finova-progress-ring-wrapper">
                    <progress
                        class="finova-progress-ring"
                        :value="receivable.progress_percentage"
                        max="100"
                        :style="{
                            '--value': receivable.progress_percentage,
                            '--fill-color':
                                receivable.status === 'paid'
                                    ? '#10b981'
                                    : 'var(--primary)',
                        }"
                        aria-label="Persentase pelunasan piutang"
                    />
                    <div class="finova-progress-ring-content text-center">
                        <span
                            class="block text-xl font-semibold tracking-tight tabular-nums"
                        >
                            {{ Math.round(receivable.progress_percentage) }}%
                        </span>
                        <span
                            class="block text-[11px] font-medium text-muted-foreground"
                        >
                            Terbayar
                        </span>
                    </div>
                </div>
            </div>

            <div class="space-y-4">
                <div
                    class="grid grid-cols-1 divide-y rounded-xl border sm:grid-cols-3 sm:divide-x sm:divide-y-0"
                >
                    <div class="p-3.5">
                        <p class="text-xs text-muted-foreground">
                            Total Tagihan
                        </p>
                        <p class="mt-1 text-base font-semibold tabular-nums">
                            <MoneyDisplay :amount="receivable.total_amount" />
                        </p>
                    </div>
                    <div class="p-3.5">
                        <p class="text-xs text-muted-foreground">
                            Sudah Diterima
                        </p>
                        <p
                            class="mt-1 text-base font-semibold text-emerald-600 tabular-nums dark:text-emerald-400"
                        >
                            <MoneyDisplay :amount="receivable.paid_amount" />
                        </p>
                    </div>
                    <div class="p-3.5">
                        <p class="text-xs text-muted-foreground">
                            Sisa Belum Lunas
                        </p>
                        <p class="mt-1 text-base font-semibold tabular-nums">
                            <MoneyDisplay
                                :amount="receivable.remaining_amount"
                            />
                        </p>
                    </div>
                </div>

                <div
                    class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-muted-foreground"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <Calendar class="size-3.5" aria-hidden="true" />
                        Jatuh tempo:
                        <strong class="font-medium text-foreground">
                            {{ formatReceivableDate(receivable.due_date) }}
                        </strong>
                    </span>
                    <span
                        v-if="receivable.debtor_phone"
                        class="inline-flex items-center gap-1.5"
                    >
                        <Phone class="size-3.5" aria-hidden="true" />
                        {{ receivable.debtor_phone }}
                    </span>
                </div>

                <p
                    v-if="receivable.notes"
                    class="rounded-lg border border-dashed px-3.5 py-2.5 text-sm text-muted-foreground"
                >
                    {{ receivable.notes }}
                </p>
            </div>
        </section>

        <!-- WhatsApp Reminder Card (when unpaid) -->
        <section
            v-if="receivable.status !== 'paid'"
            class="rounded-xl border bg-card p-5"
        >
            <div
                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h2 class="text-sm font-semibold text-foreground">
                        Pesan Pengingat Sopan (WhatsApp)
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Siap dikirim langsung atau disalin ke chat teman Anda.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border bg-card px-3 py-1.5 text-xs font-medium text-foreground hover:bg-accent"
                        @click="copyReminder"
                    >
                        <Check
                            v-if="copied"
                            class="size-3.5 text-emerald-600"
                            aria-hidden="true"
                        />
                        <Copy v-else class="size-3.5" aria-hidden="true" />
                        {{ copied ? 'Pesan Tersalin' : 'Salin Teks' }}
                    </button>
                    <a
                        :href="buildWhatsappUrl(receivable)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-medium text-white hover:bg-emerald-700"
                    >
                        <MessageCircle class="size-3.5" aria-hidden="true" />
                        Buka WhatsApp
                    </a>
                </div>
            </div>
            <blockquote
                class="mt-3 rounded-lg border bg-muted/30 p-3.5 text-sm leading-relaxed text-foreground"
            >
                {{ buildWhatsappReminderText(receivable) }}
            </blockquote>
        </section>

        <!-- Payment History -->
        <section class="overflow-hidden rounded-xl border bg-card">
            <div class="border-b px-5 py-4">
                <h2 class="text-sm font-semibold text-foreground">
                    Riwayat Pembayaran ({{ payments.length }})
                </h2>
            </div>

            <div
                v-if="payments.length === 0"
                class="px-5 py-10 text-center text-sm text-muted-foreground"
            >
                Belum ada pembayaran yang dicatat untuk tagihan ini.
            </div>

            <ul v-else class="divide-y">
                <li
                    v-for="payment in payments"
                    :key="payment.id"
                    class="flex items-center justify-between gap-4 px-5 py-3.5"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-foreground">
                            {{ payment.notes || 'Pembayaran diterima' }}
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ formatReceivableDate(payment.date) }}
                            <span v-if="payment.account">
                                &middot; Masuk ke {{ payment.account.name }}
                            </span>
                        </p>
                    </div>
                    <p
                        class="shrink-0 text-sm font-semibold text-emerald-600 tabular-nums dark:text-emerald-400"
                    >
                        +<MoneyDisplay :amount="payment.amount" />
                    </p>
                </li>
            </ul>
        </section>

        <!-- Pay Modal -->
        <Dialog v-model:open="payModalOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Catat Pembayaran</DialogTitle>
                    <DialogDescription>
                        Sisa tagihan {{ receivable.debtor_name }}:
                        <MoneyDisplay
                            :amount="receivable.remaining_amount"
                            disable-mask
                        />.
                    </DialogDescription>
                </DialogHeader>
                <form class="space-y-4 py-2" @submit.prevent="submitPayment">
                    <div class="space-y-1.5">
                        <label
                            for="detail-pay-amount"
                            class="text-sm font-medium text-foreground"
                        >
                            Nominal Diterima
                        </label>
                        <MoneyInput
                            id="detail-pay-amount"
                            v-model="payForm.amount"
                            required
                        />
                        <InputError :message="payForm.errors.amount" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label
                                for="detail-pay-date"
                                class="text-sm font-medium text-foreground"
                            >
                                Tanggal
                            </label>
                            <input
                                id="detail-pay-date"
                                v-model="payForm.date"
                                type="date"
                                class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="detail-pay-account"
                                class="flex items-center gap-1.5 text-sm font-medium text-foreground"
                            >
                                <Wallet
                                    class="size-3.5 text-muted-foreground"
                                    aria-hidden="true"
                                />
                                Rekening (Opsional)
                            </label>
                            <select
                                id="detail-pay-account"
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
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="detail-pay-notes"
                            class="text-sm font-medium text-foreground"
                        >
                            Catatan (Opsional)
                        </label>
                        <input
                            id="detail-pay-notes"
                            v-model="payForm.notes"
                            type="text"
                            placeholder="Mis. Transfer BCA"
                            class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                        />
                    </div>

                    <DialogFooter>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border bg-card px-4 py-2 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                            @click="payModalOpen = false"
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
                            Simpan
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
