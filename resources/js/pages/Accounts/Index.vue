<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    Download,
    Pencil,
    Plus,
    Trash2,
    Wallet,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import {
    ACCOUNT_TYPE_MAP,
    getAccountTintStyle,
    getAccountTypeMeta,
} from '@/lib/accounts';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Rekening',
                href: '/accounts',
            },
        ],
    },
});

const props = defineProps<{
    accounts: any[];
    totalBalance: number;
}>();

const selectedType = ref<string>('all');
const deleteTarget = ref<any | null>(null);
const isDeleting = ref(false);

const activeCount = computed(
    () => props.accounts.filter((a) => a.is_active).length,
);
const inactiveCount = computed(() => props.accounts.length - activeCount.value);

const typeSummaries = computed(() => {
    const keys = ['bank', 'cash', 'ewallet'];

    return keys.map((key) => {
        const meta = ACCOUNT_TYPE_MAP[key];
        const matched = props.accounts.filter(
            (acc) => (acc.type || '').toLowerCase() === key,
        );
        const total = matched.reduce(
            (sum, acc) => sum + Number(acc.current_balance || 0),
            0,
        );

        return {
            key,
            label: meta.shortLabel,
            tint: meta.tint,
            icon: meta.icon,
            count: matched.length,
            total,
        };
    });
});

const availableTypes = computed(() =>
    typeSummaries.value.filter((t) => t.count > 0),
);

const filteredAccounts = computed(() => {
    if (selectedType.value === 'all') {
        return props.accounts;
    }

    return props.accounts.filter(
        (acc) => (acc.type || '').toLowerCase() === selectedType.value,
    );
});

const confirmDelete = (account: any) => {
    deleteTarget.value = account;
};

const closeDeleteModal = () => {
    if (!isDeleting.value) {
        deleteTarget.value = null;
    }
};

const executeDelete = () => {
    if (!deleteTarget.value || isDeleting.value) {
        return;
    }

    isDeleting.value = true;

    router.delete(`/accounts/${deleteTarget.value.id}`, {
        onSuccess: () => {
            deleteTarget.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        },
    });
};

const onKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && deleteTarget.value) {
        closeDeleteModal();
    }
};

onMounted(() => {
    window.addEventListener('keydown', onKeyDown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeyDown);
});
</script>

