<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    CheckCircle2,
    Flame,
    HeartHandshake,
    Plus,
    ShieldCheck,
    Sparkles,
    Target,
    Trash2,
    TrendingUp,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import CompoundProjectionChart from '@/components/Tools/CompoundProjectionChart.vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Simulasi & Skor Kesehatan', href: '/tools' }],
    },
});

interface HealthPillar {
    key: string;
    label: string;
    score: number;
    max: number;
    metric: string;
    target: string;
    href: string;
}

interface HealthRecommendation {
    title: string;
    detail: string;
    href: string;
    cta: string;
}

interface SimDebtItem {
    id: string;
    name: string;
    balance: number;
    interest_rate: number;
    minimum_payment: number;
}

interface FinancialHealthAnalysis {
    score: number;
    grade: string;
    label: string;
    tone: 'positive' | 'warning' | 'danger';
    pillars: HealthPillar[];
    recommendations: HealthRecommendation[];
    baselines: {
        total_cash: number;
        total_investments: number;
        gold_value: number;
        total_liabilities: number;
        avg_monthly_income: number;
        avg_monthly_expense: number;
        liabilities: SimDebtItem[];
    };
}

const props = defineProps<{
    analysis: FinancialHealthAnalysis;
    initialTab?: string;
}>();

type ToolTab = 'health' | 'debt' | 'emergency' | 'compound' | 'zakat';

const VALID_TABS: ToolTab[] = [
    'health',
    'debt',
    'emergency',
    'compound',
    'zakat',
];

const activeTab = ref<ToolTab>(
    VALID_TABS.includes(props.initialTab as ToolTab)
        ? (props.initialTab as ToolTab)
        : 'health',
);

const tabs: Array<{ id: ToolTab; label: string; icon: any }> = [
    { id: 'health', label: 'Skor Kesehatan', icon: Activity },
    { id: 'debt', label: 'Pelunasan Utang', icon: Flame },
    { id: 'emergency', label: 'Dana Darurat', icon: ShieldCheck },
    { id: 'compound', label: 'Bunga Majemuk', icon: TrendingUp },
    { id: 'zakat', label: 'Kalkulator Zakat', icon: HeartHandshake },
];

// =========================================================================
// TAB 1: HEALTH SCORE HELPERS
// =========================================================================
const scoreRingColor = computed(() => {
    if (props.analysis.score >= 70) {
        return '#10b981';
    }

    if (props.analysis.score >= 50) {
        return '#f59e0b';
    }

    return '#f43f5e';
});

const gradeBadgeClass = computed(() => {
    if (props.analysis.score >= 70) {
        return 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/20';
    }

    if (props.analysis.score >= 50) {
        return 'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/20';
    }

    return 'bg-rose-500/10 text-rose-700 dark:text-rose-400 border-rose-500/20';
});

// =========================================================================
// TAB 2: DEBT PAYOFF SIMULATOR (AVALANCHE VS SNOWBALL)
// =========================================================================
const simDebts = ref<SimDebtItem[]>(
    props.analysis.baselines.liabilities.length > 0
        ? props.analysis.baselines.liabilities.map((d) => ({ ...d }))
        : [
              {
                  id: 'sample-1',
                  name: 'Kartu Kredit (Contoh)',
                  balance: 8000000,
                  interest_rate: 21,
                  minimum_payment: 500000,
              },
              {
                  id: 'sample-2',
                  name: 'Cicilan Gadget (Contoh)',
                  balance: 4500000,
                  interest_rate: 12,
                  minimum_payment: 450000,
              },
          ],
);
const isUsingSampleDebts = ref(
    props.analysis.baselines.liabilities.length === 0,
);
const extraMonthlyDebtPayment = ref<number | null>(1000000);
const preferredDebtStrategy = ref<'avalanche' | 'snowball'>('avalanche');

const newDebtName = ref('');
const newDebtBalance = ref<number | null>(null);
const newDebtRate = ref<number>(12);
const newDebtMinPay = ref<number | null>(null);

const addSimDebt = () => {
    const balance = Number(newDebtBalance.value ?? 0);

    if (!newDebtName.value.trim() || balance <= 0) {
        return;
    }

    if (isUsingSampleDebts.value) {
        simDebts.value = [];
        isUsingSampleDebts.value = false;
    }

    const minPay =
        Number(newDebtMinPay.value ?? 0) > 0
            ? Number(newDebtMinPay.value)
            : Math.max(100000, Math.round(balance * 0.05));

    simDebts.value.push({
        id: `custom-${Date.now()}`,
        name: newDebtName.value.trim(),
        balance,
        interest_rate: Math.max(0, Number(newDebtRate.value ?? 0)),
        minimum_payment: minPay,
    });

    newDebtName.value = '';
    newDebtBalance.value = null;
    newDebtRate.value = 12;
    newDebtMinPay.value = null;
};

const removeSimDebt = (id: string) => {
    simDebts.value = simDebts.value.filter((d) => d.id !== id);
};

interface StrategySimulationResult {
    months: number;
    capped: boolean;
    totalInterest: number;
    totalPaid: number;
    payoffOrder: Array<{ name: string; paidMonth: number }>;
}

