<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowRightLeft,
    ArrowUpRight,
    CircleDollarSign,
    Pencil,
    Trash2,
} from '@lucide/vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import relativeTime from 'dayjs/plugin/relativeTime';
import { computed } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';

dayjs.extend(relativeTime);

const props = withDefaults(
    defineProps<{
        transaction: any;
        fallbackCurrency?: string;
    }>(),
    {
        fallbackCurrency: 'IDR',
    },
);

const emit = defineEmits(['edit', 'delete']);

const formattedDate = computed(() => {
    const date = dayjs(props.transaction.date).locale('id');

    if (date.isAfter(dayjs().subtract(2, 'day'))) {
        return date.fromNow();
    }

    return date.year() === dayjs().year()
        ? date.format('D MMM')
        : date.format('D MMM YYYY');
});

const isIncome = computed(() => props.transaction.type === 'income');
const isExpense = computed(() => props.transaction.type === 'expense');
const isTransfer = computed(() => props.transaction.type === 'transfer');

const typeTone = computed(() => {
    if (isIncome.value) {
        return 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400';
    }

    if (isExpense.value) {
        return 'bg-rose-500/10 text-rose-600 dark:text-rose-400';
    }

    if (isTransfer.value) {
        return 'bg-sky-500/10 text-sky-600 dark:text-sky-400';
    }

    return 'bg-primary/10 text-primary';
});

const getIcon = () => {
    if (isIncome.value) {
        return ArrowUpRight;
    }

    if (isExpense.value) {
        return ArrowDownRight;
    }

    if (isTransfer.value) {
        return ArrowRightLeft;
    }

    return CircleDollarSign;
};

const displayAmount = computed(() => {
    if (isExpense.value) {
        return -props.transaction.amount;
    }

    return props.transaction.amount;
});

const subtitleLabel = computed(() => {
    if (props.transaction.category?.name) {
        return props.transaction.category.name;
    }

    if (isTransfer.value) {
        return 'Transfer';
    }

    if (props.transaction.type === 'adjustment') {
        return 'Penyesuaian';
    }

    return 'Tanpa Kategori';
});
</script>

<template>
    <div
        class="group relative flex min-w-0 items-center justify-between gap-3 border-b px-4 py-3.5 transition-colors last:border-0 hover:bg-muted/45 sm:px-6"
    >
        <div class="flex min-w-0 flex-1 items-center gap-3 sm:gap-3.5">
            <!-- Icon -->
            <div
                :class="[
                    'flex size-10 shrink-0 items-center justify-center rounded-xl',
                    typeTone,
                ]"
                aria-hidden="true"
            >
                <component :is="getIcon()" class="size-5" />
            </div>

            <!-- Details -->
            <div class="min-w-0 flex-1">
                <Link
                    :href="`/transactions/${transaction.id}`"
                    class="block truncate text-sm font-medium text-foreground transition-colors group-hover:text-primary after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                >
                    {{ transaction.description || 'Tanpa Keterangan' }}
                </Link>
                <p class="mt-0.5 truncate text-xs text-muted-foreground">
                    <span>{{ subtitleLabel }}</span>
                    <span> · </span>
                    <span>{{ formattedDate }}</span>
                </p>
            </div>
        </div>

        <!-- Amount & Actions -->
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            <div class="text-right tabular-nums">
                <span class="block text-sm font-semibold whitespace-nowrap">
                    <MoneyDisplay
                        :amount="displayAmount"
                        :currency="transaction.currency || fallbackCurrency"
                        :showSign="true"
                    />
                </span>
            </div>

            <!-- Desktop quick actions -->
            <div
                class="relative z-10 hidden items-center gap-0.5 sm:flex sm:opacity-0 sm:transition-opacity sm:group-hover:opacity-100"
            >
                <button
                    type="button"
                    @click="emit('edit', transaction)"
                    aria-label="Ubah transaksi"
                    class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                >
                    <Pencil class="size-4" />
                </button>
                <button
                    type="button"
                    @click="emit('delete', transaction)"
                    aria-label="Hapus transaksi"
                    class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-destructive"
                >
                    <Trash2 class="size-4" />
                </button>
            </div>
        </div>
    </div>
</template>
