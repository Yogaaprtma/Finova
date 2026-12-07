<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    Calendar,
    Loader2,
    MinusCircle,
    Pencil,
    PlusCircle,
} from '@lucide/vue';
import { ref } from 'vue';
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
import type { SavingsGoalContributionItem, SavingsGoalItem } from '@/lib/goals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Target Tabungan', href: '/goals' },
            { title: 'Detail Target', href: '#' },
        ],
    },
});

const props = defineProps<{
    goal: SavingsGoalItem;
    contributions: SavingsGoalContributionItem[];
    accounts: Array<{
        id: string;
        name: string;
        type: string;
        current_balance: number;
    }>;
}>();

const modalMode = ref<'deposit' | 'withdraw' | null>(null);

const actionForm = useForm({
    amount: null as number | null,
    account_id: '',
    date: new Date().toISOString().split('T')[0],
    notes: '',
});

const openModal = (mode: 'deposit' | 'withdraw') => {
    modalMode.value = mode;
    actionForm.amount =
        mode === 'deposit' ? props.goal.suggested_monthly_saving || null : null;
    actionForm.date = new Date().toISOString().split('T')[0];
    actionForm.account_id = '';
    actionForm.notes = '';
    actionForm.clearErrors();
};

const submitAction = () => {
    if (!modalMode.value) {
        return;
    }

    const endpoint =
        modalMode.value === 'deposit'
            ? `/goals/${props.goal.id}/contribute`
            : `/goals/${props.goal.id}/withdraw`;

    actionForm.post(endpoint, {
        preserveScroll: true,
        onSuccess: () => {
            modalMode.value = null;
            actionForm.reset();
        },
    });
};
</script>