<template>
    <Head title="Rekening" />

    <div
        class="mx-auto flex h-full w-full max-w-7xl flex-1 flex-col gap-5 p-4 md:p-6 lg:p-8"
    >
        <!-- Header -->
        <header
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div>
                <h1
                    class="text-2xl font-semibold tracking-tight sm:text-[26px]"
                >
                    Rekening
                </h1>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    Kelola rekening bank, uang tunai, dan dompet digital Anda.
                </p>
            </div>
            <div class="flex w-full shrink-0 items-center gap-2 sm:w-auto">
                <a
                    v-if="accounts.length > 0"
                    href="/accounts/export"
                    class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-lg border bg-card px-3.5 text-sm font-medium whitespace-nowrap text-foreground transition-colors hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:h-9 sm:min-h-0"
                >
                    <Download class="size-4" aria-hidden="true" />
                    Ekspor CSV
                </a>
                <Link
                    href="/accounts/create"
                    class="inline-flex h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium whitespace-nowrap text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none active:scale-[0.98] sm:h-9 sm:flex-initial"
                >
                    <Plus class="size-4" aria-hidden="true" />
                    Tambah Rekening
                </Link>
            </div>
        </header>

        <!-- Net Balance Overview Card -->
        <section
            aria-label="Ringkasan rekening"
            class="@container overflow-hidden rounded-xl border bg-card text-card-foreground"
        >
            <div
                class="flex flex-col gap-2 p-5 sm:flex-row sm:items-start sm:justify-between sm:p-6"
            >
                <div>
                    <p
                        class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        Total Saldo Bersih
                    </p>
                    <p
                        class="mt-1.5 text-3xl font-semibold tracking-tight tabular-nums sm:text-4xl"
                    >
                        <MoneyDisplay :amount="totalBalance" />
                    </p>
                </div>

                <div
                    v-if="accounts.length > 0"
                    class="flex flex-wrap items-center gap-2 pt-0.5"
                >
                    <span
                        class="inline-flex items-center gap-1.5 rounded-md border border-emerald-500/20 bg-emerald-500/10 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:text-emerald-400"
                    >
                        <span
                            class="size-1.5 rounded-full bg-emerald-500"
                            aria-hidden="true"
                        ></span>
                        {{ activeCount }} Aktif
                    </span>
                    <span
                        v-if="inactiveCount > 0"
                        class="inline-flex items-center rounded-md border bg-muted px-2.5 py-1 text-xs font-medium text-muted-foreground"
                    >
                        {{ inactiveCount }} Nonaktif
                    </span>
                </div>
            </div>

            <!-- Hairline Type Breakdown -->
            <dl
                v-if="accounts.length > 0"
                class="grid grid-cols-1 gap-px border-t bg-border @md:grid-cols-3"
            >
                <div
                    v-for="summary in typeSummaries"
                    :key="summary.key"
                    class="flex min-w-0 items-center justify-between gap-3 bg-card px-5 py-3.5 sm:px-6 @md:block @md:py-4"
                >
                    <dt
                        class="flex items-center justify-between gap-2 text-xs text-muted-foreground"
                    >
                        <span class="flex items-center gap-2 font-medium">
                            <span
                                class="size-2 shrink-0 rounded-full"
                                :style="{ backgroundColor: summary.tint }"
                                aria-hidden="true"
                            ></span>
                            {{ summary.label }}
                        </span>
                        <span class="hidden text-[11px] @md:inline">
                            {{ summary.count }} rek
                        </span>
                    </dt>
                    <dd
                        class="flex items-baseline gap-2 text-sm font-semibold tabular-nums @md:mt-1 @md:text-base"
                        :class="
                            summary.count === 0 && summary.total === 0
                                ? 'text-muted-foreground'
                                : 'text-foreground'
                        "
                    >
                        <MoneyDisplay :amount="summary.total" />
                        <span
                            class="text-[11px] font-normal text-muted-foreground @md:hidden"
                        >
                            ({{ summary.count }})
                        </span>
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Type Filter Tabs (only when user has multiple account types) -->
        <div
            v-if="availableTypes.length > 1"
            role="tablist"
            aria-label="Filter rekening berdasarkan tipe"
            class="flex [scrollbar-width:none] items-center gap-1.5 overflow-x-auto pb-0.5 [&::-webkit-scrollbar]:hidden"
        >
            <button
                type="button"
                role="tab"
                :aria-selected="selectedType === 'all'"
                @click="selectedType = 'all'"
                :class="[
                    'inline-flex h-9 shrink-0 items-center rounded-lg border px-3 text-xs font-medium transition-colors',
                    selectedType === 'all'
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border bg-card text-muted-foreground hover:bg-accent hover:text-foreground',
                ]"
            >
                Semua ({{ accounts.length }})
            </button>
            <button
                v-for="t in availableTypes"
                :key="t.key"
                type="button"
                role="tab"
                :aria-selected="selectedType === t.key"
                @click="selectedType = t.key"
                :class="[
                    'inline-flex h-9 shrink-0 items-center gap-1.5 rounded-lg border px-3 text-xs font-medium transition-colors',
                    selectedType === t.key
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'border-border bg-card text-muted-foreground hover:bg-accent hover:text-foreground',
                ]"
            >
                {{ t.label }} ({{ t.count }})
            </button>
        </div>

        <!-- Accounts Grid -->
        <div
            v-if="filteredAccounts.length > 0"
            class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="account in filteredAccounts"
                :key="account.id"
                class="group relative flex flex-col justify-between overflow-hidden rounded-xl border bg-card text-card-foreground transition-colors hover:border-primary/40"
            >
                <div class="p-5 sm:p-6">
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                            :style="
                                getAccountTintStyle(
                                    getAccountTypeMeta(account.type).tint,
                                )
                            "
                            aria-hidden="true"
                        >
                            <component
                                :is="getAccountTypeMeta(account.type).icon"
                                class="size-5"
                            />
                        </div>

                        <!-- Actions sit above full-card link -->
                        <div class="relative z-10 flex items-center gap-1">
                            <Link
                                :href="`/accounts/${account.id}/edit`"
                                class="flex size-8 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                                :aria-label="`Edit ${account.name}`"
                                title="Edit"
                            >
                                <Pencil class="size-4" />
                            </Link>
                            <button
                                type="button"
                                @click="confirmDelete(account)"
                                class="flex size-8 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                                :aria-label="`Hapus ${account.name}`"
                                title="Hapus"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                    </div>

                    <div class="min-w-0">
                        <h2
                            class="truncate text-base font-semibold tracking-tight sm:text-lg"
                        >
                            <Link
                                :href="`/accounts/${account.id}`"
                                class="transition-colors group-hover:text-primary after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                            >
                                {{ account.name }}
                            </Link>
                        </h2>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ getAccountTypeMeta(account.type).label }} ·
                            {{ account.currency }}
                        </p>
                    </div>

                    <div class="mt-5">
                        <p class="text-xs text-muted-foreground">
                            Saldo Saat Ini
                        </p>
                        <p
                            class="mt-0.5 text-2xl font-semibold tracking-tight tabular-nums"
                        >
                            <MoneyDisplay
                                :amount="account.current_balance"
                                :currency="account.currency"
                            />
                        </p>
                    </div>
                </div>

                <div
                    class="flex items-center justify-between border-t bg-muted/20 px-5 py-3 text-xs sm:px-6"
                >
                    <span class="inline-flex items-center gap-1.5 font-medium">
                        <span
                            class="size-1.5 rounded-full"
                            :class="
                                account.is_active
                                    ? 'bg-emerald-500'
                                    : 'bg-muted-foreground'
                            "
                            aria-hidden="true"
                        ></span>
                        <span
                            :class="
                                account.is_active
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ account.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </span>

                    <span
                        class="inline-flex items-center gap-1 font-medium text-muted-foreground transition-colors group-hover:text-primary"
                    >
                        Detail
                        <ArrowRight class="size-3.5" aria-hidden="true" />
                    </span>
                </div>
            </article>
        </div>

        <!-- Empty State -->
        <EmptyState
            v-else
            :icon="Wallet"
            title="Belum ada rekening"
            description="Tambahkan rekening bank, uang tunai, atau dompet digital untuk mulai memantau saldo Anda."
            action-text="Tambah Rekening Pertama"
            action-href="/accounts/create"
        />

        <!-- Delete Confirmation Dialog -->
        <div
            v-if="deleteTarget"
            role="dialog"
            aria-modal="true"
            aria-labelledby="delete-account-title"
            class="fixed inset-0 z-50 flex items-center justify-center bg-background/80 p-4 backdrop-blur-xs"
            @click.self="closeDeleteModal"
        >
            <div
                class="w-full max-w-sm rounded-xl border bg-card p-5 text-card-foreground shadow-lg sm:p-6"
            >
                <div class="flex items-start gap-3.5">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-destructive/10 text-destructive"
                        aria-hidden="true"
                    >
                        <Trash2 class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <h3
                            id="delete-account-title"
                            class="text-base font-semibold tracking-tight"
                        >
                            Hapus Rekening
                        </h3>
                        <p class="mt-1.5 text-sm text-muted-foreground">
                            Apakah Anda yakin ingin menghapus rekening
                            <span class="font-medium text-foreground">
                                &ldquo;{{ deleteTarget.name }}&rdquo; </span
                            >?
                        </p>
                    </div>
                </div>

                <div
                    class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                >
                    <button
                        type="button"
                        @click="closeDeleteModal"
                        :disabled="isDeleting"
                        class="inline-flex h-10 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium transition-colors hover:bg-accent disabled:opacity-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="executeDelete"
                        :disabled="isDeleting"
                        class="inline-flex h-10 items-center justify-center rounded-lg bg-destructive px-4 text-sm font-medium text-destructive-foreground transition-colors hover:bg-destructive/90 disabled:opacity-50"
                    >
                        {{ isDeleting ? 'Menghapus...' : 'Hapus' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
