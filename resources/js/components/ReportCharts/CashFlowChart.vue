<script setup lang="ts">
import { Activity } from '@lucide/vue';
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
    netFlow: number[];
    cumulativeFlow: number[];
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let themeObserver: MutationObserver | null = null;

const hasData = computed(
    () =>
        props.labels.length > 0 &&
        (props.netFlow.some((v) => v !== 0) ||
            props.cumulativeFlow.some((v) => v !== 0)),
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
                    type: 'bar',
                    label: 'Arus Kas Bersih',
                    data: props.netFlow,
                    backgroundColor: props.netFlow.map((val) =>
                        val >= 0
                            ? 'rgba(16, 185, 129, 0.85)'
                            : 'rgba(244, 63, 94, 0.85)',
                    ),
                    hoverBackgroundColor: props.netFlow.map((val) =>
                        val >= 0 ? '#059669' : '#E11D48',
                    ),
                    borderRadius: 5,
                    borderSkipped: false,
                    barPercentage: 0.56,
                    maxBarThickness: 36,
                    order: 2,
                },
                {
                    type: 'line',
                    label: 'Arus Kas Kumulatif',
                    data: props.cumulativeFlow,
                    borderColor: '#3B63F6',
                    backgroundColor: 'rgba(59, 99, 246, 0.08)',
                    borderWidth: 2.25,
                    pointRadius: props.labels.length <= 2 ? 4 : 3,
                    pointHoverRadius: 5.5,
                    pointBackgroundColor: theme.card,
                    pointBorderColor: '#3B63F6',
                    pointBorderWidth: 2,
                    tension: 0.32,
                    fill: false,
                    order: 1,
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

                            return ` ${context.dataset.label}: ${formatIdrTooltip(val, true)}`;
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
    () => [props.labels, props.netFlow, props.cumulativeFlow],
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
        aria-label="Grafik arus kas bersih dan kumulatif"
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
            <Activity class="size-5" aria-hidden="true" />
        </div>
        <p class="mt-3 text-sm font-medium text-foreground">
            Belum ada pergerakan arus kas
        </p>
        <p class="mt-1 max-w-xs text-xs text-pretty text-muted-foreground">
            Arus kas masuk dan keluar pada periode yang dipilih masih kosong.
        </p>
    </div>
</template>
