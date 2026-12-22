<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    Calendar,
    CheckCircle2,
    Loader2,
    Pencil,
    PiggyBank,
    Plus,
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
    getBudgetPeriodMeta,
    getBudgetStatusMeta,
    getCategoryTintStyle,
    getDailySafeSpend,
    pickPrimaryBudgetIndex,
} from '@/lib/budgets';
import type { BudgetProgress } from '@/lib/budgets';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Anggaran',
                href: '/budgets',
            },
        ],
    },
});

const props = defineProps<{
    budgets: BudgetProgress[];
}>();

const primaryIndex = computed(() =>
    pickPrimaryBudgetIndex(props.budgets ?? []),
);

const primaryBudget = computed(() =>
    primaryIndex.value >= 0 ? props.budgets[primaryIndex.value] : null,
);

const otherBudgets = computed(() => {
    if (!props.budgets?.length) {
        return [];
    }

    return props.budgets.filter((_, idx) => idx !== primaryIndex.value);
});

const primaryPeriod = computed(() =>
    primaryBudget.value
        ? getBudgetPeriodMeta(
              primaryBudget.value.period_start,
              primaryBudget.value.period_end,
          )
        : null,
);

const primaryStatus = computed(() =>
    primaryBudget.value
        ? getBudgetStatusMeta(
              primaryBudget.value.status,
              primaryBudget.value.total_over_budget,
          )
        : null,
);

const primaryDailySafe = computed(() =>
    primaryBudget.value && primaryPeriod.value
        ? getDailySafeSpend(
              primaryBudget.value.total_remaining,
              primaryPeriod.value,
          )
        : null,
);

const primaryIsGlobal = computed(
    () =>
        primaryBudget.value?.mode === 'global' ||
        (primaryBudget.value?.items?.length ?? 0) === 0,
);

const primaryCategoryBreakdown = computed(
    () => primaryBudget.value?.category_breakdown ?? [],
);

const primaryOverBudgetExcess = computed(() => {
    if (!primaryBudget.value) {
        return 0;
    }

    const itemsExcess = (primaryBudget.value.items ?? []).reduce(
        (sum, item) => sum + Math.max(0, Number(item.over_budget ?? 0)),
        0,
    );

    return Math.max(primaryBudget.value.total_over_budget ?? 0, itemsExcess);
});

const deleteTarget = ref<{ id: string; name: string } | null>(null);
const isDeleting = ref(false);

const isDeleteDialogOpen = computed({
    get: () => Boolean(deleteTarget.value),
    set: (open: boolean) => {
        if (!open) {
            deleteTarget.value = null;
        }
    },
});

const requestDelete = (budget: { id: string; name: string }) => {
    deleteTarget.value = budget;
};

