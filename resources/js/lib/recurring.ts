import dayjs from 'dayjs';
import 'dayjs/locale/id';

export type RecurringFrequency =
    'daily' | 'weekly' | 'biweekly' | 'monthly' | 'yearly';

export interface RecurringItem {
    id: string;
    name: string;
    type: 'income' | 'expense';
    amount: number;
    currency: string;
    description: string;
    frequency: string;
    day_of_month: number | null;
    day_of_week: number | null;
    start_date: string;
    end_date: string | null;
    is_active: boolean;
    auto_confirm: boolean;
    last_generated_date: string | null;
    next_due_date: string | null;
    category: {
        id: string;
        name: string;
        icon?: string;
        color?: string;
    } | null;
    account: {
        id: string;
        name: string;
        type?: string;
    } | null;
}

export const FREQUENCY_OPTIONS: Array<{
    value: RecurringFrequency;
    label: string;
    description: string;
}> = [
    { value: 'daily', label: 'Harian', description: 'Setiap hari' },
    { value: 'weekly', label: 'Mingguan', description: 'Setiap minggu' },
    { value: 'biweekly', label: '2 Mingguan', description: 'Setiap 2 minggu' },
    { value: 'monthly', label: 'Bulanan', description: 'Setiap bulan' },
    { value: 'yearly', label: 'Tahunan', description: 'Setiap tahun' },
];

export const WEEKDAY_OPTIONS: Array<{ value: number; label: string }> = [
    { value: 1, label: 'Senin' },
    { value: 2, label: 'Selasa' },
    { value: 3, label: 'Rabu' },
    { value: 4, label: 'Kamis' },
    { value: 5, label: 'Jumat' },
    { value: 6, label: 'Sabtu' },
    { value: 0, label: 'Minggu' },
];

const WEEKDAY_NAMES = [
    'Minggu',
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
];

export const formatRecurringSchedule = (
    frequency: string,
    dayOfMonth?: number | null,
    dayOfWeek?: number | null,
): string => {
    switch (frequency) {
        case 'daily':
            return 'Setiap hari';
        case 'weekly':
            return dayOfWeek !== null &&
                dayOfWeek !== undefined &&
                WEEKDAY_NAMES[dayOfWeek]
                ? `Setiap ${WEEKDAY_NAMES[dayOfWeek]}`
                : 'Setiap minggu';
        case 'biweekly':
            return 'Setiap 2 minggu';
        case 'monthly':
            return dayOfMonth !== null && dayOfMonth !== undefined
                ? `Setiap tgl ${dayOfMonth}`
                : 'Setiap bulan';
        case 'yearly':
            return 'Setiap tahun';
        default:
            return frequency;
    }
};

export const estimateMonthlyAmount = (
    amount: number,
    frequency: string,
): number => {
    const num = Number(amount || 0);

    if (!Number.isFinite(num) || num <= 0) {
        return 0;
    }

    switch (frequency) {
        case 'daily':
            return Math.round(num * 30);
        case 'weekly':
            return Math.round((num * 52) / 12);
        case 'biweekly':
            return Math.round((num * 26) / 12);
        case 'yearly':
            return Math.round(num / 12);
        default:
            return num;
    }
};

export const formatRecurringDate = (dateStr?: string | null): string => {
    if (!dateStr) {
        return '—';
    }

    const parsed = dayjs(dateStr).locale('id');

    return parsed.isValid() ? parsed.format('D MMM YYYY') : dateStr;
};

export const getDueDateMeta = (
    nextDueDate: string | null,
    isActive: boolean,
): {
    label: string;
    countdown: string | null;
    isSoon: boolean;
} => {
    if (!isActive) {
        return { label: 'Dijeda', countdown: null, isSoon: false };
    }

    if (!nextDueDate) {
        return { label: 'Periode selesai', countdown: null, isSoon: false };
    }

    const target = dayjs(nextDueDate).locale('id').startOf('day');
    const today = dayjs().startOf('day');

    if (!target.isValid()) {
        return { label: nextDueDate, countdown: null, isSoon: false };
    }

    const diffDays = target.diff(today, 'day');
    const formatted = target.format('D MMM YYYY');

    if (diffDays <= 0) {
        return { label: formatted, countdown: 'Hari ini', isSoon: true };
    }

    if (diffDays === 1) {
        return { label: formatted, countdown: 'Besok', isSoon: true };
    }

    if (diffDays <= 7) {
        return {
            label: formatted,
            countdown: `${diffDays} hari lagi`,
            isSoon: true,
        };
    }

    return { label: formatted, countdown: null, isSoon: false };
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
        return acc.name;
    }

    const formatted = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: acc.currency || 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(acc.current_balance));

    return `${acc.name} · ${formatted}`;
};
