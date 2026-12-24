<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import { computed } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import {
    getCategoryTintStyle,
    getSignedTransactionAmount,
    getTransactionAccountDisplay,
    getTransactionTypeMeta,
} from '@/lib/transactions';

const props = withDefaults(
    defineProps<{
        transaction: any;
        fallbackCurrency?: string;
        showAccount?: boolean;
        compactDate?: boolean;
    }>(),
    {
        fallbackCurrency: 'IDR',
        showAccount: false,
        compactDate: false,
    },
);

const emit = defineEmits(['edit', 'delete']);

const typeMeta = computed(() => getTransactionTypeMeta(props.transaction.type));
const isTransfer = computed(() => props.transaction.type === 'transfer');

const formattedDate = computed(() => {
    const raw = String(props.transaction.date ?? '');
    const datePart = raw.slice(0, 10);
    const date = dayjs(datePart).locale('id');

    if (!date.isValid()) {
        return '';
    }

    const today = dayjs().startOf('day');
    const diffDays = today.diff(date.startOf('day'), 'day');

    if (diffDays === 0) {
        return 'Hari ini';
    }

    if (diffDays === 1) {
        return 'Kemarin';
    }

    return date.year() === today.year()
        ? date.format('D MMM')
        : date.format('D MMM YYYY');
});

const displayAmount = computed(() =>
    getSignedTransactionAmount(props.transaction),
);

const shouldShowSign = computed(() => typeMeta.value.sign !== 0);

const categoryLabel = computed(() => {
    if (props.transaction.category?.name) {
        return props.transaction.category.name;
    }

    if (
        props.transaction.type !== 'income' &&
        props.transaction.type !== 'expense'
    ) {
        return typeMeta.value.label;
    }

    return 'Tanpa Kategori';
});

const accountDisplay = computed(() =>
    getTransactionAccountDisplay(props.transaction),
);

const subtitleParts = computed(() => {
    const parts: string[] = [];

    if (isTransfer.value && accountDisplay.value) {
        parts.push(accountDisplay.value);
    } else {
        parts.push(categoryLabel.value);

        if (props.showAccount && accountDisplay.value) {
            parts.push(accountDisplay.value);
        }
    }

    if (!props.compactDate && formattedDate.value) {
        parts.push(formattedDate.value);
    }

    return parts;
});

const hasCategoryIcon = computed(() =>
    Boolean(props.transaction.category?.icon && !isTransfer.value),
);

const rowTitle = computed(
    () => props.transaction.description || 'Tanpa Keterangan',
);
</script>

<template>
    <div
        class="group relative flex min-w-0 items-center justify-between gap-3 border-b px-4 py-3.5 transition-colors last:border-0 hover:bg-muted/40 sm:px-5"
    >
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <!-- Icon -->
            <div
                v-if="hasCategoryIcon"
                class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                :style="getCategoryTintStyle(transaction.category.color)"
                aria-hidden="true"
            >
                <CategoryIcon
                    :icon="transaction.category.icon"
                    class-name="size-5"
                />
            </div>
            <div
                v-else
                :class="[
                    'flex size-10 shrink-0 items-center justify-center rounded-xl',
                    typeMeta.badgeClass,
                ]"
                aria-hidden="true"
            >
                <component :is="typeMeta.icon" class="size-5" />
            </div>

            <!-- Details -->
            <div class="min-w-0 flex-1">
                <Link
                    :href="`/transactions/${transaction.id}`"
                    class="block truncate text-sm font-medium text-foreground transition-colors group-hover:text-primary after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                >
                    {{ rowTitle }}
                </Link>
                <p class="mt-0.5 truncate text-xs text-muted-foreground">
                    <template v-for="(part, idx) in subtitleParts" :key="idx">
                        <span v-if="idx > 0" aria-hidden="true"> · </span>
                        <span>{{ part }}</span>
                    </template>
                </p>
            </div>
        </div>

        <!-- Amount & Quick Actions -->
        <div class="flex shrink-0 items-center gap-2 sm:gap-3">
            <div class="text-right tabular-nums">
                <span
                    class="block text-sm font-semibold whitespace-nowrap"
                    :class="typeMeta.amountClass"
                >
                    <MoneyDisplay
                        :amount="displayAmount"
                        :currency="transaction.currency || fallbackCurrency"
                        :show-sign="shouldShowSign"
                    />
                </span>
            </div>

            <!-- Desktop quick actions (also revealed on keyboard focus) -->
            <div
                class="relative z-10 hidden items-center gap-0.5 sm:flex sm:opacity-0 sm:transition-opacity sm:group-focus-within:opacity-100 sm:group-hover:opacity-100"
            >
                <button
                    type="button"
                    @click="emit('edit', transaction)"
                    :aria-label="`Ubah transaksi ${rowTitle}`"
                    class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    @click="emit('delete', transaction)"
                    :aria-label="`Hapus transaksi ${rowTitle}`"
                    class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-rose-500/10 hover:text-rose-600 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                </button>
            </div>
        </div>
    </div>
</template>
