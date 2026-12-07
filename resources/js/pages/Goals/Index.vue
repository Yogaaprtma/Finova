<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowRight,
    Calendar,
    CheckCircle2,
    Loader2,
    Plus,
    Target,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import InputError from '@/components/InputError.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    formatDaysRemaining,
    formatGoalDate,
    getGoalTintStyle,
    GOAL_STATUS_META,
} from '@/lib/goals';
import type {
    GoalStatus,
    SavingsGoalItem,
    SavingsGoalSummary,
} from '@/lib/goals';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Target Tabungan',
                href: '/goals',
            },
        ],
    },
});

const props = defineProps<{
    goals: SavingsGoalItem[];
    summary: SavingsGoalSummary;
    accounts: Array<{
        id: string;
        name: string;
        type: string;
        current_balance: number;
    }>;
}>();

const activeTab = ref<'all' | GoalStatus>('all');
const depositTarget = ref<SavingsGoalItem | null>(null);

const tabs = computed(() => [
    { id: 'all' as const, label: 'Semua', count: props.goals.length },
    {
        id: 'active' as const,
        label: 'Berjalan',
        count: props.goals.filter((g) => g.status === 'active').length,
    },
    {
        id: 'completed' as const,
        label: 'Tercapai',
        count: props.goals.filter((g) => g.status === 'completed').length,
    },
    {
        id: 'paused' as const,
        label: 'Dijeda',
        count: props.goals.filter((g) => g.status === 'paused').length,
    },
]);

const filteredGoals = computed(() => {
    if (activeTab.value === 'all') {
        return props.goals;
    }

    return props.goals.filter((g) => g.status === activeTab.value);
});

const depositForm = useForm({
    amount: null as number | null,
    account_id: '',
    date: new Date().toISOString().split('T')[0],
    notes: '',
});

const isDepositOpen = computed({
    get: () => Boolean(depositTarget.value),
    set: (open: boolean) => {
        if (!open) {
            depositTarget.value = null;
            depositForm.reset();
            depositForm.clearErrors();
        }
    },
});

const openDepositModal = (goal: SavingsGoalItem) => {
    depositTarget.value = goal;
    depositForm.amount = goal.suggested_monthly_saving || null;
    depositForm.date = new Date().toISOString().split('T')[0];
    depositForm.notes = '';
    depositForm.account_id = '';
    depositForm.clearErrors();
};

