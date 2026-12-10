<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    ArrowRightLeft,
    Calculator,
    CalendarDays,
    ChartColumn,
    CreditCard,
    HandCoins,
    LayoutGrid,
    Loader2,
    PiggyBank,
    Plus,
    Repeat,
    Search as SearchIcon,
    Settings,
    Tags,
    Target,
    TrendingUp,
    Upload,
    Wallet,
    X,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

interface SearchResultItem {
    id: string;
    group: string;
    title: string;
    subtitle?: string;
    badge?: string;
    href: string;
    icon?: Component;
}

const dialogRef = ref<HTMLDialogElement | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);
const isOpen = ref(false);
const query = ref('');
const activeIndex = ref(0);
const isSearching = ref(false);
const remoteResults = ref<SearchResultItem[]>([]);
let debounceTimer: ReturnType<typeof setTimeout> | null = null;
let pressedOutside = false;

const STATIC_ACTIONS: SearchResultItem[] = [
    {
        id: 'act-tx',
        group: 'Aksi Cepat',
        title: 'Catat Transaksi Baru',
        subtitle: 'Pemasukan, pengeluaran, atau transfer',
        href: '/transactions/create',
        icon: Plus,
    },
    {
        id: 'act-goal',
        group: 'Aksi Cepat',
        title: 'Buat Target Tabungan',
        subtitle: 'Dana darurat, liburan, atau impian finansial',
        href: '/goals/create',
        icon: Target,
    },
    {
        id: 'act-acc',
        group: 'Aksi Cepat',
        title: 'Tambah Rekening',
        subtitle: 'Bank, tunai, atau e-wallet',
        href: '/accounts/create',
        icon: Wallet,
    },
    {
        id: 'act-budget',
        group: 'Aksi Cepat',
        title: 'Buat Anggaran Baru',
        subtitle: 'Atur batas pengeluaran bulanan',
        href: '/budgets/create',
        icon: PiggyBank,
    },
    {
        id: 'act-import',
        group: 'Aksi Cepat',
        title: 'Impor Mutasi CSV',
        subtitle: 'Unggah mutasi bank sekaligus dengan deteksi duplikat',
        href: '/transactions/import',
        icon: Upload,
    },
    {
        id: 'act-receivable',
        group: 'Aksi Cepat',
        title: 'Catat Piutang / Patungan',
        subtitle: 'Tagihan teman, patungan makan, atau reimburse',
        href: '/receivables/create',
        icon: HandCoins,
    },
];

const NAV_PAGES: SearchResultItem[] = [
    {
        id: 'nav-dash',
        group: 'Navigasi',
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
    },
    {
        id: 'nav-acc',
        group: 'Navigasi',
        title: 'Rekening',
        href: '/accounts',
        icon: Wallet,
    },
    {
        id: 'nav-assets',
        group: 'Navigasi',
        title: 'Aset & Investasi',
        href: '/assets',
        icon: TrendingUp,
    },
    {
        id: 'nav-liab',
        group: 'Navigasi',
        title: 'Utang',
        href: '/liabilities',
        icon: CreditCard,
    },
    {
        id: 'nav-tx',
        group: 'Navigasi',
        title: 'Transaksi',
        href: '/transactions',
        icon: ArrowRightLeft,
    },
    {
        id: 'nav-budget',
        group: 'Navigasi',
        title: 'Anggaran',
        href: '/budgets',
        icon: PiggyBank,
    },
    {
        id: 'nav-goals',
        group: 'Navigasi',
        title: 'Target Tabungan',
        href: '/goals',
        icon: Target,
    },
    {
        id: 'nav-receivables',
        group: 'Navigasi',
        title: 'Piutang & Patungan',
        href: '/receivables',
        icon: HandCoins,
    },
    {
        id: 'nav-calendar',
        group: 'Navigasi',
        title: 'Kalender Keuangan',
        href: '/calendar',
        icon: CalendarDays,
    },
    {
        id: 'nav-tools',
        group: 'Navigasi',
        title: 'Simulasi & Skor Kesehatan',
        href: '/tools',
        icon: Calculator,
    },
    {
        id: 'nav-rec',
        group: 'Navigasi',
        title: 'Transaksi Berulang',
        href: '/recurring-transactions',
        icon: Repeat,
    },
    {
        id: 'nav-rep',
        group: 'Navigasi',
        title: 'Laporan Keuangan',
        href: '/reports',
        icon: ChartColumn,
    },
    {
        id: 'nav-cat',
        group: 'Navigasi',
        title: 'Kategori',
        href: '/categories',
        icon: Tags,
    },
    {
        id: 'nav-act',
        group: 'Navigasi',
        title: 'Aktivitas & Bot AI',
        href: '/activity',
        icon: Activity,
    },
    {
        id: 'nav-set',
        group: 'Navigasi',
        title: 'Pengaturan Akun',
        href: '/settings/profile',
        icon: Settings,
    },
];

