<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRightLeft,
    Download,
    Loader2,
    Plus,
    Search as SearchIcon,
    SlidersHorizontal,
    Upload,
    X,
} from '@lucide/vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import { computed, nextTick, reactive, ref } from 'vue';
import AiQuickInput from '@/components/AiQuickInput.vue';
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
    formatTransactionDate,
    formatTransactionDayHeading,
    getTransactionTypeMeta,
    translatePaginationLabel,
} from '@/lib/transactions';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Transaksi',
                href: '/transactions',
            },
        ],
    },
});

const props = defineProps<{
    transactions: {
        data: any[];
        links?: Array<{ url: string | null; label: string; active: boolean }>;
        from?: number | null;
        to?: number | null;
        total?: number;
    };
    filters?: {
        search?: string;
        type?: string;
        category_id?: string;
        account_id?: string;
        start_date?: string;
        end_date?: string;
        min_amount?: string | number;
        max_amount?: string | number;
    };
    accounts?: { id: string; name: string }[];
    categories?: { id: string; name: string; type: string }[];
}>();

const formFilters = reactive({
    search: props.filters?.search || '',
    type: props.filters?.type || '',
    category_id: props.filters?.category_id || '',
    account_id: props.filters?.account_id || '',
    start_date: props.filters?.start_date || '',
    end_date: props.filters?.end_date || '',
    min_amount:
        props.filters?.min_amount !== undefined &&
        props.filters?.min_amount !== null
            ? String(props.filters.min_amount)
            : '',
    max_amount:
        props.filters?.max_amount !== undefined &&
        props.filters?.max_amount !== null
            ? String(props.filters.max_amount)
            : '',
});

const normalizedMinAmount = () => String(formFilters.min_amount ?? '').trim();
const normalizedMaxAmount = () => String(formFilters.max_amount ?? '').trim();

const hasSecondaryFilters = computed(() =>
    Boolean(
        formFilters.category_id ||
        formFilters.account_id ||
        formFilters.start_date ||
        formFilters.end_date ||
        normalizedMinAmount() !== '' ||
        normalizedMaxAmount() !== '' ||
        (formFilters.type &&
            !['', 'expense', 'income', 'transfer'].includes(formFilters.type)),
    ),
);

const secondaryFilterCount = computed(() => {
    let count = 0;

    if (formFilters.account_id) {
        count += 1;
    }

    if (formFilters.category_id) {
        count += 1;
    }

    if (formFilters.start_date) {
        count += 1;
    }

    if (formFilters.end_date) {
        count += 1;
    }

    if (normalizedMinAmount() !== '') {
        count += 1;
    }

    if (normalizedMaxAmount() !== '') {
        count += 1;
    }

    if (
        formFilters.type &&
        !['expense', 'income', 'transfer'].includes(formFilters.type)
    ) {
        count += 1;
    }

    return count;
});

const showFilterPanel = ref(hasSecondaryFilters.value);
const deleteTarget = ref<any | null>(null);
const isDeleting = ref(false);

type QuickTabKey = '' | 'expense' | 'income' | 'transfer';

const tabRefs = ref<Partial<Record<QuickTabKey, HTMLButtonElement>>>({});

const typeTabs: Array<{ id: QuickTabKey; label: string; shortLabel: string }> =
    [
        { id: '', label: 'Semua', shortLabel: 'Semua' },
        { id: 'expense', label: 'Pengeluaran', shortLabel: 'Keluar' },
        { id: 'income', label: 'Pemasukan', shortLabel: 'Masuk' },
        { id: 'transfer', label: 'Transfer', shortLabel: 'Transfer' },
    ];

const activeQuickTab = computed<QuickTabKey>(() => {
    if (
        formFilters.type === 'expense' ||
        formFilters.type === 'income' ||
        formFilters.type === 'transfer'
    ) {
        return formFilters.type;
    }

    return '';
});

