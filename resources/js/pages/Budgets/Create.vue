<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Check,
    Layers,
    Loader2,
    Plus,
    RotateCcw,
    Search as SearchIcon,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    getBiweeklyBudgetPreset,
    getBudgetPeriodMeta,
    getCategoryTintStyle,
    getMonthBudgetPreset,
} from '@/lib/budgets';
import type { BudgetMode } from '@/lib/budgets';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Anggaran', href: '/budgets' },
            { title: 'Buat Anggaran', href: '/budgets/create' },
        ],
    },
});

const props = defineProps<{
    categories: Array<{
        id: string;
        name: string;
        icon?: string;
        color?: string;
    }>;
    defaultPeriod: {
        start: string;
        end: string;
        name: string;
    };
}>();

const thisMonthPreset = getMonthBudgetPreset(0);
const nextMonthPreset = getMonthBudgetPreset(1);
const biweeklyPreset = getBiweeklyBudgetPreset();

const initialItems = props.categories.map((c) => ({
    category_id: c.id,
    amount: 0 as number | null,
}));

const budgetMode = ref<BudgetMode>('global');
const globalQuickAmounts = [1_000_000, 1_500_000, 2_000_000, 3_000_000];

const form = useForm({
    name: thisMonthPreset.name,
    period_start: props.defaultPeriod.start || thisMonthPreset.start,
    period_end: props.defaultPeriod.end || thisMonthPreset.end,
    total_budget: null as number | null,
    items: initialItems,
});

const categorySearch = ref('');

const calculatedTotal = computed(() =>
    form.items.reduce((sum, item) => sum + (Number(item.amount) || 0), 0),
);

const effectiveBudgetTotal = computed(() =>
    budgetMode.value === 'global'
        ? Math.max(0, Number(form.total_budget) || 0)
        : calculatedTotal.value,
);

const periodMetaPreview = computed(() =>
    getBudgetPeriodMeta(form.period_start, form.period_end),
);

const estimatedDailyAllowance = computed(() => {
    const days = Math.max(1, periodMetaPreview.value.totalDays);

    return effectiveBudgetTotal.value > 0
        ? Math.floor(effectiveBudgetTotal.value / days)
        : 0;
});

const allocatedCount = computed(
    () => form.items.filter((item) => (Number(item.amount) || 0) > 0).length,
);

const categoryMap = computed(
    () => new Map(props.categories.map((c) => [c.id, c])),
);

const filteredItemIndices = computed(() => {
    const q = categorySearch.value.trim().toLowerCase();

    return form.items
        .map((item, index) => ({
            item,
            index,
            category: categoryMap.value.get(item.category_id),
        }))
        .filter(({ category }) => {
            if (!q) {
                return true;
            }

            return category?.name.toLowerCase().includes(q);
        });
});

const applyPreset = (preset: { start: string; end: string; name: string }) => {
    form.name = preset.name;
    form.period_start = preset.start;
    form.period_end = preset.end;
};

const isPresetActive = (preset: { start: string; end: string }) =>
    form.period_start === preset.start && form.period_end === preset.end;

const resetAllAmounts = () => {
    form.items.forEach((item) => {
        item.amount = 0;
    });
};

const getSharePct = (amount: number | null) => {
    const num = Number(amount) || 0;

    if (num <= 0 || calculatedTotal.value <= 0) {
        return 0;
    }

    return Math.round((num / calculatedTotal.value) * 100);
};

const submit = () => {
    if (budgetMode.value === 'global') {
        form.transform((data) => ({
            ...data,
            items: [],
            total_budget: Number(data.total_budget) || 0,
        })).post('/budgets');

        return;
    }

    const activeItems = form.items
        .filter((item) => (Number(item.amount) || 0) > 0)
        .map((item) => ({
            category_id: item.category_id,
            amount: Number(item.amount) || 0,
        }));

    form.transform((data) => ({
        ...data,
        items: activeItems,
        total_budget: calculatedTotal.value,
    })).post('/budgets');
};
</script>

