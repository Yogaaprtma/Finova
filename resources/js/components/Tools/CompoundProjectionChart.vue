<script setup lang="ts">
import { Chart, registerables } from 'chart.js';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import {
    formatCompactIdrTick,
    formatIdrTooltip,
    getChartThemeColors,
} from '@/lib/reports';

Chart.register(...registerables);

const props = defineProps<{
    labels: string[];
    principalSeries: number[];
    interestSeries: number[];
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let themeObserver: MutationObserver | null = null;

const destroyChart = () => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
};

const renderChart = (animate = true) => {
    destroyChart();

    if (!canvasRef.value || props.labels.length === 0) {
        return;
    }

    const ctx = canvasRef.value.getContext('2d');

    if (!ctx) {
        return;
    }

    const theme = getChartThemeColors();
    const reduceMotion =
        typeof window !== 'undefined' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    chartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: props.labels,
            datasets: [
                {
                    label: 'Modal Disetor',
                    data: props.principalSeries,
                    backgroundColor: 'rgba(59, 99, 246, 0.85)',
                    borderRadius: 4,
                    stack: 'wealth',
                },
                {
                    label: 'Hasil Bunga Majemuk',
                    data: props.interestSeries,
                    backgroundColor: 'rgba(16, 185, 129, 0.85)',
                    borderRadius: 4,
                    stack: 'wealth',
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: animate && !reduceMotion ? { duration: 350 } : false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: theme.mutedForeground,
                        usePointStyle: true,
                        boxWidth: 8,
                        padding: 16,
                        font: { size: 12 },
                    },
                },
                tooltip: {
                    backgroundColor: theme.popover,
                    titleColor: theme.foreground,
                    bodyColor: theme.foreground,
                    borderColor: theme.border,
                    borderWidth: 1,
                    padding: 10,
                    callbacks: {
                        label: (context) => {
                            const val = Number(context.parsed.y ?? 0);

                            return `${context.dataset.label}: ${formatIdrTooltip(val)}`;
                        },
                        footer: (items) => {
                            const total = items.reduce(
                                (sum, item) => sum + Number(item.parsed.y ?? 0),
                                0,
                            );

                            return `Total Proyeksi: ${formatIdrTooltip(total)}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    stacked: true,
                    grid: { display: false },
                    ticks: {
                        color: theme.mutedForeground,
                        maxRotation: 0,
                        autoSkip: true,
                        maxTicksLimit: 10,
                        font: { size: 11 },
                    },
                },
                y: {
                    stacked: true,
                    grid: { color: theme.gridLine },
                    border: { display: false },
                    ticks: {
                        color: theme.mutedForeground,
                        font: { size: 11 },
                        callback: (value) =>
                            formatCompactIdrTick(Number(value)),
                    },
                },
            },
        },
    });
};

watch(
    () => [props.labels, props.principalSeries, props.interestSeries],
    () => renderChart(false),
    { deep: true },
);

onMounted(() => {
    renderChart(true);

    if (typeof MutationObserver !== 'undefined') {
        themeObserver = new MutationObserver(() => renderChart(false));
        themeObserver.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class'],
        });
    }
});

onBeforeUnmount(() => {
    destroyChart();
    themeObserver?.disconnect();
});
</script>

<template>
    <div class="relative h-64 w-full sm:h-72">
        <canvas
            ref="canvasRef"
            aria-label="Grafik proyeksi bunga majemuk"
            role="img"
        />
    </div>
</template>
