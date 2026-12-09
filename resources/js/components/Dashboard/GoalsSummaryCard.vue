<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Target } from '@lucide/vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import { getGoalTintStyle } from '@/lib/goals';
import type { SavingsGoalItem, SavingsGoalSummary } from '@/lib/goals';

defineProps<{
    goalsSummary: {
        summary: SavingsGoalSummary;
        goals: SavingsGoalItem[];
    };
}>();
</script>

<template>
    <section
        v-if="goalsSummary && goalsSummary.goals.length > 0"
        aria-label="Ringkasan target tabungan"
        class="@container overflow-hidden rounded-xl border bg-card"
    >
        <div
            class="flex items-center justify-between gap-2 border-b px-4 py-3.5 sm:px-5"
        >
            <div class="flex items-center gap-2">
                <Target
                    class="size-4 shrink-0 text-primary"
                    aria-hidden="true"
                />
                <div>
                    <h2 class="text-sm font-semibold tracking-tight">
                        Target Tabungan
                    </h2>
                    <p class="text-xs text-muted-foreground tabular-nums">
                        Terkumpul
                        <MoneyDisplay
                            :amount="goalsSummary.summary.total_saved"
                        />
                        dari
                        <MoneyDisplay
                            :amount="goalsSummary.summary.total_target"
                        />
                    </p>
                </div>
            </div>

            <Link
                href="/goals"
                class="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
            >
                Kelola
                <ArrowRight class="size-3.5" aria-hidden="true" />
            </Link>
        </div>

        <div
            class="grid grid-cols-1 gap-px bg-border"
            :class="
                goalsSummary.goals.length === 2
                    ? '@lg:grid-cols-2'
                    : goalsSummary.goals.length >= 3
                      ? '@lg:grid-cols-3'
                      : ''
            "
        >
            <Link
                v-for="goal in goalsSummary.goals"
                :key="goal.id"
                :href="`/goals/${goal.id}`"
                class="flex flex-col justify-between gap-3 bg-card p-4 transition-colors hover:bg-accent/40 sm:p-5"
            >
                <div class="flex items-center justify-between gap-2.5">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span
                            class="flex size-8 shrink-0 items-center justify-center rounded-lg"
                            :style="getGoalTintStyle(goal.color)"
                        >
                            <CategoryIcon
                                :icon="goal.icon"
                                class-name="size-4"
                            />
                        </span>
                        <span
                            class="truncate text-sm font-medium text-foreground"
                        >
                            {{ goal.name }}
                        </span>
                    </div>
                    <span
                        class="shrink-0 text-xs font-semibold tabular-nums"
                        :style="{ color: goal.color }"
                    >
                        {{ goal.progress_percentage }}%
                    </span>
                </div>

                <div>
                    <progress
                        class="finova-progress block h-1.5 w-full"
                        :value="goal.progress_percentage"
                        max="100"
                        :style="{ '--progress-fill': goal.color }"
                        :aria-label="`Progres ${goal.name}`"
                    />
                    <div
                        class="mt-1.5 flex items-center justify-between text-xs text-muted-foreground tabular-nums"
                    >
                        <span class="font-medium text-foreground">
                            <MoneyDisplay :amount="goal.current_amount" />
                        </span>
                        <span>
                            / <MoneyDisplay :amount="goal.target_amount" />
                        </span>
                    </div>
                </div>
            </Link>
        </div>
    </section>
</template>
