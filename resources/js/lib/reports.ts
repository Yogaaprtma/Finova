import { Activity, BarChart3, Layers, PieChart, TrendingUp } from '@lucide/vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import type { Component } from 'vue';

export type ReportType =
    | 'income_expense'
    | 'cash_flow'
    | 'expense_category'
    | 'net_worth'
    | 'asset_allocation';

export type ReportPeriodKey =
    | 'this_month'
    | 'last_month'
    | 'last_3_months'
    | 'last_6_months'
    | 'ytd'
    | 'last_year'
    | 'all_time'
    | 'custom';

export interface ReportTabMeta {
    id: ReportType;
    label: string;
    shortLabel: string;
    description: string;
    icon: Component;
    supportsPeriod: boolean;
    supportsAccount: boolean;
}

export interface ReportFilters {
    type: string;
    period: string;
    start_date: string | null;
    end_date: string | null;
    account_id: string | null;
}

export interface ReportAccountOption {
    id: string;
    name: string;
    type: string;
    current_balance: number;
}

export interface ReportPeriodInfo {
    start_date: string;
    end_date: string;
    period: string;
    label: string;
}

export interface IncomeExpenseRow {
    month: string;
    label: string;
    income: number;
    expense: number;
    net: number;
    savings_rate: number;
}

export interface IncomeExpenseReportData {
    period: ReportPeriodInfo;
    summary: {
        total_income: number;
        total_expense: number;
        net_savings: number;
        savings_rate: number;
        avg_monthly_income: number;
        avg_monthly_expense: number;
        month_count: number;
    };
    chart: {
        labels: string[];
        income: number[];
        expense: number[];
        net: number[];
    };
    table: IncomeExpenseRow[];
}

export interface CashFlowRow {
    month: string;
    label: string;
    inflow: number;
    outflow: number;
    net_flow: number;
    cumulative_flow: number;
}

export interface CashFlowReportData {
    period: ReportPeriodInfo;
    summary: {
        total_inflow: number;
        total_outflow: number;
        net_cash_flow: number;
        cumulative_flow: number;
    };
    chart: {
        labels: string[];
        inflow: number[];
        outflow: number[];
        net_flow: number[];
        cumulative_flow: number[];
    };
    table: CashFlowRow[];
}

export interface ExpenseCategoryRow {
    id: string;
    name: string;
    color: string;
    icon: string;
    amount: number;
    count: number;
    percentage: number;
}

export interface ExpenseCategoryReportData {
    period: ReportPeriodInfo;
    summary: {
        total_expense: number;
        categories_count: number;
        transactions_count: number;
    };
    chart: {
        labels: string[];
        values: number[];
        colors: string[];
        total: number;
    };
    table: ExpenseCategoryRow[];
}

export interface NetWorthRow {
    date: string;
    label: string;
    net_worth: number;
    total_cash: number;
    total_investments: number;
    total_liabilities: number;
    total_assets: number;
}

export interface NetWorthReportData {
    period: ReportPeriodInfo;
    summary: {
        current_net_worth: number;
        total_assets: number;
        total_cash: number;
        total_investments: number;
        total_liabilities: number;
        net_worth_growth: number;
        growth_percentage: number;
        points_count: number;
    };
    chart: {
        labels: string[];
        net_worth: number[];
        total_assets: number[];
        total_cash: number[];
        total_investments: number[];
        total_liabilities: number[];
    };
    table: NetWorthRow[];
}

export interface AssetAllocationItem {
    type: string;
    label: string;
    color: string;
    value: number;
    count: number;
    percentage: number;
}

export interface AssetAllocationReportData {
    metrics: {
        total_value: number;
        total_cost_basis: number;
        total_unrealized_pnl: number;
        total_pnl_percentage: number;
        is_positive_pnl: boolean;
        investments_value: number;
        investments_cost_basis: number;
        investments_pnl: number;
        investments_pnl_percentage: number;
        other_assets_value: number;
        assets_count: number;
        investments_count: number;
        other_assets_count: number;
    };
    allocation: {
        items: AssetAllocationItem[];
        labels: string[];
        values: number[];
        colors: string[];
        total: number;
    };
}

