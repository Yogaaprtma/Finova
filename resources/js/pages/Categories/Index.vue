<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    CornerDownRight,
    Loader2,
    Lock,
    Pencil,
    Plus,
    Search as SearchIcon,
    Tags,
    Trash2,
    X,
} from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { getCategoryTintStyle, getCategoryTypeMeta } from '@/lib/categories';
import type { CategoryItem, CategoryTypeValue } from '@/lib/categories';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kategori',
                href: '/categories',
            },
        ],
    },
});

const props = defineProps<{
    categories: CategoryItem[];
}>();

type TabKey = 'all' | 'expense' | 'income' | 'transfer';

const activeTab = ref<TabKey>('all');
const searchQuery = ref('');
const isReordering = ref(false);
const deleteTarget = ref<CategoryItem | null>(null);
const isDeleting = ref(false);
const tabRefs = ref<Partial<Record<TabKey, HTMLButtonElement>>>({});

const allCategories = computed(() => props.categories ?? []);

const stats = computed(() => {
    let expenseCount = 0;
    let activeExpenseCount = 0;
    let incomeCount = 0;
    let activeIncomeCount = 0;
    let transferCount = 0;
    let subcategoryCount = 0;
    let parentsWithSubCount = 0;

    for (const cat of allCategories.value) {
        const childCount = cat.children?.length ?? 0;
        subcategoryCount += childCount;

        if (childCount > 0) {
            parentsWithSubCount += 1;
        }

        if (cat.type === 'expense') {
            expenseCount += 1;

            if (cat.is_active) {
                activeExpenseCount += 1;
            }
        } else if (cat.type === 'income') {
            incomeCount += 1;

            if (cat.is_active) {
                activeIncomeCount += 1;
            }
        } else if (cat.type === 'transfer') {
            transferCount += 1;
        }
    }

    return {
        parentCount: allCategories.value.length,
        totalCount: allCategories.value.length + subcategoryCount,
        expenseCount,
        activeExpenseCount,
        incomeCount,
        activeIncomeCount,
        transferCount,
        subcategoryCount,
        parentsWithSubCount,
    };
});

const tabs = computed(() => {
    const items: Array<{
        id: TabKey;
        label: string;
        shortLabel: string;
        count: number;
    }> = [
        {
            id: 'all',
            label: 'Semua',
            shortLabel: 'Semua',
            count: stats.value.parentCount,
        },
        {
            id: 'expense',
            label: 'Pengeluaran',
            shortLabel: 'Keluar',
            count: stats.value.expenseCount,
        },
        {
            id: 'income',
            label: 'Pemasukan',
            shortLabel: 'Masuk',
            count: stats.value.incomeCount,
        },
    ];

    if (stats.value.transferCount > 0) {
        items.push({
            id: 'transfer',
            label: 'Transfer',
            shortLabel: 'Transfer',
            count: stats.value.transferCount,
        });
    }

    return items;
});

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

const isSearching = computed(() => searchQuery.value.trim().length > 0);

const groupedAll = computed<Record<CategoryTypeValue, CategoryItem[]>>(() => {
    const groups: Record<CategoryTypeValue, CategoryItem[]> = {
        expense: [],
        income: [],
        transfer: [],
    };

    for (const category of allCategories.value) {
        if (groups[category.type]) {
            groups[category.type].push(category);
        }
    }

    return groups;
});

const visibleSections = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();
    const order: CategoryTypeValue[] = ['expense', 'income', 'transfer'];

    return order
        .filter((type) => activeTab.value === 'all' || activeTab.value === type)
        .map((type) => {
            const source = groupedAll.value[type] ?? [];

            const items = query
                ? source.filter((cat) => {
                      const matchesParent = cat.name
                          .toLowerCase()
                          .includes(query);
                      const matchesChild = (cat.children ?? []).some((sub) =>
                          sub.name.toLowerCase().includes(query),
                      );

                      return matchesParent || matchesChild;
                  })
                : source;

            return {
                type,
                meta: getCategoryTypeMeta(type),
                items,
            };
        })
        .filter((section) => section.items.length > 0);
});

