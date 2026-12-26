<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    PiggyBank,
} from '@lucide/vue';
import { computed } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import {
    formatBudgetPeriodRange,
    getBudgetStatusMeta,
    getCategoryTintStyle,
} from '@/lib/budgets';
import type { BudgetProgress } from '@/lib/budgets';

const props = defineProps<{
    budgetSummary?: BudgetProgress | null;
}>();

const overallStatus = computed(() =>
    props.budgetSummary
        ? getBudgetStatusMeta(
              props.budgetSummary.status,
              props.budgetSummary.total_over_budget,
          )
        : null,
);

const isGlobalMode = computed(
    () =>
        props.budgetSummary?.mode === 'global' ||
        (props.budgetSummary?.items?.length ?? 0) === 0,
);

const topBreakdown = computed(
    () => (props.budgetSummary?.category_breakdown ?? []).slice(0, 3),
);
</script>

<template>
    <!-- Empty State: No budget set for this month -->
    <section
        v-if="!budgetSummary"
        aria-labelledby="budget-empty-title"
        class="flex h-full flex-col justify-between rounded-xl border bg-card p-5 text-card-foreground sm:p-6"
    >
        <div>
            <div class="flex items-center justify-between gap-2">
                <h2
                    id="budget-empty-title"
                    class="text-base font-semibold tracking-tight"
                >
                    Anggaran Bulanan
                </h2>
                <span
                    class="rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground"
                >
                    Belum Diatur
                </span>
            </div>

            <div class="mt-6 flex flex-col items-start gap-3.5">
                <div
                    class="flex size-10 items-center justify-center rounded-xl border bg-background text-muted-foreground"
                    aria-hidden="true"
                >
                    <PiggyBank class="size-5" />
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-foreground">
                        Anggaran bulan ini belum ditetapkan
                    </p>
                    <p
                        class="text-xs leading-relaxed text-pretty text-muted-foreground"
                    >
                        Atur jatah total bulanan atau batas per kategori untuk
                        melacak limit harian dan mencegah kebocoran arus kas.
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-2.5 border-t pt-4">
            <Link
                href="/budgets/create"
                class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-xs font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none active:scale-[0.98]"
            >
                Buat Anggaran
                <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
            <Link
                href="/budgets"
                class="inline-flex min-h-10 items-center justify-center rounded-lg border border-input bg-background px-3.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
            >
                Riwayat
            </Link>
        </div>
    </section>

    <!-- Active Budget Summary Card -->
    <section
        v-else
        aria-labelledby="budget-active-title"
        class="flex h-full flex-col justify-between rounded-xl border bg-card p-5 text-card-foreground sm:p-6"
    >
        <div class="space-y-5">
            <!-- Header -->
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2
                        id="budget-active-title"
                        class="text-base font-semibold tracking-tight text-balance"
                    >
                        {{ budgetSummary.name }}
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{
                            formatBudgetPeriodRange(
                                budgetSummary.period_start,
                                budgetSummary.period_end,
                            )
                        }}
                    </p>
                </div>
                <Link
                    href="/budgets"
                    class="-mr-2 inline-flex min-h-8 shrink-0 items-center gap-1 rounded-md px-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                >
                    Semua
                    <ArrowRight class="size-3.5" aria-hidden="true" />
                </Link>
            </div>

            <!-- Overall Progress -->
            <div class="space-y-2.5 rounded-xl border bg-background p-3.5">
                <div class="flex items-baseline justify-between gap-2">
                    <div class="min-w-0">
                        <p
                            class="text-[11px] font-medium text-muted-foreground"
                        >
                            Terpakai
                        </p>
                        <p
                            class="mt-0.5 text-lg font-semibold tracking-tight tabular-nums"
                        >
                            <MoneyDisplay :amount="budgetSummary.total_spent" />
                        </p>
                    </div>
                    <span
                        v-if="overallStatus"
                        :class="[
                            'inline-flex shrink-0 items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-semibold tabular-nums',
                            overallStatus.badgeClass,
                        ]"
                    >
                        <component
                            :is="
                                budgetSummary.status === 'danger'
                                    ? AlertTriangle
                                    : CheckCircle2
                            "
                            class="size-3"
                            aria-hidden="true"
                        />
                        {{ budgetSummary.percentage }}%
                    </span>
                </div>

                <progress
                    class="finova-progress block h-2 w-full"
                    max="100"
                    :value="Math.min(100, budgetSummary.percentage)"
                    :style="{
                        '--progress-fill': overallStatus?.color || '#10b981',
                    }"
                    :aria-label="`Anggaran terpakai ${budgetSummary.percentage} persen`"
                />

                <div
                    class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[11px] tabular-nums"
                >
                    <span
                        v-if="budgetSummary.total_over_budget > 0"
                        class="font-medium text-rose-600 dark:text-rose-400"
                    >
                        Melebihi
                        <MoneyDisplay
                            :amount="budgetSummary.total_over_budget"
                        />
                    </span>
                    <span
                        v-else
                        class="font-medium text-emerald-600 dark:text-emerald-400"
                    >
                        Sisa
                        <MoneyDisplay :amount="budgetSummary.total_remaining" />
                    </span>

                    <span class="text-muted-foreground">
                        Batas:
                        <span class="font-medium text-foreground">
                            <MoneyDisplay
                                :amount="budgetSummary.total_budget"
                            />
                        </span>
                    </span>
                </div>
            </div>

            <!-- Global Mode Top Spending Breakdown -->
            <div
                v-if="isGlobalMode && topBreakdown.length > 0"
                class="space-y-3"
            >
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium text-muted-foreground">
                        Pengeluaran Terbesar
                    </span>
                    <span
                        class="rounded bg-muted px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground"
                    >
                        Jatah Global
                    </span>
                </div>

                <ul class="space-y-2.5">
                    <li
                        v-for="row in topBreakdown"
                        :key="row.category_id ?? 'uncategorized'"
                        class="space-y-1.5"
                    >
                        <div
                            class="flex items-center justify-between gap-2 text-xs"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <span
                                    class="flex size-6 shrink-0 items-center justify-center rounded-md"
                                    :style="
                                        getCategoryTintStyle(row.category.color)
                                    "
                                    aria-hidden="true"
                                >
                                    <CategoryIcon
                                        :icon="row.category.icon || 'tag'"
                                        class-name="size-3.5"
                                    />
                                </span>
                                <span
                                    class="truncate font-medium text-foreground"
                                >
                                    {{ row.category.name }}
                                </span>
                            </div>

                            <span
                                class="shrink-0 text-[11px] text-muted-foreground tabular-nums"
                            >
                                <span class="font-medium text-foreground">
                                    <MoneyDisplay :amount="row.spent" />
                                </span>
                                / {{ row.budget_percentage }}%
                            </span>
                        </div>

                        <progress
                            class="finova-progress block h-1.5 w-full"
                            max="100"
                            :value="Math.min(100, row.budget_percentage)"
                            :style="{
                                '--progress-fill':
                                    row.category.color || '#3b82f6',
                            }"
                            :aria-label="`Pengeluaran ${row.category.name} ${row.budget_percentage} persen dari jatah`"
                        />
                    </li>
                </ul>
            </div>

            <!-- Top Categories Preview -->
            <div
                v-else-if="budgetSummary.items && budgetSummary.items.length > 0"
                class="space-y-3"
            >
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium text-muted-foreground">
                        Kategori Teratas
                    </span>
                    <span
                        v-if="budgetSummary.over_budget_count > 0"
                        class="font-medium text-rose-600 dark:text-rose-400"
                    >
                        {{ budgetSummary.over_budget_count }} melebihi batas
                    </span>
                </div>

                <ul class="space-y-2.5">
                    <li
                        v-for="item in budgetSummary.items.slice(0, 3)"
                        :key="item.id"
                        class="space-y-1.5"
                    >
                        <div
                            class="flex items-center justify-between gap-2 text-xs"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <span
                                    v-if="item.category"
                                    class="flex size-6 shrink-0 items-center justify-center rounded-md"
                                    :style="
                                        getCategoryTintStyle(
                                            item.category.color,
                                        )
                                    "
                                    aria-hidden="true"
                                >
                                    <CategoryIcon
                                        :icon="item.category.icon || 'circle'"
                                        class-name="size-3.5"
                                    />
                                </span>
                                <span
                                    class="truncate font-medium text-foreground"
                                >
                                    {{ item.category?.name || 'Kategori' }}
                                </span>
                            </div>

                            <span
                                class="shrink-0 text-[11px] text-muted-foreground tabular-nums"
                            >
                                <span
                                    :class="
                                        item.status === 'danger'
                                            ? 'font-semibold text-rose-600 dark:text-rose-400'
                                            : 'font-medium text-foreground'
                                    "
                                >
                                    <MoneyDisplay :amount="item.spent" />
                                </span>
                                / {{ item.percentage }}%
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
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-5 border-t pt-3.5">
            <Link
                :href="`/budgets/${budgetSummary.id}`"
                class="inline-flex w-full items-center justify-between text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <span>Lihat detail anggaran</span>
                <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
        </div>
    </section>
</template>