const filteredLocal = computed(() => {
    const q = query.value.trim().toLowerCase();

    if (!q) {
        return [...STATIC_ACTIONS, ...NAV_PAGES.slice(0, 6)];
    }

    return [...STATIC_ACTIONS, ...NAV_PAGES].filter(
        (item) =>
            item.title.toLowerCase().includes(q) ||
            (item.subtitle?.toLowerCase().includes(q) ?? false),
    );
});

const flatItems = computed<SearchResultItem[]>(() => [
    ...remoteResults.value,
    ...filteredLocal.value,
]);

const groupedItems = computed(() => {
    const map = new Map<
        string,
        Array<{ item: SearchResultItem; flatIdx: number }>
    >();

    flatItems.value.forEach((item, flatIdx) => {
        const list = map.get(item.group) ?? [];
        list.push({ item, flatIdx });
        map.set(item.group, list);
    });

    return Array.from(map.entries()).map(([group, entries]) => ({
        group,
        entries,
    }));
});

let topLayerExitSupported: boolean | null = null;

function canTransitionDisplay(): boolean {
    if (typeof document === 'undefined') {
        return false;
    }

    const probe = document.createElement('div');
    probe.style.cssText =
        'position:fixed;inset:-9999px;display:block;transition:display 10s allow-discrete';
    document.body.append(probe);
    void probe.offsetWidth;
    probe.style.display = 'none';
    const animates = getComputedStyle(probe).display === 'block';
    probe.remove();

    return animates;
}

function supportsTopLayerExit(): boolean {
    if (topLayerExitSupported === null) {
        topLayerExitSupported =
            typeof CSS !== 'undefined' &&
            CSS.supports('transition-property', 'overlay') &&
            canTransitionDisplay();
    }

    return topLayerExitSupported;
}

const openPalette = () => {
    const dialog = dialogRef.value;

    if (!dialog || (dialog.open && !dialog.hasAttribute('data-closing'))) {
        return;
    }

    dialog.removeAttribute('data-closing');
    query.value = '';
    remoteResults.value = [];
    activeIndex.value = 0;
    isOpen.value = true;

    if (!dialog.open) {
        dialog.showModal();
    }

    inputRef.value?.focus();
};

const closePalette = async () => {
    const dialog = dialogRef.value;

    if (!dialog?.open || dialog.hasAttribute('data-closing')) {
        return;
    }

    if (supportsTopLayerExit()) {
        dialog.close();

        return;
    }

    dialog.setAttribute('data-closing', '');
    await Promise.allSettled(
        dialog.getAnimations({ subtree: true }).map((a) => a.finished),
    );

    if (dialog.hasAttribute('data-closing')) {
        dialog.removeAttribute('data-closing');
        dialog.close();
    }
};

const handleDialogClose = () => {
    isOpen.value = false;

    if (dialogRef.value) {
        dialogRef.value.removeAttribute('data-closing');
        dialogRef.value.returnValue = '';
    }
};

const navigateTo = (href: string) => {
    closePalette();
    router.visit(href);
};

const handleInputKeydown = (event: KeyboardEvent) => {
    const count = flatItems.value.length;

    if (count === 0) {
        return;
    }

    if (event.key === 'ArrowDown') {
        event.preventDefault();
        activeIndex.value = (activeIndex.value + 1) % count;
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        activeIndex.value = (activeIndex.value - 1 + count) % count;
    } else if (event.key === 'Enter') {
        event.preventDefault();
        const chosen = flatItems.value[activeIndex.value];

        if (chosen) {
            navigateTo(chosen.href);
        }
    }
};

const handleGlobalKeydown = (event: KeyboardEvent) => {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();

        if (isOpen.value) {
            closePalette();
        } else {
            openPalette();
        }
    }
};

const isPointerOutside = (event: PointerEvent, dialog: HTMLDialogElement) => {
    const rect = dialog.getBoundingClientRect();

    return (
        event.clientX < rect.left ||
        event.clientX > rect.right ||
        event.clientY < rect.top ||
        event.clientY > rect.bottom
    );
};

const handlePointerDown = (event: PointerEvent) => {
    if (
        typeof HTMLDialogElement !== 'undefined' &&
        'closedBy' in HTMLDialogElement.prototype
    ) {
        return;
    }

    if (dialogRef.value) {
        pressedOutside = isPointerOutside(event, dialogRef.value);
    }
};

const handlePointerUp = (event: PointerEvent) => {
    if (
        typeof HTMLDialogElement !== 'undefined' &&
        'closedBy' in HTMLDialogElement.prototype
    ) {
        return;
    }

    if (
        pressedOutside &&
        dialogRef.value &&
        isPointerOutside(event, dialogRef.value)
    ) {
        closePalette();
    }

    pressedOutside = false;
};