const runDebtSimulation = (
    debts: SimDebtItem[],
    extraBudget: number,
    strategy: 'avalanche' | 'snowball',
): StrategySimulationResult => {
    const active = debts
        .filter((d) => d.balance > 0)
        .map((d) => ({
            name: d.name,
            balance: d.balance,
            monthlyRate: Math.max(0, d.interest_rate) / 100 / 12,
            minPay: Math.max(50000, d.minimum_payment),
            paidMonth: 0,
        }));

    if (active.length === 0) {
        return {
            months: 0,
            capped: false,
            totalInterest: 0,
            totalPaid: 0,
            payoffOrder: [],
        };
    }

    const totalBaseMin = active.reduce((s, d) => s + d.minPay, 0);
    const totalMonthlyPool = totalBaseMin + Math.max(0, extraBudget);

    let month = 0;
    let totalInterest = 0;
    let totalPaid = 0;
    const payoffOrder: Array<{ name: string; paidMonth: number }> = [];
    const MAX_MONTHS = 360;

    while (active.some((d) => d.balance > 0.5) && month < MAX_MONTHS) {
        month++;

        // 1. Accrue monthly interest
        for (const d of active) {
            if (d.balance <= 0) {
                continue;
            }

            const interest = d.balance * d.monthlyRate;
            d.balance += interest;
            totalInterest += interest;
        }

        // 2. Pay minimum on every remaining debt
        let remainingPool = totalMonthlyPool;

        for (const d of active) {
            if (d.balance <= 0) {
                continue;
            }

            const payment = Math.min(d.balance, d.minPay, remainingPool);
            d.balance -= payment;
            remainingPool -= payment;
            totalPaid += payment;

            if (d.balance <= 0.5 && d.paidMonth === 0) {
                d.balance = 0;
                d.paidMonth = month;
                payoffOrder.push({ name: d.name, paidMonth: month });
            }
        }

        // 3. Apply remaining pool to priority target
        if (remainingPool > 0) {
            const targets = active
                .filter((d) => d.balance > 0)
                .sort((a, b) =>
                    strategy === 'avalanche'
                        ? b.monthlyRate - a.monthlyRate || a.balance - b.balance
                        : a.balance - b.balance ||
                          b.monthlyRate - a.monthlyRate,
                );

            for (const target of targets) {
                if (remainingPool <= 0) {
                    break;
                }

                const extra = Math.min(target.balance, remainingPool);
                target.balance -= extra;
                remainingPool -= extra;
                totalPaid += extra;

                if (target.balance <= 0.5 && target.paidMonth === 0) {
                    target.balance = 0;
                    target.paidMonth = month;
                    payoffOrder.push({ name: target.name, paidMonth: month });
                }
            }
        }
    }

    return {
        months: month,
        capped: active.some((d) => d.balance > 0.5),
        totalInterest: Math.round(totalInterest),
        totalPaid: Math.round(totalPaid),
        payoffOrder,
    };
};

const avalancheResult = computed(() =>
    runDebtSimulation(
        simDebts.value,
        Number(extraMonthlyDebtPayment.value ?? 0),
        'avalanche',
    ),
);

const snowballResult = computed(() =>
    runDebtSimulation(
        simDebts.value,
        Number(extraMonthlyDebtPayment.value ?? 0),
        'snowball',
    ),
);

const interestSavedWithAvalanche = computed(() =>
    Math.max(
        0,
        snowballResult.value.totalInterest -
            avalancheResult.value.totalInterest,
    ),
);

const activeDebtResult = computed(() =>
    preferredDebtStrategy.value === 'avalanche'
        ? avalancheResult.value
        : snowballResult.value,
);

const formatMonthsDuration = (months: number, capped = false): string => {
    if (months <= 0) {
        return '0 bulan';
    }

    const years = Math.floor(months / 12);
    const rem = months % 12;
    const suffix = capped ? '+' : '';

    if (years === 0) {
        return `${months} bulan${suffix}`;
    }

    if (rem === 0) {
        return `${years} tahun${suffix}`;
    }

    return `${years} thn ${rem} bln${suffix}`;
};

// =========================================================================
// TAB 3: EMERGENCY FUND CALCULATOR
// =========================================================================
const monthlyLivingExpense = ref<number | null>(
    props.analysis.baselines.avg_monthly_expense > 0
        ? props.analysis.baselines.avg_monthly_expense
        : 5000000,
);
const currentEmergencyCash = ref<number | null>(
    props.analysis.baselines.total_cash,
);
const emergencyTargetMonths = ref<number>(6);

const emergencyTargetAmount = computed(
    () =>
        Math.max(0, Number(monthlyLivingExpense.value ?? 0)) *
        emergencyTargetMonths.value,
);
const emergencyGap = computed(() =>
    Math.max(
        0,
        emergencyTargetAmount.value -
            Math.max(0, Number(currentEmergencyCash.value ?? 0)),
    ),
);
const emergencyCoverageMonths = computed(() => {
    const exp = Number(monthlyLivingExpense.value ?? 0);

    if (exp <= 0) {
        return 0;
    }

    return (
        Math.round((Number(currentEmergencyCash.value ?? 0) / exp) * 10) / 10
    );
});
const emergencyProgressPct = computed(() => {
    if (emergencyTargetAmount.value <= 0) {
        return 100;
    }

    return Math.min(
        100,
        Math.round(
            (Math.max(0, Number(currentEmergencyCash.value ?? 0)) /
                emergencyTargetAmount.value) *
                100,
        ),
    );
});
const createEmergencyGoalUrl = computed(() => {
    const target = Math.max(100000, emergencyTargetAmount.value);

    return `/goals/create?name=${encodeURIComponent('Dana Darurat')}&target_amount=${target}`;
});

// =========================================================================
// TAB 4: COMPOUND INTEREST & RETIREMENT SIMULATOR
// =========================================================================
const initialCapital = ref<number | null>(
    props.analysis.baselines.total_investments > 0
        ? props.analysis.baselines.total_investments
        : 5000000,
);
const monthlyContribution = ref<number | null>(1500000);
const annualReturnPct = ref<number>(10);
const investmentYears = ref<number>(10);
const annualInflationPct = ref<number>(4);

const compoundProjection = computed(() => {
    const principal0 = Math.max(0, Number(initialCapital.value ?? 0));
    const monthly = Math.max(0, Number(monthlyContribution.value ?? 0));
    const r = Math.max(0, Number(annualReturnPct.value ?? 0)) / 100 / 12;
    const years = Math.min(40, Math.max(1, Number(investmentYears.value ?? 1)));
    const infl = Math.max(0, Number(annualInflationPct.value ?? 0)) / 100;

    let balance = principal0;
    let totalDeposited = principal0;

    const labels: string[] = [];
    const principalSeries: number[] = [];
    const interestSeries: number[] = [];

    for (let y = 1; y <= years; y++) {
        for (let m = 0; m < 12; m++) {
            balance = balance * (1 + r) + monthly;
            totalDeposited += monthly;
        }

        labels.push(`Thn ${y}`);
        principalSeries.push(Math.round(totalDeposited));
        interestSeries.push(Math.max(0, Math.round(balance - totalDeposited)));
    }

    const finalNominal = Math.round(balance);
    const totalProfit = Math.max(0, finalNominal - Math.round(totalDeposited));
    const realValue = Math.round(finalNominal / Math.pow(1 + infl, years));

    return {
        labels,
        principalSeries,
        interestSeries,
        finalNominal,
        totalDeposited: Math.round(totalDeposited),
        totalProfit,
        realValue,
    };
});

