<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    Calendar,
    ChevronDown,
    Download,
    Filter,
    Landmark,
    Layers,
    Loader2,
    PieChart,
    Plus,
    Printer,
    RotateCcw,
} from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import AssetAllocationDonutChart from '@/components/AssetAllocationDonutChart.vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import FinancialInsightsCard from '@/components/FinancialInsightsCard.vue';
import type { FinancialInsightItem } from '@/components/FinancialInsightsCard.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import CashFlowChart from '@/components/ReportCharts/CashFlowChart.vue';
import ExpenseCategoryChart from '@/components/ReportCharts/ExpenseCategoryChart.vue';
import IncomeExpenseChart from '@/components/ReportCharts/IncomeExpenseChart.vue';
import NetWorthTrendChart from '@/components/ReportCharts/NetWorthTrendChart.vue';
import { translateAssetAllocationLabel } from '@/lib/assets';
import {
    formatMonthKeyLabel,
    formatReportPercent,
    formatSnapshotDateLabel,
    getCategoryTintStyle,
    localizeCategoryName,
    localizeReportPeriodLabel,
    REPORT_PERIOD_OPTIONS,
    REPORT_TABS,
} from '@/lib/reports';
import type {
    AssetAllocationReportData,
    CashFlowReportData,
    ExpenseCategoryReportData,
    IncomeExpenseReportData,
    NetWorthReportData,
    ReportAccountOption,
    ReportFilters,
    ReportPeriodInfo,
    ReportType,
} from '@/lib/reports';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Laporan',
                href: '/reports',
            },
        ],
    },
});

const props = defineProps<{
    activeType: ReportType;
    filters: ReportFilters;
    accounts: ReportAccountOption[];
    insights?: FinancialInsightItem[];
    reportData:
        | IncomeExpenseReportData
        | CashFlowReportData
        | ExpenseCategoryReportData
        | NetWorthReportData
        | AssetAllocationReportData;
}>();

const selectedType = ref<ReportType>(props.activeType);
const selectedPeriod = ref<string>(props.filters.period || 'last_6_months');
const customStart = ref<string>(props.filters.start_date || '');
const customEnd = ref<string>(props.filters.end_date || '');
const selectedAccount = ref<string>(props.filters.account_id || '');
const isLoading = ref(false);
const tabRefs = ref<Partial<Record<ReportType, HTMLButtonElement>>>({});

watch(
    () => props.activeType,
    (nextType) => {
        selectedType.value = nextType;
    },
);

watch(
    () => props.filters,
    (nextFilters) => {
        selectedPeriod.value = nextFilters.period || 'last_6_months';
        customStart.value = nextFilters.start_date || '';
        customEnd.value = nextFilters.end_date || '';
        selectedAccount.value = nextFilters.account_id || '';
    },
    { deep: true },
);

const activeTabMeta = computed(
    () =>
        REPORT_TABS.find((tab) => tab.id === props.activeType) ??
        REPORT_TABS[0],
);

const activePeriodInfo = computed<ReportPeriodInfo | null>(() => {
    if ('period' in props.reportData && props.reportData.period) {
        return props.reportData.period;
    }

    return null;
});

const localizedPeriodCaption = computed(() =>
    localizeReportPeriodLabel(activePeriodInfo.value),
);

const incomeExpenseData = computed<IncomeExpenseReportData | null>(() =>
    props.activeType === 'income_expense'
        ? (props.reportData as IncomeExpenseReportData)
        : null,
);

const cashFlowData = computed<CashFlowReportData | null>(() =>
    props.activeType === 'cash_flow'
        ? (props.reportData as CashFlowReportData)
        : null,
);

const expenseCategoryData = computed<ExpenseCategoryReportData | null>(() =>
    props.activeType === 'expense_category'
        ? (props.reportData as ExpenseCategoryReportData)
        : null,
);

const netWorthData = computed<NetWorthReportData | null>(() =>
    props.activeType === 'net_worth'
        ? (props.reportData as NetWorthReportData)
        : null,
);

const assetAllocationData = computed<AssetAllocationReportData | null>(() =>
    props.activeType === 'asset_allocation'
        ? (props.reportData as AssetAllocationReportData)
        : null,
);

const savingsRateStatus = computed(() => {
    const data = incomeExpenseData.value;

    if (!data || data.summary.total_income <= 0) {
        return 'Belum ada pemasukan';
    }

    const rate = data.summary.savings_rate;

    if (rate >= 20) {
        return 'Rasio sehat (≥ 20%)';
    }

    if (rate >= 10) {
        return 'Cukup stabil';
    }

    if (rate >= 0) {
        return 'Ruang hemat masih tipis';
    }

    return 'Pengeluaran melebihi pemasukan';
});

const avgExpensePerTransaction = computed(() => {
    const data = expenseCategoryData.value;

    if (!data || data.summary.transactions_count <= 0) {
        return 0;
    }

    return Math.round(
        data.summary.total_expense / data.summary.transactions_count,
    );
});

const hasActiveCustomFilter = computed(() => {
    if (!activeTabMeta.value.supportsPeriod) {
        return false;
    }

    const defaultPeriod =
        props.activeType === 'expense_category'
            ? 'this_month'
            : 'last_6_months';

    return (
        selectedPeriod.value !== defaultPeriod || Boolean(selectedAccount.value)
    );
});

