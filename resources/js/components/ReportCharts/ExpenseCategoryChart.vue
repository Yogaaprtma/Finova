<script setup lang="ts">
import { Chart, registerables } from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import {
    formatIdrTooltip,
    formatReportPercent,
    getChartThemeColors,
    localizeCategoryName,
} from '@/lib/reports';

Chart.register(...registerables);

const props = defineProps<{
    labels: string[];
    values: number[];
    colors: string[];
    total: number;
}>();

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let themeObserver: MutationObserver | null = null;

const hasData = computed(
    () => props.total > 0 && props.values.some((v) => v > 0),
);

const localizedLabels = computed(() =>
    props.labels.map((label) => localizeCategoryName(label)),
);

const destroyChart = () => {
    if (chartInstance) {
        chartInstance.destroy();
        chartInstance = null;
    }
};

const renderChart = (animate = true) => {
    destroyChart();

    if (!canvasRef.value) {
        return;
    }

    const ctx = canvasRef.value.getContext('2d');

    if (!ctx) {
        return;
    }

    const theme = getChartThemeColors();
    const hasMultipleSlices = hasData.value && props.values.length > 1;

    chartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: hasData.value ? localizedLabels.value : [],
            datasets: [
                {
                    data: hasData.value ? props.values : [1],
                    backgroundColor: hasData.value
                        ? props.colors
                        : [theme.border],
                    borderColor: hasMultipleSlices ? theme.card : 'transparent',
                    borderWidth: hasMultipleSlices ? 2.5 : 0,
                    hoverOffset: hasData.value ? 5 : 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '74%',
            animation: animate ? { duration: 400 } : false,
            layout: { padding: 4 },
            plugins: {
                legend: { display: false },
                tooltip: {
                    enabled: hasData.value,
                    backgroundColor: theme.popover,
                    titleColor: theme.foreground,
                    bodyColor: theme.mutedForeground,
                    borderColor: theme.border,
                    borderWidth: 1,
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: (context) => {
                            const val = Number(context.parsed || 0);
                            const pct =
                                props.total > 0 ? (val / props.total) * 100 : 0;

                            return ` ${context.label}: ${formatIdrTooltip(val)} (${formatReportPercent(pct)})`;
                        },
                    },
                },
            },
        },
    });
};

watch(
    () => [props.labels, props.values, props.colors, props.total],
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
    destroyChart();
});
</script>

<template>
    <div
        role="img"
        aria-label="Grafik donat distribusi pengeluaran per kategori"
        class="relative mx-auto flex size-52 shrink-0 items-center justify-center sm:size-60"
    >
        <canvas ref="canvasRef" />
        <div
            class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-6 text-center"
        >
            <span class="text-[11px] font-medium text-muted-foreground">
                Total Pengeluaran
            </span>
            <span
                class="mt-0.5 text-sm font-semibold tracking-tight tabular-nums sm:text-base"
            >
                <MoneyDisplay :amount="total" />
            </span>
        </div>
    </div>
</template>
