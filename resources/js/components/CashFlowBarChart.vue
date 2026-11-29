<script setup lang="ts">
import { Chart, registerables } from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

Chart.register(...registerables);

const props = defineProps<{
    chartData: {
        labels: string[];
        income: number[];
        expense: number[];
        net: number[];
    };
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let themeObserver: MutationObserver | null = null;

const SHORT_MONTH_MAP: Record<string, string> = {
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

const localizedLabels = computed(() =>
    props.chartData.labels.map((label) =>
        label.replace(
            /\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\b/g,
            (m) => SHORT_MONTH_MAP[m] ?? m,
        ),
    ),
);

const hasActivity = computed(
    () =>
        props.chartData.income.some((val) => val > 0) ||
        props.chartData.expense.some((val) => val > 0),
);

const formatCurrency = (val: number): string => {
    const sign = val < 0 ? '-' : '';

    return sign + 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(val));
};

const cssVar = (name: string, fallback: string): string => {
    if (typeof window === 'undefined') {
        return fallback;
    }

    const value = getComputedStyle(document.documentElement)
        .getPropertyValue(name)
        .trim();

    return value || fallback;
};

const renderChart = (animate = true) => {
    if (!canvasRef.value) {
        return;
    }

    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }

    const ctx = canvasRef.value.getContext('2d');

    if (!ctx) {
        return;
    }

    const textMuted = cssVar('--muted-foreground', '#6b7280');
    const textStrong = cssVar('--foreground', '#1e212b');
    const gridColor = cssVar('--border', '#e5e7eb');
    const tooltipBg = cssVar('--popover', '#ffffff');

    chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: localizedLabels.value,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: props.chartData.income,
                    backgroundColor: 'rgba(16, 185, 129, 0.88)',
                    hoverBackgroundColor: '#10b981',
                    borderRadius: 5,
                    borderSkipped: false,
                    maxBarThickness: 22,
                    barPercentage: 0.78,
                    categoryPercentage: 0.62,
                },
                {
                    label: 'Pengeluaran',
                    data: props.chartData.expense,
                    backgroundColor: 'rgba(244, 63, 94, 0.88)',
                    hoverBackgroundColor: '#f43f5e',
                    borderRadius: 5,
                    borderSkipped: false,
                    maxBarThickness: 22,
                    barPercentage: 0.78,
                    categoryPercentage: 0.62,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: animate ? { duration: 450 } : false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    backgroundColor: tooltipBg,
                    titleColor: textStrong,
                    bodyColor: textMuted,
                    footerColor: textStrong,
                    borderColor: gridColor,
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 10,
                    displayColors: true,
                    usePointStyle: true,
                    boxPadding: 5,
                    callbacks: {
                        label: (context) => {
                            const val = context.parsed.y ?? 0;

                            return ` ${context.dataset.label}: ${formatCurrency(val)}`;
                        },
                        afterBody: (items) => {
                            const idx = items[0]?.dataIndex;

                            if (idx === undefined) {
                                return [];
                            }

                            const netVal = props.chartData.net[idx] ?? 0;

                            return [`Bersih: ${formatCurrency(netVal)}`];
                        },
                    },
                },
            },
            scales: {
                x: {
                    border: {
                        display: false,
                    },
                    grid: {
                        display: false,
                    },
                    ticks: {
                        color: textMuted,
                        font: {
                            size: 11,
                        },
                        padding: 6,
                    },
                },
                y: {
                    beginAtZero: true,
                    suggestedMax: hasActivity.value ? undefined : 100000,
                    border: {
                        display: false,
                    },
                    grid: {
                        color: gridColor,
                    },
                    ticks: {
                        color: textMuted,
                        maxTicksLimit: 5,
                        padding: 8,
                        font: {
                            size: 11,
                        },
                        callback: (val) => {
                            const num = Number(val);

                            if (num >= 1000000000) {
                                return (num / 1000000000).toFixed(1) + 'M';
                            }

                            if (num >= 1000000) {
                                return (num / 1000000).toFixed(0) + 'jt';
                            }

                            if (num >= 1000) {
                                return (num / 1000).toFixed(0) + 'k';
                            }

                            return num;
                        },
                    },
                },
            },
        },
    });
};

watch(
    () => props.chartData,
    () => {
        renderChart();
    },
    { deep: true },
);

onMounted(() => {
    renderChart();

    themeObserver = new MutationObserver(() => renderChart(false));
    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ['class'],
    });
});

onBeforeUnmount(() => {
    themeObserver?.disconnect();

    if (chartInstance) {
        chartInstance.destroy();
    }
});
</script>

<template>
    <div>
        <div class="mb-3 flex items-center justify-between gap-2">
            <span class="text-xs font-medium text-muted-foreground">
                Tren 6 Bulan
            </span>
            <div class="flex items-center gap-4 text-xs text-muted-foreground">
                <span class="inline-flex items-center gap-1.5">
                    <span
                        class="size-2 rounded-full bg-emerald-500"
                        aria-hidden="true"
                    ></span>
                    Pemasukan
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span
                        class="size-2 rounded-full bg-rose-500"
                        aria-hidden="true"
                    ></span>
                    Pengeluaran
                </span>
            </div>
        </div>

        <div class="relative h-60 w-full sm:h-64">
            <canvas ref="canvasRef"></canvas>
        </div>
    </div>
</template>
