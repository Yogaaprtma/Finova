import {
    ArrowDownRight,
    ArrowRightLeft,
    ArrowUpRight,
    CreditCard,
    SlidersHorizontal,
    TrendingUp,
} from '@lucide/vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import type { Component } from 'vue';

export type TransactionTypeValue =
    | 'expense'
    | 'income'
    | 'transfer'
    | 'asset_purchase'
    | 'asset_sale'
    | 'liability_payment'
    | 'liability_increase'
    | 'adjustment';

export interface TransactionTypeMeta {
    value: TransactionTypeValue;
    label: string;
    shortLabel: string;
    sign: -1 | 0 | 1;
    tint: string;
    badgeClass: string;
    amountClass: string;
    icon: Component;
}

export const TRANSACTION_TYPE_META: Record<
    TransactionTypeValue,
    TransactionTypeMeta
> = {
    expense: {
        value: 'expense',
        label: 'Pengeluaran',
        shortLabel: 'Keluar',
        sign: -1,
        tint: '#EF4444',
        badgeClass: 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
        amountClass: 'text-rose-600 dark:text-rose-400',
        icon: ArrowDownRight,
    },
    income: {
        value: 'income',
        label: 'Pemasukan',
        shortLabel: 'Masuk',
        sign: 1,
        tint: '#10B981',
        badgeClass: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
        amountClass: 'text-emerald-600 dark:text-emerald-400',
        icon: ArrowUpRight,
    },
    transfer: {
        value: 'transfer',
        label: 'Transfer',
        shortLabel: 'Transfer',
        sign: 0,
        tint: '#0EA5E9',
        badgeClass: 'bg-sky-500/10 text-sky-700 dark:text-sky-400',
        amountClass: 'text-foreground',
        icon: ArrowRightLeft,
    },
    asset_purchase: {
        value: 'asset_purchase',
        label: 'Pembelian Aset',
        shortLabel: 'Beli Aset',
        sign: -1,
        tint: '#3B82F6',
        badgeClass: 'bg-blue-500/10 text-blue-700 dark:text-blue-400',
        amountClass: 'text-rose-600 dark:text-rose-400',
        icon: TrendingUp,
    },
    asset_sale: {
        value: 'asset_sale',
        label: 'Penjualan Aset',
        shortLabel: 'Jual Aset',
        sign: 1,
        tint: '#10B981',
        badgeClass: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
        amountClass: 'text-emerald-600 dark:text-emerald-400',
        icon: TrendingUp,
    },
    liability_payment: {
        value: 'liability_payment',
        label: 'Pembayaran Utang',
        shortLabel: 'Bayar Utang',
        sign: -1,
        tint: '#F97316',
        badgeClass: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
        amountClass: 'text-rose-600 dark:text-rose-400',
        icon: CreditCard,
    },
    liability_increase: {
        value: 'liability_increase',
        label: 'Penambahan Utang',
        shortLabel: 'Tambah Utang',
        sign: 1,
        tint: '#EF4444',
        badgeClass: 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
        amountClass: 'text-foreground',
        icon: CreditCard,
    },
    adjustment: {
        value: 'adjustment',
        label: 'Penyesuaian Saldo',
        shortLabel: 'Penyesuaian',
        sign: 0,
        tint: '#64748B',
        badgeClass: 'bg-muted text-muted-foreground',
        amountClass: 'text-foreground',
        icon: SlidersHorizontal,
    },
};

export const TRANSACTION_SOURCE_LABELS: Record<string, string> = {
    manual: 'Input Manual',
    ai_web: 'Catat Cepat AI',
    whatsapp: 'WhatsApp',
    recurring: 'Transaksi Berulang',
    import: 'Impor Data',
    system: 'Sistem',
};

export const getTransactionTypeMeta = (
    type?: string | null,
): TransactionTypeMeta => {
    if (type && type in TRANSACTION_TYPE_META) {
        return TRANSACTION_TYPE_META[type as TransactionTypeValue];
    }

    return TRANSACTION_TYPE_META.adjustment;
};

export const getTransactionSourceLabel = (source?: string | null): string => {
    if (!source) {
        return 'Input Manual';
    }

    return TRANSACTION_SOURCE_LABELS[source] ?? source;
};

export const getCategoryTintStyle = (
    color?: string | null,
): Record<string, string> => {
    const tint = color || '#64748B';

    return {
        backgroundColor: `color-mix(in srgb, ${tint} 14%, transparent)`,
        color: tint,
    };
};

export const getTransactionAccountDisplay = (tx: any): string | null => {
    if (!tx?.entries || !Array.isArray(tx.entries) || tx.entries.length === 0) {
        return null;
    }

    if (tx.type === 'transfer') {
        const from = tx.entries.find((e: any) => e.entry_type === 'debit')
            ?.account?.name;
        const to = tx.entries.find((e: any) => e.entry_type === 'credit')
            ?.account?.name;

        if (from || to) {
            return `${from || 'Rekening'} → ${to || 'Rekening'}`;
        }

        return null;
    }

    const entry = tx.entries.find((e: any) => e.account_id !== null);

    return entry?.account?.name || null;
};

export const getSignedTransactionAmount = (tx: any): number => {
    const amount = Math.abs(Number(tx?.amount ?? 0));
    const meta = getTransactionTypeMeta(tx?.type);

    if (meta.sign === -1) {
        return -amount;
    }

    return amount;
};

export const formatTransactionDayHeading = (dateStr: string): string => {
    const d = dayjs(dateStr).locale('id');

    if (!d.isValid()) {
        return dateStr;
    }

    const today = dayjs().startOf('day');
    const target = d.startOf('day');

    if (target.isSame(today)) {
        return `Hari Ini · ${d.format('D MMM YYYY')}`;
    }

    if (target.isSame(today.subtract(1, 'day'))) {
        return `Kemarin · ${d.format('D MMM YYYY')}`;
    }

    return d.year() === today.year()
        ? d.format('dddd, D MMMM')
        : d.format('dddd, D MMMM YYYY');
};

export const formatTransactionDate = (
    dateStr?: string | null,
    withTime = false,
): string => {
    if (!dateStr) {
        return '—';
    }

    const parsed = dayjs(dateStr).locale('id');

    if (!parsed.isValid()) {
        return '—';
    }

    return withTime
        ? parsed.format('D MMM YYYY, HH.mm')
        : parsed.format('D MMMM YYYY');
};

export const translatePaginationLabel = (rawLabel: string): string => {
    const cleaned = rawLabel
        .replace(/&laquo;/g, '')
        .replace(/&raquo;/g, '')
        .replace(/<[^>]+>/g, '')
        .trim();

    if (/previous/i.test(cleaned)) {
        return 'Sebelumnya';
    }

    if (/next/i.test(cleaned)) {
        return 'Berikutnya';
    }

    return cleaned;
};

export const formatAccountOptionLabel = (acc: {
    name: string;
    currency?: string;
    current_balance?: number | null;
}): string => {
    if (
        acc.current_balance === undefined ||
        acc.current_balance === null ||
        Number.isNaN(Number(acc.current_balance))
    ) {
        return acc.currency ? `${acc.name} (${acc.currency})` : acc.name;
    }

    const formatted = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: acc.currency || 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(acc.current_balance));

    return `${acc.name} · ${formatted}`;
};