watch(query, (val) => {
    activeIndex.value = 0;

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }

    const trimmed = val.trim();

    if (trimmed.length < 2) {
        remoteResults.value = [];
        isSearching.value = false;

        return;
    }

    isSearching.value = true;
    debounceTimer = setTimeout(async () => {
        try {
            const res = await fetch(
                `/quick-search?q=${encodeURIComponent(trimmed)}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );

            if (res.ok) {
                const json = await res.json();
                remoteResults.value = Array.isArray(json.results)
                    ? json.results
                    : [];
            }
        } catch {
            // Silently ignore transient network error
        } finally {
            isSearching.value = false;
        }
    }, 180);
});

onMounted(() => {
    window.addEventListener('keydown', handleGlobalKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);

    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
});

defineExpose({ open: openPalette, close: closePalette });
</script>

<template>
    <dialog
        ref="dialogRef"
        v-bind="{ closedby: 'any' } as any"
        aria-labelledby="command-palette-title"
        class="finova-command-dialog m-auto w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-border bg-card p-0 text-card-foreground shadow-2xl backdrop:backdrop-blur-xs"
        @cancel.prevent="closePalette"
        @close="handleDialogClose"
        @pointerdown="handlePointerDown"
        @pointerup="handlePointerUp"
    >
        <h1 id="command-palette-title" class="sr-only">
            Pencarian Cepat Finova
        </h1>

        <div class="flex items-center gap-2.5 border-b px-4 py-3">
            <SearchIcon
                class="size-4.5 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <input
                ref="inputRef"
                v-model="query"
                type="search"
                autofocus
                placeholder="Cari transaksi, rekening, aset, target, atau menu..."
                aria-label="Cari di Finova"
                class="h-8 flex-1 bg-transparent text-base text-foreground placeholder:text-muted-foreground focus:outline-none sm:text-sm"
                @keydown="handleInputKeydown"
            />
            <Loader2
                v-if="isSearching"
                class="size-4 shrink-0 animate-spin text-muted-foreground"
                aria-hidden="true"
            />
            <button
                type="button"
                aria-label="Tutup pencarian cepat"
                class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                @click="closePalette"
            >
                <X class="size-4" aria-hidden="true" />
            </button>
        </div>

        <div class="max-h-[60vh] overflow-y-auto p-2">
            <div
                v-if="groupedItems.length === 0"
                class="px-4 py-10 text-center"
            >
                <p class="text-sm font-medium text-foreground">
                    Tidak ada hasil untuk "{{ query }}"
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Coba kata kunci lain seperti nama rekening, deskripsi
                    transaksi, atau menu.
                </p>
            </div>

            <div v-else class="space-y-3 py-1">
                <div v-for="section in groupedItems" :key="section.group">
                    <p
                        class="px-2.5 pb-1 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase"
                    >
                        {{ section.group }}
                    </p>
                    <div class="space-y-0.5">
                        <button
                            v-for="{ item, flatIdx } in section.entries"
                            :key="item.id"
                            type="button"
                            class="flex min-h-11 w-full items-center justify-between gap-3 rounded-lg px-2.5 py-2 text-left transition-colors sm:min-h-10"
                            :class="
                                activeIndex === flatIdx
                                    ? 'bg-primary/10 text-foreground'
                                    : 'text-foreground hover:bg-accent/70'
                            "
                            @mouseenter="activeIndex = flatIdx"
                            @click="navigateTo(item.href)"
                        >
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span
                                    class="flex size-7 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground"
                                    aria-hidden="true"
                                >
                                    <component
                                        :is="item.icon || SearchIcon"
                                        class="size-3.5"
                                    />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium">
                                        {{ item.title }}
                                    </p>
                                    <p
                                        v-if="item.subtitle"
                                        class="truncate text-xs text-muted-foreground tabular-nums"
                                    >
                                        {{ item.subtitle }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <span
                                    v-if="item.badge"
                                    class="rounded-md bg-muted px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground"
                                >
                                    {{ item.badge }}
                                </span>
                                <ArrowRight
                                    class="size-3.5 text-muted-foreground"
                                    aria-hidden="true"
                                />
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div
            class="hidden items-center justify-between border-t px-4 py-2 text-[11px] text-muted-foreground sm:flex"
        >
            <span class="flex items-center gap-2">
                <span
                    ><kbd class="rounded border px-1 py-0.5">↑↓</kbd>
                    navigasi</span
                >
                <span
                    ><kbd class="rounded border px-1 py-0.5">↵</kbd> buka</span
                >
            </span>
            <span><kbd class="rounded border px-1 py-0.5">Esc</kbd> tutup</span>
        </div>
    </dialog>
</template>