const moveCategory = (category: CategoryItem, direction: 'up' | 'down') => {
    if (isReordering.value || isSearching.value) {
        return;
    }

    const list = [...(groupedAll.value[category.type] ?? [])];
    const currentIndex = list.findIndex((c) => c.id === category.id);

    if (currentIndex === -1) {
        return;
    }

    const targetIndex =
        direction === 'up' ? currentIndex - 1 : currentIndex + 1;

    if (targetIndex < 0 || targetIndex >= list.length) {
        return;
    }

    // Reorder array and assign clean sequential sort_order values
    const [moved] = list.splice(currentIndex, 1);
    list.splice(targetIndex, 0, moved);

    const payload = list.map((item, idx) => ({
        id: item.id,
        sort_order: idx + 1,
    }));

    isReordering.value = true;
    router.post(
        '/categories/reorder',
        { categories: payload },
        {
            preserveScroll: true,
            onFinish: () => {
                isReordering.value = false;
            },
        },
    );
};

const confirmDelete = (category: CategoryItem) => {
    deleteTarget.value = category;
};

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
    router.delete(`/categories/${deleteTarget.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const resetFilters = () => {
    activeTab.value = 'all';
    searchQuery.value = '';
};
</script>

<template>
    <Head title="Kategori" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Kategori
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Kelola kategori pengeluaran, pemasukan, dan subkategori
                    untuk merapikan pencatatan keuangan Anda.
                </p>
            </div>

            <Link
                href="/categories/create"
                class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium whitespace-nowrap text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[0.98] sm:min-h-10 sm:w-auto"
            >
                <Plus class="size-4" aria-hidden="true" />
                Tambah Kategori
            </Link>
        </div>

        <!-- Ringkasan Kategori -->
        <section
            v-if="allCategories.length > 0"
            aria-label="Ringkasan kategori"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-4">
                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Kategori
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                    >
                        {{ stats.totalCount }}
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        {{ stats.parentCount }} induk ·
                        {{ stats.subcategoryCount }} sub
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Pengeluaran
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-rose-600 tabular-nums sm:text-lg dark:text-rose-400"
                    >
                        {{ stats.expenseCount }}
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        {{ stats.activeExpenseCount }} aktif digunakan
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Pemasukan
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                    >
                        {{ stats.incomeCount }}
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        {{ stats.activeIncomeCount }} aktif digunakan
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Subkategori
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                    >
                        {{ stats.subcategoryCount }}
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        Pada {{ stats.parentsWithSubCount }} kategori induk
                    </p>
                </div>
            </div>
        </section>

        <!-- Filter Tabs & Search -->
        <div
            v-if="allCategories.length > 0"
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="border-b border-border sm:border-b-0">
                <div
                    role="tablist"
                    aria-label="Filter jenis kategori"
                    class="finova-scroll-fade -mb-px flex items-center gap-1 sm:mb-0"
                >
                    <button
                        v-for="(tab, index) in tabs"
                        :id="`cat-tab-${tab.id}`"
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
                        :aria-selected="activeTab === tab.id"
                        :tabindex="activeTab === tab.id ? 0 : -1"
                        class="relative inline-flex min-h-11 shrink-0 items-center gap-2 px-3.5 text-sm whitespace-nowrap transition-colors focus-visible:rounded-md focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-9 sm:rounded-lg"
                        :class="
                            activeTab === tab.id
                                ? 'font-semibold text-foreground after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary sm:bg-card sm:ring-1 sm:ring-border sm:after:hidden'
                                : 'font-medium text-muted-foreground hover:text-foreground'
                        "
                        @click="selectTab(tab.id)"
                        @keydown="handleTabKeydown($event, index)"
                    >
                        <span class="sm:hidden">{{ tab.shortLabel }}</span>
                        <span class="hidden sm:inline">{{ tab.label }}</span>
                        <span
                            class="rounded-full bg-muted px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground tabular-nums"
                        >
                            {{ tab.count }}
                        </span>
                    </button>
                </div>
            </div>

            <div
                role="search"
                aria-label="Cari kategori"
                class="relative w-full sm:w-72"
            >
                <SearchIcon
                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    aria-hidden="true"
                />
                <input
                    v-model="searchQuery"
                    type="search"
                    placeholder="Cari kategori atau subkategori..."
                    aria-label="Cari kategori atau subkategori"
                    class="min-h-11 w-full rounded-lg border border-input bg-card py-2 pr-9 pl-9 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                />
                <button
                    v-if="searchQuery"
                    type="button"
                    aria-label="Hapus pencarian"
                    class="absolute top-1/2 right-1.5 flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                    @click="searchQuery = ''"
                >
                    <X class="size-4" aria-hidden="true" />
                </button>
            </div>
        </div>

        <!-- Category Groups -->
        <div
            v-if="visibleSections.length > 0"
            class="flex flex-col gap-6 lg:gap-7"
        >
            <section
                v-for="section in visibleSections"
                :key="section.type"
                :aria-labelledby="`cat-group-${section.type}`"
                class="flex flex-col gap-3"
            >
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span
                            class="inline-flex size-6 items-center justify-center rounded-md"
                            :class="section.meta.badgeClass"
                            aria-hidden="true"
                        >
                            <component
                                :is="section.meta.icon"
                                class="size-3.5"
                            />
                        </span>
                        <h2
                            :id="`cat-group-${section.type}`"
                            class="text-base font-semibold tracking-tight"
                        >
                            {{ section.meta.label }}
                        </h2>
                        <span
                            class="text-xs font-medium text-muted-foreground tabular-nums"
                        >
                            ({{ section.items.length }})
                        </span>
                    </div>

                    <p v-if="isSearching" class="text-xs text-muted-foreground">
                        Urutan terkunci saat pencarian aktif
                    </p>
                </div>

                <div
                    class="finova-category-grid grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3"
                >
                    <article
                        v-for="(category, idx) in section.items"
                        :key="category.id"
                        class="finova-category-card overflow-hidden rounded-xl border bg-card transition-colors hover:border-foreground/20"
                        :class="{ 'opacity-75': !category.is_active }"
                    >
                        <!-- Track 1: Header -->
                        <header
                            class="flex items-start justify-between gap-3 p-4"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <div
                                    class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                                    :style="
                                        getCategoryTintStyle(category.color)
                                    "
                                >
                                    <CategoryIcon
                                        :icon="category.icon"
                                        class-name="size-5"
                                    />
                                </div>
                                <div class="min-w-0">
                                    <h3
                                        class="truncate text-sm font-semibold text-foreground"
                                        :class="{
                                            'line-through': !category.is_active,
                                        }"
                                    >
                                        {{ category.name }}
                                    </h3>
                                    <p
                                        class="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground"
                                    >
                                        <span
                                            v-if="category.is_system"
                                            class="inline-flex items-center gap-1"
                                        >
                                            <Lock
                                                class="size-3"
                                                aria-hidden="true"
                                            />
                                            Bawaan sistem
                                        </span>
                                        <span
                                            v-else-if="!category.is_active"
                                            class="text-amber-600 dark:text-amber-400"
                                        >
                                            Nonaktif
                                        </span>
                                        <span v-else>
                                            {{
                                                category.children &&
                                                category.children.length > 0
                                                    ? `${category.children.length} subkategori`
                                                    : 'Kategori utama'
                                            }}
                                        </span>
                                    </p>
                                </div>
                            </div>

                            <span
                                v-if="!category.is_active"
                                class="shrink-0 rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300"
                            >
                                Dijeda
                            </span>
                        </header>

                        <!-- Track 2: Subcategories -->
                        <div class="px-4 pb-3.5">
                            <div
                                v-if="
                                    category.children &&
                                    category.children.length > 0
                                "
                                class="flex flex-wrap items-center gap-1.5"
                            >
                                <Link
                                    v-for="sub in category.children"
                                    :key="sub.id"
                                    :href="`/categories/${sub.id}/edit`"
                                    class="inline-flex min-h-7 items-center gap-1 rounded-md border bg-background px-2 py-1 text-xs font-medium text-foreground transition-colors hover:border-primary/40 hover:text-primary"
                                    :class="{
                                        'text-muted-foreground line-through':
                                            !sub.is_active,
                                    }"
                                    :title="`Edit subkategori ${sub.name}`"
                                >
                                    <CornerDownRight
                                        class="size-3 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                    <span>{{ sub.name }}</span>
                                </Link>

                                <Link
                                    :href="`/categories/create?parent_id=${category.id}&type=${category.type}`"
                                    class="inline-flex min-h-7 items-center gap-1 rounded-md border border-dashed px-2 py-1 text-xs font-medium text-muted-foreground transition-colors hover:border-primary/50 hover:text-primary"
                                >
                                    <Plus class="size-3" aria-hidden="true" />
                                    Sub
                                </Link>
                            </div>

                            <div v-else>
                                <Link
                                    :href="`/categories/create?parent_id=${category.id}&type=${category.type}`"
                                    class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground transition-colors hover:text-primary"
                                >
                                    <Plus class="size-3.5" aria-hidden="true" />
                                    Tambah subkategori
                                </Link>
                            </div>
                        </div>

                        <!-- Track 3: Touch-Friendly Footer Actions -->
                        <footer
                            class="flex items-center justify-between gap-2 border-t px-2.5 py-2"
                        >
                            <div class="flex items-center gap-0.5">
                                <button
                                    type="button"
                                    :disabled="
                                        idx === 0 || isSearching || isReordering
                                    "
                                    :aria-label="`Geser ${category.name} ke atas`"
                                    title="Geser ke atas"
                                    class="inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-30"
                                    @click="moveCategory(category, 'up')"
                                >
                                    <ArrowUp
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </button>
                                <button
                                    type="button"
                                    :disabled="
                                        idx === section.items.length - 1 ||
                                        isSearching ||
                                        isReordering
                                    "
                                    :aria-label="`Geser ${category.name} ke bawah`"
                                    title="Geser ke bawah"
                                    class="inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-30"
                                    @click="moveCategory(category, 'down')"
                                >
                                    <ArrowDown
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </button>
                            </div>

                            <div class="flex items-center gap-1">
                                <Link
                                    :href="`/categories/${category.id}/edit`"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                                >
                                    <Pencil
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    Edit
                                </Link>

                                <button
                                    v-if="!category.is_system"
                                    type="button"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                                    @click="confirmDelete(category)"
                                >
                                    <Trash2
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    Hapus
                                </button>
                            </div>
                        </footer>
                    </article>
                </div>
            </section>
        </div>

        <!-- Empty Filter Result -->
        <div
            v-else-if="allCategories.length > 0"
            class="flex flex-col items-center justify-center rounded-xl border border-dashed bg-card px-6 py-12 text-center"
        >
            <div
                class="flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
            >
                <SearchIcon class="size-5" aria-hidden="true" />
            </div>
            <h2 class="mt-3 text-base font-semibold text-foreground">
                Kategori tidak ditemukan
            </h2>
            <p class="mt-1 max-w-sm text-sm text-pretty text-muted-foreground">
                Tidak ada kategori yang cocok dengan filter atau kata kunci
                pencarian Anda.
            </p>
            <button
                type="button"
                class="mt-4 inline-flex min-h-10 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent"
                @click="resetFilters"
            >
                Reset Filter
            </button>
        </div>

        <!-- Empty Initial State -->
        <div
            v-else
            class="flex flex-col items-center justify-center rounded-xl border border-dashed bg-card px-6 py-14 text-center"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
            >
                <Tags class="size-6" aria-hidden="true" />
            </div>
            <h2 class="mt-4 text-base font-semibold text-foreground">
                Belum ada kategori
            </h2>
            <p class="mt-1 max-w-sm text-sm text-pretty text-muted-foreground">
                Buat kategori pertama Anda untuk mengelompokkan pemasukan,
                pengeluaran, dan anggaran bulanan dengan lebih rapi.
            </p>
            <Link
                href="/categories/create"
                class="mt-5 inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 sm:min-h-10"
            >
                <Plus class="size-4" aria-hidden="true" />
                Buat Kategori Pertama
            </Link>
        </div>

        <!-- Accessible Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Kategori?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus kategori
                        <span class="font-semibold text-foreground">
                            "{{ deleteTarget?.name }}" </span
                        >? Transaksi yang sudah menggunakan kategori ini tetap
                        tersimpan sebagai Tanpa Kategori.
                        <span
                            v-if="
                                deleteTarget?.children &&
                                deleteTarget.children.length > 0
                            "
                            class="mt-2 block text-amber-600 dark:text-amber-400"
                        >
                            Kategori ini memiliki
                            {{ deleteTarget.children.length }} subkategori
                            terkait.
                        </span>
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent disabled:opacity-50 sm:min-h-10"
                        @click="deleteTarget = null"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-destructive px-4 text-sm font-medium text-destructive-foreground transition-colors hover:bg-destructive/90 disabled:opacity-50 sm:min-h-10"
                        @click="executeDelete"
                    >
                        <Loader2
                            v-if="isDeleting"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        {{ isDeleting ? 'Menghapus...' : 'Hapus Kategori' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