const submitDeposit = () => {
    if (!depositTarget.value) {
        return;
    }

    depositForm.post(`/goals/${depositTarget.value.id}/contribute`, {
        preserveScroll: true,
        onSuccess: () => {
            depositTarget.value = null;
            depositForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Target Tabungan" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Target Tabungan
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Rencanakan dana darurat, liburan, DP rumah, dan impian
                    finansial lainnya secara terukur.
                </p>
            </div>

            <Link
                href="/goals/create"
                class="inline-flex min-h-11 w-full shrink-0 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium whitespace-nowrap text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10 sm:w-auto"
            >
                <Plus class="size-4" aria-hidden="true" />
                Buat Target Baru
            </Link>
        </div>

        <!-- Ringkasan Target -->
        <section
            v-if="goals.length > 0"
            aria-label="Ringkasan target tabungan"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-4">
                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Terkumpul
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                    >
                        <MoneyDisplay :amount="summary.total_saved" />
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        Dari {{ summary.total_count }} target
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Target
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                    >
                        <MoneyDisplay :amount="summary.total_target" />
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        {{ summary.active_count }} aktif ·
                        {{ summary.completed_count }} tercapai
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Sisa Dibutuhkan
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                    >
                        <MoneyDisplay :amount="summary.total_remaining" />
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Menuju seluruh impian
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Progres Keseluruhan
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-primary tabular-nums sm:text-lg"
                    >
                        {{ summary.overall_progress }}%
                    </p>
                    <progress
                        class="finova-progress mt-2 block h-1.5 w-full"
                        :value="summary.overall_progress"
                        max="100"
                        aria-label="Progres keseluruhan target tabungan"
                    />
                </div>
            </div>
        </section>

        <!-- Filter Tabs -->
        <div v-if="goals.length > 0" class="border-b border-border">
            <div
                role="tablist"
                aria-label="Filter status target tabungan"
                class="finova-scroll-fade -mb-px flex items-center gap-1"
            >
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === tab.id"
                    class="relative inline-flex min-h-11 shrink-0 items-center gap-2 px-3.5 text-sm whitespace-nowrap transition-colors"
                    :class="
                        activeTab === tab.id
                            ? 'font-semibold text-foreground after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary'
                            : 'font-medium text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = tab.id"
                >
                    <span>{{ tab.label }}</span>
                    <span
                        class="rounded-full bg-muted px-1.5 py-0.5 text-[11px] font-medium text-muted-foreground tabular-nums"
                    >
                        {{ tab.count }}
                    </span>
                </button>
            </div>
        </div>

        <!-- Goals Grid -->
        <div
            v-if="filteredGoals.length > 0"
            class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3"
        >
            <article
                v-for="goal in filteredGoals"
                :key="goal.id"
                class="flex flex-col justify-between overflow-hidden rounded-xl border bg-card transition-colors hover:border-foreground/20"
            >
                <div class="p-4 sm:p-5">
                    <header class="flex items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                                :style="getGoalTintStyle(goal.color)"
                            >
                                <CategoryIcon
                                    :icon="goal.icon"
                                    class-name="size-5"
                                />
                            </div>
                            <div class="min-w-0">
                                <Link
                                    :href="`/goals/${goal.id}`"
                                    class="block truncate text-sm font-semibold text-foreground hover:text-primary"
                                >
                                    {{ goal.name }}
                                </Link>
                                <p
                                    class="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground"
                                >
                                    <Calendar
                                        class="size-3 shrink-0"
                                        aria-hidden="true"
                                    />
                                    <span
                                        :class="{
                                            'text-amber-600 dark:text-amber-400':
                                                goal.is_overdue,
                                        }"
                                    >
                                        {{ formatDaysRemaining(goal) }}
                                    </span>
                                </p>
                            </div>
                        </div>

                        <span
                            class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-medium"
                            :class="GOAL_STATUS_META[goal.status].badgeClass"
                        >
                            {{ GOAL_STATUS_META[goal.status].label }}
                        </span>
                    </header>

                    <!-- Amounts & Progress -->
                    <div class="mt-4 space-y-2">
                        <div
                            class="flex items-baseline justify-between gap-2 tabular-nums"
                        >
                            <p class="text-base font-semibold text-foreground">
                                <MoneyDisplay :amount="goal.current_amount" />
                            </p>
                            <p
                                class="text-xs font-semibold"
                                :style="{ color: goal.color }"
                            >
                                {{ goal.progress_percentage }}%
                            </p>
                        </div>

                        <progress
                            class="finova-progress block h-2 w-full"
                            :value="goal.progress_percentage"
                            max="100"
                            :style="{ '--progress-fill': goal.color }"
                            :aria-label="`Progres ${goal.name}`"
                        />

                        <div
                            class="flex items-center justify-between gap-2 text-xs text-muted-foreground tabular-nums"
                        >
                            <span>
                                Target
                                <MoneyDisplay :amount="goal.target_amount" />
                            </span>
                            <span v-if="goal.target_date">
                                {{ formatGoalDate(goal.target_date) }}
                            </span>
                        </div>
                    </div>

                    <p
                        v-if="
                            goal.suggested_monthly_saving &&
                            goal.status === 'active'
                        "
                        class="mt-3 border-t pt-2.5 text-xs text-muted-foreground tabular-nums"
                    >
                        Rekomendasi nabung:
                        <span class="font-semibold text-foreground">
                            <MoneyDisplay
                                :amount="goal.suggested_monthly_saving"
                            />/bln
                        </span>
                    </p>
                </div>

                <!-- Card Footer -->
                <footer
                    class="flex items-center justify-between gap-2 border-t px-3 py-2.5"
                >
                    <button
                        v-if="goal.status !== 'completed'"
                        type="button"
                        class="inline-flex min-h-9 items-center gap-1.5 rounded-lg bg-primary/10 px-3 text-xs font-medium text-primary transition-colors hover:bg-primary/15"
                        @click="openDepositModal(goal)"
                    >
                        <Wallet class="size-3.5" aria-hidden="true" />
                        Setor Dana
                    </button>
                    <span
                        v-else
                        class="inline-flex items-center gap-1 px-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400"
                    >
                        <CheckCircle2 class="size-3.5" aria-hidden="true" />
                        Tercapai
                    </span>

                    <Link
                        :href="`/goals/${goal.id}`"
                        class="inline-flex min-h-9 items-center gap-1 rounded-lg px-2.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                    >
                        Detail
                        <ArrowRight class="size-3.5" aria-hidden="true" />
                    </Link>
                </footer>
            </article>
        </div>

        <!-- Empty Filtered -->
        <div
            v-else-if="goals.length > 0"
            class="rounded-xl border border-dashed bg-card px-6 py-12 text-center"
        >
            <p class="text-sm font-semibold text-foreground">
                Tidak ada target dengan status ini
            </p>
            <button
                type="button"
                class="mt-3 inline-flex min-h-9 items-center rounded-lg border px-3.5 text-xs font-medium text-foreground hover:bg-accent"
                @click="activeTab = 'all'"
            >
                Tampilkan Semua Target
            </button>
        </div>

        <!-- Empty Initial -->
        <div
            v-else
            class="flex flex-col items-center justify-center rounded-xl border border-dashed bg-card px-6 py-14 text-center"
        >
            <div
                class="flex size-12 items-center justify-center rounded-xl bg-primary/10 text-primary"
                aria-hidden="true"
            >
                <Target class="size-6" />
            </div>
            <h2 class="mt-4 text-base font-semibold text-foreground">
                Belum ada target tabungan
            </h2>
            <p class="mt-1 max-w-sm text-sm text-pretty text-muted-foreground">
                Mulai tetapkan tujuan finansial seperti Dana Darurat, DP Rumah,
                atau Liburan agar tabungan Anda lebih terarah.
            </p>
            <Link
                href="/goals/create"
                class="mt-5 inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 sm:min-h-10"
            >
                <Plus class="size-4" aria-hidden="true" />
                Buat Target Pertama
            </Link>
        </div>

        <!-- Quick Deposit Dialog -->
        <Dialog v-model:open="isDepositOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        Setor Dana ke {{ depositTarget?.name }}
                    </DialogTitle>
                    <DialogDescription>
                        Catat penambahan dana untuk mendekati target
                        <MoneyDisplay
                            v-if="depositTarget"
                            :amount="depositTarget.target_amount"
                            disable-mask
                        />.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitDeposit">
                    <div class="space-y-1.5">
                        <label
                            for="deposit-amount"
                            class="text-sm font-medium text-foreground"
                        >
                            Nominal Setoran
                        </label>
                        <MoneyInput
                            id="deposit-amount"
                            v-model="depositForm.amount"
                            placeholder="500.000"
                        />
                        <InputError :message="depositForm.errors.amount" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label
                                for="deposit-date"
                                class="text-sm font-medium text-foreground"
                            >
                                Tanggal
                            </label>
                            <input
                                id="deposit-date"
                                v-model="depositForm.date"
                                type="date"
                                class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base sm:min-h-10 sm:text-sm"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="deposit-account"
                                class="text-sm font-medium text-foreground"
                            >
                                Sumber Rekening (Opsional)
                            </label>
                            <select
                                id="deposit-account"
                                v-model="depositForm.account_id"
                                class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base sm:min-h-10 sm:text-sm"
                            >
                                <option value="">Tanpa rekening</option>
                                <option
                                    v-for="acc in accounts"
                                    :key="acc.id"
                                    :value="acc.id"
                                >
                                    {{ acc.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="deposit-notes"
                            class="text-sm font-medium text-foreground"
                        >
                            Catatan (Opsional)
                        </label>
                        <input
                            id="deposit-notes"
                            v-model="depositForm.notes"
                            type="text"
                            placeholder="cth. Sisihan gajian bulan ini"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base sm:min-h-10 sm:text-sm"
                        />
                    </div>

                    <DialogFooter>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                            @click="depositTarget = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="
                                depositForm.processing || !depositForm.amount
                            "
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10"
                        >
                            <Loader2
                                v-if="depositForm.processing"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            Simpan Setoran
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
