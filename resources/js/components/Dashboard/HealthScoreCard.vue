<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Calculator } from '@lucide/vue';
import { computed } from 'vue';

export interface DashboardHealthScore {
    score: number;
    grade: string;
    label: string;
    tone: 'positive' | 'warning' | 'danger';
    pillars: Array<{
        key: string;
        label: string;
        score: number;
        max: number;
        metric: string;
        target: string;
        href: string;
    }>;
}

const props = defineProps<{
    healthScore: DashboardHealthScore;
}>();

const ringColor = computed(() => {
    if (props.healthScore.score >= 70) {
        return '#10b981';
    }

    if (props.healthScore.score >= 50) {
        return '#f59e0b';
    }

    return '#f43f5e';
});

const badgeClass = computed(() => {
    if (props.healthScore.score >= 70) {
        return 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/20';
    }

    if (props.healthScore.score >= 50) {
        return 'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/20';
    }

    return 'bg-rose-500/10 text-rose-700 dark:text-rose-400 border-rose-500/20';
});
</script>

<template>
    <section
        aria-labelledby="health-score-card-title"
        class="rounded-xl border bg-card p-5 sm:p-6"
    >
        <div
            class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-4">
                <div class="finova-progress-ring-wrapper shrink-0">
                    <progress
                        class="finova-progress-ring"
                        :value="healthScore.score"
                        max="100"
                        :style="{
                            '--size': '84px',
                            '--thickness': '8px',
                            '--value': healthScore.score,
                            '--fill-color': ringColor,
                        }"
                        aria-label="Skor kesehatan keuangan"
                    />
                    <div class="finova-progress-ring-content text-center">
                        <span
                            class="block text-xl font-bold tracking-tight tabular-nums"
                        >
                            {{ healthScore.score }}
                        </span>
                        <span class="block text-[10px] text-muted-foreground">
                            / 100
                        </span>
                    </div>
                </div>

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2
                            id="health-score-card-title"
                            class="text-base font-semibold tracking-tight text-foreground"
                        >
                            Skor Kesehatan Keuangan
                        </h2>
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                            :class="badgeClass"
                        >
                            Grade {{ healthScore.grade }} &middot;
                            {{ healthScore.label }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Evaluasi otomatis dari rasio tabungan, dana darurat,
                        utang, anggaran, dan diversifikasi aset Anda.
                    </p>
                </div>
            </div>

            <Link
                href="/tools"
                class="finova-pressable inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-lg border bg-card px-3.5 py-2 text-xs font-medium text-foreground transition-colors hover:bg-accent"
            >
                <Calculator class="size-3.5" aria-hidden="true" />
                Simulasi &amp; Rincian
                <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
        </div>

        <div
            class="mt-4 grid grid-cols-2 divide-y overflow-hidden rounded-xl border sm:grid-cols-5 sm:divide-x sm:divide-y-0"
        >
            <Link
                v-for="pillar in healthScore.pillars"
                :key="pillar.key"
                :href="pillar.href"
                class="px-3.5 py-2.5 transition-colors hover:bg-muted/40"
            >
                <p class="truncate text-[11px] text-muted-foreground">
                    {{ pillar.label }}
                </p>
                <div class="mt-1 flex items-baseline justify-between gap-1">
                    <span
                        class="truncate text-xs font-semibold text-foreground"
                    >
                        {{ pillar.metric }}
                    </span>
                    <span
                        class="shrink-0 text-[11px] font-medium text-muted-foreground tabular-nums"
                    >
                        {{ pillar.score }}/{{ pillar.max }}
                    </span>
                </div>
            </Link>
        </div>
    </section>
</template>
