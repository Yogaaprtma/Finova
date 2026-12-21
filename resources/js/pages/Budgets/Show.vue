<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowRight,
    Calendar,
    CheckCircle2,
    Loader2,
    Pencil,
    Plus,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import TransactionRow from '@/components/TransactionRow.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    getBudgetPeriodMeta,
    getBudgetStatusMeta,
    getCategoryTintStyle,
    getDailySafeSpend,
} from '@/lib/budgets';
import type { BudgetProgress } from '@/lib/budgets';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Anggaran', href: '/budgets' },
            { title: 'Detail Anggaran', href: '#' },
        ],
    },
});

const props = defineProps<{
    budget: BudgetProgress;
    recentTransactions: any[];
}>();

const periodMeta = computed(() =>
    getBudgetPeriodMeta(props.budget.period_start, props.budget.period_end),
);

const statusMeta = computed(() =>
    getBudgetStatusMeta(props.budget.status, props.budget.total_over_budget),
);

const dailySafeSpend = computed(() =>
    getDailySafeSpend(props.budget.total_remaining, periodMeta.value),
);

const isGlobalMode = computed(
    () =>
        props.budget.mode === 'global' ||
        (props.budget.items?.length ?? 0) === 0,
);

const categoryBreakdown = computed(() => props.budget.category_breakdown ?? []);

const categoryOverBudgetTotal = computed(() => {
    const itemsExcess = (props.budget.items ?? []).reduce(
        (sum, item) => sum + Math.max(0, Number(item.over_budget ?? 0)),
        0,
    );

    return Math.max(props.budget.total_over_budget ?? 0, itemsExcess);
});

const transactionsFilterUrl = computed(
    () =>
        `/transactions?type=expense&start_date=${props.budget.period_start}&end_date=${props.budget.period_end}`,
);

// Delete budget modal
const showDeleteBudgetModal = ref(false);
const isDeletingBudget = ref(false);

const executeDeleteBudget = () => {
    isDeletingBudget.value = true;
    router.delete(`/budgets/${props.budget.id}`, {
        onFinish: () => {
            isDeletingBudget.value = false;
        },
    });
};

// Transaction row actions
const deleteTxTarget = ref<any | null>(null);
const isDeletingTx = ref(false);

const isDeleteTxOpen = computed({
    get: () => Boolean(deleteTxTarget.value),
    set: (open: boolean) => {
        if (!open) {
            deleteTxTarget.value = null;
        }
    },
});

const handleEditTx = (tx: any) => {
    router.get(`/transactions/${tx.id}/edit`);
};

const promptDeleteTx = (tx: any) => {
    deleteTxTarget.value = tx;
};

