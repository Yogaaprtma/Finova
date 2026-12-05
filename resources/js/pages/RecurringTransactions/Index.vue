<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowUpRight,
    Calendar,
    Clock,
    Loader2,
    Pencil,
    Play,
    Plus,
    Repeat,
    Search as SearchIcon,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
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
    estimateMonthlyAmount,
    formatRecurringDate,
    formatRecurringSchedule,
    getCategoryTintStyle,
    getDueDateMeta,
} from '@/lib/recurring';
import type { RecurringItem } from '@/lib/recurring';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Transaksi Berulang',
                href: '/recurring-transactions',
            },
        ],
    },
});

const props = defineProps<{
    recurringTransactions: RecurringItem[];
}>();

type TabKey = 'all' | 'expense' | 'income' | 'paused';

const activeTab = ref<TabKey>('all');
const searchQuery = ref('');
const tabRefs = ref<Partial<Record<TabKey, HTMLButtonElement>>>({});
const togglingId = ref<string | null>(null);

const allItems = computed(() => props.recurringTransactions ?? []);

const activeItems = computed(() => allItems.value.filter((i) => i.is_active));
const pausedItems = computed(() => allItems.value.filter((i) => !i.is_active));

const summary = computed(() => {
    let monthlyIncome = 0;
    let monthlyExpense = 0;

    for (const item of activeItems.value) {
        const est = estimateMonthlyAmount(item.amount, item.frequency);

        if (item.type === 'income') {
            monthlyIncome += est;
        } else {
            monthlyExpense += est;
        }
    }

    return {
        monthlyIncome,
        monthlyExpense,
        monthlyNet: monthlyIncome - monthlyExpense,
        activeCount: activeItems.value.length,
        pausedCount: pausedItems.value.length,
    };
});

const tabs = computed(() => [
    {
        id: 'all' as const,
        label: 'Semua',
        shortLabel: 'Semua',
        count: allItems.value.length,
    },
    {
        id: 'expense' as const,
        label: 'Pengeluaran',
        shortLabel: 'Keluar',
        count: allItems.value.filter((i) => i.type === 'expense').length,
    },
    {
        id: 'income' as const,
        label: 'Pemasukan',
        shortLabel: 'Masuk',
        count: allItems.value.filter((i) => i.type === 'income').length,
    },
    {
        id: 'paused' as const,
        label: 'Nonaktif',
        shortLabel: 'Dijeda',
        count: pausedItems.value.length,
    },
]);

const selectTab = (key: TabKey, focusTab = false) => {
    activeTab.value = key;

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
    const list = tabs.value;
    let nextIndex: number | null = null;

    if (event.key === 'ArrowRight') {
        nextIndex = (index + 1) % list.length;
    } else if (event.key === 'ArrowLeft') {
        nextIndex = (index - 1 + list.length) % list.length;
    } else if (event.key === 'Home') {
        nextIndex = 0;
    } else if (event.key === 'End') {
        nextIndex = list.length - 1;
    }

    if (nextIndex !== null) {
        event.preventDefault();
        selectTab(list[nextIndex].id, true);
    }
};

const filteredItems = computed(() => {
    let list = allItems.value;

    if (activeTab.value === 'expense') {
        list = list.filter((i) => i.type === 'expense');
    } else if (activeTab.value === 'income') {
        list = list.filter((i) => i.type === 'income');
    } else if (activeTab.value === 'paused') {
        list = list.filter((i) => !i.is_active);
    }

    const q = searchQuery.value.trim().toLowerCase();

    if (!q) {
        return list;
    }

    return list.filter(
        (i) =>
            i.name?.toLowerCase().includes(q) ||
            i.description?.toLowerCase().includes(q) ||
            i.category?.name?.toLowerCase().includes(q) ||
            i.account?.name?.toLowerCase().includes(q),
    );
});

const resetFilters = () => {
    activeTab.value = 'all';
    searchQuery.value = '';
};

// Toggle Active
const toggleActive = (item: RecurringItem) => {
    if (togglingId.value) {
        return;
    }

    togglingId.value = item.id;
    router.post(
        `/recurring-transactions/${item.id}/toggle`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingId.value = null;
            },
        },
    );
};

