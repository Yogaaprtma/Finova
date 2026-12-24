<script setup lang="ts">
import { TrendingUp } from '@lucide/vue';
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
    netWorth: number[];
    totalAssets: number[];
    totalLiabilities: number[];
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let themeObserver: MutationObserver | null = null;

const hasData = computed(
    () =>
        props.labels.length > 0 &&
        (props.netWorth.some((v) => v !== 0) ||
            props.totalAssets.some((v) => v !== 0) ||
            props.totalLiabilities.some((v) => v !== 0)),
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
    const sparsePoints = props.labels.length <= 2;

    chartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: localizedLabels.value,
            datasets: [
                {
                    label: 'Kekayaan Bersih',
                    data: props.netWorth,
                    borderColor: '#3B63F6',
                    backgroundColor: 'rgba(59, 99, 246, 0.1)',
                    borderWidth: 2.5,
                    pointRadius: sparsePoints ? 4.5 : 2.5,
                    pointHoverRadius: 5.5,
                    pointBackgroundColor: theme.card,
                    pointBorderColor: '#3B63F6',
                    pointBorderWidth: 2,
                    tension: 0.3,
                    fill: true,
                },
                {
                    label: 'Total Aset',
                    data: props.totalAssets,
                    borderColor: '#10B981',
                    borderWidth: 1.75,
                    borderDash: [4, 4],
                    pointRadius: sparsePoints ? 3.5 : 0,
                    pointHoverRadius: 4.5,
                    pointBackgroundColor: theme.card,
                    pointBorderColor: '#10B981',
                    tension: 0.3,
                    fill: false,
                },
                {
                    label: 'Total Utang',
                    data: props.totalLiabilities,
                    borderColor: '#F43F5E',
                    borderWidth: 1.75,
                    borderDash: [4, 4],
                    pointRadius: sparsePoints ? 3.5 : 0,
                    pointHoverRadius: 4.5,
                    pointBackgroundColor: theme.card,
                    pointBorderColor: '#F43F5E',
                    tension: 0.3,
                    fill: false,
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
                        autoSkipPadding: 14,
                    },
                },
                y: {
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
    () => [
        props.labels,
        props.netWorth,
        props.totalAssets,
        props.totalLiabilities,
    ],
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
        aria-label="Grafik tren kekayaan bersih, total aset, dan total utang"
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
            <TrendingUp class="size-5" aria-hidden="true" />
        </div>
        <p class="mt-3 text-sm font-medium text-foreground">
            Belum ada riwayat kekayaan bersih
        </p>
        <p class="mt-1 max-w-xs text-xs text-pretty text-muted-foreground">
            Tambahkan saldo rekening, aset, atau utang untuk mulai melacak
            perkembangan kekayaan bersih Anda.
        </p>
    </div>
</template>