export const REPORT_TABS: ReportTabMeta[] = [
    {
        id: 'income_expense',
        label: 'Pemasukan & Pengeluaran',
        shortLabel: 'Laba Rugi',
        description:
            'Perbandingan pemasukan, pengeluaran, dan rasio tabungan per bulan.',
        icon: BarChart3,
        supportsPeriod: true,
        supportsAccount: true,
    },
    {
        id: 'cash_flow',
        label: 'Arus Kas',
        shortLabel: 'Arus Kas',
        description:
            'Pergerakan dana masuk, dana keluar, dan saldo arus kas kumulatif.',
        icon: Activity,
        supportsPeriod: true,
        supportsAccount: true,
    },
    {
        id: 'expense_category',
        label: 'Kategori Pengeluaran',
        shortLabel: 'Kategori',
        description:
            'Distribusi pengeluaran berdasarkan kategori untuk melihat pos terbesar.',
        icon: PieChart,
        supportsPeriod: true,
        supportsAccount: true,
    },
    {
        id: 'net_worth',
        label: 'Kekayaan Bersih',
        shortLabel: 'Kekayaan',
        description:
            'Pertumbuhan total aset, utang, dan kekayaan bersih dari waktu ke waktu.',
        icon: TrendingUp,
        supportsPeriod: true,
        supportsAccount: false,
    },
    {
        id: 'asset_allocation',
        label: 'Alokasi Aset',
        shortLabel: 'Alokasi Aset',
        description:
            'Komposisi portofolio investasi dan aset riil di seluruh kelas aset.',
        icon: Layers,
        supportsPeriod: false,
        supportsAccount: false,
    },
];

export const REPORT_PERIOD_OPTIONS: Array<{
    value: ReportPeriodKey;
    label: string;
}> = [
    { value: 'this_month', label: 'Bulan Ini' },
    { value: 'last_month', label: 'Bulan Lalu' },
    { value: 'last_3_months', label: '3 Bulan Terakhir' },
    { value: 'last_6_months', label: '6 Bulan Terakhir' },
    { value: 'ytd', label: 'Tahun Ini (YTD)' },
    { value: 'last_year', label: 'Tahun Lalu' },
    { value: 'all_time', label: 'Sepanjang Waktu' },
    { value: 'custom', label: 'Rentang Kustom' },
];

const EN_SHORT_MONTH_MAP: Record<string, string> = {
    Jan: 'Jan',
    Feb: 'Feb',
    Mar: 'Mar',
    Apr: 'Apr',
    May: 'Mei',
    Jun: 'Jun',
    Jul: 'Jul',
    Aug: 'Agu',
    Sep: 'Sep',
    Oct: 'Okt',
    Nov: 'Nov',
    Dec: 'Des',
};

const formatCompactNumber = (num: number): string => {
    const rounded = Math.round(num * 10) / 10;

    return Number.isInteger(rounded)
        ? String(rounded)
        : rounded.toFixed(1).replace('.', ',');
};

export const formatCompactIdrTick = (value: number): string => {
    if (!Number.isFinite(value) || value === 0) {
        return '0';
    }

    const sign = value < 0 ? '-' : '';
    const abs = Math.abs(value);

    if (abs >= 1_000_000_000) {
        return `${sign}${formatCompactNumber(abs / 1_000_000_000)} M`;
    }

    if (abs >= 1_000_000) {
        return `${sign}${formatCompactNumber(abs / 1_000_000)} jt`;
    }

    if (abs >= 1_000) {
        return `${sign}${formatCompactNumber(abs / 1_000)} rb`;
    }

    return `${sign}${new Intl.NumberFormat('id-ID').format(abs)}`;
};

export const formatIdrTooltip = (value: number, showSign = false): string => {
    const safe = Number.isFinite(value) ? value : 0;
    const formatted = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(safe);

    if (showSign && safe > 0) {
        return `+${formatted}`;
    }

    return formatted;
};

export const formatReportPercent = (
    value: number | null | undefined,
    withSign = false,
): string => {
    const safe = Number.isFinite(Number(value)) ? Number(value) : 0;
    const absFormatted = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 1,
    }).format(Math.abs(safe));

    if (safe < 0) {
        return `-${absFormatted}%`;
    }

    if (withSign && safe > 0) {
        return `+${absFormatted}%`;
    }

    return `${absFormatted}%`;
};

export const localizeCategoryName = (name?: string | null): string => {
    if (!name) {
        return 'Tanpa Kategori';
    }

    if (name.trim().toLowerCase() === 'uncategorized') {
        return 'Tanpa Kategori';
    }

    return name;
};

