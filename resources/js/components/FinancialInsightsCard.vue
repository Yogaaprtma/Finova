<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    Sparkles,
    TrendingDown,
    TrendingUp,
} from '@lucide/vue';

export interface FinancialInsightItem {
    id: string;
    tone: 'positive' | 'warning' | 'danger' | 'neutral';
    title: string;
    description: string;
    action_label?: string;
    action_href?: string;
}

defineProps<{
    insights: FinancialInsightItem[];
    compact?: boolean;
}>();

const toneStyle = (tone: FinancialInsightItem['tone']) => {
    switch (tone) {
        case 'positive':
            return 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400';
        case 'warning':
            return 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400';
        case 'danger':
            return 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400';
        default:
            return 'bg-primary/10 text-primary';
    }
};
</script>

<template>
    <section
        v-if="insights && insights.length > 0"
        aria-label="Insight keuangan bulan ini"
        class="@container overflow-hidden rounded-xl border bg-card"
    >
        <div
            class="flex items-center justify-between gap-2 border-b px-4 py-3 sm:px-5"
        >
            <div class="flex items-center gap-2">
                <Sparkles
                    class="size-4 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <h2 class="text-sm font-semibold tracking-tight">
                    Ringkasan Insight Bulan Ini
                </h2>
            </div>
            <span class="text-[11px] font-medium text-muted-foreground">
                Otomatis dari data Anda
            </span>
        </div>

        <div
            class="grid grid-cols-1 gap-px bg-border"
            :class="
                insights.length === 2
                    ? '@lg:grid-cols-2'
                    : insights.length >= 3
                      ? '@lg:grid-cols-3'
                      : ''
            "
        >
            <div
                v-for="item in insights"
                :key="item.id"
                class="flex flex-col justify-between gap-3 bg-card p-4 sm:p-5"
            >
                <div class="flex items-start gap-3">
                    <span
                        class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg"
                        :class="toneStyle(item.tone)"
                        aria-hidden="true"
                    >
                        <TrendingUp
                            v-if="item.tone === 'positive'"
                            class="size-4"
                        />
                        <AlertTriangle
                            v-else-if="
                                item.tone === 'warning' ||
                                item.tone === 'danger'
                            "
                            class="size-4"
                        />
                        <TrendingDown v-else class="size-4" />
                    </span>

                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-foreground">
                            {{ item.title }}
                        </p>
                        <p
                            class="mt-1 text-xs leading-relaxed text-pretty text-muted-foreground"
                        >
                            {{ item.description }}
                        </p>
                    </div>
                </div>

                <div v-if="item.action_href && item.action_label" class="pl-11">
                    <Link
                        :href="item.action_href"
                        class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                    >
                        {{ item.action_label }}
                        <ArrowRight class="size-3" aria-hidden="true" />
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>
