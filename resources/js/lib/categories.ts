import { ArrowDownRight, ArrowRightLeft, ArrowUpRight } from '@lucide/vue';
import type { Component } from 'vue';

export type CategoryTypeValue = 'expense' | 'income' | 'transfer';

export interface CategoryItem {
    id: string;
    user_id?: string;
    parent_id: string | null;
    name: string;
    type: CategoryTypeValue;
    icon: string | null;
    color: string | null;
    is_system: boolean;
    is_active: boolean;
    sort_order: number | null;
    children?: CategoryItem[];
}

export interface CategoryTypeMeta {
    value: CategoryTypeValue;
    label: string;
    shortLabel: string;
    description: string;
    icon: Component;
    badgeClass: string;
    accentClass: string;
}

export const CATEGORY_TYPE_META: Record<CategoryTypeValue, CategoryTypeMeta> = {
    expense: {
        value: 'expense',
        label: 'Pengeluaran',
        shortLabel: 'Keluar',
        description: 'Belanja, makan, tagihan, transportasi, dan biaya rutin',
        icon: ArrowDownRight,
        badgeClass:
            'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
        accentClass: 'text-rose-600 dark:text-rose-400',
    },
    income: {
        value: 'income',
        label: 'Pemasukan',
        shortLabel: 'Masuk',
        description: 'Gaji, bonus, usaha sampingan, dividen, atau hadiah',
        icon: ArrowUpRight,
        badgeClass:
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
        accentClass: 'text-emerald-600 dark:text-emerald-400',
    },
    transfer: {
        value: 'transfer',
        label: 'Transfer',
        shortLabel: 'Transfer',
        description: 'Pemindahan saldo antar rekening milik Anda',
        icon: ArrowRightLeft,
        badgeClass:
            'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
        accentClass: 'text-blue-600 dark:text-blue-400',
    },
};

export interface CategoryIconOption {
    value: string;
    label: string;
}

export const CATEGORY_ICON_OPTIONS: CategoryIconOption[] = [
    { value: 'utensils', label: 'Makanan & Minuman' },
    { value: 'coffee', label: 'Kopi & Jajan' },
    { value: 'shopping-bag', label: 'Belanja' },
    { value: 'car', label: 'Transportasi' },
    { value: 'fuel', label: 'Bahan Bakar' },
    { value: 'home', label: 'Rumah & Sewa' },
    { value: 'zap', label: 'Listrik & Tagihan' },
    { value: 'receipt', label: 'Pajak & Administrasi' },
    { value: 'smartphone', label: 'Pulsa & Internet' },
    { value: 'heart', label: 'Kesehatan' },
    { value: 'stethoscope', label: 'Medis & Dokter' },
    { value: 'graduation-cap', label: 'Pendidikan' },
    { value: 'film', label: 'Hiburan & Film' },
    { value: 'gamepad-2', label: 'Game & Hobi' },
    { value: 'music', label: 'Musik & Langganan' },
    { value: 'plane', label: 'Perjalanan' },
    { value: 'shirt', label: 'Pakaian' },
    { value: 'dumbbell', label: 'Olahraga' },
    { value: 'wrench', label: 'Perawatan & Servis' },
    { value: 'banknote', label: 'Gaji & Tunai' },
    { value: 'briefcase', label: 'Bisnis & Kerja' },
    { value: 'trending-up', label: 'Investasi' },
    { value: 'piggy-bank', label: 'Tabungan' },
    { value: 'gift', label: 'Hadiah & Donasi' },
    { value: 'wallet', label: 'Dompet' },
    { value: 'credit-card', label: 'Kartu & Cicilan' },
    { value: 'book', label: 'Buku' },
    { value: 'tag', label: 'Lainnya' },
];

export const CATEGORY_EMOJI_OPTIONS: Array<{ value: string; label: string }> = [
    { value: '🏷️', label: 'Label' },
    { value: '🛒', label: 'Belanja' },
    { value: '🍽️', label: 'Makan' },
    { value: '☕', label: 'Kopi' },
    { value: '🚗', label: 'Transportasi' },
    { value: '⛽', label: 'Bensin' },
    { value: '🏠', label: 'Rumah' },
    { value: '⚡', label: 'Tagihan' },
    { value: '🏥', label: 'Kesehatan' },
    { value: '🎬', label: 'Hiburan' },
    { value: '✈️', label: 'Liburan' },
    { value: '🎓', label: 'Pendidikan' },
    { value: '💼', label: 'Pekerjaan' },
    { value: '💰', label: 'Pemasukan' },
    { value: '📈', label: 'Investasi' },
    { value: '🎁', label: 'Hadiah' },
];

export const CATEGORY_COLOR_OPTIONS: Array<{ value: string; label: string }> = [
    { value: '#ef4444', label: 'Merah' },
    { value: '#f97316', label: 'Oranye' },
    { value: '#f59e0b', label: 'Amber' },
    { value: '#eab308', label: 'Kuning' },
    { value: '#84cc16', label: 'Hijau Lime' },
    { value: '#22c55e', label: 'Hijau' },
    { value: '#10b981', label: 'Emerald' },
    { value: '#14b8a6', label: 'Teal' },
    { value: '#06b6d4', label: 'Cyan' },
    { value: '#0ea5e9', label: 'Biru Langit' },
    { value: '#3b82f6', label: 'Biru' },
    { value: '#6366f1', label: 'Indigo' },
    { value: '#8b5cf6', label: 'Ungu' },
    { value: '#d946ef', label: 'Fuchsia' },
    { value: '#f43f5e', label: 'Rose' },
];

const LUCIDE_ICON_SET = new Set([
    ...CATEGORY_ICON_OPTIONS.map((i) => i.value),
    'arrow-right-left',
    'circle',
    'minus-circle',
    'plus-circle',
    'smile',
    'tv',
]);

export const isLucideCategoryIcon = (icon?: string | null): boolean => {
    if (!icon) {
        return true;
    }

    return LUCIDE_ICON_SET.has(icon.trim().toLowerCase());
};

export const getCategoryTypeMeta = (type?: string | null): CategoryTypeMeta => {
    if (type && type in CATEGORY_TYPE_META) {
        return CATEGORY_TYPE_META[type as CategoryTypeValue];
    }

    return CATEGORY_TYPE_META.expense;
};

export const getCategoryTintStyle = (
    color?: string | null,
): Record<string, string> => {
    const safeColor = color || '#3b63f6';

    return {
        backgroundColor: `color-mix(in srgb, ${safeColor} 14%, transparent)`,
        color: safeColor,
    };
};