export const localizeChartLabel = (label?: string | null): string => {
    if (!label) {
        return '';
    }

    const isToday = label.includes('(Today)');
    const clean = label.replace(' (Today)', '').trim();

    // Match "Nov 30, 2026" -> "30 Nov 2026"
    const fullDateMatch = clean.match(
        /^([A-Z][a-z]{2})\s+(\d{1,2}),\s+(\d{4})$/,
    );

    if (fullDateMatch) {
        const [, monthEn, day, year] = fullDateMatch;
        const monthId = EN_SHORT_MONTH_MAP[monthEn] ?? monthEn;

        return isToday
            ? `${day} ${monthId} ${year} (Hari Ini)`
            : `${day} ${monthId} ${year}`;
    }

    // Match "May 2026" -> "Mei 2026"
    const monthYearMatch = clean.match(/^([A-Z][a-z]{2})\s+(\d{4})$/);

    if (monthYearMatch) {
        const [, monthEn, year] = monthYearMatch;
        const monthId = EN_SHORT_MONTH_MAP[monthEn] ?? monthEn;

        return `${monthId} ${year}`;
    }

    return isToday ? `${clean} (Hari Ini)` : clean;
};

export const formatMonthKeyLabel = (
    monthKey?: string | null,
    fallbackLabel?: string | null,
): string => {
    if (monthKey) {
        const parsed = dayjs(`${monthKey}-01`).locale('id');

        if (parsed.isValid()) {
            return parsed.format('MMM YYYY');
        }
    }

    return localizeChartLabel(fallbackLabel);
};

export const formatSnapshotDateLabel = (
    dateStr?: string | null,
    originalLabel?: string | null,
): string => {
    const isToday = Boolean(originalLabel?.includes('(Today)'));

    if (dateStr) {
        const parsed = dayjs(dateStr).locale('id');

        if (parsed.isValid()) {
            return isToday
                ? `${parsed.format('D MMM YYYY')} (Hari Ini)`
                : parsed.format('D MMM YYYY');
        }
    }

    return localizeChartLabel(originalLabel);
};

export const localizeReportPeriodLabel = (
    periodInfo?: ReportPeriodInfo | null,
): string => {
    if (!periodInfo) {
        return '';
    }

    const start = dayjs(String(periodInfo.start_date).slice(0, 10)).locale('id');
    const end = dayjs(String(periodInfo.end_date).slice(0, 10)).locale('id');

    if (!start.isValid() || !end.isValid()) {
        return periodInfo.label || '';
    }

    switch (periodInfo.period) {
        case 'this_month':
            return `Bulan Ini · ${start.format('MMMM YYYY')}`;
        case 'last_month':
            return `Bulan Lalu · ${start.format('MMMM YYYY')}`;
        case 'last_3_months':
            return `3 Bulan Terakhir · ${start.format('MMM YYYY')} – ${end.format('MMM YYYY')}`;
        case 'last_6_months':
            return `6 Bulan Terakhir · ${start.format('MMM YYYY')} – ${end.format('MMM YYYY')}`;
        case 'ytd':
            return `Tahun Ini (YTD) · ${start.format('D MMM')} – ${end.format('D MMM YYYY')}`;
        case 'last_year':
            return `Tahun Lalu · ${start.format('YYYY')}`;
        case 'all_time':
            return 'Sepanjang Waktu';
        default:
            return `${start.format('D MMM YYYY')} – ${end.format('D MMM YYYY')}`;
    }
};

export interface ChartThemeColors {
    isDark: boolean;
    card: string;
    popover: string;
    foreground: string;
    mutedForeground: string;
    border: string;
    gridLine: string;
}

const readCssVar = (name: string, fallback: string): string => {
    if (typeof window === 'undefined') {
        return fallback;
    }

    const val = getComputedStyle(document.documentElement)
        .getPropertyValue(name)
        .trim();

    return val || fallback;
};

export const getChartThemeColors = (): ChartThemeColors => {
    const isDark =
        typeof document !== 'undefined' &&
        document.documentElement.classList.contains('dark');

    return {
        isDark,
        card: readCssVar('--card', isDark ? '#222633' : '#ffffff'),
        popover: readCssVar('--popover', isDark ? '#1a1d27' : '#ffffff'),
        foreground: readCssVar('--foreground', isDark ? '#e8e9ed' : '#1e212b'),
        mutedForeground: readCssVar(
            '--muted-foreground',
            isDark ? '#8b8fa3' : '#6b7280',
        ),
        border: readCssVar('--border', isDark ? '#2a2d3a' : '#e5e7eb'),
        gridLine: isDark
            ? 'rgba(139, 143, 163, 0.14)'
            : 'rgba(107, 114, 128, 0.12)',
    };
};

export const getCategoryTintStyle = (
    color?: string | null,
): Record<string, string> => {
    const safeColor = color || '#64748B';

    return {
        backgroundColor: `color-mix(in srgb, ${safeColor} 14%, transparent)`,
        color: safeColor,
    };
};