// =========================================================================
// TAB 5: ZAKAT MAAL & PENGHASILAN CALCULATOR
// =========================================================================
const zakatMode = ref<'maal' | 'income'>('maal');
const goldPricePerGram = ref<number | null>(1500000);

// Maal inputs
const zakatCash = ref<number | null>(props.analysis.baselines.total_cash);
const zakatGold = ref<number | null>(props.analysis.baselines.gold_value);
const zakatInvestments = ref<number | null>(
    props.analysis.baselines.total_investments,
);
const zakatShortTermDebt = ref<number | null>(0);

const nisabAnnual = computed(
    () => Math.max(0, Number(goldPricePerGram.value ?? 0)) * 85,
);
const nisabMonthly = computed(() => Math.round(nisabAnnual.value / 12));

const netZakatableWealth = computed(() =>
    Math.max(
        0,
        Number(zakatCash.value ?? 0) +
            Number(zakatGold.value ?? 0) +
            Number(zakatInvestments.value ?? 0) -
            Number(zakatShortTermDebt.value ?? 0),
    ),
);
const isMaalObligatory = computed(
    () =>
        nisabAnnual.value > 0 && netZakatableWealth.value >= nisabAnnual.value,
);
const zakatMaalAmount = computed(() =>
    isMaalObligatory.value ? Math.round(netZakatableWealth.value * 0.025) : 0,
);

// Penghasilan inputs
const zakatMonthlySalary = ref<number | null>(
    props.analysis.baselines.avg_monthly_income > 0
        ? props.analysis.baselines.avg_monthly_income
        : 10000000,
);
const zakatMonthlyOther = ref<number | null>(0);
const totalMonthlyIncome = computed(
    () =>
        Math.max(0, Number(zakatMonthlySalary.value ?? 0)) +
        Math.max(0, Number(zakatMonthlyOther.value ?? 0)),
);
const isIncomeObligatory = computed(
    () =>
        nisabMonthly.value > 0 &&
        totalMonthlyIncome.value >= nisabMonthly.value,
);
const zakatIncomeMonthly = computed(() =>
    isIncomeObligatory.value ? Math.round(totalMonthlyIncome.value * 0.025) : 0,
);
const createZakatTransactionUrl = computed(() => {
    const isMaal = zakatMode.value === 'maal';
    const amount = isMaal ? zakatMaalAmount.value : zakatIncomeMonthly.value;
    const description = isMaal
        ? 'Penyaluran Zakat Maal'
        : 'Penyaluran Zakat Penghasilan';
    const params = new URLSearchParams({
        type: 'expense',
        description,
    });

    if (amount > 0) {
        params.set('amount', String(amount));
    }

    return `/transactions/create?${params.toString()}`;
});
</script>

