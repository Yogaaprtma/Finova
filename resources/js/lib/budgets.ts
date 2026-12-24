import dayjs from 'dayjs';
import 'dayjs/locale/id';

export type BudgetStatus = 'normal' | 'warning' | 'danger';
export type BudgetMode = 'global' | 'category';

export interface BudgetCategoryItem {
    id: string;
    category_id: string;
    category: {
        id: string;
        name: string;
        icon?: string;
        color?: string;
    } | null;
    limit: number;
    spent: number;
    remaining: number;
    over_budget: number;
    percentage: number;
    status: BudgetStatus;
}

export interface BudgetCategoryBreakdownItem {
    category_id: string | null;
    category: {
        id: string;
        name: string;
        icon?: string;
        color?: string;
    };
    spent: number;
    share_percentage: number;
    budget_percentage: number;
}

export interface BudgetProgress {
    id: string;
    name: string;
    mode?: BudgetMode;
    period_start: string;
    period_end: string;
    total_budget: number;
    total_spent: number;
    total_remaining: number;
    total_over_budget: number;
    percentage: number;
    status: BudgetStatus;
    over_budget_count: number;
    items: BudgetCategoryItem[];
    category_breakdown?: BudgetCategoryBreakdownItem[];
}

export const getBudgetStatusMeta = (
    status: BudgetStatus,
    overBudget = 0,
): {
    label: string;
    color: string;
    badgeClass: string;
    textClass: string;
} => {
    if (status === 'danger') {
        return {
            label: overBudget > 0 ? 'Melebihi Batas' : 'Hampir Habis',
            color: '#ef4444',
            badgeClass: 'bg-rose-500/10 text-rose-700 dark:text-rose-400',
            textClass: 'text-rose-600 dark:text-rose-400',
        };
    }

    if (status === 'warning') {
        return {
            label: 'Mendekati Batas',
            color: '#f59e0b',
            badgeClass: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
            textClass: 'text-amber-600 dark:text-amber-400',
        };
    }

    return {
        label: 'Aman',
        color: '#10b981',
        badgeClass: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
        textClass: 'text-emerald-600 dark:text-emerald-400',
    };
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

export const formatBudgetPeriodRange = (
    startStr?: string | null,
    endStr?: string | null,
): string => {
    if (!startStr || !endStr) {
        return '—';
    }

    const start = dayjs(startStr).locale('id');
    const end = dayjs(endStr).locale('id');

    if (!start.isValid() || !end.isValid()) {
        return `${startStr} – ${endStr}`;
    }

    if (start.year() === end.year()) {
        return `${start.format('D MMM')} – ${end.format('D MMM YYYY')}`;
    }

    return `${start.format('D MMM YYYY')} – ${end.format('D MMM YYYY')}`;
};

export interface BudgetPeriodMeta {
    state: 'active' | 'upcoming' | 'ended';
    label: string;
    badgeClass: string;
    rangeLabel: string;
    totalDays: number;
    daysRemaining: number;
}

export const getBudgetPeriodMeta = (
    startStr?: string | null,
    endStr?: string | null,
): BudgetPeriodMeta => {
    const start = dayjs(startStr).startOf('day');
    const end = dayjs(endStr).startOf('day');
    const today = dayjs().startOf('day');
    const rangeLabel = formatBudgetPeriodRange(startStr, endStr);

    if (!start.isValid() || !end.isValid()) {
        return {
            state: 'active',
            label: 'Aktif',
            badgeClass: 'bg-primary/10 text-primary',
            rangeLabel,
            totalDays: 30,
            daysRemaining: 0,
        };
    }

    const totalDays = Math.max(1, end.diff(start, 'day') + 1);

    if (today.isBefore(start)) {
        const startsIn = start.diff(today, 'day');

        return {
            state: 'upcoming',
            label:
                startsIn === 1 ? 'Mulai Besok' : `Mulai ${startsIn} hari lagi`,
            badgeClass: 'bg-sky-500/10 text-sky-700 dark:text-sky-400',
            rangeLabel,
            totalDays,
            daysRemaining: totalDays,
        };
    }

    if (today.isAfter(end)) {
        return {
            state: 'ended',
            label: 'Selesai',
            badgeClass: 'bg-muted text-muted-foreground',
            rangeLabel,
            totalDays,
            daysRemaining: 0,
        };
    }

    const daysRemaining = Math.max(1, end.diff(today, 'day') + 1);

    return {
        state: 'active',
        label: 'Berjalan',
        badgeClass: 'bg-primary/10 text-primary',
        rangeLabel,
        totalDays,
        daysRemaining,
    };
};

export const getDailySafeSpend = (
    remaining: number,
    periodMeta: BudgetPeriodMeta,
): number | null => {
    if (periodMeta.state !== 'active' || periodMeta.daysRemaining <= 0) {
        return null;
    }

    if (remaining <= 0) {
        return 0;
    }

    return Math.floor(remaining / periodMeta.daysRemaining);
};

export const getMonthBudgetPreset = (offsetMonths = 0) => {
    const base = dayjs().locale('id').add(offsetMonths, 'month');

    return {
        start: base.startOf('month').format('YYYY-MM-DD'),
        end: base.endOf('month').format('YYYY-MM-DD'),
        name: `Anggaran ${base.format('MMMM YYYY')}`,
    };
};

export const getBiweeklyBudgetPreset = () => {
    const start = dayjs().locale('id').startOf('day');
    const end = start.add(13, 'day');

    return {
        start: start.format('YYYY-MM-DD'),
        end: end.format('YYYY-MM-DD'),
        name: `Anggaran ${start.format('D MMM')} – ${end.format('D MMM YYYY')}`,
    };
};

export const pickPrimaryBudgetIndex = (budgets: BudgetProgress[]): number => {
    if (!budgets.length) {
        return -1;
    }

    const activeIdx = budgets.findIndex(
        (b) =>
            getBudgetPeriodMeta(b.period_start, b.period_end).state ===
            'active',
    );

    return activeIdx >= 0 ? activeIdx : 0;
};
