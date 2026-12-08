import dayjs from 'dayjs';
import 'dayjs/locale/id';

export type GoalStatus = 'active' | 'completed' | 'paused';

export interface SavingsGoalItem {
    id: string;
    name: string;
    target_amount: number;
    current_amount: number;
    remaining_amount: number;
    progress_percentage: number;
    target_date: string | null;
    days_remaining: number | null;
    months_remaining: number | null;
    suggested_monthly_saving: number | null;
    is_overdue: boolean;
    icon: string;
    color: string;
    status: GoalStatus;
    notes: string | null;
    completed_at: string | null;
    contributions_count: number;
}

export interface SavingsGoalContributionItem {
    id: string;
    type: 'deposit' | 'withdraw';
    amount: number;
    date: string;
    notes: string | null;
    account: { id: string; name: string } | null;
}

export interface SavingsGoalSummary {
    total_saved: number;
    total_target: number;
    total_remaining: number;
    overall_progress: number;
    total_count: number;
    active_count: number;
    completed_count: number;
}

export const GOAL_ICON_OPTIONS: Array<{ value: string; label: string }> = [
    { value: 'piggy-bank', label: 'Tabungan / Dana Darurat' },
    { value: 'home', label: 'Rumah / Properti' },
    { value: 'plane', label: 'Liburan / Perjalanan' },
    { value: 'car', label: 'Kendaraan' },
    { value: 'graduation-cap', label: 'Pendidikan' },
    { value: 'heart', label: 'Pernikahan / Kesehatan' },
    { value: 'smartphone', label: 'Gadget / Elektronik' },
    { value: 'briefcase', label: 'Modal Usaha' },
    { value: 'trending-up', label: 'Investasi' },
    { value: 'gift', label: 'Hadiah / Keluarga' },
    { value: 'wallet', label: 'Umum' },
    { value: 'tag', label: 'Lainnya' },
];

export const GOAL_COLOR_OPTIONS: Array<{ value: string; label: string }> = [
    { value: '#3b63f6', label: 'Biru Finova' },
    { value: '#10b981', label: 'Emerald' },
    { value: '#8b5cf6', label: 'Ungu' },
    { value: '#f59e0b', label: 'Amber' },
    { value: '#f43f5e', label: 'Rose' },
    { value: '#06b6d4', label: 'Cyan' },
    { value: '#0ea5e9', label: 'Biru Langit' },
    { value: '#ec4899', label: 'Pink' },
];

export const GOAL_STATUS_META: Record<
    GoalStatus,
    { label: string; badgeClass: string }
> = {
    active: {
        label: 'Berjalan',
        badgeClass: 'bg-primary/10 text-primary',
    },
    completed: {
        label: 'Tercapai',
        badgeClass:
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    },
    paused: {
        label: 'Dijeda',
        badgeClass:
            'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    },
};

export const getGoalTintStyle = (
    color?: string | null,
): Record<string, string> => {
    const safe = color || '#3b63f6';

    return {
        backgroundColor: `color-mix(in srgb, ${safe} 14%, transparent)`,
        color: safe,
    };
};

export const formatGoalDate = (dateStr?: string | null): string => {
    if (!dateStr) {
        return 'Tanpa tenggat';
    }

    const parsed = dayjs(dateStr).locale('id');

    return parsed.isValid() ? parsed.format('D MMM YYYY') : dateStr;
};

export const formatDaysRemaining = (goal: SavingsGoalItem): string => {
    if (goal.status === 'completed') {
        return 'Target tercapai';
    }

    if (goal.days_remaining === null) {
        return 'Fleksibel (tanpa tenggat)';
    }

    if (goal.days_remaining < 0) {
        return `Lewat ${Math.abs(goal.days_remaining)} hari`;
    }

    if (goal.days_remaining === 0) {
        return 'Tenggat hari ini';
    }

    if (goal.days_remaining <= 30) {
        return `${goal.days_remaining} hari lagi`;
    }

    const months = Math.round(goal.days_remaining / 30);

    return `± ${months} bulan lagi`;
};