const executeDeleteTx = () => {
    if (!deleteTxTarget.value) {
        return;
    }

    isDeletingTx.value = true;
    router.delete(`/transactions/${deleteTxTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTxTarget.value = null;
        },
        onFinish: () => {
            isDeletingTx.value = false;
        },
    });
};
</script>

<template>
    <Head :title="budget.name" />

    <div
        class="mx-auto flex h-full w-full max-w-5xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header & Actions -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex min-w-0 items-start gap-3">
                <Link
                    href="/budgets"
                    aria-label="Kembali ke daftar anggaran"
                    class="mt-0.5 inline-flex size-11 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-9"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="text-2xl font-semibold tracking-tight text-balance break-words"
                        >
                            {{ budget.name }}
                        </h1>
                        <span
                            class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                            :class="periodMeta.badgeClass"
                        >
                            {{ periodMeta.label }}
                        </span>
                        <span
                            v-if="isGlobalMode"
                            class="inline-flex items-center rounded-full border border-border bg-muted/60 px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                        >
                            Jatah Global
                        </span>
                    </div>
                    <p
                        class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <Calendar class="size-3.5" aria-hidden="true" />
                        <span>{{ periodMeta.rangeLabel }}</span>
                        <template v-if="periodMeta.state === 'active'">
                            <span aria-hidden="true">·</span>
                            <span class="tabular-nums">
                                Sisa {{ periodMeta.daysRemaining }} hari
                            </span>
                        </template>
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <Link
                    :href="`/budgets/${budget.id}/edit`"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-input bg-card px-3.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                    Edit
                </Link>
                <button
                    type="button"
                    @click="showDeleteBudgetModal = true"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-card px-3.5 text-sm font-medium text-rose-600 transition-colors hover:bg-rose-50 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    Hapus
                </button>
            </div>
        </div>

        <!-- Over-Budget Alert -->
        <div
            v-if="
                budget.over_budget_count > 0 ||
                (isGlobalMode && budget.total_over_budget > 0)
            "
            role="alert"
            class="flex items-start gap-3 rounded-xl border border-rose-500/25 bg-rose-500/[0.08] p-4 text-rose-700 dark:text-rose-300"
        >
            <AlertTriangle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <div class="min-w-0 text-xs sm:text-sm">
                <p class="font-semibold">
                    {{
                        isGlobalMode
                            ? 'Perhatian: Pengeluaran melebihi jatah bulanan yang ditetapkan'
                            : `Perhatian: ${budget.over_budget_count} kategori melebihi batas yang ditetapkan`
                    }}
                </p>
                <p class="mt-0.5 text-xs tabular-nums opacity-90">
                    Total pengeluaran berlebih:
                    <MoneyDisplay :amount="categoryOverBudgetTotal" />
                </p>
            </div>
        </div>

        <!-- Hero Summary Card -->
        <section
            aria-label="Ringkasan progres anggaran"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div
                class="flex flex-col gap-5 p-5 sm:p-6 @md:flex-row @md:items-center @md:justify-between"
            >
                <div class="min-w-0 flex-1">
                    <p
                        class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        Total Pengeluaran Terpakai
                    </p>
                    <p
                        class="mt-2 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl"
                    >
                        <MoneyDisplay :amount="budget.total_spent" />
                    </p>
                    <div class="mt-2.5 flex flex-wrap items-center gap-2">
                        <span
                            class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium"
                            :class="statusMeta.badgeClass"
                        >
                            <component
                                :is="
                                    budget.status === 'danger'
                                        ? AlertTriangle
                                        : CheckCircle2
                                "
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            {{ statusMeta.label }}
                        </span>
                        <span
                            class="text-xs text-muted-foreground tabular-nums"
                        >
                            dari batas
                            <strong class="font-medium text-foreground">
                                <MoneyDisplay :amount="budget.total_budget" />
                            </strong>
                        </span>
                    </div>
                </div>

                <!-- Accessible Native Circular Progress Ring -->
                <div
                    class="finova-progress-ring-wrapper shrink-0 self-start @md:self-center"
                >
                    <progress
                        class="finova-progress-ring"
                        max="100"
                        :value="Math.min(100, budget.percentage)"
                        :aria-label="`Progres pemakaian ${budget.name}`"
                        :aria-valuetext="`${budget.percentage}% terpakai`"
                        :style="{
                            '--value': Math.min(100, budget.percentage),
                            '--fill-color': statusMeta.color,
                            '--size': '116px',
                            '--thickness': '11px',
                        }"
                    />
                    <div
                        class="finova-progress-ring-content text-center"
                        aria-hidden="true"
                    >
                        <span
                            class="block text-xl font-semibold tracking-tight tabular-nums"
                            :class="statusMeta.textClass"
                        >
                            {{ budget.percentage }}%
                        </span>
                        <span
                            class="block text-[10px] font-medium text-muted-foreground"
                        >
                            terpakai
                        </span>
                    </div>
                </div>
            </div>

            <!-- 4-Cell Hairline Strip -->
            <div
                class="grid grid-cols-2 gap-px border-t bg-border @xl:grid-cols-4"
            >
                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Batas Anggaran
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums"
                    >
                        <MoneyDisplay :amount="budget.total_budget" />
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        {{
                            isGlobalMode
                                ? 'Semua pengeluaran'
                                : `${budget.items.length} kategori`
                        }}
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Terpakai
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums"
                    >
                        <MoneyDisplay :amount="budget.total_spent" />
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        {{ budget.percentage }}% dari total
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        {{
                            budget.total_over_budget > 0
                                ? 'Melebihi Batas'
                                : 'Sisa Anggaran'
                        }}
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums"
                        :class="
                            budget.total_over_budget > 0
                                ? 'text-rose-600 dark:text-rose-400'
                                : 'text-emerald-600 dark:text-emerald-400'
                        "
                    >
                        <MoneyDisplay
                            :amount="
                                budget.total_over_budget > 0
                                    ? budget.total_over_budget
                                    : budget.total_remaining
                            "
                        />
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{
                            budget.total_over_budget > 0
                                ? 'Defisit anggaran'
                                : 'Masih tersedia'
                        }}
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        {{
                            dailySafeSpend !== null
                                ? 'Batas Aman Harian'
                                : 'Durasi Periode'
                        }}
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums"
                    >
                        <MoneyDisplay
                            v-if="dailySafeSpend !== null"
                            :amount="dailySafeSpend"
                        />
                        <template v-else>
                            {{ periodMeta.totalDays }} hari
                        </template>
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{
                            dailySafeSpend !== null
                                ? `Sisa ${periodMeta.daysRemaining} hari`
                                : periodMeta.label
                        }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Rincian per Kategori / Sebaran Pengeluaran -->
        <section
            aria-labelledby="category-breakdown-heading"
            class="overflow-hidden rounded-xl border bg-card"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b px-5 py-4 sm:px-6"
            >
                <div>
                    <h2
                        id="category-breakdown-heading"
                        class="text-base font-semibold tracking-tight text-balance"
                    >
                        {{
                            isGlobalMode
                                ? 'Sebaran Pengeluaran Aktual'
                                : 'Rincian per Kategori'
                        }}
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        {{
                            isGlobalMode
                                ? 'Pengelompokan otomatis semua pengeluaran yang memotong jatah periode ini.'
                                : 'Perbandingan pengeluaran aktual terhadap batas setiap kategori.'
                        }}
                    </p>
                </div>
                <Link
                    href="/transactions/create?type=expense"
                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border border-input bg-background px-3 text-xs font-medium text-foreground transition-colors hover:bg-accent"
                >
                    <Plus class="size-3.5" aria-hidden="true" />
                    Catat Pengeluaran
                </Link>
            </div>

            <!-- Global Mode Auto Breakdown -->
            <div v-if="isGlobalMode" class="divide-y">
                <div
                    v-if="categoryBreakdown.length === 0"
                    class="px-5 py-8 text-center text-xs text-muted-foreground sm:px-6"
                >
                    Belum ada pengeluaran tercatat pada periode ini.
                </div>
                <div
                    v-for="row in categoryBreakdown"
                    :key="row.category_id ?? 'uncategorized'"
                    class="space-y-2.5 px-5 py-4 sm:px-6"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                                :style="getCategoryTintStyle(row.category.color)"
                                aria-hidden="true"
                            >
                                <CategoryIcon
                                    :icon="row.category.icon || 'tag'"
                                    class-name="size-4"
                                />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ row.category.name }}
                                    </span>
                                    <span
                                        class="rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground tabular-nums"
                                    >
                                        {{ row.share_percentage }}% dari
                                        pengeluaran
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right text-xs tabular-nums sm:text-sm">
                            <span class="font-semibold text-foreground">
                                <MoneyDisplay :amount="row.spent" />
                            </span>
                            <span class="text-muted-foreground">
                                ({{ row.budget_percentage }}% jatah)
                            </span>
                        </div>
                    </div>

                    <progress
                        class="finova-progress block h-2 w-full"
                        max="100"
                        :value="Math.min(100, row.budget_percentage)"
                        :style="{
                            '--progress-fill': row.category.color || '#3b82f6',
                        }"
                        :aria-label="`Pengeluaran ${row.category.name} sebesar ${row.budget_percentage} persen dari jatah`"
                    />
                </div>
            </div>

            <!-- Per-Category Budget Items -->
            <div v-else class="divide-y">
                <div
                    v-for="item in budget.items"
                    :key="item.id"
                    class="space-y-2.5 px-5 py-4 sm:px-6"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span
                                class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                                :style="
                                    getCategoryTintStyle(item.category?.color)
                                "
                                aria-hidden="true"
                            >
                                <CategoryIcon
                                    :icon="item.category?.icon || 'circle'"
                                    class-name="size-4"
                                />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        {{ item.category?.name || 'Kategori' }}
                                    </span>
                                    <span
                                        class="rounded-md px-2 py-0.5 text-[11px] font-semibold tabular-nums"
                                        :class="
                                            getBudgetStatusMeta(
                                                item.status,
                                                item.over_budget,
                                            ).badgeClass
                                        "
                                    >
                                        {{ item.percentage }}%
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="text-right text-xs tabular-nums sm:text-sm">
                            <span
                                class="font-semibold"
                                :class="
                                    item.status === 'danger'
                                        ? 'text-rose-600 dark:text-rose-400'
                                        : 'text-foreground'
                                "
                            >
                                <MoneyDisplay :amount="item.spent" />
                            </span>
                            <span class="text-muted-foreground">
                                / <MoneyDisplay :amount="item.limit" />
                            </span>
                        </div>
                    </div>

                    <progress
                        class="finova-progress block h-2 w-full"
                        max="100"
                        :value="Math.min(100, item.percentage)"
                        :style="{
                            '--progress-fill': getBudgetStatusMeta(
                                item.status,
                                item.over_budget,
                            ).color,
                        }"
                        :aria-label="`Pemakaian anggaran ${item.category?.name || 'kategori'} ${item.percentage} persen`"
                    />

                    <div
                        class="flex items-center justify-between text-xs tabular-nums"
                    >
                        <span
                            v-if="item.over_budget > 0"
                            class="font-medium text-rose-600 dark:text-rose-400"
                        >
                            Melebihi batas:
                            <MoneyDisplay :amount="item.over_budget" />
                        </span>
                        <span v-else class="text-muted-foreground">
                            Sisa batas:
                            <MoneyDisplay :amount="item.remaining" />
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Pengeluaran Terbaru pada Periode Ini -->
        <section
            aria-labelledby="budget-transactions-heading"
            class="overflow-hidden rounded-xl border bg-card"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b px-5 py-4 sm:px-6"
            >
                <div>
                    <h2
                        id="budget-transactions-heading"
                        class="text-base font-semibold tracking-tight text-balance"
                    >
                        Pengeluaran pada Periode Ini
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        {{
                            isGlobalMode
                                ? 'Semua transaksi pengeluaran terbaru pada periode jatah ini.'
                                : 'Transaksi pengeluaran terbaru yang masuk dalam kategori anggaran ini.'
                        }}
                    </p>
                </div>
                <Link
                    :href="transactionsFilterUrl"
                    class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    Semua transaksi
                    <ArrowRight class="size-3.5" aria-hidden="true" />
                </Link>
            </div>

            <div
                v-if="recentTransactions && recentTransactions.length > 0"
                class="divide-y"
            >
                <TransactionRow
                    v-for="tx in recentTransactions"
                    :key="tx.id"
                    :transaction="tx"
                    show-account
                    @edit="handleEditTx"
                    @delete="promptDeleteTx"
                />
            </div>

            <div v-else class="px-6 py-10 text-center">
                <p class="text-sm font-medium text-foreground">
                    Belum ada transaksi pengeluaran pada periode ini
                </p>
                <p class="mt-1 text-xs text-pretty text-muted-foreground">
                    Setiap pengeluaran dengan kategori yang dianggarkan akan
                    muncul otomatis di sini.
                </p>
            </div>
        </section>

        <!-- Delete Budget Dialog -->
        <Dialog v-model:open="showDeleteBudgetModal">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus {{ budget.name }}?</DialogTitle>
                    <DialogDescription>
                        Anggaran ini akan dihapus dari daftar Anda. Transaksi
                        pengeluaran yang sudah tercatat tidak akan ikut
                        terhapus.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        @click="showDeleteBudgetModal = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-9"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeletingBudget"
                        @click="executeDeleteBudget"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-destructive px-4 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-50 sm:min-h-9"
                    >
                        <Loader2
                            v-if="isDeletingBudget"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        {{ isDeletingBudget ? 'Menghapus...' : 'Ya, Hapus' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Delete Transaction Dialog -->
        <Dialog v-model:open="isDeleteTxOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Transaksi?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus
                        <strong>
                            "{{
                                deleteTxTarget?.description || 'transaksi ini'
                            }}"
                        </strong>
                        ? Saldo rekening terkait dan perhitungan anggaran akan
                        diperbarui otomatis.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        @click="deleteTxTarget = null"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-9"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeletingTx"
                        @click="executeDeleteTx"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-destructive px-4 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-50 sm:min-h-9"
                    >
                        <Loader2
                            v-if="isDeletingTx"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        {{ isDeletingTx ? 'Menghapus...' : 'Ya, Hapus' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