<template>
    <Head title="Simulasi & Skor Kesehatan Keuangan" />

    <div
        class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div class="min-w-0">
            <h1 class="text-2xl font-semibold tracking-tight text-balance">
                Simulasi &amp; Skor Kesehatan Keuangan
            </h1>
            <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                Evaluasi kesehatan finansial secara menyeluruh dan jalankan
                simulasi cerdas berdasarkan data keuangan Anda.
            </p>
        </div>

        <!-- Horizontal Scrollable Tool Tabs -->
        <div
            class="finova-scroll-fade flex items-center gap-1.5 border-b pb-3"
            role="tablist"
            aria-label="Alat simulasi dan kesehatan keuangan"
        >
            <button
                v-for="tab in tabs"
                :key="tab.id"
                type="button"
                role="tab"
                :aria-selected="activeTab === tab.id"
                class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors"
                :class="
                    activeTab === tab.id
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                "
                @click="activeTab = tab.id"
            >
                <component :is="tab.icon" class="size-4" aria-hidden="true" />
                <span>{{ tab.label }}</span>
            </button>
        </div>

        <!-- ================================================================ -->
        <!-- TAB 1: FINANCIAL HEALTH SCORE                                    -->
        <!-- ================================================================ -->
        <section
            v-if="activeTab === 'health'"
            key="panel-health"
            class="finova-panel-in space-y-5"
        >
            <!-- Hero Score Card -->
            <div
                class="grid grid-cols-1 gap-6 rounded-xl border bg-card p-5 md:grid-cols-[auto_1fr] md:items-center md:p-6"
            >
                <div class="flex flex-col items-center gap-2">
                    <div class="finova-progress-ring-wrapper">
                        <progress
                            class="finova-progress-ring"
                            :value="analysis.score"
                            max="100"
                            :style="{
                                '--size': '132px',
                                '--thickness': '11px',
                                '--value': analysis.score,
                                '--fill-color': scoreRingColor,
                            }"
                            aria-label="Skor kesehatan keuangan"
                        />
                        <div class="finova-progress-ring-content text-center">
                            <span
                                class="block text-3xl font-bold tracking-tight tabular-nums"
                            >
                                {{ analysis.score }}
                            </span>
                            <span
                                class="block text-[11px] font-medium text-muted-foreground"
                            >
                                dari 100
                            </span>
                        </div>
                    </div>
                    <span
                        class="inline-flex items-center rounded-full border px-3 py-0.5 text-xs font-semibold"
                        :class="gradeBadgeClass"
                    >
                        Grade {{ analysis.grade }} &middot; {{ analysis.label }}
                    </span>
                </div>

                <!-- 5 Pillars Breakdown -->
                <div class="space-y-3.5">
                    <div>
                        <h2 class="text-base font-semibold text-foreground">
                            Rincian 5 Pilar Kesehatan Finansial
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Dihitung otomatis dari rasio tabungan 3 bulan,
                            kecukupan dana darurat, utang vs aset, disiplin
                            anggaran, dan diversifikasi portofolio.
                        </p>
                    </div>

                    <div class="divide-y rounded-xl border">
                        <Link
                            v-for="pillar in analysis.pillars"
                            :key="pillar.key"
                            :href="pillar.href"
                            class="flex flex-col gap-2 px-4 py-3 transition-colors hover:bg-accent/50 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0 sm:w-56">
                                <p class="text-sm font-medium text-foreground">
                                    {{ pillar.label }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    {{ pillar.metric }} &middot;
                                    {{ pillar.target }}
                                </p>
                            </div>
                            <div
                                class="flex flex-1 items-center gap-3 sm:max-w-xs"
                            >
                                <progress
                                    class="finova-progress block h-2 flex-1"
                                    :style="{
                                        '--progress-fill':
                                            pillar.score / pillar.max >= 0.7
                                                ? '#10b981'
                                                : pillar.score / pillar.max >=
                                                    0.45
                                                  ? '#f59e0b'
                                                  : '#ef4444',
                                    }"
                                    :value="pillar.score"
                                    :max="pillar.max"
                                    :aria-label="`Skor ${pillar.label}`"
                                />
                                <span
                                    class="w-12 shrink-0 text-right text-xs font-semibold tabular-nums"
                                >
                                    {{ pillar.score }}/{{ pillar.max }}
                                </span>
                                <ArrowRight
                                    class="size-3.5 shrink-0 text-muted-foreground"
                                    aria-hidden="true"
                                />
                            </div>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Actionable Recommendations -->
            <div class="overflow-hidden rounded-xl border bg-card">
                <div class="flex items-center gap-2 border-b px-5 py-4">
                    <Sparkles class="size-4 text-primary" aria-hidden="true" />
                    <h2 class="text-sm font-semibold text-foreground">
                        Langkah Prioritas untuk Meningkatkan Skor
                    </h2>
                </div>

                <div
                    v-if="analysis.recommendations.length === 0"
                    class="flex items-center gap-3 px-5 py-6 text-sm text-emerald-700 dark:text-emerald-400"
                >
                    <CheckCircle2 class="size-5 shrink-0" aria-hidden="true" />
                    <span>
                        Luar biasa! Seluruh pilar kesehatan finansial Anda sudah
                        berada di zona optimal. Pertahankan konsistensi ini.
                    </span>
                </div>

                <ul v-else class="divide-y">
                    <li
                        v-for="rec in analysis.recommendations"
                        :key="rec.title"
                        class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-foreground">
                                {{ rec.title }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ rec.detail }}
                            </p>
                        </div>
                        <Link
                            :href="rec.href"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-lg border bg-card px-3 py-1.5 text-xs font-medium text-foreground transition-colors hover:bg-accent"
                        >
                            {{ rec.cta }}
                            <ArrowRight class="size-3.5" aria-hidden="true" />
                        </Link>
                    </li>
                </ul>
            </div>
        </section>

        <!-- ================================================================ -->
        <!-- TAB 2: DEBT PAYOFF SIMULATOR (AVALANCHE VS SNOWBALL)             -->
        <!-- ================================================================ -->
        <section
            v-else-if="activeTab === 'debt'"
            key="panel-debt"
            class="finova-panel-in space-y-5"
        >
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- Left: Debt list & Extra payment controls -->
                <div class="space-y-4 lg:col-span-5">
                    <div class="space-y-4 rounded-xl border bg-card p-5">
                        <div>
                            <h2 class="text-sm font-semibold text-foreground">
                                Anggaran Tambahan Bulanan
                            </h2>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Dana ekstra di atas total cicilan minimum untuk
                                mempercepat pelunasan utang.
                            </p>
                        </div>

                        <MoneyInput
                            id="extra-debt-pay"
                            v-model="extraMonthlyDebtPayment"
                            placeholder="0"
                        />

                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="preset in [0, 500000, 1000000, 2000000]"
                                :key="preset"
                                type="button"
                                class="rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                                :class="
                                    extraMonthlyDebtPayment === preset
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                                "
                                @click="extraMonthlyDebtPayment = preset"
                            >
                                {{
                                    preset === 0
                                        ? 'Tanpa Ekstra'
                                        : `+Rp ${(preset / 1000000).toLocaleString('id-ID')} jt`
                                }}
                            </button>
                        </div>
                    </div>

                    <!-- Debt Items List -->
                    <div class="overflow-hidden rounded-xl border bg-card">
                        <div class="border-b px-5 py-3.5">
                            <div class="flex items-center justify-between">
                                <h2
                                    class="text-sm font-semibold text-foreground"
                                >
                                    Daftar Utang Simulasi ({{
                                        simDebts.length
                                    }})
                                </h2>
                                <span
                                    v-if="isUsingSampleDebts"
                                    class="rounded-md bg-muted px-2 py-0.5 text-[10px] font-medium text-muted-foreground"
                                >
                                    Data Contoh
                                </span>
                            </div>
                        </div>

                        <ul v-if="simDebts.length > 0" class="divide-y text-sm">
                            <li
                                v-for="debt in simDebts"
                                :key="debt.id"
                                class="flex items-center justify-between gap-3 px-5 py-3"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ debt.name }}
                                    </p>
                                    <p
                                        class="text-xs text-muted-foreground tabular-nums"
                                    >
                                        Saldo
                                        <MoneyDisplay
                                            :amount="debt.balance"
                                            disable-mask
                                        />
                                        &middot; Bunga
                                        {{ debt.interest_rate }}%/thn &middot;
                                        Min
                                        <MoneyDisplay
                                            :amount="debt.minimum_payment"
                                            disable-mask
                                        />/bln
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-muted-foreground hover:bg-destructive/10 hover:text-destructive"
                                    :aria-label="`Hapus ${debt.name} dari simulasi`"
                                    @click="removeSimDebt(debt.id)"
                                >
                                    <Trash2
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                </button>
                            </li>
                        </ul>

                        <!-- Quick Add Hypothetical Debt -->
                        <form
                            class="space-y-2.5 border-t bg-muted/20 p-4"
                            @submit.prevent="addSimDebt"
                        >
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Tambah utang ke simulasi (tidak mengubah data
                                asli)
                            </p>
                            <input
                                v-model="newDebtName"
                                type="text"
                                placeholder="Nama utang (mis. KTA / Paylater)"
                                class="flex min-h-10 w-full rounded-lg border border-input bg-background px-3 py-1.5 text-sm"
                            />
                            <div class="grid grid-cols-2 gap-2">
                                <MoneyInput
                                    v-model="newDebtBalance"
                                    placeholder="Sisa saldo"
                                />
                                <input
                                    v-model.number="newDebtRate"
                                    type="number"
                                    step="0.1"
                                    min="0"
                                    max="100"
                                    placeholder="Bunga %/thn"
                                    class="flex min-h-10 w-full rounded-lg border border-input bg-background px-3 py-1.5 text-sm"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex-1">
                                    <MoneyInput
                                        v-model="newDebtMinPay"
                                        placeholder="Cicilan min/bln (opsional)"
                                    />
                                </div>
                                <button
                                    type="submit"
                                    class="inline-flex min-h-10 shrink-0 items-center gap-1 rounded-lg bg-primary px-3.5 text-xs font-medium text-primary-foreground hover:bg-primary/90"
                                >
                                    <Plus class="size-3.5" aria-hidden="true" />
                                    Tambah
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right: Strategy Comparison & Payoff Order -->
                <div class="space-y-4 lg:col-span-7">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <!-- Avalanche Card -->
                        <button
                            type="button"
                            class="flex flex-col rounded-xl border bg-card p-5 text-left transition-colors"
                            :class="
                                preferredDebtStrategy === 'avalanche'
                                    ? 'border-primary ring-2 ring-primary/20'
                                    : 'hover:border-foreground/20'
                            "
                            @click="preferredDebtStrategy = 'avalanche'"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                >
                                    Metode Avalanche
                                </span>
                                <span
                                    class="rounded-md bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold text-emerald-700 dark:text-emerald-400"
                                >
                                    Hemat Bunga
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Lunasi bunga tertinggi terlebih dahulu.
                            </p>
                            <p
                                class="mt-4 text-2xl font-bold tracking-tight tabular-nums"
                            >
                                {{
                                    formatMonthsDuration(
                                        avalancheResult.months,
                                        avalancheResult.capped,
                                    )
                                }}
                            </p>
                            <p
                                class="mt-1 text-xs text-muted-foreground tabular-nums"
                            >
                                Total bunga:
                                <strong class="text-foreground">
                                    <MoneyDisplay
                                        :amount="avalancheResult.totalInterest"
                                        disable-mask
                                    />
                                </strong>
                            </p>
                        </button>

                        <!-- Snowball Card -->
                        <button
                            type="button"
                            class="flex flex-col rounded-xl border bg-card p-5 text-left transition-colors"
                            :class="
                                preferredDebtStrategy === 'snowball'
                                    ? 'border-primary ring-2 ring-primary/20'
                                    : 'hover:border-foreground/20'
                            "
                            @click="preferredDebtStrategy = 'snowball'"
                        >
                            <div class="flex items-center justify-between">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                >
                                    Metode Snowball
                                </span>
                                <span
                                    class="rounded-md bg-blue-500/10 px-2 py-0.5 text-[10px] font-semibold text-blue-700 dark:text-blue-400"
                                >
                                    Cepat Termotivasi
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-muted-foreground">
                                Lunasi saldo terkecil terlebih dahulu.
                            </p>
                            <p
                                class="mt-4 text-2xl font-bold tracking-tight tabular-nums"
                            >
                                {{
                                    formatMonthsDuration(
                                        snowballResult.months,
                                        snowballResult.capped,
                                    )
                                }}
                            </p>
                            <p
                                class="mt-1 text-xs text-muted-foreground tabular-nums"
                            >
                                Total bunga:
                                <strong class="text-foreground">
                                    <MoneyDisplay
                                        :amount="snowballResult.totalInterest"
                                        disable-mask
                                    />
                                </strong>
                            </p>
                        </button>
                    </div>

                    <div
                        v-if="interestSavedWithAvalanche > 0"
                        class="flex items-center gap-2.5 rounded-xl border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 text-xs text-emerald-800 dark:text-emerald-300"
                    >
                        <CheckCircle2
                            class="size-4 shrink-0"
                            aria-hidden="true"
                        />
                        <span>
                            Dengan metode <strong>Avalanche</strong>, Anda
                            menghemat sekitar
                            <strong>
                                <MoneyDisplay
                                    :amount="interestSavedWithAvalanche"
                                    disable-mask
                                />
                            </strong>
                            biaya bunga dibandingkan Snowball.
                        </span>
                    </div>

                    <!-- Payoff Sequence -->
                    <div class="overflow-hidden rounded-xl border bg-card">
                        <div class="border-b px-5 py-3.5">
                            <h3 class="text-sm font-semibold text-foreground">
                                Urutan Pelunasan ({{
                                    preferredDebtStrategy === 'avalanche'
                                        ? 'Avalanche'
                                        : 'Snowball'
                                }})
                            </h3>
                        </div>
                        <div
                            v-if="activeDebtResult.payoffOrder.length === 0"
                            class="px-5 py-8 text-center text-sm text-muted-foreground"
                        >
                            Tambahkan minimal satu utang untuk melihat urutan
                            pelunasan.
                        </div>
                        <ol v-else class="divide-y">
                            <li
                                v-for="(
                                    stepItem, idx
                                ) in activeDebtResult.payoffOrder"
                                :key="`${stepItem.name}-${idx}`"
                                class="flex items-center justify-between gap-3 px-5 py-3.5 text-sm"
                            >
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                    >
                                        {{ idx + 1 }}
                                    </span>
                                    <span class="font-medium text-foreground">
                                        {{ stepItem.name }}
                                    </span>
                                </div>
                                <span
                                    class="text-xs font-medium text-muted-foreground tabular-nums"
                                >
                                    Lunas di bulan ke-{{ stepItem.paidMonth }}
                                </span>
                            </li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- ================================================================ -->
        <!-- TAB 3: EMERGENCY FUND CALCULATOR                                 -->
        <!-- ================================================================ -->
        <section
            v-else-if="activeTab === 'emergency'"
            key="panel-emergency"
            class="finova-panel-in grid grid-cols-1 gap-5 lg:grid-cols-12"
        >
            <div class="space-y-5 rounded-xl border bg-card p-5 lg:col-span-6">
                <div>
                    <h2 class="text-base font-semibold text-foreground">
                        Parameter Dana Darurat
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Terisi otomatis dari rata-rata pengeluaran 3 bulan dan
                        total kas rekening Anda.
                    </p>
                </div>

                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <label
                            for="ef-expense"
                            class="text-sm font-medium text-foreground"
                        >
                            Pengeluaran Wajib per Bulan
                        </label>
                        <MoneyInput
                            id="ef-expense"
                            v-model="monthlyLivingExpense"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="ef-cash"
                            class="text-sm font-medium text-foreground"
                        >
                            Dana Darurat / Kas Saat Ini
                        </label>
                        <MoneyInput
                            id="ef-cash"
                            v-model="currentEmergencyCash"
                        />
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-sm">
                            <label
                                for="ef-months"
                                class="font-medium text-foreground"
                            >
                                Target Kecukupan
                            </label>
                            <span
                                class="font-semibold text-primary tabular-nums"
                            >
                                {{ emergencyTargetMonths }} bulan
                            </span>
                        </div>
                        <input
                            id="ef-months"
                            v-model.number="emergencyTargetMonths"
                            type="range"
                            min="3"
                            max="18"
                            step="1"
                            class="w-full accent-primary"
                        />
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            <button
                                v-for="preset in [
                                    { m: 3, label: 'Lajang Min (3 bln)' },
                                    { m: 6, label: 'Ideal Lajang (6 bln)' },
                                    { m: 9, label: 'Menikah (9 bln)' },
                                    { m: 12, label: 'Berkeluarga (12 bln)' },
                                ]"
                                :key="preset.m"
                                type="button"
                                class="rounded-md border px-2.5 py-1 text-xs font-medium transition-colors"
                                :class="
                                    emergencyTargetMonths === preset.m
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                                "
                                @click="emergencyTargetMonths = preset.m"
                            >
                                {{ preset.label }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col justify-between space-y-5 rounded-xl border bg-card p-5 lg:col-span-6"
            >
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Target Dana Darurat Ideal
                            </p>
                            <p
                                class="mt-1 text-2xl font-bold tracking-tight tabular-nums sm:text-3xl"
                            >
                                <MoneyDisplay
                                    :amount="emergencyTargetAmount"
                                    disable-mask
                                />
                            </p>
                        </div>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-semibold tabular-nums"
                            :class="
                                emergencyProgressPct >= 100
                                    ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                    : 'bg-amber-500/10 text-amber-700 dark:text-amber-400'
                            "
                        >
                            {{ emergencyProgressPct }}% Tercapai
                        </span>
                    </div>

                    <progress
                        class="finova-progress block h-2 w-full"
                        :style="{
                            '--progress-fill':
                                emergencyProgressPct >= 100
                                    ? '#10b981'
                                    : 'var(--primary)',
                        }"
                        :value="emergencyProgressPct"
                        max="100"
                        aria-label="Progres kecukupan dana darurat"
                    />

                    <div
                        class="grid grid-cols-2 divide-x rounded-xl border text-sm"
                    >
                        <div class="p-3.5">
                            <p class="text-xs text-muted-foreground">
                                Cakupan Saat Ini
                            </p>
                            <p class="mt-1 font-semibold tabular-nums">
                                {{ emergencyCoverageMonths }} bulan
                            </p>
                        </div>
                        <div class="p-3.5">
                            <p class="text-xs text-muted-foreground">
                                Kekurangan (Gap)
                            </p>
                            <p class="mt-1 font-semibold tabular-nums">
                                <MoneyDisplay
                                    :amount="emergencyGap"
                                    disable-mask
                                />
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="emergencyGap > 0"
                        class="rounded-lg border border-dashed p-3.5 text-xs text-muted-foreground"
                    >
                        Untuk menutup kekurangan dalam
                        <strong class="text-foreground">12 bulan</strong>,
                        sisihkan sekitar
                        <strong class="text-foreground tabular-nums">
                            <MoneyDisplay
                                :amount="Math.ceil(emergencyGap / 12)"
                                disable-mask
                            />/bulan
                        </strong>
                        ke instrumen likuid (tabungan terpisah atau RDPU).
                    </div>
                </div>

                <Link
                    :href="createEmergencyGoalUrl"
                    class="finova-pressable inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-medium text-primary-foreground hover:bg-primary/90 sm:min-h-10"
                >
                    <Target class="size-4" aria-hidden="true" />
                    Jadikan Target Tabungan di Finova
                </Link>
            </div>
        </section>

        <!-- ================================================================ -->
        <!-- TAB 4: COMPOUND INTEREST & RETIREMENT SIMULATOR                  -->
        <!-- ================================================================ -->
        <section
            v-else-if="activeTab === 'compound'"
            key="panel-compound"
            class="finova-panel-in space-y-5"
        >
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- Controls -->
                <div
                    class="space-y-4 rounded-xl border bg-card p-5 lg:col-span-5"
                >
                    <h2 class="text-base font-semibold text-foreground">
                        Parameter Investasi
                    </h2>

                    <div class="space-y-1.5">
                        <label
                            for="ci-initial"
                            class="text-sm font-medium text-foreground"
                        >
                            Modal Awal
                        </label>
                        <MoneyInput id="ci-initial" v-model="initialCapital" />
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="ci-monthly"
                            class="text-sm font-medium text-foreground"
                        >
                            Setoran Rutin per Bulan
                        </label>
                        <MoneyInput
                            id="ci-monthly"
                            v-model="monthlyContribution"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-sm">
                            <label
                                for="ci-rate"
                                class="font-medium text-foreground"
                            >
                                Estimasi Imbal Hasil / Tahun
                            </label>
                            <span
                                class="font-semibold text-primary tabular-nums"
                            >
                                {{ annualReturnPct }}%
                            </span>
                        </div>
                        <input
                            id="ci-rate"
                            v-model.number="annualReturnPct"
                            type="range"
                            min="2"
                            max="20"
                            step="0.5"
                            class="w-full accent-primary"
                        />
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="p in [
                                    { r: 5, label: 'RDPU 5%' },
                                    { r: 6.5, label: 'SBN 6,5%' },
                                    { r: 10, label: 'Saham 10%' },
                                    { r: 14, label: 'Agresif 14%' },
                                ]"
                                :key="p.r"
                                type="button"
                                class="rounded-md border px-2 py-0.5 text-[11px] font-medium"
                                :class="
                                    annualReturnPct === p.r
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'text-muted-foreground hover:bg-accent'
                                "
                                @click="annualReturnPct = p.r"
                            >
                                {{ p.label }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1.5">
                            <label
                                for="ci-years"
                                class="text-sm font-medium text-foreground"
                            >
                                Jangka Waktu (Thn)
                            </label>
                            <input
                                id="ci-years"
                                v-model.number="investmentYears"
                                type="number"
                                min="1"
                                max="40"
                                class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base tabular-nums sm:min-h-10 sm:text-sm"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label
                                for="ci-infl"
                                class="text-sm font-medium text-foreground"
                            >
                                Asumsi Inflasi (%/thn)
                            </label>
                            <input
                                id="ci-infl"
                                v-model.number="annualInflationPct"
                                type="number"
                                min="0"
                                max="15"
                                step="0.5"
                                class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base tabular-nums sm:min-h-10 sm:text-sm"
                            />
                        </div>
                    </div>
                </div>

                <!-- Results & Chart -->
                <div class="space-y-4 lg:col-span-7">
                    <div
                        class="grid grid-cols-1 divide-y overflow-hidden rounded-xl border bg-card sm:grid-cols-3 sm:divide-x sm:divide-y-0"
                    >
                        <div class="p-4">
                            <p class="text-xs text-muted-foreground">
                                Nilai Akhir ({{ investmentYears }} thn)
                            </p>
                            <p
                                class="mt-1 text-lg font-bold tracking-tight text-foreground tabular-nums"
                            >
                                <MoneyDisplay
                                    :amount="compoundProjection.finalNominal"
                                    disable-mask
                                />
                            </p>
                        </div>
                        <div class="p-4">
                            <p class="text-xs text-muted-foreground">
                                Total Modal Disetor
                            </p>
                            <p
                                class="mt-1 text-lg font-semibold text-foreground tabular-nums"
                            >
                                <MoneyDisplay
                                    :amount="compoundProjection.totalDeposited"
                                    disable-mask
                                />
                            </p>
                        </div>
                        <div class="p-4">
                            <p class="text-xs text-muted-foreground">
                                Hasil Bunga Majemuk
                            </p>
                            <p
                                class="mt-1 text-lg font-semibold text-emerald-600 tabular-nums dark:text-emerald-400"
                            >
                                +<MoneyDisplay
                                    :amount="compoundProjection.totalProfit"
                                    disable-mask
                                />
                            </p>
                        </div>
                    </div>

                    <div class="rounded-xl border bg-card p-5">
                        <div
                            class="mb-4 flex flex-wrap items-center justify-between gap-2"
                        >
                            <h3 class="text-sm font-semibold text-foreground">
                                Pertumbuhan Nilai Portofolio per Tahun
                            </h3>
                            <p
                                class="text-xs text-muted-foreground tabular-nums"
                            >
                                Daya beli riil (setelah inflasi
                                {{ annualInflationPct }}%):
                                <strong class="text-foreground">
                                    <MoneyDisplay
                                        :amount="compoundProjection.realValue"
                                        disable-mask
                                    />
                                </strong>
                            </p>
                        </div>

                        <CompoundProjectionChart
                            :labels="compoundProjection.labels"
                            :principal-series="
                                compoundProjection.principalSeries
                            "
                            :interest-series="compoundProjection.interestSeries"
                        />
                    </div>
                </div>
            </div>
        </section>

        <!-- ================================================================ -->
        <!-- TAB 5: ZAKAT MAAL & PENGHASILAN CALCULATOR                       -->
        <!-- ================================================================ -->
        <section v-else key="panel-zakat" class="finova-panel-in space-y-5">
            <!-- Mode Switch -->
            <div class="inline-flex rounded-lg border bg-card p-1">
                <button
                    type="button"
                    class="rounded-md px-3.5 py-1.5 text-xs font-medium transition-colors"
                    :class="
                        zakatMode === 'maal'
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="zakatMode = 'maal'"
                >
                    Zakat Maal (Harta)
                </button>
                <button
                    type="button"
                    class="rounded-md px-3.5 py-1.5 text-xs font-medium transition-colors"
                    :class="
                        zakatMode === 'income'
                            ? 'bg-primary text-primary-foreground'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    @click="zakatMode = 'income'"
                >
                    Zakat Penghasilan (Profesi)
                </button>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- Inputs -->
                <div
                    class="space-y-4 rounded-xl border bg-card p-5 lg:col-span-6"
                >
                    <div class="space-y-1.5">
                        <label
                            for="gold-price"
                            class="text-sm font-medium text-foreground"
                        >
                            Harga Emas per Gram (Acuan Nisab 85 gr)
                        </label>
                        <MoneyInput
                            id="gold-price"
                            v-model="goldPricePerGram"
                        />
                        <p class="text-xs text-muted-foreground tabular-nums">
                            Nisab tahunan (85 gr):
                            <strong class="text-foreground">
                                <MoneyDisplay
                                    :amount="nisabAnnual"
                                    disable-mask
                                />
                            </strong>
                            &middot; Bulanan:
                            <strong class="text-foreground">
                                <MoneyDisplay
                                    :amount="nisabMonthly"
                                    disable-mask
                                />
                            </strong>
                        </p>
                    </div>

                    <template v-if="zakatMode === 'maal'">
                        <div class="space-y-1.5">
                            <label
                                for="zm-cash"
                                class="text-sm font-medium text-foreground"
                            >
                                Kas, Tabungan &amp; Deposito
                            </label>
                            <MoneyInput id="zm-cash" v-model="zakatCash" />
                        </div>
                        <div class="space-y-1.5">
                            <label
                                for="zm-gold"
                                class="text-sm font-medium text-foreground"
                            >
                                Nilai Emas / Logam Mulia
                            </label>
                            <MoneyInput id="zm-gold" v-model="zakatGold" />
                        </div>
                        <div class="space-y-1.5">
                            <label
                                for="zm-inv"
                                class="text-sm font-medium text-foreground"
                            >
                                Saham, Reksa Dana &amp; Aset Produktif Lain
                            </label>
                            <MoneyInput
                                id="zm-inv"
                                v-model="zakatInvestments"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label
                                for="zm-debt"
                                class="text-sm font-medium text-foreground"
                            >
                                Utang Jatuh Tempo Saat Ini (Pengurang)
                            </label>
                            <MoneyInput
                                id="zm-debt"
                                v-model="zakatShortTermDebt"
                            />
                        </div>
                    </template>

                    <template v-else>
                        <div class="space-y-1.5">
                            <label
                                for="zp-salary"
                                class="text-sm font-medium text-foreground"
                            >
                                Gaji / Pendapatan Utama per Bulan
                            </label>
                            <MoneyInput
                                id="zp-salary"
                                v-model="zakatMonthlySalary"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label
                                for="zp-other"
                                class="text-sm font-medium text-foreground"
                            >
                                Bonus, THR, atau Penghasilan Tambahan
                            </label>
                            <MoneyInput
                                id="zp-other"
                                v-model="zakatMonthlyOther"
                            />
                        </div>
                    </template>
                </div>

                <!-- Output Card -->
                <div
                    class="flex flex-col justify-between space-y-5 rounded-xl border bg-card p-5 lg:col-span-6"
                >
                    <div v-if="zakatMode === 'maal'" class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Status Kewajiban Zakat Maal
                            </span>
                            <span
                                class="rounded-full px-3 py-0.5 text-xs font-semibold"
                                :class="
                                    isMaalObligatory
                                        ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{
                                    isMaalObligatory
                                        ? 'Mencapai Nisab (Wajib Zakat)'
                                        : 'Belum Mencapai Nisab'
                                }}
                            </span>
                        </div>

                        <div>
                            <p class="text-xs text-muted-foreground">
                                Estimasi Zakat Maal (2,5%)
                            </p>
                            <p
                                class="mt-1 text-3xl font-bold tracking-tight tabular-nums"
                            >
                                <MoneyDisplay
                                    :amount="zakatMaalAmount"
                                    disable-mask
                                />
                            </p>
                        </div>

                        <div
                            class="grid grid-cols-2 divide-x rounded-xl border text-sm"
                        >
                            <div class="p-3.5">
                                <p class="text-xs text-muted-foreground">
                                    Harta Bersih Terhitung
                                </p>
                                <p class="mt-1 font-semibold tabular-nums">
                                    <MoneyDisplay
                                        :amount="netZakatableWealth"
                                        disable-mask
                                    />
                                </p>
                            </div>
                            <div class="p-3.5">
                                <p class="text-xs text-muted-foreground">
                                    Nisab 85 gr Emas
                                </p>
                                <p class="mt-1 font-semibold tabular-nums">
                                    <MoneyDisplay
                                        :amount="nisabAnnual"
                                        disable-mask
                                    />
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-muted-foreground">
                            Zakat maal ditunaikan 2,5% apabila harta bersih
                            mencapai nisab (setara 85 gram emas) dan telah
                            dimiliki selama 1 tahun (haul).
                        </p>
                    </div>

                    <div v-else class="space-y-4">
                        <div class="flex items-center justify-between">
                            <span
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Status Zakat Penghasilan
                            </span>
                            <span
                                class="rounded-full px-3 py-0.5 text-xs font-semibold"
                                :class="
                                    isIncomeObligatory
                                        ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{
                                    isIncomeObligatory
                                        ? 'Mencapai Nisab Bulanan'
                                        : 'Belum Mencapai Nisab'
                                }}
                            </span>
                        </div>

                        <div>
                            <p class="text-xs text-muted-foreground">
                                Estimasi Zakat per Bulan (2,5%)
                            </p>
                            <p
                                class="mt-1 text-3xl font-bold tracking-tight tabular-nums"
                            >
                                <MoneyDisplay
                                    :amount="zakatIncomeMonthly"
                                    disable-mask
                                />
                            </p>
                        </div>

                        <div
                            class="grid grid-cols-2 divide-x rounded-xl border text-sm"
                        >
                            <div class="p-3.5">
                                <p class="text-xs text-muted-foreground">
                                    Total Penghasilan/Bln
                                </p>
                                <p class="mt-1 font-semibold tabular-nums">
                                    <MoneyDisplay
                                        :amount="totalMonthlyIncome"
                                        disable-mask
                                    />
                                </p>
                            </div>
                            <div class="p-3.5">
                                <p class="text-xs text-muted-foreground">
                                    Setara Per Tahun
                                </p>
                                <p class="mt-1 font-semibold tabular-nums">
                                    <MoneyDisplay
                                        :amount="zakatIncomeMonthly * 12"
                                        disable-mask
                                    />
                                </p>
                            </div>
                        </div>

                        <p class="text-xs text-muted-foreground">
                            Acuan BAZNAS: nisab zakat penghasilan per bulan
                            setara 1/12 dari 85 gram emas. Anda dapat langsung
                            mencatat penyalurannya sebagai pengeluaran Zakat.
                        </p>
                    </div>

                    <Link
                        :href="createZakatTransactionUrl"
                        class="finova-pressable inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg border bg-card px-4 py-2 text-sm font-medium text-foreground transition-colors hover:bg-accent sm:min-h-10"
                    >
                        Catat Penyaluran Zakat di Transaksi
                        <ArrowRight class="size-4" aria-hidden="true" />
                    </Link>
                </div>
            </div>
        </section>
    </div>
</template>