const applyFilters = () => {
    router.get(
        '/transactions',
        {
            search: formFilters.search.trim() || undefined,
            type: formFilters.type || undefined,
            category_id: formFilters.category_id || undefined,
            account_id: formFilters.account_id || undefined,
            start_date: formFilters.start_date || undefined,
            end_date: formFilters.end_date || undefined,
            min_amount: normalizedMinAmount() || undefined,
            max_amount: normalizedMaxAmount() || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const selectTypeTab = (key: QuickTabKey, focusTab = false) => {
    formFilters.type = key;
    applyFilters();

    if (!focusTab) {
        return;
    }

    nextTick(() => {
        const el = tabRefs.value[key];

        if (el) {
            el.focus();
            el.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
    });
};

const handleTabKeydown = (event: KeyboardEvent, index: number) => {
    let nextIndex: number | null = null;

    if (event.key === 'ArrowRight') {
        nextIndex = (index + 1) % typeTabs.length;
    } else if (event.key === 'ArrowLeft') {
        nextIndex = (index - 1 + typeTabs.length) % typeTabs.length;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = typeTabs.length - 1;
    }

    if (nextIndex !== null) {
        event.preventDefault();
        selectTypeTab(typeTabs[nextIndex].id, true);
    }
};

const clearSearch = () => {
    formFilters.search = '';
    applyFilters();
};

const resetFilters = () => {
    formFilters.search = '';
    formFilters.type = '';
    formFilters.category_id = '';
    formFilters.account_id = '';
    formFilters.start_date = '';
    formFilters.end_date = '';
    formFilters.min_amount = '';
    formFilters.max_amount = '';
    applyFilters();
};

const hasActiveFilters = computed(() =>
    Boolean(
        formFilters.type ||
        formFilters.category_id ||
        formFilters.account_id ||
        formFilters.start_date ||
        formFilters.end_date ||
        normalizedMinAmount() !== '' ||
        normalizedMaxAmount() !== '' ||
        formFilters.search.trim(),
    ),
);

const activeFilterChips = computed(() => {
    const chips: Array<{ key: string; label: string; clear: () => void }> = [];

    if (formFilters.search.trim()) {
        chips.push({
            key: 'search',
            label: `Cari: "${formFilters.search.trim()}"`,
            clear: () => {
                formFilters.search = '';
                applyFilters();
            },
        });
    }

    if (
        formFilters.type &&
        !['expense', 'income', 'transfer'].includes(formFilters.type)
    ) {
        chips.push({
            key: 'type',
            label: `Tipe: ${getTransactionTypeMeta(formFilters.type).label}`,
            clear: () => {
                formFilters.type = '';
                applyFilters();
            },
        });
    }

    if (formFilters.account_id) {
        const acc = props.accounts?.find(
            (a) => a.id === formFilters.account_id,
        );
        chips.push({
            key: 'account_id',
            label: `Rekening: ${acc?.name || 'Dipilih'}`,
            clear: () => {
                formFilters.account_id = '';
                applyFilters();
            },
        });
    }

    if (formFilters.category_id) {
        const cat = props.categories?.find(
            (c) => c.id === formFilters.category_id,
        );
        chips.push({
            key: 'category_id',
            label: `Kategori: ${cat?.name || 'Dipilih'}`,
            clear: () => {
                formFilters.category_id = '';
                applyFilters();
            },
        });
    }

    if (formFilters.start_date) {
        chips.push({
            key: 'start_date',
            label: `Dari: ${formatTransactionDate(formFilters.start_date)}`,
            clear: () => {
                formFilters.start_date = '';
                applyFilters();
            },
        });
    }

    if (formFilters.end_date) {
        chips.push({
            key: 'end_date',
            label: `Sampai: ${formatTransactionDate(formFilters.end_date)}`,
            clear: () => {
                formFilters.end_date = '';
                applyFilters();
            },
        });
    }

    if (normalizedMinAmount() !== '') {
        const minStr = normalizedMinAmount();
        const minNum = Number(minStr);
        chips.push({
            key: 'min_amount',
            label: `Min: Rp ${Number.isFinite(minNum) ? minNum.toLocaleString('id-ID') : minStr}`,
            clear: () => {
                formFilters.min_amount = '';
                applyFilters();
            },
        });
    }

    if (normalizedMaxAmount() !== '') {
        const maxStr = normalizedMaxAmount();
        const maxNum = Number(maxStr);
        chips.push({
            key: 'max_amount',
            label: `Maks: Rp ${Number.isFinite(maxNum) ? maxNum.toLocaleString('id-ID') : maxStr}`,
            clear: () => {
                formFilters.max_amount = '';
                applyFilters();
            },
        });
    }

    return chips;
});

const transactionItems = computed(() => props.transactions?.data ?? []);

const pageSummary = computed(() => {
    let income = 0;
    let expense = 0;

    for (const tx of transactionItems.value) {
        const amt = Number(tx.amount ?? 0);

        if (tx.type === 'income' || tx.type === 'asset_sale') {
            income += amt;
        } else if (
            tx.type === 'expense' ||
            tx.type === 'asset_purchase' ||
            tx.type === 'liability_payment'
        ) {
            expense += amt;
        }
    }

    return {
        income,
        expense,
        net: income - expense,
    };
});

const groupedTransactions = computed(() => {
    const map = new Map<
        string,
        { key: string; heading: string; net: number; items: any[] }
    >();

    for (const tx of transactionItems.value) {
        const key = dayjs(tx.date).format('YYYY-MM-DD');

        if (!map.has(key)) {
            map.set(key, {
                key,
                heading: formatTransactionDayHeading(tx.date),
                net: 0,
                items: [],
            });
        }

        const group = map.get(key)!;
        group.items.push(tx);

        const amt = Number(tx.amount ?? 0);

        if (tx.type === 'income' || tx.type === 'asset_sale') {
            group.net += amt;
        } else if (
            tx.type === 'expense' ||
            tx.type === 'asset_purchase' ||
            tx.type === 'liability_payment'
        ) {
            group.net -= amt;
        }
    }

    return Array.from(map.values());
});

const isDeleteDialogOpen = computed({
    get: () => Boolean(deleteTarget.value),
    set: (open: boolean) => {
        if (!open) {
            deleteTarget.value = null;
        }
    },
});

const handleEdit = (transaction: any) => {
    router.get(`/transactions/${transaction.id}/edit`);
};

const confirmDelete = (transaction: any) => {
    deleteTarget.value = transaction;
};

const executeDelete = () => {
    if (!deleteTarget.value) {
        return;
    }

    isDeleting.value = true;
    router.delete(`/transactions/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const categoryTypeIndonesian = (type: string) => {
    if (type === 'income') {
        return 'Pemasukan';
    }

    if (type === 'expense') {
        return 'Pengeluaran';
    }

    return type;
};

const exportCsvUrl = computed(() => {
    const params = new URLSearchParams();

    if (formFilters.search) {
        params.set('search', formFilters.search);
    }

    if (formFilters.type) {
        params.set('type', formFilters.type);
    }

    if (formFilters.category_id) {
        params.set('category_id', formFilters.category_id);
    }

    if (formFilters.account_id) {
        params.set('account_id', formFilters.account_id);
    }

    if (formFilters.start_date) {
        params.set('start_date', formFilters.start_date);
    }

    if (formFilters.end_date) {
        params.set('end_date', formFilters.end_date);
    }

    if (normalizedMinAmount() !== '') {
        params.set('min_amount', normalizedMinAmount());
    }

    if (normalizedMaxAmount() !== '') {
        params.set('max_amount', normalizedMaxAmount());
    }

    const qs = params.toString();

    return qs ? `/transactions/export?${qs}` : '/transactions/export';
});
</script>

<template>
    <Head title="Transaksi" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Transaksi
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Catat dan pantau pemasukan, pengeluaran, serta perpindahan
                    saldo antar rekening.
                </p>
            </div>

            <div
                class="flex w-full shrink-0 flex-wrap items-center gap-2 sm:w-auto sm:flex-nowrap"
            >
                <Link
                    href="/transactions/import"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border bg-card px-3 text-sm font-medium whitespace-nowrap text-foreground transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10 sm:px-3.5"
                >
                    <Upload class="size-4" aria-hidden="true" />
                    <span>Impor CSV</span>
                </Link>

                <a
                    :href="exportCsvUrl"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border bg-card px-3 text-sm font-medium whitespace-nowrap text-foreground transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10 sm:px-3.5"
                >
                    <Download class="size-4" aria-hidden="true" />
                    <span>Ekspor CSV</span>
                </a>

                <Link
                    href="/transactions/create"
                    class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium whitespace-nowrap text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[0.98] sm:min-h-10 sm:flex-initial"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    Catat Transaksi
                </Link>
            </div>
        </div>

        <!-- Catat Cepat AI -->
        <AiQuickInput
            :accounts="props.accounts"
            :categories="props.categories"
        />

        <!-- Ringkasan Halaman Aktif -->
        <section
            v-if="transactionItems.length > 0"
            aria-label="Ringkasan transaksi yang ditampilkan"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-3">
                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Pemasukan
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                    >
                        <MoneyDisplay :amount="pageSummary.income" />
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Pengeluaran
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-rose-600 tabular-nums sm:text-lg dark:text-rose-400"
                    >
                        <MoneyDisplay :amount="pageSummary.expense" />
                    </p>
                </div>

                <div
                    class="col-span-2 flex items-center justify-between gap-3 bg-card px-4 py-3.5 sm:px-5 @md:col-span-1 @md:block"
                >
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Arus Kas Bersih
                        </p>
                        <p
                            class="mt-0.5 text-xs text-muted-foreground tabular-nums @md:hidden"
                        >
                            {{ transactions.total ?? transactionItems.length }}
                            total transaksi
                        </p>
                    </div>
                    <div class="text-right @md:text-left">
                        <p
                            class="text-base font-semibold tracking-tight tabular-nums sm:text-lg @md:mt-1"
                            :class="
                                pageSummary.net > 0
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : pageSummary.net < 0
                                      ? 'text-rose-600 dark:text-rose-400'
                                      : 'text-foreground'
                            "
                        >
                            <MoneyDisplay :amount="pageSummary.net" show-sign />
                        </p>
                        <p
                            class="mt-0.5 hidden text-xs text-muted-foreground tabular-nums @md:block"
                        >
                            {{ transactions.total ?? transactionItems.length }}
                            total transaksi
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Toolbar Filter & Pencarian -->
        <section
            aria-labelledby="riwayat-transaksi-heading"
            class="space-y-3.5"
        >
            <div
                class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2
                        id="riwayat-transaksi-heading"
                        class="text-lg font-semibold tracking-tight text-balance"
                    >
                        Riwayat Transaksi
                    </h2>
                    <span
                        class="inline-flex items-center rounded-full border bg-card px-2.5 py-0.5 text-xs font-medium text-muted-foreground tabular-nums lg:hidden"
                    >
                        {{ transactions.total ?? transactionItems.length }}
                        entri
                    </span>
                </div>

                <!-- Search & Type Tabs -->
                <div
                    role="search"
                    aria-label="Filter dan pencarian transaksi"
                    class="flex flex-col gap-2.5 sm:flex-row sm:items-center"
                >
                    <!-- Single-row Accessible Type Tablist -->
                    <div
                        role="tablist"
                        aria-label="Filter jenis transaksi"
                        class="flex w-full flex-nowrap items-center overflow-x-auto border-b border-border sm:w-auto sm:gap-1 sm:rounded-lg sm:border sm:bg-muted/40 sm:p-1"
                    >
                        <button
                            v-for="(tab, index) in typeTabs"
                            :id="`tx-tab-${tab.id || 'all'}`"
                            :key="tab.id || 'all'"
                            :ref="
                                (el) => {
                                    if (el)
                                        tabRefs[tab.id] =
                                            el as HTMLButtonElement;
                                }
                            "
                            type="button"
                            role="tab"
                            :aria-selected="activeQuickTab === tab.id"
                            aria-controls="transactions-list-panel"
                            :tabindex="activeQuickTab === tab.id ? 0 : -1"
                            @click="selectTypeTab(tab.id)"
                            @keydown="handleTabKeydown($event, index)"
                            class="relative inline-flex min-h-11 flex-1 shrink-0 items-center justify-center px-2.5 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-8 sm:flex-none sm:rounded-md sm:px-3"
                            :class="
                                activeQuickTab === tab.id
                                    ? 'text-foreground after:absolute after:inset-x-2 after:bottom-0 after:h-0.5 after:rounded-full after:bg-primary sm:bg-background sm:shadow-xs sm:after:hidden'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                        >
                            <span class="sm:hidden">{{ tab.shortLabel }}</span>
                            <span class="hidden sm:inline">{{
                                tab.label
                            }}</span>
                        </button>
                    </div>

                    <!-- Search Input + Secondary Filter Toggle -->
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1 sm:w-56 sm:flex-none">
                            <SearchIcon
                                class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                            <input
                                v-model="formFilters.search"
                                type="search"
                                aria-label="Cari keterangan atau catatan transaksi"
                                placeholder="Cari transaksi..."
                                autocomplete="off"
                                enterkeyhint="search"
                                @keyup.enter="applyFilters"
                                class="min-h-11 w-full rounded-lg border border-input bg-card pr-9 pl-9 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                            />
                            <button
                                v-if="formFilters.search"
                                type="button"
                                aria-label="Hapus pencarian"
                                @click="clearSearch"
                                class="absolute top-1/2 right-1.5 inline-flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                            >
                                <X class="size-4" aria-hidden="true" />
                            </button>
                        </div>

                        <button
                            type="button"
                            :aria-expanded="showFilterPanel"
                            aria-controls="transactions-advanced-filters"
                            @click="showFilterPanel = !showFilterPanel"
                            class="inline-flex min-h-11 shrink-0 items-center justify-center gap-1.5 rounded-lg border bg-card px-3.5 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10"
                            :class="
                                secondaryFilterCount > 0 || showFilterPanel
                                    ? 'border-primary text-primary'
                                    : 'border-input text-foreground'
                            "
                        >
                            <SlidersHorizontal
                                class="size-4"
                                aria-hidden="true"
                            />
                            <span>Filter</span>
                            <span
                                v-if="secondaryFilterCount > 0"
                                class="inline-flex size-5 items-center justify-center rounded-full bg-primary text-[11px] font-semibold text-primary-foreground tabular-nums"
                            >
                                {{ secondaryFilterCount }}
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Secondary Filter Disclosure Panel -->
            <div
                v-if="showFilterPanel"
                id="transactions-advanced-filters"
                class="rounded-xl border bg-card p-4 sm:p-5"
            >
                <div
                    class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <!-- Account Filter -->
                    <div v-if="accounts && accounts.length > 0">
                        <label
                            for="filter-account"
                            class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >
                            Rekening
                        </label>
                        <select
                            id="filter-account"
                            v-model="formFilters.account_id"
                            @change="applyFilters"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-9 sm:text-sm"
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
                    </div>

                    <!-- Category Filter -->
                    <div v-if="categories && categories.length > 0">
                        <label
                            for="filter-category"
                            class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >
                            Kategori
                        </label>
                        <select
                            id="filter-category"
                            v-model="formFilters.category_id"
                            @change="applyFilters"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-9 sm:text-sm"
                        >
                            <option value="">Semua Kategori</option>
                            <option
                                v-for="cat in categories"
                                :key="cat.id"
                                :value="cat.id"
                            >
                                {{ cat.name }} ({{
                                    categoryTypeIndonesian(cat.type)
                                }})
                            </option>
                        </select>
                    </div>

                    <!-- Start Date -->
                    <div>
                        <label
                            for="filter-start-date"
                            class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >
                            Dari Tanggal
                        </label>
                        <input
                            id="filter-start-date"
                            v-model="formFilters.start_date"
                            type="date"
                            @change="applyFilters"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-9 sm:text-sm"
                        />
                    </div>

                    <!-- End Date -->
                    <div>
                        <label
                            for="filter-end-date"
                            class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >
                            Sampai Tanggal
                        </label>
                        <input
                            id="filter-end-date"
                            v-model="formFilters.end_date"
                            type="date"
                            @change="applyFilters"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-9 sm:text-sm"
                        />
                    </div>

                    <!-- Min Amount -->
                    <div>
                        <label
                            for="filter-min-amount"
                            class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >
                            Nominal Minimum (Rp)
                        </label>
                        <input
                            id="filter-min-amount"
                            v-model="formFilters.min_amount"
                            type="number"
                            inputmode="numeric"
                            min="0"
                            step="1000"
                            placeholder="Contoh: 50000"
                            @change="applyFilters"
                            @keyup.enter="applyFilters"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground tabular-nums placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-9 sm:text-sm"
                        />
                    </div>

                    <!-- Max Amount -->
                    <div>
                        <label
                            for="filter-max-amount"
                            class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >
                            Nominal Maksimum (Rp)
                        </label>
                        <input
                            id="filter-max-amount"
                            v-model="formFilters.max_amount"
                            type="number"
                            inputmode="numeric"
                            min="0"
                            step="1000"
                            placeholder="Contoh: 500000"
                            @change="applyFilters"
                            @keyup.enter="applyFilters"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground tabular-nums placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-9 sm:text-sm"
                        />
                    </div>
                </div>

                <div
                    class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t pt-3"
                >
                    <div class="flex items-center gap-2 text-xs">
                        <label
                            for="filter-special-type"
                            class="text-muted-foreground"
                        >
                            Tipe Lainnya:
                        </label>
                        <select
                            id="filter-special-type"
                            v-model="formFilters.type"
                            @change="applyFilters"
                            class="min-h-9 rounded-md border border-input bg-background px-2.5 text-xs text-foreground focus:border-primary focus:outline-none"
                        >
                            <option value="">Semua Tipe</option>
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                            <option value="transfer">Transfer</option>
                            <option value="asset_purchase">
                                Pembelian Aset
                            </option>
                            <option value="asset_sale">Penjualan Aset</option>
                            <option value="liability_payment">
                                Pembayaran Utang
                            </option>
                            <option value="liability_increase">
                                Penambahan Utang
                            </option>
                            <option value="adjustment">
                                Penyesuaian Saldo
                            </option>
                        </select>
                    </div>

                    <button
                        v-if="hasActiveFilters"
                        type="button"
                        @click="resetFilters"
                        class="inline-flex min-h-9 items-center gap-1 rounded-md px-2.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                    >
                        <X class="size-3.5" aria-hidden="true" />
                        Reset Semua Filter
                    </button>
                </div>
            </div>

            <!-- Active Filter Chips -->
            <div
                v-if="activeFilterChips.length > 0"
                class="flex flex-wrap items-center gap-2"
            >
                <span
                    v-for="chip in activeFilterChips"
                    :key="chip.key"
                    class="inline-flex items-center gap-1.5 rounded-full border bg-card py-1 pr-1.5 pl-3 text-xs font-medium text-foreground"
                >
                    <span>{{ chip.label }}</span>
                    <button
                        type="button"
                        :aria-label="`Hapus filter ${chip.label}`"
                        @click="chip.clear"
                        class="inline-flex size-5 items-center justify-center rounded-full text-muted-foreground hover:bg-accent hover:text-foreground"
                    >
                        <X class="size-3" aria-hidden="true" />
                    </button>
                </span>

                <button
                    type="button"
                    @click="resetFilters"
                    class="text-xs font-medium text-primary hover:underline"
                >
                    Reset semua
                </button>
            </div>

            <!-- Grouped Transactions Ledger -->
            <div
                id="transactions-list-panel"
                role="tabpanel"
                :aria-labelledby="`tx-tab-${activeQuickTab || 'all'}`"
                class="overflow-hidden rounded-xl border bg-card"
            >
                <div v-if="groupedTransactions.length > 0" class="divide-y">
                    <section
                        v-for="group in groupedTransactions"
                        :key="group.key"
                        class="tx-day-group"
                        :aria-label="`Transaksi ${group.heading}`"
                    >
                        <div
                            class="flex items-center justify-between gap-2 border-b bg-background/70 px-4 py-2.5 sm:px-5"
                        >
                            <h3
                                class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >
                                {{ group.heading }}
                            </h3>
                            <span
                                v-if="group.net !== 0"
                                class="text-xs font-semibold tabular-nums"
                                :class="
                                    group.net > 0
                                        ? 'text-emerald-600 dark:text-emerald-400'
                                        : 'text-rose-600 dark:text-rose-400'
                                "
                            >
                                <MoneyDisplay :amount="group.net" show-sign />
                            </span>
                        </div>

                        <div class="divide-y">
                            <TransactionRow
                                v-for="tx in group.items"
                                :key="tx.id"
                                :transaction="tx"
                                show-account
                                compact-date
                                @edit="handleEdit"
                                @delete="confirmDelete"
                            />
                        </div>
                    </section>
                </div>

                <!-- Empty State: Filtered -->
                <div
                    v-else-if="hasActiveFilters"
                    class="flex flex-col items-center justify-center px-6 py-12 text-center"
                >
                    <SearchIcon
                        class="mb-3 size-8 text-muted-foreground/60"
                        aria-hidden="true"
                    />
                    <h3 class="text-base font-semibold text-balance">
                        Tidak ada transaksi yang cocok
                    </h3>
                    <p
                        class="mt-1 max-w-sm text-sm text-pretty text-muted-foreground"
                    >
                        Coba ubah kata kunci pencarian, rentang tanggal, atau
                        pilihan filter lainnya.
                    </p>
                    <button
                        type="button"
                        @click="resetFilters"
                        class="mt-4 inline-flex min-h-10 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent"
                    >
                        Tampilkan Semua Transaksi
                    </button>
                </div>

                <!-- Empty State: Zero Transactions -->
                <div
                    v-else
                    class="flex flex-col items-center justify-center px-6 py-14 text-center"
                >
                    <div
                        class="mb-4 flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    >
                        <ArrowRightLeft class="size-6" aria-hidden="true" />
                    </div>
                    <h3 class="text-base font-semibold text-balance">
                        Belum ada transaksi tercatat
                    </h3>
                    <p
                        class="mt-1.5 max-w-md text-sm text-pretty text-muted-foreground"
                    >
                        Mulai catat pengeluaran harian, pemasukan, atau transfer
                        antar rekening — atau gunakan kolom Catat Cepat di atas.
                    </p>
                    <Link
                        href="/transactions/create"
                        class="mt-5 inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 sm:min-h-10"
                    >
                        <Plus class="size-4" aria-hidden="true" />
                        Catat Transaksi Pertama
                    </Link>
                </div>

                <!-- Pagination -->
                <div
                    v-if="transactions.links && transactions.links.length > 3"
                    class="flex flex-col items-center justify-between gap-3 border-t px-4 py-3.5 sm:flex-row sm:px-5"
                >
                    <p
                        v-if="transactions.from && transactions.to"
                        class="text-xs text-muted-foreground tabular-nums"
                    >
                        Menampilkan {{ transactions.from }}–{{
                            transactions.to
                        }}
                        dari {{ transactions.total }} transaksi
                    </p>

                    <nav
                        aria-label="Navigasi halaman transaksi"
                        class="flex flex-wrap items-center justify-center gap-1"
                    >
                        <template
                            v-for="(link, index) in transactions.links"
                            :key="index"
                        >
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                :aria-current="link.active ? 'page' : undefined"
                                preserve-scroll
                                class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg px-3 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9 sm:min-w-9"
                                :class="
                                    link.active
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                                "
                            >
                                {{ translatePaginationLabel(link.label) }}
                            </Link>
                            <span
                                v-else
                                aria-disabled="true"
                                class="inline-flex min-h-10 min-w-10 cursor-not-allowed items-center justify-center rounded-lg px-3 text-sm text-muted-foreground/45 sm:min-h-9 sm:min-w-9"
                            >
                                {{ translatePaginationLabel(link.label) }}
                            </span>
                        </template>
                    </nav>
                </div>
            </div>
        </section>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Transaksi?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus
                        <strong>
                            "{{ deleteTarget?.description || 'transaksi ini' }}"
                        </strong>
                        ? Saldo pada seluruh rekening yang terkait akan otomatis
                        dihitung ulang.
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