// Generate Now Modal
const generateTarget = ref<RecurringItem | null>(null);
const isGenerating = ref(false);

const isGenerateDialogOpen = computed({
    get: () => Boolean(generateTarget.value),
    set: (open: boolean) => {
        if (!open) {
            generateTarget.value = null;
        }
    },
});

const executeGenerate = () => {
    if (!generateTarget.value) {
        return;
    }

    isGenerating.value = true;
    router.post(
        `/recurring-transactions/${generateTarget.value.id}/generate-now`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                generateTarget.value = null;
            },
            onFinish: () => {
                isGenerating.value = false;
            },
        },
    );
};

// Delete Modal
const deleteTarget = ref<RecurringItem | null>(null);
const isDeleting = ref(false);

const isDeleteDialogOpen = computed({
    get: () => Boolean(deleteTarget.value),
    set: (open: boolean) => {
        if (!open) {
            deleteTarget.value = null;
        }
    },
});

const executeDelete = () => {
    if (!deleteTarget.value) {
        return;
    }

    isDeleting.value = true;
    router.delete(`/recurring-transactions/${deleteTarget.value.id}`, {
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
    <Head title="Transaksi Berulang" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Transaksi Berulang
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Otomatiskan pencatatan gaji bulanan, sewa, tagihan, dan
                    langganan rutin Anda.
                </p>
            </div>

            <Link
                href="/recurring-transactions/create"
                class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium whitespace-nowrap text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[0.98] sm:min-h-10 sm:w-auto"
            >
                <Plus class="size-4" aria-hidden="true" />
                Buat Jadwal Baru
            </Link>
        </div>

        <!-- Estimasi Arus Kas Rutin Bulanan -->
        <section
            v-if="allItems.length > 0"
            aria-label="Estimasi arus kas rutin bulanan"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-3">
                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Est. Pemasukan / Bln
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                    >
                        <MoneyDisplay :amount="summary.monthlyIncome" />
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Dari jadwal aktif
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Est. Pengeluaran / Bln
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-rose-600 tabular-nums sm:text-lg dark:text-rose-400"
                    >
                        <MoneyDisplay :amount="summary.monthlyExpense" />
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Tagihan &amp; langganan rutin
                    </p>
                </div>

                <div
                    class="col-span-2 flex items-center justify-between gap-3 bg-card px-4 py-3.5 sm:px-5 @md:col-span-1 @md:block"
                >
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Arus Kas Rutin / Bln
                        </p>
                        <p
                            class="mt-0.5 text-xs text-muted-foreground tabular-nums @md:hidden"
                        >
                            {{ summary.activeCount }} aktif ·
                            {{ summary.pausedCount }} dijeda
                        </p>
                    </div>
                    <div class="text-right @md:text-left">
                        <p
                            class="text-base font-semibold tracking-tight tabular-nums sm:text-lg @md:mt-1"
                            :class="
                                summary.monthlyNet > 0
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : summary.monthlyNet < 0
                                      ? 'text-rose-600 dark:text-rose-400'
                                      : 'text-foreground'
                            "
                        >
                            <MoneyDisplay
                                :amount="summary.monthlyNet"
                                show-sign
                            />
                        </p>
                        <p
                            class="mt-0.5 hidden text-xs text-muted-foreground tabular-nums @md:block"
                        >
                            {{ summary.activeCount }} aktif ·
                            {{ summary.pausedCount }} dijeda
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Empty State Overall -->
        <div
            v-if="allItems.length === 0"
            class="flex flex-col items-center justify-center rounded-xl border border-dashed bg-card px-6 py-14 text-center"
        >
            <div
                class="mb-4 flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <Repeat class="size-6" aria-hidden="true" />
            </div>
            <h2 class="text-base font-semibold text-balance text-foreground">
                Belum ada transaksi berulang
            </h2>
            <p
                class="mt-1.5 max-w-md text-sm text-pretty text-muted-foreground"
            >
                Buat jadwal otomatis untuk gaji bulanan, sewa tempat tinggal,
                tagihan internet, atau langganan favorit agar pencatatan tidak
                terlewat.
            </p>
            <Link
                href="/recurring-transactions/create"
                class="mt-5 inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10"
            >
                <Plus class="size-4" aria-hidden="true" />
                Buat Jadwal Pertama
            </Link>
        </div>

        <!-- List & Filter Section -->
        <section
            v-else
            aria-labelledby="daftar-jadwal-heading"
            class="space-y-4"
        >
            <div
                class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex items-center justify-between gap-2">
                    <h2
                        id="daftar-jadwal-heading"
                        class="text-lg font-semibold tracking-tight text-balance"
                    >
                        Daftar Jadwal Rutin
                    </h2>
                    <span
                        class="inline-flex items-center rounded-full border bg-card px-2.5 py-0.5 text-xs font-medium text-muted-foreground tabular-nums lg:hidden"
                    >
                        {{ filteredItems.length }} jadwal
                    </span>
                </div>

                <!-- Filter Tabs & Search -->
                <div
                    role="search"
                    aria-label="Filter dan pencarian jadwal transaksi berulang"
                    class="flex flex-col gap-2.5 sm:flex-row sm:items-center"
                >
                    <div
                        role="tablist"
                        aria-label="Filter jenis jadwal"
                        class="flex w-full flex-nowrap items-center overflow-x-auto border-b border-border sm:w-auto sm:gap-1 sm:rounded-lg sm:border sm:bg-muted/40 sm:p-1"
                    >
                        <button
                            v-for="(tab, index) in tabs"
                            :id="`recurring-tab-${tab.id}`"
                            :key="tab.id"
                            :ref="
                                (el) => {
                                    if (el)
                                        tabRefs[tab.id] =
                                            el as HTMLButtonElement;
                                }
                            "
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === tab.id"
                            aria-controls="recurring-tabpanel"
                            :tabindex="activeTab === tab.id ? 0 : -1"
                            @click="selectTab(tab.id)"
                            @keydown="handleTabKeydown($event, index)"
                            class="relative inline-flex min-h-11 flex-1 shrink-0 items-center justify-center gap-1.5 px-2 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-8 sm:flex-none sm:rounded-md sm:px-3"
                            :class="
                                activeTab === tab.id
                                    ? 'text-foreground after:absolute after:inset-x-2 after:bottom-0 after:h-0.5 after:rounded-full after:bg-primary sm:bg-background sm:shadow-xs sm:after:hidden'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                        >
                            <span class="sm:hidden">{{ tab.shortLabel }}</span>
                            <span class="hidden sm:inline">{{
                                tab.label
                            }}</span>
                            <span
                                class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums"
                                :class="
                                    activeTab === tab.id
                                        ? 'bg-primary/10 text-primary'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{ tab.count }}
                            </span>
                        </button>
                    </div>

                    <div class="relative w-full sm:w-60">
                        <SearchIcon
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                        <input
                            v-model="searchQuery"
                            type="search"
                            aria-label="Cari jadwal berdasarkan nama, kategori, atau rekening"
                            placeholder="Cari nama atau rekening..."
                            autocomplete="off"
                            class="min-h-11 w-full rounded-lg border border-input bg-card pr-9 pl-9 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <button
                            v-if="searchQuery"
                            type="button"
                            aria-label="Hapus pencarian"
                            @click="searchQuery = ''"
                            class="absolute top-1/2 right-1.5 inline-flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-foreground"
                        >
                            <X class="size-4" aria-hidden="true" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Cards Panel -->
            <div
                id="recurring-tabpanel"
                role="tabpanel"
                :aria-labelledby="`recurring-tab-${activeTab}`"
            >
                <div
                    v-if="filteredItems.length > 0"
                    class="grid grid-cols-1 gap-3.5 md:grid-cols-2 xl:grid-cols-3"
                >
                    <article
                        v-for="item in filteredItems"
                        :key="item.id"
                        class="@container flex min-w-0 flex-col justify-between rounded-xl border bg-card p-5 transition-colors"
                        :class="
                            item.is_active
                                ? 'border-border hover:border-primary/40'
                                : 'border-dashed border-border/80 opacity-75'
                        "
                    >
                        <div>
                            <!-- Top Row: Icon + Identity + Active Switch -->
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-start gap-3">
                                    <div
                                        v-if="item.category?.icon"
                                        class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                                        :style="
                                            getCategoryTintStyle(
                                                item.category.color,
                                            )
                                        "
                                        aria-hidden="true"
                                    >
                                        <CategoryIcon
                                            :icon="item.category.icon"
                                            class-name="size-5"
                                        />
                                    </div>
                                    <div
                                        v-else
                                        class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                                        :class="
                                            item.type === 'income'
                                                ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                                : 'bg-rose-500/10 text-rose-600 dark:text-rose-400'
                                        "
                                        aria-hidden="true"
                                    >
                                        <component
                                            :is="
                                                item.type === 'income'
                                                    ? ArrowUpRight
                                                    : ArrowDownRight
                                            "
                                            class="size-5"
                                        />
                                    </div>

                                    <div class="min-w-0">
                                        <h3
                                            class="text-sm font-semibold text-balance break-words text-foreground sm:text-base"
                                        >
                                            {{ item.name }}
                                        </h3>
                                        <p
                                            class="mt-0.5 truncate text-xs text-muted-foreground"
                                        >
                                            {{
                                                formatRecurringSchedule(
                                                    item.frequency,
                                                    item.day_of_month,
                                                    item.day_of_week,
                                                )
                                            }}
                                            ·
                                            {{
                                                item.auto_confirm
                                                    ? 'Otomatis'
                                                    : 'Draf'
                                            }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Accessible Toggle Switch -->
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="item.is_active"
                                    :aria-label="
                                        item.is_active
                                            ? `Nonaktifkan jadwal ${item.name}`
                                            : `Aktifkan jadwal ${item.name}`
                                    "
                                    :disabled="togglingId === item.id"
                                    @click="toggleActive(item)"
                                    class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none disabled:opacity-50"
                                    :class="
                                        item.is_active
                                            ? 'bg-primary'
                                            : 'bg-muted-foreground/30'
                                    "
                                >
                                    <span
                                        class="pointer-events-none inline-block size-5 rounded-full bg-background shadow-xs transition-transform"
                                        :class="
                                            item.is_active
                                                ? 'translate-x-5'
                                                : 'translate-x-0'
                                        "
                                    ></span>
                                </button>
                            </div>

                            <!-- Amount & Type -->
                            <div
                                class="mt-4 flex flex-wrap items-baseline justify-between gap-2"
                            >
                                <p
                                    class="text-xl font-semibold tracking-tight tabular-nums sm:text-2xl"
                                    :class="
                                        item.type === 'income'
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-foreground'
                                    "
                                >
                                    {{ item.type === 'income' ? '+' : '-'
                                    }}<MoneyDisplay
                                        :amount="item.amount"
                                        :currency="item.currency || 'IDR'"
                                    />
                                </p>

                                <span
                                    class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-[11px] font-medium"
                                    :class="
                                        item.type === 'income'
                                            ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                            : 'bg-rose-500/10 text-rose-700 dark:text-rose-400'
                                    "
                                >
                                    {{
                                        item.type === 'income'
                                            ? 'Pemasukan'
                                            : 'Pengeluaran'
                                    }}
                                </span>
                            </div>

                            <!-- Metadata Rows -->
                            <dl
                                class="mt-4 space-y-2 border-t pt-3.5 text-xs text-muted-foreground"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt>Rekening</dt>
                                    <dd
                                        class="truncate font-medium text-foreground"
                                    >
                                        {{ item.account?.name || '—' }}
                                    </dd>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt>Kategori</dt>
                                    <dd
                                        class="truncate font-medium text-foreground"
                                    >
                                        {{
                                            item.category?.name ||
                                            'Tanpa kategori'
                                        }}
                                    </dd>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="flex items-center gap-1">
                                        <Clock
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        Jadwal berikutnya
                                    </dt>
                                    <dd
                                        class="flex items-center gap-1.5 font-medium tabular-nums"
                                    >
                                        <span
                                            v-if="
                                                getDueDateMeta(
                                                    item.next_due_date,
                                                    item.is_active,
                                                ).countdown
                                            "
                                            class="rounded bg-primary/10 px-1.5 py-0.5 text-[10px] font-semibold text-primary"
                                        >
                                            {{
                                                getDueDateMeta(
                                                    item.next_due_date,
                                                    item.is_active,
                                                ).countdown
                                            }}
                                        </span>
                                        <span class="text-foreground">
                                            {{
                                                getDueDateMeta(
                                                    item.next_due_date,
                                                    item.is_active,
                                                ).label
                                            }}
                                        </span>
                                    </dd>
                                </div>

                                <div
                                    v-if="item.last_generated_date"
                                    class="flex items-center justify-between gap-2"
                                >
                                    <dt class="flex items-center gap-1">
                                        <Calendar
                                            class="size-3.5"
                                            aria-hidden="true"
                                        />
                                        Terakhir dicatat
                                    </dt>
                                    <dd class="tabular-nums">
                                        {{
                                            formatRecurringDate(
                                                item.last_generated_date,
                                            )
                                        }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <!-- Card Actions Footer -->
                        <footer
                            class="mt-4 flex items-center justify-between gap-2 border-t pt-3"
                        >
                            <button
                                type="button"
                                @click="generateTarget = item"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-lg border border-input bg-background px-3 text-xs font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-8"
                            >
                                <Play class="size-3.5" aria-hidden="true" />
                                Jalankan
                            </button>

                            <div class="flex items-center gap-1">
                                <Link
                                    :href="`/recurring-transactions/${item.id}/edit`"
                                    :aria-label="`Edit jadwal ${item.name}`"
                                    class="inline-flex size-10 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-8"
                                >
                                    <Pencil class="size-4" aria-hidden="true" />
                                </Link>
                                <button
                                    type="button"
                                    :aria-label="`Hapus jadwal ${item.name}`"
                                    @click="deleteTarget = item"
                                    class="inline-flex size-10 items-center justify-center rounded-lg text-rose-600 transition-colors hover:bg-rose-500/10 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-8 dark:text-rose-400"
                                >
                                    <Trash2 class="size-4" aria-hidden="true" />
                                </button>
                            </div>
                        </footer>
                    </article>
                </div>

                <!-- Empty State: No Search / Filter Match -->
                <div
                    v-else
                    class="flex flex-col items-center justify-center rounded-xl border border-dashed bg-card px-6 py-12 text-center"
                >
                    <SearchIcon
                        class="mb-3 size-8 text-muted-foreground/60"
                        aria-hidden="true"
                    />
                    <h3 class="text-base font-semibold text-balance">
                        Tidak ada jadwal yang cocok
                    </h3>
                    <p
                        class="mt-1 max-w-sm text-sm text-pretty text-muted-foreground"
                    >
                        Coba ubah kata kunci pencarian atau pilih tab filter
                        lainnya.
                    </p>
                    <button
                        type="button"
                        @click="resetFilters"
                        class="mt-4 inline-flex min-h-10 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent"
                    >
                        Tampilkan Semua
                    </button>
                </div>
            </div>
        </section>

        <!-- Dialog 1: Jalankan Sekarang -->
        <Dialog v-model:open="isGenerateDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Jalankan Jadwal Sekarang?</DialogTitle>
                    <DialogDescription>
                        Transaksi baru akan langsung dicatat hari ini untuk
                        <strong>"{{ generateTarget?.name }}"</strong> sebesar
                        <strong>
                            <MoneyDisplay
                                v-if="generateTarget"
                                :amount="generateTarget.amount"
                                :currency="generateTarget.currency || 'IDR'"
                            />
                        </strong>
                        pada rekening
                        <strong>{{
                            generateTarget?.account?.name || 'terpilih'
                        }}</strong
                        >.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        @click="generateTarget = null"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-9"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isGenerating"
                        @click="executeGenerate"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-9"
                    >
                        <Loader2
                            v-if="isGenerating"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        <Play v-else class="size-4" aria-hidden="true" />
                        {{
                            isGenerating ? 'Memproses...' : 'Ya, Catat Sekarang'
                        }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Dialog 2: Hapus Jadwal -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Jadwal Berulang?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus jadwal
                        <strong>"{{ deleteTarget?.name }}"</strong>? Transaksi
                        yang sudah pernah tercatat sebelumnya tidak akan ikut
                        terhapus.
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
