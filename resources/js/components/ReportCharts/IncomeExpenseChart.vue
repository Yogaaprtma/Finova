<script setup lang="ts">
import { BarChart3 } from '@lucide/vue';
import { Chart, registerables } from 'chart.js';
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from 'vue';
import {
    formatCompactIdrTick,
    formatIdrTooltip,
    getChartThemeColors,
    localizeChartLabel,
} from '@/lib/reports';

Chart.register(...registerables);

const props = defineProps<{
    labels: string[];
    income: number[];
    expense: number[];
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let themeObserver: MutationObserver | null = null;

const hasData = computed(
    () =>
        props.labels.length > 0 &&
        (props.income.some((v) => v > 0) || props.expense.some((v) => v > 0)),
);

const localizedLabels = computed(() =>
    props.labels.map((label) => localizeChartLabel(label)),
);

const destroyChart = () => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
};

const renderChart = (animate = true) => {
    destroyChart();

    if (!hasData.value || !canvasRef.value) {
        return;
    }

    const ctx = canvasRef.value.getContext('2d');

    if (!ctx) {
        return;
    }

    const theme = getChartThemeColors();

    chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: localizedLabels.value,
            datasets: [
                {
                    label: 'Pemasukan',
                    data: props.income,
                    backgroundColor: '#10B981',
                    hoverBackgroundColor: '#059669',
                    borderRadius: 5,
                    borderSkipped: false,
                    barPercentage: 0.74,
                    categoryPercentage: 0.64,
                    maxBarThickness: 32,
                },
                {
                    label: 'Pengeluaran',
                    data: props.expense,
                    backgroundColor: '#F43F5E',
                    hoverBackgroundColor: '#E11D48',
                    borderRadius: 5,
                    borderSkipped: false,
                    barPercentage: 0.74,
                    categoryPercentage: 0.64,
                    maxBarThickness: 32,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: animate ? { duration: 400 } : false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    align: 'end',
                    labels: {
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 7,
                        boxHeight: 7,
                        padding: 16,
                        color: theme.mutedForeground,
                        font: { size: 12, weight: 500 },
                    },
                },
                tooltip: {
                    backgroundColor: theme.popover,
                    titleColor: theme.foreground,
                    bodyColor: theme.mutedForeground,
                    borderColor: theme.border,
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 8,
                    usePointStyle: true,
                    callbacks: {
                        label: (context) => {
                            const val = Number(context.parsed.y || 0);

                            return ` ${context.dataset.label}: ${formatIdrTooltip(val)}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: {
                        color: theme.mutedForeground,
                        font: { size: 11 },
                        maxRotation: 0,
                        autoSkipPadding: 12,
                    },
                },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: theme.gridLine },
                    ticks: {
                        color: theme.mutedForeground,
                        font: { size: 11 },
                        maxTicksLimit: 6,
                        callback: (value) =>
                            formatCompactIdrTick(Number(value)),
                    },
                },
            },
        },
    });
};

watch(
    () => [props.labels, props.income, props.expense],
    async () => {
        await nextTick();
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
    destroyChart();
});
</script>

<template>
    <div
        v-if="hasData"
        role="img"
        aria-label="Grafik perbandingan pemasukan dan pengeluaran"
        class="relative h-64 w-full sm:h-80"
    >
        <canvas ref="canvasRef" />
    </div>

    <div
        v-else
        class="flex h-60 flex-col items-center justify-center rounded-lg border border-dashed px-4 text-center sm:h-72"
    >
        <div
            class="flex size-10 items-center justify-center rounded-lg bg-muted text-muted-foreground"
        >
            <BarChart3 class="size-5" aria-hidden="true" />
        </div>
        <p class="mt-3 text-sm font-medium text-foreground">
            Belum ada data transaksi
        </p>
        <p class="mt-1 max-w-xs text-xs text-pretty text-muted-foreground">
            Tidak ditemukan catatan pemasukan atau pengeluaran pada periode dan
            rekening yang dipilih.
        </p>
    </div>
</template>
