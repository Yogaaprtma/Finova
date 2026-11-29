<script setup lang="ts">
import { Chart, registerables } from 'chart.js';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';

Chart.register(...registerables);

const ALLOCATION_LABEL_MAP: Record<string, string> = {
    'Cash & Bank': 'Kas & Bank',
    Stocks: 'Saham',
    'Mutual Funds': 'Reksa Dana',
    Crypto: 'Kripto',
    Cryptocurrency: 'Kripto',
    'Other Investment': 'Investasi Lainnya',
    'Gold & Precious Metals': 'Emas & Logam Mulia',
    'Property & Vehicles': 'Properti & Kendaraan',
    'Property / Real Estate': 'Properti',
    Vehicles: 'Kendaraan',
    'Other Asset': 'Aset Lainnya',
    Other: 'Lainnya',
    Others: 'Lainnya',
    'No Assets': 'Belum Ada Aset',
};

const translateLabel = (label?: string | null) =>
    label ? (ALLOCATION_LABEL_MAP[label] ?? label) : 'Lainnya';

const props = withDefaults(
    defineProps<{
        allocation: {
            labels: string[];
            values: number[];
            colors: string[];
            items: Array<{
                label: string;
                value: number;
                color: string;
                percentage: number;
            }>;
            total: number;
        };
        showLegend?: boolean;
        stacked?: boolean;
    }>(),
    {
        showLegend: true,
        stacked: false,
    },
);

const localizedLabels = computed(() =>
    (props.allocation?.labels ?? []).map((label) => translateLabel(label)),
);
const localizedItems = computed(() =>
    (props.allocation?.items ?? []).map((item) => ({
        ...item,
        label: translateLabel(item.label),
    })),
);

const canvasRef = ref<HTMLCanvasElement | null>(null);
let chartInstance: Chart | null = null;
let themeObserver: MutationObserver | null = null;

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

    const hasData =
        props.allocation.total > 0 &&
        props.allocation.values.some((v) => v > 0);
    const hasMultipleSlices = props.allocation.values.length > 1 && hasData;

    const cardColor = cssVar('--card', '#ffffff');
    const textStrong = cssVar('--foreground', '#1e212b');
    const textMuted = cssVar('--muted-foreground', '#6b7280');
    const lineColor = cssVar('--border', '#e5e7eb');
    const tooltipBg = cssVar('--popover', '#ffffff');

    chartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: hasData ? localizedLabels.value : [],
            datasets: [
                {
                    data: hasData ? props.allocation.values : [1],
                    backgroundColor: hasData
                        ? props.allocation.colors
                        : [lineColor],
                    borderColor: hasMultipleSlices ? cardColor : 'transparent',
                    borderWidth: hasMultipleSlices ? 2.5 : 0,
                    hoverOffset: hasData ? 4 : 0,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '74%',
            animation: animate ? { duration: 450 } : false,
            layout: { padding: 4 },
            plugins: {
                legend: {
                    display: false,
                },
                tooltip: {
                    enabled: hasData,
                    backgroundColor: tooltipBg,
                    titleColor: textStrong,
                    bodyColor: textMuted,
                    borderColor: lineColor,
                    borderWidth: 1,
                    padding: 10,
                    cornerRadius: 8,
                    callbacks: {
                        label: (context) => {
                            const val = Number(context.parsed);
                            const total = props.allocation.total || 1;
                            const pct = ((val / total) * 100).toFixed(1);
                            const formatted =
                                'Rp ' +
                                new Intl.NumberFormat('id-ID').format(val);

                            return ` ${context.label}: ${formatted} (${pct}%)`;
                        },
                    },
                },
            },
        },
    });
};

watch(
    () => props.allocation,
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
    <div class="@container w-full">
        <div
            :class="[
                'flex items-center justify-center',
                showLegend
                    ? stacked
                        ? 'flex-col gap-6 @lg:flex-row @lg:gap-7'
                        : 'flex-col gap-6 @md:flex-row @md:justify-between'
                    : '',
            ]"
        >
            <!-- Donut Canvas with Center Stats -->
            <div
                :class="[
                    'relative flex shrink-0 items-center justify-center',
                    showLegend ? (stacked ? 'size-44' : 'size-48') : 'size-60',
                ]"
            >
                <canvas ref="canvasRef"></canvas>
                <div
                    class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center px-6 text-center"
                >
                    <span class="text-[11px] font-medium text-muted-foreground">
                        Total Aset
                    </span>
                    <span
                        class="mt-0.5 text-sm font-semibold tracking-tight tabular-nums sm:text-base"
                    >
                        <MoneyDisplay :amount="allocation?.total ?? 0" />
                    </span>
                </div>
            </div>

            <!-- Legend Items -->
            <div
                v-if="showLegend"
                class="flex w-full min-w-0 flex-1 flex-col justify-center gap-3"
            >
                <div
                    v-if="localizedItems.length === 0"
                    class="rounded-lg bg-muted/40 px-4 py-3 text-center text-xs text-muted-foreground @lg:text-left"
                >
                    Belum ada aset atau saldo rekening aktif. Tambahkan rekening
                    atau aset untuk melihat alokasi.
                </div>

                <div
                    v-for="item in localizedItems"
                    :key="item.label"
                    class="space-y-1.5"
                >
                    <div
                        class="flex items-center justify-between gap-3 text-sm"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <span
                                class="size-2.5 shrink-0 rounded-full"
                                :style="{ backgroundColor: item.color }"
                                aria-hidden="true"
                            ></span>
                            <span
                                class="truncate text-xs font-medium text-foreground sm:text-sm"
                            >
                                {{ item.label }}
                            </span>
                        </div>
                        <div
                            class="flex shrink-0 items-center gap-2.5 text-right tabular-nums"
                        >
                            <span
                                class="text-xs font-semibold text-foreground sm:text-sm"
                            >
                                <MoneyDisplay :amount="item.value" />
                            </span>
                            <span
                                class="w-11 text-xs font-medium text-muted-foreground"
                            >
                                {{ item.percentage }}%
                            </span>
                        </div>
                    </div>
                    <div
                        class="h-1 w-full overflow-hidden rounded-full bg-muted"
                    >
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :style="{
                                width: `${Math.min(100, item.percentage)}%`,
                                backgroundColor: item.color,
                            }"
                        ></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