<template>
    <Head title="Buat Anggaran Baru" />

    <div
        class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6 lg:gap-5 lg:p-8"
    >
        <!-- Header -->
        <div class="flex items-start gap-3">
            <Link
                href="/budgets"
                aria-label="Kembali ke daftar anggaran"
                class="mt-0.5 inline-flex size-11 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-9"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Buat Anggaran Baru
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Pilih periode dan tetapkan batas maksimal belanja untuk
                    setiap kategori pengeluaran.
                </p>
            </div>
        </div>

        <!-- Form Card -->
        <form
            @submit.prevent="submit"
            class="divide-y rounded-xl border bg-card"
        >
            <!-- Section 1: Informasi Periode -->
            <div class="space-y-5 p-5 sm:p-6">
                <div
                    class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4"
                >
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-foreground">
                            Informasi Periode Anggaran
                        </h2>
                        <p
                            class="mt-0.5 text-xs text-pretty text-muted-foreground"
                        >
                            Gunakan pintasan cepat atau atur tanggal mulai dan
                            selesai secara manual.
                        </p>
                    </div>

                    <!-- Quick Period Presets -->
                    <div
                        class="inline-flex w-fit shrink-0 items-center gap-1 rounded-lg border border-border/80 bg-muted/40 p-1"
                        role="group"
                        aria-label="Pintasan periode anggaran"
                    >
                        <button
                            type="button"
                            @click="applyPreset(thisMonthPreset)"
                            class="inline-flex min-h-8 items-center rounded-md px-2.5 text-xs font-medium whitespace-nowrap transition-all"
                            :class="
                                isPresetActive(thisMonthPreset)
                                    ? 'bg-card text-primary shadow-xs ring-1 ring-primary/25'
                                    : 'text-muted-foreground hover:bg-background/70 hover:text-foreground'
                            "
                        >
                            Bulan Ini
                        </button>
                        <button
                            type="button"
                            @click="applyPreset(nextMonthPreset)"
                            class="inline-flex min-h-8 items-center rounded-md px-2.5 text-xs font-medium whitespace-nowrap transition-all"
                            :class="
                                isPresetActive(nextMonthPreset)
                                    ? 'bg-card text-primary shadow-xs ring-1 ring-primary/25'
                                    : 'text-muted-foreground hover:bg-background/70 hover:text-foreground'
                            "
                        >
                            Bulan Depan
                        </button>
                        <button
                            type="button"
                            @click="applyPreset(biweeklyPreset)"
                            class="inline-flex min-h-8 items-center rounded-md px-2.5 text-xs font-medium whitespace-nowrap transition-all"
                            :class="
                                isPresetActive(biweeklyPreset)
                                    ? 'bg-card text-primary shadow-xs ring-1 ring-primary/25'
                                    : 'text-muted-foreground hover:bg-background/70 hover:text-foreground'
                            "
                        >
                            2 Minggu
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="budget-field-group sm:col-span-2">
                        <label
                            for="budget-name"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Nama Anggaran
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="budget-name"
                            v-model="form.name"
                            type="text"
                            required
                            maxlength="100"
                            placeholder="cth. Anggaran November 2026"
                            :aria-invalid="Boolean(form.errors.name)"
                            :aria-describedby="
                                form.errors.name
                                    ? 'budget-name-error'
                                    : undefined
                            "
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.name"
                            id="budget-name-error"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="budget-field-group">
                        <label
                            for="budget-start"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Tanggal Mulai
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="budget-start"
                            v-model="form.period_start"
                            type="date"
                            required
                            :aria-invalid="Boolean(form.errors.period_start)"
                            :aria-describedby="
                                form.errors.period_start
                                    ? 'budget-start-error'
                                    : undefined
                            "
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.period_start"
                            id="budget-start-error"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.period_start }}
                        </p>
                    </div>

                    <div class="budget-field-group">
                        <label
                            for="budget-end"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Tanggal Selesai
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="budget-end"
                            v-model="form.period_end"
                            type="date"
                            required
                            :min="form.period_start || undefined"
                            :aria-invalid="Boolean(form.errors.period_end)"
                            :aria-describedby="
                                form.errors.period_end
                                    ? 'budget-end-error'
                                    : undefined
                            "
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.period_end"
                            id="budget-end-error"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.period_end }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Section 2: Mode & Batas Anggaran -->
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-sm font-semibold text-foreground">
                        Mode Pencatatan Anggaran
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Pilih jatah total bulanan yang praktis atau atur batas
                        rinci per kategori.
                    </p>
                </div>

                <!-- Mode Selector Cards -->
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <label
                        class="relative flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-background p-3.5 transition-colors hover:bg-accent/50 has-[:checked]:border-primary has-[:checked]:bg-primary/[0.04] has-[:checked]:ring-1 has-[:checked]:ring-primary"
                    >
                        <input
                            v-model="budgetMode"
                            type="radio"
                            name="budget_mode"
                            value="global"
                            class="sr-only"
                        />
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            aria-hidden="true"
                        >
                            <Wallet class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                >
                                    Jatah Bulanan (Global)
                                </span>
                                <span
                                    v-if="budgetMode === 'global'"
                                    class="flex size-4 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground"
                                >
                                    <Check class="size-2.5" aria-hidden="true" />
                                </span>
                            </div>
                            <p
                                class="mt-0.5 text-xs leading-relaxed text-muted-foreground"
                            >
                                Cukup 1 angka batas total untuk semua
                                pengeluaran (makan, bensin, ngopi, tagihan,
                                dll).
                            </p>
                        </div>
                    </label>

                    <label
                        class="relative flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-background p-3.5 transition-colors hover:bg-accent/50 has-[:checked]:border-primary has-[:checked]:bg-primary/[0.04] has-[:checked]:ring-1 has-[:checked]:ring-primary"
                    >
                        <input
                            v-model="budgetMode"
                            type="radio"
                            name="budget_mode"
                            value="category"
                            class="sr-only"
                        />
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                            aria-hidden="true"
                        >
                            <Layers class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    class="text-sm font-semibold text-foreground"
                                >
                                    Per Kategori
                                </span>
                                <span
                                    v-if="budgetMode === 'category'"
                                    class="flex size-4 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground"
                                >
                                    <Check class="size-2.5" aria-hidden="true" />
                                </span>
                            </div>
                            <p
                                class="mt-0.5 text-xs leading-relaxed text-muted-foreground"
                            >
                                Tetapkan batas maksimal spesifik untuk setiap
                                pos kategori pengeluaran.
                            </p>
                        </div>
                    </label>
                </div>

                <!-- Mode A: Global Monthly Allowance -->
                <div
                    v-if="budgetMode === 'global'"
                    class="space-y-4 rounded-xl border bg-background p-4 sm:p-5"
                >
                    <div>
                        <label
                            for="budget-global-total"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Batas Total Pengeluaran
                            <span class="text-destructive">*</span>
                        </label>
                        <MoneyInput
                            id="budget-global-total"
                            v-model="form.total_budget"
                            placeholder="cth. 1.500.000"
                        />
                        <p class="mt-1.5 text-xs text-muted-foreground">
                            Seluruh transaksi pengeluaran dalam periode ini
                            otomatis memotong jatah ini, lengkap dengan rincian
                            pos terbesar.
                        </p>
                        <p
                            v-if="form.errors.total_budget"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.total_budget }}
                        </p>
                    </div>

                    <!-- Quick Amount Chips -->
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="mr-1 text-xs text-muted-foreground">
                            Cepat isi:
                        </span>
                        <button
                            v-for="amt in globalQuickAmounts"
                            :key="amt"
                            type="button"
                            @click="form.total_budget = amt"
                            class="inline-flex min-h-8 items-center rounded-lg border px-2.5 text-xs font-medium tabular-nums transition-colors"
                            :class="
                                form.total_budget === amt
                                    ? 'border-primary bg-primary/10 text-primary'
                                    : 'border-input bg-card text-muted-foreground hover:bg-accent hover:text-foreground'
                            "
                        >
                            <MoneyDisplay :amount="amt" />
                        </button>
                    </div>

                    <!-- Live Daily Preview -->
                    <div
                        class="grid grid-cols-1 gap-px overflow-hidden rounded-lg border bg-border sm:grid-cols-2"
                    >
                        <div class="bg-card px-3.5 py-2.5">
                            <p class="text-[11px] text-muted-foreground">
                                Jatah Periode ({{ periodMetaPreview.totalDays }}
                                hari)
                            </p>
                            <p
                                class="mt-0.5 text-sm font-semibold text-foreground tabular-nums"
                            >
                                <MoneyDisplay :amount="effectiveBudgetTotal" />
                            </p>
                        </div>
                        <div class="bg-card px-3.5 py-2.5">
                            <p class="text-[11px] text-muted-foreground">
                                Estimasi Rata-rata Harian
                            </p>
                            <p
                                class="mt-0.5 text-sm font-semibold text-primary tabular-nums"
                            >
                                <MoneyDisplay
                                    :amount="estimatedDailyAllowance"
                                />
                                <span
                                    class="text-xs font-normal text-muted-foreground"
                                >
                                    / hari
                                </span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Mode B: Per Kategori -->
                <template v-else>
                <div
                    class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end"
                >
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">
                            Batas Pengeluaran per Kategori
                        </h3>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Isi nominal batas untuk kategori yang ingin dipantau
                            (biarkan 0 jika dilewati).
                        </p>
                    </div>

                    <div
                        class="flex items-center justify-between gap-3 rounded-xl border bg-background px-3.5 py-2 sm:block sm:text-right"
                    >
                        <p
                            class="text-[11px] font-medium text-muted-foreground"
                        >
                            Total Alokasi ({{ allocatedCount }}/{{
                                categories.length
                            }})
                        </p>
                        <p
                            class="text-base font-semibold text-primary tabular-nums"
                        >
                            <MoneyDisplay :amount="calculatedTotal" />
                        </p>
                    </div>
                </div>

                <!-- Empty categories guard -->
                <div
                    v-if="categories.length === 0"
                    class="rounded-xl border border-dashed bg-background p-6 text-center text-sm"
                >
                    <p class="font-medium text-foreground">
                        Belum ada kategori pengeluaran aktif
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Tambahkan kategori pengeluaran terlebih dahulu sebelum
                        membuat anggaran.
                    </p>
                    <Link
                        href="/categories"
                        class="mt-3 inline-flex min-h-10 items-center justify-center rounded-lg bg-primary px-4 text-xs font-medium text-primary-foreground"
                    >
                        Kelola Kategori
                    </Link>
                </div>

                <template v-else>
                    <!-- Optional Search + Reset toolbar -->
                    <div
                        v-if="categories.length > 6 || allocatedCount > 0"
                        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div
                            v-if="categories.length > 6"
                            class="relative flex-1 sm:max-w-xs"
                        >
                            <SearchIcon
                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <input
                                v-model="categorySearch"
                                type="search"
                                aria-label="Cari kategori pengeluaran"
                                placeholder="Cari kategori..."
                                class="min-h-10 w-full rounded-lg border border-input bg-background pr-3 pl-9 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-9 sm:text-sm"
                            />
                        </div>

                        <button
                            v-if="allocatedCount > 0"
                            type="button"
                            @click="resetAllAmounts"
                            class="inline-flex min-h-9 items-center gap-1.5 self-end text-xs font-medium text-muted-foreground transition-colors hover:text-foreground sm:self-auto"
                        >
                            <RotateCcw class="size-3.5" aria-hidden="true" />
                            Reset semua nominal
                        </button>
                    </div>

                    <!-- Category Rows -->
                    <div class="divide-y overflow-hidden rounded-xl border">
                        <div
                            v-for="{
                                item,
                                index,
                                category,
                            } in filteredItemIndices"
                            :key="item.category_id"
                            class="flex flex-col justify-between gap-2.5 bg-background px-4 py-3.5 sm:flex-row sm:items-center"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-xl"
                                    :style="
                                        getCategoryTintStyle(category?.color)
                                    "
                                    aria-hidden="true"
                                >
                                    <CategoryIcon
                                        :icon="category?.icon || 'circle'"
                                        class-name="size-4"
                                    />
                                </span>
                                <div class="min-w-0">
                                    <label
                                        :for="`budget-item-${item.category_id}`"
                                        class="block truncate text-sm font-medium text-foreground"
                                    >
                                        {{ category?.name || 'Kategori' }}
                                    </label>
                                    <p
                                        v-if="(Number(item.amount) || 0) > 0"
                                        class="text-xs text-primary tabular-nums"
                                    >
                                        {{ getSharePct(item.amount) }}% dari
                                        total anggaran
                                    </p>
                                    <p
                                        v-else
                                        class="text-xs text-muted-foreground"
                                    >
                                        Tidak dibatasi
                                    </p>
                                </div>
                            </div>

                            <div class="w-full sm:w-52">
                                <MoneyInput
                                    :id="`budget-item-${item.category_id}`"
                                    v-model="form.items[index].amount"
                                    placeholder="0"
                                />
                            </div>
                        </div>

                        <div
                            v-if="filteredItemIndices.length === 0"
                            class="bg-background px-4 py-6 text-center text-xs text-muted-foreground"
                        >
                            Kategori "{{ categorySearch }}" tidak ditemukan.
                        </div>
                    </div>

                    <p
                        v-if="form.errors.items"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.items }}
                    </p>
                </template>
                </template>
            </div>

            <!-- Footer Actions -->
            <div
                class="flex flex-col-reverse gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6"
            >
                <Link
                    href="/budgets"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing || effectiveBudgetTotal === 0"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 sm:min-h-10"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Plus v-else class="size-4" aria-hidden="true" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Anggaran' }}
                </button>
            </div>
        </form>
    </div>
</template>