const applyFilters = (overrideType?: ReportType) => {
    const targetType = overrideType ?? selectedType.value;
    const targetMeta =
        REPORT_TABS.find((tab) => tab.id === targetType) ?? REPORT_TABS[0];

    const params: Record<string, string> = {
        type: targetType,
    };

    if (targetMeta.supportsPeriod) {
        if (
            selectedPeriod.value === 'custom' &&
            customStart.value &&
            customEnd.value
        ) {
            params.period = 'custom';
            params.start_date = customStart.value;
            params.end_date = customEnd.value;
        } else if (selectedPeriod.value !== 'custom') {
            params.period = selectedPeriod.value;
        }
    }

    if (targetMeta.supportsAccount && selectedAccount.value) {
        params.account_id = selectedAccount.value;
    }

    isLoading.value = true;
    router.get('/reports', params, {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => {
            isLoading.value = false;
        },
    });
};

const switchTab = (type: ReportType, focusTab = false) => {
    if (type !== selectedType.value) {
        selectedType.value = type;
        applyFilters(type);
    }

    if (!focusTab) {
        return;
    }

    nextTick(() => {
        const el = tabRefs.value[type];

        if (el) {
            el.focus();
            el.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
    });
};

const handleTabKeydown = (event: KeyboardEvent, index: number) => {
    let nextIndex: number | null = null;

    if (event.key === 'ArrowRight') {
        nextIndex = (index + 1) % REPORT_TABS.length;
    } else if (event.key === 'ArrowLeft') {
        nextIndex = (index - 1 + REPORT_TABS.length) % REPORT_TABS.length;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = REPORT_TABS.length - 1;
    }

    if (nextIndex !== null) {
        event.preventDefault();
        switchTab(REPORT_TABS[nextIndex].id, true);
    }
};

const onPeriodChange = () => {
    if (selectedPeriod.value === 'custom') {
        if (!customStart.value && activePeriodInfo.value?.start_date) {
            customStart.value = String(activePeriodInfo.value.start_date).slice(
                0,
                10,
            );
        }

        if (!customEnd.value && activePeriodInfo.value?.end_date) {
            customEnd.value = String(activePeriodInfo.value.end_date).slice(
                0,
                10,
            );
        }

        return;
    }

    applyFilters();
};

const resetFilters = () => {
    selectedPeriod.value =
        props.activeType === 'expense_category'
            ? 'this_month'
            : 'last_6_months';
    customStart.value = '';
    customEnd.value = '';
    selectedAccount.value = '';
    applyFilters();
};

const incomeExpenseTableStyle = {
    '--label-2': "'Pemasukan'",
    '--label-3': "'Pengeluaran'",
    '--label-4': "'Arus Bersih'",
    '--label-5': "'Rasio Tabungan'",
};

const cashFlowTableStyle = {
    '--label-2': "'Dana Masuk'",
    '--label-3': "'Dana Keluar'",
    '--label-4': "'Arus Bersih'",
    '--label-5': "'Kumulatif'",
};

const netWorthTableStyle = {
    '--label-2': "'Kas & Bank'",
    '--label-3': "'Investasi'",
    '--label-4': "'Utang'",
    '--label-5': "'Kekayaan Bersih'",
};

const exportCsvUrl = computed(() => {
    const params = new URLSearchParams();
    params.set('type', props.activeType);

    if (activeTabMeta.value.supportsPeriod) {
        if (
            selectedPeriod.value === 'custom' &&
            customStart.value &&
            customEnd.value
        ) {
            params.set('period', 'custom');
            params.set('start_date', customStart.value);
            params.set('end_date', customEnd.value);
        } else if (selectedPeriod.value !== 'custom') {
            params.set('period', selectedPeriod.value);
        }
    }

    if (activeTabMeta.value.supportsAccount && selectedAccount.value) {
        params.set('account_id', selectedAccount.value);
    }

    return `/reports/export?${params.toString()}`;
});

const printReport = () => {
    if (typeof window !== 'undefined') {
        window.print();
    }
};
</script>

<template>
    <Head title="Laporan Keuangan" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-end"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Laporan Keuangan
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Analisis pemasukan, pengeluaran, arus kas, dan pertumbuhan
                    kekayaan bersih Anda.
                </p>
            </div>

            <div
                class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:justify-end"
            >
                <div
                    v-if="localizedPeriodCaption"
                    class="inline-flex max-w-full items-center gap-2 rounded-lg border bg-card px-3 py-1.5 text-xs font-medium text-muted-foreground"
                >
                    <Calendar
                        class="size-3.5 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <span class="truncate">{{ localizedPeriodCaption }}</span>
                    <Loader2
                        v-if="isLoading"
                        class="size-3.5 shrink-0 animate-spin text-primary"
                        aria-hidden="true"
                    />
                </div>

                <div class="flex items-center gap-2 print:hidden">
                    <a
                        :href="exportCsvUrl"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border bg-card px-3 text-xs font-medium text-foreground transition-colors hover:bg-accent sm:min-h-9"
                    >
                        <Download class="size-3.5" aria-hidden="true" />
                        <span>Ekspor CSV</span>
                    </a>
                    <button
                        type="button"
                        class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border bg-card px-3 text-xs font-medium text-foreground transition-colors hover:bg-accent sm:min-h-9"
                        @click="printReport"
                    >
                        <Printer class="size-3.5" aria-hidden="true" />
                        <span>Cetak / PDF</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Insight Bulanan Otomatis -->
        <FinancialInsightsCard
            v-if="insights && insights.length > 0"
            :insights="insights"
            class="print:hidden"
        />

        <!-- Horizontal Report Tabs with Scroll Edge Fade -->
        <div class="border-b border-border print:hidden">
            <div
                role="tablist"
                aria-label="Jenis laporan keuangan"
                class="finova-scroll-fade -mb-px flex items-center gap-1"
            >
                <button
                    v-for="(tab, index) in REPORT_TABS"
                    :id="`report-tab-${tab.id}`"
                    :key="tab.id"
                    :ref="
                        (el) => {
                            if (el) {
                                tabRefs[tab.id] = el as HTMLButtonElement;
                            }
                        }
                    "
                    type="button"
                    role="tab"
                    :aria-selected="selectedType === tab.id"
                    :aria-controls="`report-panel-${tab.id}`"
                    :tabindex="selectedType === tab.id ? 0 : -1"
                    class="relative inline-flex min-h-11 shrink-0 items-center gap-2 px-3.5 text-sm whitespace-nowrap transition-colors focus-visible:rounded-md focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:px-4"
                    :class="
                        selectedType === tab.id
                            ? 'font-semibold text-foreground after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary'
                            : 'font-medium text-muted-foreground hover:text-foreground'
                    "
                    @click="switchTab(tab.id)"
                    @keydown="handleTabKeydown($event, index)"
                >
                    <component
                        :is="tab.icon"
                        class="size-4 shrink-0"
                        :class="
                            selectedType === tab.id
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                        aria-hidden="true"
                    />
                    <span class="sm:hidden">{{ tab.shortLabel }}</span>
                    <span class="hidden sm:inline">{{ tab.label }}</span>
                </button>
            </div>
        </div>

        <!-- Contextual Filters -->
        <div
            v-if="activeTabMeta.supportsPeriod || activeTabMeta.supportsAccount"
            role="search"
            aria-label="Filter laporan"
            class="rounded-xl border bg-card p-3.5 sm:p-4 print:hidden"
        >
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                <div
                    class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end"
                >
                    <!-- Period Filter -->
                    <div
                        v-if="activeTabMeta.supportsPeriod"
                        class="flex flex-col gap-1.5 lg:w-52"
                    >
                        <label
                            for="report-period"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground"
                        >
                            <Calendar class="size-3.5" aria-hidden="true" />
                            Periode
                        </label>
                        <div class="relative">
                            <select
                                id="report-period"
                                v-model="selectedPeriod"
                                class="min-h-11 w-full appearance-none rounded-lg border border-input bg-background py-2 pr-9 pl-3 text-base font-medium text-foreground transition-colors focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                                @change="onPeriodChange"
                            >
                                <option
                                    v-for="opt in REPORT_PERIOD_OPTIONS"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                    </div>

                    <!-- Custom Date Range -->
                    <template v-if="selectedPeriod === 'custom'">
                        <div class="flex flex-col gap-1.5 lg:w-44">
                            <label
                                for="report-start-date"
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Tanggal Mulai
                            </label>
                            <input
                                id="report-start-date"
                                v-model="customStart"
                                type="date"
                                class="min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base font-medium text-foreground tabular-nums transition-colors focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                            />
                        </div>

                        <div class="flex flex-col gap-1.5 lg:w-44">
                            <label
                                for="report-end-date"
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Tanggal Selesai
                            </label>
                            <input
                                id="report-end-date"
                                v-model="customEnd"
                                type="date"
                                class="min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base font-medium text-foreground tabular-nums transition-colors focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                            />
                        </div>

                        <div class="flex items-end sm:col-span-2 lg:col-span-1">
                            <button
                                type="button"
                                :disabled="
                                    !customStart || !customEnd || isLoading
                                "
                                class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-10 lg:w-auto"
                                @click="applyFilters()"
                            >
                                <Filter class="size-4" aria-hidden="true" />
                                Terapkan
                            </button>
                        </div>
                    </template>

                    <!-- Account Filter -->
                    <div
                        v-if="activeTabMeta.supportsAccount"
                        class="flex flex-col gap-1.5 lg:w-56"
                    >
                        <label
                            for="report-account"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground"
                        >
                            <Landmark class="size-3.5" aria-hidden="true" />
                            Rekening
                        </label>
                        <div class="relative">
                            <select
                                id="report-account"
                                v-model="selectedAccount"
                                class="min-h-11 w-full appearance-none rounded-lg border border-input bg-background py-2 pr-9 pl-3 text-base font-medium text-foreground transition-colors focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                                @change="applyFilters()"
                            >
                                <option value="">Semua Rekening</option>
                                <option
                                    v-for="acc in accounts"
                                    :key="acc.id"
                                    :value="acc.id"
                                >
                                    {{ acc.name }}
                                </option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                    </div>
                </div>

                <!-- Reset Button -->
                <div v-if="hasActiveCustomFilter" class="flex shrink-0">
                    <button
                        type="button"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border px-3.5 text-sm font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10 lg:w-auto"
                        @click="resetFilters"
                    >
                        <RotateCcw class="size-3.5" aria-hidden="true" />
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- 1. PEMASUKAN & PENGELUARAN                                        -->
        <!-- ================================================================ -->
        <div
            v-if="incomeExpenseData"
            id="report-panel-income_expense"
            role="tabpanel"
            aria-labelledby="report-tab-income_expense"
            class="flex flex-col gap-5 lg:gap-6"
        >
            <!-- Summary Strip -->
            <section
                aria-label="Ringkasan pemasukan dan pengeluaran"
                class="@container overflow-hidden rounded-xl border bg-card"
            >
                <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-4">
                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Pemasukan
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                        >
                            <MoneyDisplay
                                :amount="incomeExpenseData.summary.total_income"
                            />
                        </p>
                        <p
                            class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                        >
                            Rata-rata
                            <MoneyDisplay
                                :amount="
                                    incomeExpenseData.summary.avg_monthly_income
                                "
                            />/bln
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Pengeluaran
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-rose-600 tabular-nums sm:text-lg dark:text-rose-400"
                        >
                            <MoneyDisplay
                                :amount="
                                    incomeExpenseData.summary.total_expense
                                "
                            />
                        </p>
                        <p
                            class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                        >
                            Rata-rata
                            <MoneyDisplay
                                :amount="
                                    incomeExpenseData.summary
                                        .avg_monthly_expense
                                "
                            />/bln
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Tabungan Bersih
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                            :class="
                                incomeExpenseData.summary.net_savings >= 0
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-rose-600 dark:text-rose-400'
                            "
                        >
                            <MoneyDisplay
                                :amount="incomeExpenseData.summary.net_savings"
                                show-sign
                            />
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Akumulasi
                            {{ incomeExpenseData.summary.month_count }} bulan
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Rasio Tabungan
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                            :class="
                                incomeExpenseData.summary.savings_rate >= 20
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : incomeExpenseData.summary.savings_rate >=
                                        0
                                      ? 'text-foreground'
                                      : 'text-rose-600 dark:text-rose-400'
                            "
                        >
                            {{
                                formatReportPercent(
                                    incomeExpenseData.summary.savings_rate,
                                )
                            }}
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ savingsRateStatus }}
                        </p>
                    </div>
                </div>
            </section>

            <!-- Chart -->
            <section class="rounded-xl border bg-card p-4 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-base font-semibold tracking-tight">
                        Perbandingan Pemasukan &amp; Pengeluaran
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ localizedPeriodCaption }}
                    </p>
                </div>

                <IncomeExpenseChart
                    :labels="incomeExpenseData.chart.labels"
                    :income="incomeExpenseData.chart.income"
                    :expense="incomeExpenseData.chart.expense"
                />
            </section>

            <!-- Monthly Breakdown Table -->
            <section class="overflow-hidden rounded-xl border bg-card">
                <div
                    class="flex items-center justify-between gap-3 border-b px-4 py-3.5 sm:px-5 sm:py-4"
                >
                    <h2
                        id="table-heading-income-expense"
                        class="text-base font-semibold tracking-tight"
                    >
                        Rincian Bulanan
                    </h2>
                    <span class="text-xs text-muted-foreground tabular-nums">
                        {{ incomeExpenseData.table.length }} bulan
                    </span>
                </div>

                <div
                    v-if="incomeExpenseData.table.length > 0"
                    tabindex="0"
                    role="region"
                    aria-labelledby="table-heading-income-expense"
                    class="finova-table-wrapper"
                >
                    <table
                        class="finova-responsive-table"
                        :style="incomeExpenseTableStyle"
                    >
                        <thead>
                            <tr>
                                <th scope="col" class="text-left">Bulan</th>
                                <th scope="col" class="text-right">
                                    Pemasukan
                                </th>
                                <th scope="col" class="text-right">
                                    Pengeluaran
                                </th>
                                <th scope="col" class="text-right">
                                    Arus Bersih
                                </th>
                                <th scope="col" class="text-right">
                                    Rasio Tabungan
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in incomeExpenseData.table"
                                :key="row.month"
                            >
                                <th scope="row">
                                    {{
                                        formatMonthKeyLabel(
                                            row.month,
                                            row.label,
                                        )
                                    }}
                                </th>
                                <td
                                    class="text-right font-medium text-emerald-600 dark:text-emerald-400"
                                >
                                    <MoneyDisplay :amount="row.income" />
                                </td>
                                <td
                                    class="text-right font-medium text-rose-600 dark:text-rose-400"
                                >
                                    <MoneyDisplay :amount="row.expense" />
                                </td>
                                <td class="text-right font-semibold">
                                    <MoneyDisplay :amount="row.net" show-sign />
                                </td>
                                <td
                                    class="text-right text-muted-foreground tabular-nums"
                                >
                                    {{ formatReportPercent(row.savings_rate) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-else
                    class="px-4 py-10 text-center text-sm text-muted-foreground"
                >
                    Belum ada data bulanan pada periode ini.
                </div>
            </section>
        </div>

        <!-- ================================================================ -->
        <!-- 2. ARUS KAS                                                       -->
        <!-- ================================================================ -->
        <div
            v-else-if="cashFlowData"
            id="report-panel-cash_flow"
            role="tabpanel"
            aria-labelledby="report-tab-cash_flow"
            class="flex flex-col gap-5 lg:gap-6"
        >
            <!-- Summary Strip -->
            <section
                aria-label="Ringkasan arus kas"
                class="@container overflow-hidden rounded-xl border bg-card"
            >
                <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-3">
                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Dana Masuk
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                        >
                            <MoneyDisplay
                                :amount="cashFlowData.summary.total_inflow"
                            />
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Seluruh arus masuk
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Dana Keluar
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-rose-600 tabular-nums sm:text-lg dark:text-rose-400"
                        >
                            <MoneyDisplay
                                :amount="cashFlowData.summary.total_outflow"
                            />
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Seluruh arus keluar
                        </p>
                    </div>

                    <div
                        class="col-span-2 flex items-center justify-between gap-3 bg-card px-4 py-3.5 sm:px-5 sm:py-4 @md:col-span-1 @md:block"
                    >
                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Arus Kas Bersih
                            </p>
                            <p
                                class="mt-0.5 text-xs text-muted-foreground tabular-nums @md:hidden"
                            >
                                Kumulatif
                                <MoneyDisplay
                                    :amount="
                                        cashFlowData.summary.cumulative_flow
                                    "
                                    show-sign
                                />
                            </p>
                        </div>
                        <div class="text-right @md:text-left">
                            <p
                                class="text-base font-semibold tracking-tight tabular-nums sm:text-lg @md:mt-1"
                                :class="
                                    cashFlowData.summary.net_cash_flow >= 0
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-rose-600 dark:text-rose-400'
                                "
                            >
                                <MoneyDisplay
                                    :amount="cashFlowData.summary.net_cash_flow"
                                    show-sign
                                />
                            </p>
                            <p
                                class="mt-0.5 hidden text-xs text-muted-foreground tabular-nums @md:block"
                            >
                                Kumulatif:
                                <MoneyDisplay
                                    :amount="
                                        cashFlowData.summary.cumulative_flow
                                    "
                                    show-sign
                                />
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Chart -->
            <section class="rounded-xl border bg-card p-4 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-base font-semibold tracking-tight">
                        Pergerakan Arus Kas
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Arus kas bersih bulanan beserta garis akumulasi
                        kumulatif.
                    </p>
                </div>

                <CashFlowChart
                    :labels="cashFlowData.chart.labels"
                    :net-flow="cashFlowData.chart.net_flow"
                    :cumulative-flow="cashFlowData.chart.cumulative_flow"
                />
            </section>

            <!-- Cash Flow History Table -->
            <section class="overflow-hidden rounded-xl border bg-card">
                <div
                    class="flex items-center justify-between gap-3 border-b px-4 py-3.5 sm:px-5 sm:py-4"
                >
                    <h2
                        id="table-heading-cash-flow"
                        class="text-base font-semibold tracking-tight"
                    >
                        Riwayat Arus Kas
                    </h2>
                    <span class="text-xs text-muted-foreground tabular-nums">
                        {{ cashFlowData.table.length }} bulan
                    </span>
                </div>

                <div
                    v-if="cashFlowData.table.length > 0"
                    tabindex="0"
                    role="region"
                    aria-labelledby="table-heading-cash-flow"
                    class="finova-table-wrapper"
                >
                    <table
                        class="finova-responsive-table"
                        :style="cashFlowTableStyle"
                    >
                        <thead>
                            <tr>
                                <th scope="col" class="text-left">Bulan</th>
                                <th scope="col" class="text-right">
                                    Dana Masuk
                                </th>
                                <th scope="col" class="text-right">
                                    Dana Keluar
                                </th>
                                <th scope="col" class="text-right">
                                    Arus Bersih
                                </th>
                                <th scope="col" class="text-right">
                                    Kumulatif
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in cashFlowData.table"
                                :key="row.month"
                            >
                                <th scope="row">
                                    {{
                                        formatMonthKeyLabel(
                                            row.month,
                                            row.label,
                                        )
                                    }}
                                </th>
                                <td
                                    class="text-right font-medium text-emerald-600 dark:text-emerald-400"
                                >
                                    <MoneyDisplay :amount="row.inflow" />
                                </td>
                                <td
                                    class="text-right font-medium text-rose-600 dark:text-rose-400"
                                >
                                    <MoneyDisplay :amount="row.outflow" />
                                </td>
                                <td class="text-right font-semibold">
                                    <MoneyDisplay
                                        :amount="row.net_flow"
                                        show-sign
                                    />
                                </td>
                                <td
                                    class="text-right font-medium text-primary tabular-nums"
                                >
                                    <MoneyDisplay
                                        :amount="row.cumulative_flow"
                                        show-sign
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-else
                    class="px-4 py-10 text-center text-sm text-muted-foreground"
                >
                    Belum ada riwayat arus kas pada periode ini.
                </div>
            </section>
        </div>

        <!-- ================================================================ -->
        <!-- 3. KATEGORI PENGELUARAN                                           -->
        <!-- ================================================================ -->
        <div
            v-else-if="expenseCategoryData"
            id="report-panel-expense_category"
            role="tabpanel"
            aria-labelledby="report-tab-expense_category"
            class="flex flex-col gap-5 lg:gap-6"
        >
            <!-- Summary Strip -->
            <section
                aria-label="Ringkasan kategori pengeluaran"
                class="@container overflow-hidden rounded-xl border bg-card"
            >
                <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-3">
                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Pengeluaran
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-rose-600 tabular-nums sm:text-lg dark:text-rose-400"
                        >
                            <MoneyDisplay
                                :amount="
                                    expenseCategoryData.summary.total_expense
                                "
                            />
                        </p>
                        <p
                            class="mt-0.5 truncate text-xs text-muted-foreground"
                        >
                            {{ localizedPeriodCaption }}
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Kategori Aktif
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                        >
                            {{ expenseCategoryData.summary.categories_count }}
                            <span
                                class="text-xs font-normal text-muted-foreground"
                            >
                                kategori
                            </span>
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Memiliki catatan pengeluaran
                        </p>
                    </div>

                    <div
                        class="col-span-2 flex items-center justify-between gap-3 bg-card px-4 py-3.5 sm:px-5 sm:py-4 @md:col-span-1 @md:block"
                    >
                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Jumlah Transaksi
                            </p>
                            <p
                                v-if="avgExpensePerTransaction > 0"
                                class="mt-0.5 text-xs text-muted-foreground tabular-nums @md:hidden"
                            >
                                Rata-rata
                                <MoneyDisplay
                                    :amount="avgExpensePerTransaction"
                                />/trx
                            </p>
                        </div>
                        <div class="text-right @md:text-left">
                            <p
                                class="text-base font-semibold tracking-tight tabular-nums sm:text-lg @md:mt-1"
                            >
                                {{
                                    expenseCategoryData.summary
                                        .transactions_count
                                }}
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                >
                                    transaksi
                                </span>
                            </p>
                            <p
                                v-if="avgExpensePerTransaction > 0"
                                class="mt-0.5 hidden text-xs text-muted-foreground tabular-nums @md:block"
                            >
                                Rata-rata
                                <MoneyDisplay
                                    :amount="avgExpensePerTransaction"
                                />/transaksi
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Donut Chart + Category Breakdown List -->
            <section class="rounded-xl border bg-card p-4 sm:p-6">
                <div class="mb-5">
                    <h2 class="text-base font-semibold tracking-tight">
                        Distribusi Pengeluaran per Kategori
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Diurutkan dari pos pengeluaran terbesar ke terkecil.
                    </p>
                </div>

                <div
                    v-if="expenseCategoryData.table.length === 0"
                    class="flex flex-col items-center justify-center rounded-lg border border-dashed px-4 py-12 text-center"
                >
                    <div
                        class="flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                    >
                        <PieChart class="size-5" aria-hidden="true" />
                    </div>
                    <p class="mt-3 text-sm font-semibold text-foreground">
                        Belum ada pengeluaran tercatat
                    </p>
                    <p
                        class="mt-1 max-w-xs text-xs text-pretty text-muted-foreground"
                    >
                        Tidak ada transaksi pengeluaran untuk periode dan
                        rekening yang dipilih.
                    </p>
                    <Link
                        href="/transactions/create"
                        class="mt-4 inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        Catat Transaksi
                    </Link>
                </div>

                <div
                    v-else
                    class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12 lg:gap-8"
                >
                    <div
                        class="flex items-center justify-center py-2 lg:sticky lg:top-6 lg:col-span-5"
                    >
                        <ExpenseCategoryChart
                            :labels="expenseCategoryData.chart.labels"
                            :values="expenseCategoryData.chart.values"
                            :colors="expenseCategoryData.chart.colors"
                            :total="expenseCategoryData.chart.total"
                        />
                    </div>

                    <div class="divide-y divide-border lg:col-span-7">
                        <div
                            v-for="cat in expenseCategoryData.table"
                            :key="cat.id"
                            class="py-3.5 first:pt-0 last:pb-0"
                        >
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <div
                                        class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                                        :style="getCategoryTintStyle(cat.color)"
                                    >
                                        <CategoryIcon
                                            :icon="cat.icon"
                                            class-name="size-4"
                                        />
                                    </div>
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-sm font-medium text-foreground"
                                        >
                                            {{ localizeCategoryName(cat.name) }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground tabular-nums"
                                        >
                                            {{ cat.count }} transaksi
                                        </p>
                                    </div>
                                </div>

                                <div class="shrink-0 text-right tabular-nums">
                                    <p
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        <MoneyDisplay :amount="cat.amount" />
                                    </p>
                                    <p
                                        class="text-xs font-medium text-muted-foreground"
                                    >
                                        {{
                                            formatReportPercent(cat.percentage)
                                        }}
                                    </p>
                                </div>
                            </div>

                            <progress
                                class="finova-progress mt-2.5 block h-1.5 w-full"
                                :value="Math.min(100, cat.percentage)"
                                max="100"
                                :style="{ '--progress-fill': cat.color }"
                                :aria-label="`Proporsi ${localizeCategoryName(cat.name)}`"
                            />
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ================================================================ -->
        <!-- 4. TREN KEKAYAAN BERSIH                                           -->
        <!-- ================================================================ -->
        <div
            v-else-if="netWorthData"
            id="report-panel-net_worth"
            role="tabpanel"
            aria-labelledby="report-tab-net_worth"
            class="flex flex-col gap-5 lg:gap-6"
        >
            <!-- Summary Strip -->
            <section
                aria-label="Ringkasan kekayaan bersih"
                class="@container overflow-hidden rounded-xl border bg-card"
            >
                <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-4">
                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Kekayaan Bersih
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                        >
                            <MoneyDisplay
                                :amount="netWorthData.summary.current_net_worth"
                            />
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Aset dikurangi utang
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Aset
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                        >
                            <MoneyDisplay
                                :amount="netWorthData.summary.total_assets"
                            />
                        </p>
                        <p
                            class="mt-0.5 truncate text-xs text-muted-foreground tabular-nums"
                        >
                            Kas
                            <MoneyDisplay
                                :amount="netWorthData.summary.total_cash"
                            />
                            · Inv
                            <MoneyDisplay
                                :amount="netWorthData.summary.total_investments"
                            />
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Utang
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-rose-600 tabular-nums sm:text-lg dark:text-rose-400"
                        >
                            <MoneyDisplay
                                :amount="netWorthData.summary.total_liabilities"
                            />
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Kewajiban aktif
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Pertumbuhan Periode
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                            :class="
                                netWorthData.summary.net_worth_growth >= 0
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-rose-600 dark:text-rose-400'
                            "
                        >
                            <MoneyDisplay
                                :amount="netWorthData.summary.net_worth_growth"
                                show-sign
                            />
                        </p>
                        <p
                            class="mt-0.5 text-xs font-medium tabular-nums"
                            :class="
                                netWorthData.summary.growth_percentage >= 0
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-rose-600 dark:text-rose-400'
                            "
                        >
                            {{
                                formatReportPercent(
                                    netWorthData.summary.growth_percentage,
                                    true,
                                )
                            }}
                            pada periode ini
                        </p>
                    </div>
                </div>
            </section>

            <!-- Chart -->
            <section class="rounded-xl border bg-card p-4 sm:p-6">
                <div class="mb-4">
                    <h2 class="text-base font-semibold tracking-tight">
                        Tren Kekayaan Bersih
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Perbandingan kekayaan bersih, total aset, dan total
                        utang ({{ netWorthData.summary.points_count }} titik
                        data).
                    </p>
                </div>

                <NetWorthTrendChart
                    :labels="netWorthData.chart.labels"
                    :net-worth="netWorthData.chart.net_worth"
                    :total-assets="netWorthData.chart.total_assets"
                    :total-liabilities="netWorthData.chart.total_liabilities"
                />
            </section>

            <!-- Snapshot History Table -->
            <section class="overflow-hidden rounded-xl border bg-card">
                <div
                    class="flex items-center justify-between gap-3 border-b px-4 py-3.5 sm:px-5 sm:py-4"
                >
                    <h2
                        id="table-heading-net-worth"
                        class="text-base font-semibold tracking-tight"
                    >
                        Riwayat Snapshot Kekayaan
                    </h2>
                    <span class="text-xs text-muted-foreground tabular-nums">
                        {{ netWorthData.table.length }} catatan
                    </span>
                </div>

                <div
                    v-if="netWorthData.table.length > 0"
                    tabindex="0"
                    role="region"
                    aria-labelledby="table-heading-net-worth"
                    class="finova-table-wrapper"
                >
                    <table
                        class="finova-responsive-table"
                        :style="netWorthTableStyle"
                    >
                        <thead>
                            <tr>
                                <th scope="col" class="text-left">Tanggal</th>
                                <th scope="col" class="text-right">
                                    Kas &amp; Bank
                                </th>
                                <th scope="col" class="text-right">
                                    Investasi
                                </th>
                                <th scope="col" class="text-right">Utang</th>
                                <th scope="col" class="text-right">
                                    Kekayaan Bersih
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in netWorthData.table"
                                :key="`${row.date}-${row.label}`"
                            >
                                <th scope="row">
                                    {{
                                        formatSnapshotDateLabel(
                                            row.date,
                                            row.label,
                                        )
                                    }}
                                </th>
                                <td class="text-right text-muted-foreground">
                                    <MoneyDisplay :amount="row.total_cash" />
                                </td>
                                <td
                                    class="text-right text-emerald-600 dark:text-emerald-400"
                                >
                                    <MoneyDisplay
                                        :amount="row.total_investments"
                                    />
                                </td>
                                <td
                                    class="text-right text-rose-600 dark:text-rose-400"
                                >
                                    <MoneyDisplay
                                        :amount="row.total_liabilities"
                                    />
                                </td>
                                <td class="text-right font-semibold">
                                    <MoneyDisplay :amount="row.net_worth" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-else
                    class="px-4 py-10 text-center text-sm text-muted-foreground"
                >
                    Belum ada snapshot kekayaan bersih pada periode ini.
                </div>
            </section>
        </div>

        <!-- ================================================================ -->
        <!-- 5. ALOKASI ASET                                                   -->
        <!-- ================================================================ -->
        <div
            v-else-if="assetAllocationData"
            id="report-panel-asset_allocation"
            role="tabpanel"
            aria-labelledby="report-tab-asset_allocation"
            class="flex flex-col gap-5 lg:gap-6"
        >
            <!-- Summary Strip -->
            <section
                aria-label="Ringkasan portofolio aset"
                class="@container overflow-hidden rounded-xl border bg-card"
            >
                <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-3">
                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Total Portofolio
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                        >
                            <MoneyDisplay
                                :amount="
                                    assetAllocationData.metrics.total_value
                                "
                            />
                        </p>
                        <p
                            class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                        >
                            {{ assetAllocationData.metrics.assets_count }} aset
                            tercatat
                        </p>
                    </div>

                    <div class="bg-card px-4 py-3.5 sm:px-5 sm:py-4">
                        <p class="text-xs font-medium text-muted-foreground">
                            Aset Investasi
                        </p>
                        <p
                            class="mt-1 text-base font-semibold tracking-tight text-primary tabular-nums sm:text-lg"
                        >
                            <MoneyDisplay
                                :amount="
                                    assetAllocationData.metrics
                                        .investments_value
                                "
                            />
                        </p>
                        <p
                            class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                        >
                            {{ assetAllocationData.metrics.investments_count }}
                            instrumen
                        </p>
                    </div>

                    <div
                        class="col-span-2 flex items-center justify-between gap-3 bg-card px-4 py-3.5 sm:px-5 sm:py-4 @md:col-span-1 @md:block"
                    >
                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Aset Riil &amp; Emas
                            </p>
                            <p
                                class="mt-0.5 text-xs text-muted-foreground tabular-nums @md:hidden"
                            >
                                {{
                                    assetAllocationData.metrics
                                        .other_assets_count
                                }}
                                aset fisik
                            </p>
                        </div>
                        <div class="text-right @md:text-left">
                            <p
                                class="text-base font-semibold tracking-tight text-amber-600 tabular-nums sm:text-lg @md:mt-1 dark:text-amber-400"
                            >
                                <MoneyDisplay
                                    :amount="
                                        assetAllocationData.metrics
                                            .other_assets_value
                                    "
                                />
                            </p>
                            <p
                                class="mt-0.5 hidden text-xs text-muted-foreground tabular-nums @md:block"
                            >
                                {{
                                    assetAllocationData.metrics
                                        .other_assets_count
                                }}
                                aset fisik
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Allocation Breakdown -->
            <section class="rounded-xl border bg-card p-4 sm:p-6">
                <div
                    class="mb-5 flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
                >
                    <div>
                        <h2 class="text-base font-semibold tracking-tight">
                            Komposisi Portofolio
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Diversifikasi nilai berdasarkan seluruh kelas aset
                            yang Anda miliki.
                        </p>
                    </div>

                    <Link
                        href="/assets"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium text-foreground transition-colors hover:bg-accent"
                    >
                        Kelola Aset
                        <ArrowRight class="size-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <div
                    v-if="
                        assetAllocationData.allocation.items.length === 0 ||
                        assetAllocationData.metrics.total_value <= 0
                    "
                    class="flex flex-col items-center justify-center rounded-lg border border-dashed px-4 py-12 text-center"
                >
                    <div
                        class="flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                    >
                        <Layers class="size-5" aria-hidden="true" />
                    </div>
                    <p class="mt-3 text-sm font-semibold text-foreground">
                        Portofolio aset masih kosong
                    </p>
                    <p
                        class="mt-1 max-w-xs text-xs text-pretty text-muted-foreground"
                    >
                        Tambahkan saham, reksa dana, kripto, emas, atau properti
                        untuk melihat distribusi alokasi aset Anda.
                    </p>
                    <Link
                        href="/assets/create"
                        class="mt-4 inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        Tambah Aset
                    </Link>
                </div>

                <div
                    v-else
                    class="grid grid-cols-1 items-center gap-6 lg:grid-cols-12 lg:gap-8"
                >
                    <div class="flex justify-center py-2 lg:col-span-5">
                        <AssetAllocationDonutChart
                            :allocation="assetAllocationData.allocation"
                            :show-legend="false"
                        />
                    </div>

                    <div class="divide-y divide-border lg:col-span-7">
                        <div
                            v-for="item in assetAllocationData.allocation.items"
                            :key="item.type"
                            class="py-3.5 first:pt-0 last:pb-0"
                        >
                            <div
                                class="flex items-center justify-between gap-3"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span
                                        class="size-2.5 shrink-0 rounded-full"
                                        :style="{ backgroundColor: item.color }"
                                        aria-hidden="true"
                                    />
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-sm font-medium text-foreground"
                                        >
                                            {{
                                                translateAssetAllocationLabel(
                                                    item.label,
                                                )
                                            }}
                                        </p>
                                        <p
                                            class="text-xs text-muted-foreground tabular-nums"
                                        >
                                            {{ item.count }} aset
                                        </p>
                                    </div>
                                </div>

                                <div class="shrink-0 text-right tabular-nums">
                                    <p
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        <MoneyDisplay :amount="item.value" />
                                    </p>
                                    <p
                                        class="text-xs font-medium text-muted-foreground"
                                    >
                                        {{
                                            formatReportPercent(item.percentage)
                                        }}
                                    </p>
                                </div>
                            </div>

                            <progress
                                class="finova-progress mt-2.5 block h-1.5 w-full"
                                :value="Math.min(100, item.percentage)"
                                max="100"
                                :style="{ '--progress-fill': item.color }"
                                :aria-label="`Proporsi ${translateAssetAllocationLabel(item.label)}`"
                            />
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