<template>
    <Head :title="goal.name" />

    <div
        class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    href="/goals"
                    aria-label="Kembali ke daftar target tabungan"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground hover:bg-accent hover:text-foreground"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl"
                    :style="getGoalTintStyle(goal.color)"
                >
                    <CategoryIcon :icon="goal.icon" class-name="size-5" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1
                            class="truncate text-xl font-semibold tracking-tight sm:text-2xl"
                        >
                            {{ goal.name }}
                        </h1>
                        <span
                            class="rounded-md px-2 py-0.5 text-xs font-medium"
                            :class="GOAL_STATUS_META[goal.status].badgeClass"
                        >
                            {{ GOAL_STATUS_META[goal.status].label }}
                        </span>
                    </div>
                    <p
                        class="mt-0.5 flex items-center gap-1.5 text-xs text-muted-foreground sm:text-sm"
                    >
                        <Calendar class="size-3.5" aria-hidden="true" />
                        {{ formatGoalDate(goal.target_date) }} ·
                        {{ formatDaysRemaining(goal) }}
                    </p>
                </div>
            </div>

            <div class="flex w-full items-center gap-2 sm:w-auto">
                <button
                    type="button"
                    class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-lg bg-primary px-3.5 text-sm font-medium text-primary-foreground hover:bg-primary/90 sm:flex-initial"
                    @click="openModal('deposit')"
                >
                    <PlusCircle class="size-4" aria-hidden="true" />
                    Setor
                </button>
                <button
                    v-if="goal.current_amount > 0"
                    type="button"
                    class="inline-flex min-h-10 flex-1 items-center justify-center gap-1.5 rounded-lg border bg-card px-3.5 text-sm font-medium text-foreground hover:bg-accent sm:flex-initial"
                    @click="openModal('withdraw')"
                >
                    <MinusCircle class="size-4" aria-hidden="true" />
                    Tarik
                </button>
                <Link
                    :href="`/goals/${goal.id}/edit`"
                    aria-label="Edit target"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground hover:bg-accent hover:text-foreground"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                </Link>
            </div>
        </div>

        <!-- Hero Progress Ring + Stats -->
        <section class="@container overflow-hidden rounded-xl border bg-card">
            <div
                class="flex flex-col items-center gap-6 p-5 @md:flex-row @md:p-6"
            >
                <div class="finova-progress-ring-wrapper shrink-0">
                    <progress
                        class="finova-progress-ring"
                        :value="goal.progress_percentage"
                        max="100"
                        :style="{
                            '--value': goal.progress_percentage,
                            '--fill-color': goal.color,
                        }"
                        :aria-label="`Progres ${goal.name}`"
                    />
                    <div class="finova-progress-ring-content text-center">
                        <p class="text-xl font-bold tabular-nums">
                            {{ goal.progress_percentage }}%
                        </p>
                        <p class="text-[11px] text-muted-foreground">
                            terkumpul
                        </p>
                    </div>
                </div>

                <div class="grid w-full flex-1 grid-cols-2 gap-4 tabular-nums">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Dana Terkumpul
                        </p>
                        <p
                            class="mt-1 text-lg font-semibold text-emerald-600 sm:text-xl dark:text-emerald-400"
                        >
                            <MoneyDisplay :amount="goal.current_amount" />
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Nominal Target
                        </p>
                        <p class="mt-1 text-lg font-semibold sm:text-xl">
                            <MoneyDisplay :amount="goal.target_amount" />
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Sisa Kekurangan
                        </p>
                        <p class="mt-1 text-base font-semibold">
                            <MoneyDisplay :amount="goal.remaining_amount" />
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Rekomendasi / Bulan
                        </p>
                        <p class="mt-1 text-base font-semibold text-primary">
                            <MoneyDisplay
                                v-if="goal.suggested_monthly_saving"
                                :amount="goal.suggested_monthly_saving"
                            />
                            <span
                                v-else
                                class="text-sm font-normal text-muted-foreground"
                            >
                                —
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <div
                v-if="goal.notes"
                class="border-t px-5 py-3 text-xs text-pretty text-muted-foreground sm:px-6"
            >
                <span class="font-medium text-foreground">Catatan:</span>
                {{ goal.notes }}
            </div>
        </section>

        <!-- Riwayat Setoran & Penarikan -->
        <section class="overflow-hidden rounded-xl border bg-card">
            <div
                class="flex items-center justify-between border-b px-4 py-3.5 sm:px-5"
            >
                <h2 class="text-base font-semibold tracking-tight">
                    Riwayat Setoran &amp; Penarikan
                </h2>
                <span class="text-xs text-muted-foreground tabular-nums">
                    {{ contributions.length }} catatan
                </span>
            </div>

            <div
                v-if="contributions.length === 0"
                class="px-4 py-10 text-center text-sm text-muted-foreground"
            >
                Belum ada riwayat setoran untuk target ini. Klik tombol
                <span class="font-medium text-foreground">Setor</span> untuk
                mulai menabung.
            </div>

            <div v-else class="divide-y divide-border">
                <div
                    v-for="item in contributions"
                    :key="item.id"
                    class="flex items-center justify-between gap-3 px-4 py-3.5 sm:px-5"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                            :class="
                                item.type === 'deposit'
                                    ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400'
                                    : 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400'
                            "
                            aria-hidden="true"
                        >
                            <ArrowUpRight
                                v-if="item.type === 'deposit'"
                                class="size-4"
                            />
                            <ArrowDownRight v-else class="size-4" />
                        </span>
                        <div class="min-w-0">
                            <p
                                class="truncate text-sm font-medium text-foreground"
                            >
                                {{
                                    item.notes ||
                                    (item.type === 'deposit'
                                        ? 'Setoran dana'
                                        : 'Penarikan dana')
                                }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ formatGoalDate(item.date) }}
                                <span v-if="item.account">
                                    · {{ item.account.name }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <p
                        class="shrink-0 text-sm font-semibold tabular-nums"
                        :class="
                            item.type === 'deposit'
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-rose-600 dark:text-rose-400'
                        "
                    >
                        {{ item.type === 'deposit' ? '+' : '-'
                        }}<MoneyDisplay :amount="item.amount" />
                    </p>
                </div>
            </div>
        </section>

        <!-- Deposit / Withdraw Dialog -->
        <Dialog
            :open="Boolean(modalMode)"
            @update:open="(open) => !open && (modalMode = null)"
        >
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>
                        {{
                            modalMode === 'deposit'
                                ? 'Setor Dana ke Target'
                                : 'Tarik Dana dari Target'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        {{
                            modalMode === 'deposit'
                                ? 'Tambahkan dana tabungan untuk mempercepat pencapaian target Anda.'
                                : 'Kurangi saldo terkumpul jika sebagian dana diperlukan.'
                        }}
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitAction">
                    <div class="space-y-1.5">
                        <label
                            for="goal-action-amount"
                            class="text-sm font-medium"
                        >
                            Nominal
                        </label>
                        <MoneyInput
                            id="goal-action-amount"
                            v-model="actionForm.amount"
                            placeholder="500.000"
                        />
                        <InputError :message="actionForm.errors.amount" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label
                                for="goal-action-date"
                                class="text-sm font-medium"
                            >
                                Tanggal
                            </label>
                            <input
                                id="goal-action-date"
                                v-model="actionForm.date"
                                type="date"
                                class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base sm:min-h-10 sm:text-sm"
                            />
                        </div>
                        <div class="space-y-1.5">
                            <label
                                for="goal-action-account"
                                class="text-sm font-medium"
                            >
                                Rekening (Opsional)
                            </label>
                            <select
                                id="goal-action-account"
                                v-model="actionForm.account_id"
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
                            for="goal-action-notes"
                            class="text-sm font-medium"
                        >
                            Catatan (Opsional)
                        </label>
                        <input
                            id="goal-action-notes"
                            v-model="actionForm.notes"
                            type="text"
                            placeholder="Keterangan singkat..."
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base sm:min-h-10 sm:text-sm"
                        />
                    </div>

                    <DialogFooter>
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                            @click="modalMode = null"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="
                                actionForm.processing || !actionForm.amount
                            "
                            class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10"
                        >
                            <Loader2
                                v-if="actionForm.processing"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            {{
                                modalMode === 'deposit'
                                    ? 'Simpan Setoran'
                                    : 'Simpan Penarikan'
                            }}
                        </button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
