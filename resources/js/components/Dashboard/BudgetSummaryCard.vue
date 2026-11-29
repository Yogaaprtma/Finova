<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    CheckCircle2,
    PiggyBank,
} from '@lucide/vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';

defineProps<{
    budgetSummary?: {
        id: string;
        name: string;
        period_start: string;
        period_end: string;
        total_budget: number;
        total_spent: number;
        total_remaining: number;
        total_over_budget: number;
        percentage: number;
        status: 'normal' | 'warning' | 'danger';
        over_budget_count: number;
        items: Array<{
            id: string;
            category_id: string;
            category: {
                id: string;
                name: string;
                icon?: string;
                color?: string;
            } | null;
            limit: number;
            spent: number;
            remaining: number;
            over_budget: number;
            percentage: number;
            status: 'normal' | 'warning' | 'danger';
        }>;
    } | null;
}>();

const getProgressBarColor = (status: 'normal' | 'warning' | 'danger') => {
    switch (status) {
        case 'danger':
            return 'bg-rose-500';
        case 'warning':
            return 'bg-amber-500';
        default:
            return 'bg-emerald-500';
    }
};

const getBadgeStyle = (status: 'normal' | 'warning' | 'danger') => {
    switch (status) {
        case 'danger':
            return 'border-rose-500/20 bg-rose-500/10 text-rose-600 dark:text-rose-400';
        case 'warning':
            return 'border-amber-500/20 bg-amber-500/10 text-amber-600 dark:text-amber-400';
        default:
            return 'border-emerald-500/20 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
    }
};

const iconTint = (color?: string) => {
    const c = color || '#64748b';

    return {
        backgroundColor: `color-mix(in srgb, ${c} 14%, transparent)`,
        color: c,
    };
};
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
                    class="flex size-10 items-center justify-center rounded-xl border bg-muted/50 text-muted-foreground"
                    aria-hidden="true"
                >
                    <PiggyBank class="size-5" />
                </div>
                <div class="space-y-1">
                    <p class="text-sm font-medium text-foreground">
                        Anggaran bulan ini belum ditetapkan
                    </p>
                    <p class="text-xs leading-relaxed text-muted-foreground">
                        Atur batas pengeluaran per kategori untuk melacak sisa
                        limit harian dan mencegah kebocoran arus kas.
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-2.5 border-t pt-4">
            <Link
                href="/budgets/create"
                class="inline-flex h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-xs font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none active:scale-[0.98]"
            >
                Buat Anggaran
                <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
            <Link
                href="/budgets"
                class="inline-flex h-10 items-center justify-center rounded-lg border border-input bg-background px-3.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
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
                        class="truncate text-base font-semibold tracking-tight"
                    >
                        {{ budgetSummary.name }}
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Progres anggaran bulan ini
                    </p>
                </div>
                <Link
                    href="/budgets"
                    class="-mr-2 inline-flex h-8 shrink-0 items-center gap-1 rounded-md px-2 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                >
                    Semua
                    <ArrowRight class="size-3.5" aria-hidden="true" />
                </Link>
            </div>

            <!-- Overall Progress -->
            <div class="space-y-2.5 rounded-xl border bg-muted/25 p-3.5">
                <div class="flex items-baseline justify-between gap-2">
                    <div class="min-w-0">
                        <p
                            class="text-[11px] font-medium text-muted-foreground"
                        >
                            Terpakai
                        </p>
                        <p
                            class="mt-0.5 truncate text-lg font-semibold tracking-tight tabular-nums"
                        >
                            <MoneyDisplay :amount="budgetSummary.total_spent" />
                        </p>
                    </div>
                    <span
                        :class="[
                            'inline-flex shrink-0 items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold tabular-nums',
                            getBadgeStyle(budgetSummary.status),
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

                <div
                    class="h-2 w-full overflow-hidden rounded-full bg-secondary"
                    role="progressbar"
                    :aria-valuenow="Math.min(100, budgetSummary.percentage)"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Anggaran terpakai"
                >
                    <div
                        class="h-full rounded-full transition-all duration-500"
                        :class="getProgressBarColor(budgetSummary.status)"
                        :style="{
                            width: `${Math.min(100, budgetSummary.percentage)}%`,
                        }"
                    ></div>
                </div>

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

            <!-- Top Categories Preview -->
            <div
                v-if="budgetSummary.items && budgetSummary.items.length > 0"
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
                                    :style="iconTint(item.category.color)"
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

                        <div
                            class="h-1.5 w-full overflow-hidden rounded-full bg-secondary"
                        >
                            <div
                                class="h-full rounded-full transition-all duration-300"
                                :class="getProgressBarColor(item.status)"
                                :style="{
                                    width: `${Math.min(100, item.percentage)}%`,
                                }"
                            ></div>
                        </div>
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