const executeDelete = () => {
    if (!deleteTarget.value) {
        return;
    }

    isDeleting.value = true;
    router.delete(`/budgets/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};
</script>

<template>
    <Head title="Anggaran" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Anggaran
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Atur batas pengeluaran per kategori untuk menjaga arus kas
                    tetap terkendali setiap periode.
                </p>
            </div>

            <Link
                href="/budgets/create"
                class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium whitespace-nowrap text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[0.98] sm:min-h-10 sm:w-auto"
            >
                <Plus class="size-4" aria-hidden="true" />
                Buat Anggaran
            </Link>
        </div>

        <!-- Empty State -->
        <div
            v-if="!budgets || budgets.length === 0"
            class="flex flex-col items-center justify-center rounded-xl border border-dashed bg-card px-6 py-14 text-center"
        >
            <div
                class="mb-4 flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <PiggyBank class="size-6" aria-hidden="true" />
            </div>
            <h2 class="text-base font-semibold text-balance text-foreground">
                Belum ada anggaran yang dibuat
            </h2>
            <p
                class="mt-1.5 max-w-md text-sm text-pretty text-muted-foreground"
            >
                Tetapkan batas pengeluaran bulanan per kategori agar Anda bisa
                memantau sisa anggaran harian dan mencegah pemborosan.
            </p>
            <Link
                href="/budgets/create"
                class="mt-5 inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10"
            >
                <Plus class="size-4" aria-hidden="true" />
                Buat Anggaran Pertama
            </Link>
        </div>

        <template v-else>
            <!-- Primary Active Budget Hero -->
            <section
                v-if="primaryBudget && primaryPeriod && primaryStatus"
                aria-labelledby="primary-budget-heading"
                class="@container overflow-hidden rounded-xl border bg-card"
            >
                <!-- Header Row -->
                <div
                    class="flex flex-col justify-between gap-3 border-b p-5 sm:flex-row sm:items-center sm:px-6"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <div
                            class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary"
                            aria-hidden="true"
                        >
                            <PiggyBank class="size-5" />
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2
                                    id="primary-budget-heading"
                                    class="text-lg font-semibold tracking-tight text-balance break-words sm:text-xl"
                                >
                                    {{ primaryBudget.name }}
                                </h2>
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="primaryPeriod.badgeClass"
                                >
                                    {{ primaryPeriod.label }}
                                </span>
                                <span
                                    v-if="primaryIsGlobal"
                                    class="inline-flex items-center rounded-full border border-border bg-muted/60 px-2.5 py-0.5 text-xs font-medium text-muted-foreground"
                                >
                                    Jatah Global
                                </span>
                            </div>
                            <p
                                class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                            >
                                <Calendar class="size-3.5" aria-hidden="true" />
                                <span>{{ primaryPeriod.rangeLabel }}</span>
                                <template
                                    v-if="primaryPeriod.state === 'active'"
                                >
                                    <span aria-hidden="true">·</span>
                                    <span class="tabular-nums">
                                        Sisa
                                        {{ primaryPeriod.daysRemaining }} hari
                                    </span>
                                </template>
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                        <Link
                            :href="`/budgets/${primaryBudget.id}/edit`"
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-input bg-background px-3.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9"
                        >
                            <Pencil class="size-4" aria-hidden="true" />
                            Edit
                        </Link>
                        <button
                            type="button"
                            @click="requestDelete(primaryBudget)"
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-rose-200 bg-background px-3.5 text-sm font-medium text-rose-600 transition-colors hover:bg-rose-50 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9 dark:border-rose-900/60 dark:text-rose-400 dark:hover:bg-rose-950/40"
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                            Hapus
                        </button>
                    </div>
                </div>

                <!-- Over-budget Alert -->
                <div
                    v-if="
                        primaryBudget.over_budget_count > 0 ||
                        (primaryIsGlobal && primaryBudget.total_over_budget > 0)
                    "
                    role="alert"
                    class="flex items-start gap-3 border-b border-rose-500/20 bg-rose-500/[0.07] px-5 py-3.5 text-sm text-rose-700 sm:px-6 dark:text-rose-300"
                >
                    <AlertTriangle
                        class="mt-0.5 size-4 shrink-0"
                        aria-hidden="true"
                    />
                    <div class="min-w-0 text-xs sm:text-sm">
                        <p class="font-semibold">
                            {{
                                primaryIsGlobal
                                    ? 'Pengeluaran melebihi jatah bulanan yang ditetapkan'
                                    : `${primaryBudget.over_budget_count} kategori melebihi batas anggaran`
                            }}
                        </p>
                        <p class="mt-0.5 text-xs tabular-nums opacity-90">
                            Total pengeluaran berlebih:
                            <MoneyDisplay :amount="primaryOverBudgetExcess" />
                        </p>
                    </div>
                </div>

                <!-- Hero Progress & Circular Ring -->
                <div
                    class="flex flex-col gap-5 p-5 sm:p-6 @md:flex-row @md:items-center @md:justify-between"
                >
                    <div class="min-w-0 flex-1">
                        <p
                            class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                        >
                            Total Terpakai
                        </p>
                        <p
                            class="mt-2 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl"
                        >
                            <MoneyDisplay :amount="primaryBudget.total_spent" />
                        </p>

                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 rounded-md px-2.5 py-1 text-xs font-medium"
                                :class="primaryStatus.badgeClass"
                            >
                                <component
                                    :is="
                                        primaryBudget.status === 'danger'
                                            ? AlertTriangle
                                            : CheckCircle2
                                    "
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                {{ primaryStatus.label }}
                            </span>
                            <span
                                class="text-xs text-muted-foreground tabular-nums"
                            >
                                dari batas
                                <strong class="font-medium text-foreground">
                                    <MoneyDisplay
                                        :amount="primaryBudget.total_budget"
                                    />
                                </strong>
                            </span>
                        </div>
                    </div>

                    <!-- Accessible Native Progress Ring -->
                    <div
                        class="finova-progress-ring-wrapper shrink-0 self-start @md:self-center"
                    >
                        <progress
                            class="finova-progress-ring"
                            max="100"
                            :value="Math.min(100, primaryBudget.percentage)"
                            :aria-label="`Persentase pemakaian ${primaryBudget.name}`"
                            :aria-valuetext="`${primaryBudget.percentage}% terpakai`"
                            :style="{
                                '--value': Math.min(
                                    100,
                                    primaryBudget.percentage,
                                ),
                                '--fill-color': primaryStatus.color,
                                '--size': '108px',
                                '--thickness': '10px',
                            }"
                        />
                        <div
                            class="finova-progress-ring-content text-center"
                            aria-hidden="true"
                        >
                            <span
                                class="block text-lg font-semibold tracking-tight tabular-nums"
                                :class="primaryStatus.textClass"
                            >
                                {{ primaryBudget.percentage }}%
                            </span>
                            <span
                                class="block text-[10px] font-medium text-muted-foreground"
                            >
                                terpakai
                            </span>
                        </div>
                    </div>
                </div>

                <!-- 3-Cell Hairline Strip -->
                <div
                    class="grid grid-cols-2 gap-px border-t bg-border @md:grid-cols-3"
                >
                    <div class="bg-card px-4 py-3.5 sm:px-5">
                        <p class="text-xs font-medium text-muted-foreground">
                            Batas Anggaran
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums"
                        >
                            <MoneyDisplay
                                :amount="primaryBudget.total_budget"
                            />
                        </p>
                        <p
                            class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                        >
                            {{
                                primaryIsGlobal
                                    ? 'Semua pengeluaran'
                                    : `${primaryBudget.items.length} kategori`
                            }}
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5">
                        <p class="text-xs font-medium text-muted-foreground">
                            {{
                                primaryBudget.total_over_budget > 0
                                    ? 'Melebihi Batas'
                                    : 'Sisa Anggaran'
                            }}
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums"
                            :class="
                                primaryBudget.total_over_budget > 0
                                    ? 'text-rose-600 dark:text-rose-400'
                                    : 'text-emerald-600 dark:text-emerald-400'
                            "
                        >
                            <MoneyDisplay
                                :amount="
                                    primaryBudget.total_over_budget > 0
                                        ? primaryBudget.total_over_budget
                                        : primaryBudget.total_remaining
                                "
                            />
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{
                                primaryBudget.total_over_budget > 0
                                    ? 'Perlu penyesuaian'
                                    : 'Tersedia dipakai'
                            }}
                        </p>
                    </div>

                    <div
                        class="col-span-2 flex items-center justify-between gap-3 bg-card px-4 py-3.5 sm:px-5 @md:col-span-1 @md:block"
                    >
                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                {{
                                    primaryDailySafe !== null
                                        ? 'Batas Aman Harian'
                                        : 'Durasi Periode'
                                }}
                            </p>
                            <p
                                class="mt-0.5 text-xs text-muted-foreground @md:hidden"
                            >
                                {{
                                    primaryDailySafe !== null
                                        ? `Untuk ${primaryPeriod.daysRemaining} hari tersisa`
                                        : primaryPeriod.label
                                }}
                            </p>
                        </div>
                        <div class="text-right @md:text-left">
                            <p
                                class="text-base font-semibold tracking-tight tabular-nums @md:mt-1"
                            >
                                <MoneyDisplay
                                    v-if="primaryDailySafe !== null"
                                    :amount="primaryDailySafe"
                                />
                                <template v-else>
                                    {{ primaryPeriod.totalDays }} hari
                                </template>
                            </p>
                            <p
                                class="mt-0.5 hidden text-xs text-muted-foreground @md:block"
                            >
                                {{
                                    primaryDailySafe !== null
                                        ? `Untuk ${primaryPeriod.daysRemaining} hari tersisa`
                                        : primaryPeriod.label
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Category Allocations / Global Breakdown Grid -->
                <div class="border-t p-5 sm:p-6">
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-sm font-semibold text-foreground">
                            {{
                                primaryIsGlobal
                                    ? `Sebaran Pengeluaran Aktual (${primaryCategoryBreakdown.length})`
                                    : `Alokasi per Kategori (${primaryBudget.items.length})`
                            }}
                        </h3>
                        <Link
                            :href="`/budgets/${primaryBudget.id}`"
                            class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            Lihat detail &amp; transaksi
                            <ArrowRight class="size-3.5" aria-hidden="true" />
                        </Link>
                    </div>

                    <!-- Global Mode Breakdown Grid -->
                    <template v-if="primaryIsGlobal">
                        <div
                            v-if="primaryCategoryBreakdown.length === 0"
                            class="rounded-xl border border-dashed bg-background px-4 py-6 text-center text-xs text-muted-foreground"
                        >
                            Belum ada pengeluaran tercatat pada periode ini.
                        </div>
                        <div
                            v-else
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <div
                                v-for="row in primaryCategoryBreakdown"
                                :key="row.category_id ?? 'uncategorized'"
                                class="flex flex-col justify-between gap-3 rounded-xl border bg-background p-4"
                            >
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <div
                                        class="flex min-w-0 items-center gap-2.5"
                                    >
                                        <span
                                            class="flex size-8 shrink-0 items-center justify-center rounded-lg"
                                            :style="
                                                getCategoryTintStyle(
                                                    row.category.color,
                                                )
                                            "
                                            aria-hidden="true"
                                        >
                                            <CategoryIcon
                                                :icon="
                                                    row.category.icon || 'tag'
                                                "
                                                class-name="size-4"
                                            />
                                        </span>
                                        <span
                                            class="truncate text-sm font-semibold text-foreground"
                                        >
                                            {{ row.category.name }}
                                        </span>
                                    </div>
                                    <span
                                        class="shrink-0 rounded-md bg-muted px-2 py-0.5 text-[11px] font-semibold text-muted-foreground tabular-nums"
                                    >
                                        {{ row.share_percentage }}%
                                    </span>
                                </div>

                                <div class="space-y-2">
                                    <div
                                        class="flex items-baseline justify-between gap-2 text-xs tabular-nums"
                                    >
                                        <span
                                            class="font-semibold text-foreground"
                                        >
                                            <MoneyDisplay :amount="row.spent" />
                                        </span>
                                        <span class="text-muted-foreground">
                                            {{ row.budget_percentage }}% jatah
                                        </span>
                                    </div>

                                    <progress
                                        class="finova-progress block h-1.5 w-full"
                                        max="100"
                                        :value="
                                            Math.min(100, row.budget_percentage)
                                        "
                                        :style="{
                                            '--progress-fill':
                                                row.category.color || '#3b82f6',
                                        }"
                                        :aria-label="`Pengeluaran ${row.category.name} ${row.budget_percentage} persen dari jatah`"
                                    />
                                </div>
                            </div>
                        </div>
                    </template>

                    <div
                        v-else
                        class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        <div
                            v-for="item in primaryBudget.items"
                            :key="item.id"
                            class="flex flex-col justify-between gap-3 rounded-xl border bg-background p-4"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg"
                                        :style="
                                            getCategoryTintStyle(
                                                item.category?.color,
                                            )
                                        "
                                        aria-hidden="true"
                                    >
                                        <CategoryIcon
                                            :icon="
                                                item.category?.icon || 'circle'
                                            "
                                            class-name="size-4"
                                        />
                                    </span>
                                    <span
                                        class="truncate text-sm font-semibold text-foreground"
                                    >
                                        {{ item.category?.name || 'Kategori' }}
                                    </span>
                                </div>
                                <span
                                    class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-semibold tabular-nums"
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

                            <div class="space-y-2">
                                <div
                                    class="flex items-baseline justify-between gap-2 text-xs tabular-nums"
                                >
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
                                        /
                                        <MoneyDisplay :amount="item.limit" />
                                    </span>
                                </div>

                                <progress
                                    class="finova-progress block h-1.5 w-full"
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

                                <p class="text-xs tabular-nums">
                                    <span
                                        v-if="item.over_budget > 0"
                                        class="font-medium text-rose-600 dark:text-rose-400"
                                    >
                                        Melebihi
                                        <MoneyDisplay
                                            :amount="item.over_budget"
                                        />
                                    </span>
                                    <span v-else class="text-muted-foreground">
                                        Sisa
                                        <MoneyDisplay
                                            :amount="item.remaining"
                                        />
                                    </span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Other / Previous Budgets -->
            <section
                v-if="otherBudgets.length > 0"
                aria-labelledby="other-budgets-heading"
                class="space-y-4"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2
                        id="other-budgets-heading"
                        class="text-lg font-semibold tracking-tight text-balance"
                    >
                        Riwayat &amp; Periode Lainnya
                    </h2>
                    <span
                        class="rounded-full border bg-card px-2.5 py-0.5 text-xs font-medium text-muted-foreground tabular-nums"
                    >
                        {{ otherBudgets.length }} periode
                    </span>
                </div>

                <div
                    class="grid grid-cols-1 gap-3.5 md:grid-cols-2 xl:grid-cols-3"
                >
                    <article
                        v-for="b in otherBudgets"
                        :key="b.id"
                        class="@container flex min-w-0 flex-col justify-between rounded-xl border bg-card p-5"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3
                                        class="text-base font-semibold text-balance break-words text-foreground"
                                    >
                                        <Link
                                            :href="`/budgets/${b.id}`"
                                            class="hover:text-primary hover:underline"
                                        >
                                            {{ b.name }}
                                        </Link>
                                    </h3>
                                    <p
                                        class="mt-0.5 text-xs text-muted-foreground"
                                    >
                                        {{
                                            getBudgetPeriodMeta(
                                                b.period_start,
                                                b.period_end,
                                            ).rangeLabel
                                        }}
                                    </p>
                                </div>
                                <span
                                    class="shrink-0 rounded-md px-2 py-0.5 text-xs font-semibold tabular-nums"
                                    :class="
                                        getBudgetStatusMeta(
                                            b.status,
                                            b.total_over_budget,
                                        ).badgeClass
                                    "
                                >
                                    {{ b.percentage }}%
                                </span>
                            </div>

                            <div class="mt-4 space-y-2">
                                <div
                                    class="flex items-baseline justify-between gap-2 text-xs tabular-nums"
                                >
                                    <span class="font-semibold text-foreground">
                                        <MoneyDisplay :amount="b.total_spent" />
                                    </span>
                                    <span class="text-muted-foreground">
                                        Batas:
                                        <MoneyDisplay
                                            :amount="b.total_budget"
                                        />
                                    </span>
                                </div>

                                <progress
                                    class="finova-progress block h-1.5 w-full"
                                    max="100"
                                    :value="Math.min(100, b.percentage)"
                                    :style="{
                                        '--progress-fill': getBudgetStatusMeta(
                                            b.status,
                                            b.total_over_budget,
                                        ).color,
                                    }"
                                    :aria-label="`Pemakaian ${b.name} ${b.percentage} persen`"
                                />
                            </div>
                        </div>

                        <footer
                            class="mt-4 flex items-center justify-between gap-2 border-t pt-3 text-xs"
                        >
                            <Link
                                :href="`/budgets/${b.id}`"
                                class="inline-flex min-h-9 items-center gap-1 font-medium text-primary hover:underline"
                            >
                                Lihat detail
                                <span class="sr-only"> {{ b.name }}</span>
                                <ArrowRight
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                            </Link>
                            <div class="flex items-center gap-1">
                                <Link
                                    :href="`/budgets/${b.id}/edit`"
                                    :aria-label="`Edit anggaran ${b.name}`"
                                    class="inline-flex min-h-9 items-center rounded-md px-2.5 font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                                >
                                    Edit
                                </Link>
                                <button
                                    type="button"
                                    :aria-label="`Hapus anggaran ${b.name}`"
                                    @click="requestDelete(b)"
                                    class="inline-flex min-h-9 items-center rounded-md px-2.5 font-medium text-rose-600 transition-colors hover:bg-rose-500/10 dark:text-rose-400"
                                >
                                    Hapus
                                </button>
                            </div>
                        </footer>
                    </article>
                </div>
            </section>
        </template>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Anggaran?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus anggaran
                        <strong>"{{ deleteTarget?.name }}"</strong>? Riwayat
                        transaksi pengeluaran Anda tidak akan ikut terhapus.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        @click="deleteTarget = null"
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
