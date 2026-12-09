<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CheckCircle2, Circle, Rocket, X } from '@lucide/vue';
import { computed, onMounted, ref } from 'vue';

export interface OnboardingState {
    show: boolean;
    steps: {
        has_account: boolean;
        has_transaction: boolean;
        has_budget_or_goal: boolean;
        has_whatsapp: boolean;
    };
}

const props = defineProps<{
    onboarding: OnboardingState;
}>();

const DISMISS_KEY = 'finova:onboarding-dismissed';
const isDismissed = ref(false);

onMounted(() => {
    try {
        isDismissed.value = window.localStorage.getItem(DISMISS_KEY) === 'true';
    } catch {
        isDismissed.value = false;
    }
});

const dismiss = () => {
    isDismissed.value = true;

    try {
        window.localStorage.setItem(DISMISS_KEY, 'true');
    } catch {
        // Ignore storage errors
    }
};

const checklist = computed(() => [
    {
        id: 'account',
        title: 'Buat rekening pertama',
        description:
            'Tambahkan bank, dompet tunai, atau e-wallet beserta saldo awal.',
        done: props.onboarding.steps.has_account,
        href: '/accounts/create',
        cta: 'Tambah Rekening',
    },
    {
        id: 'transaction',
        title: 'Catat transaksi pertama',
        description:
            'Gunakan form transaksi, Catat Cepat AI, atau scan foto struk.',
        done: props.onboarding.steps.has_transaction,
        href: '/transactions/create',
        cta: 'Catat Transaksi',
    },
    {
        id: 'plan',
        title: 'Tetapkan target tabungan atau anggaran',
        description:
            'Bantu arahkan surplus bulanan menuju dana darurat atau impian.',
        done: props.onboarding.steps.has_budget_or_goal,
        href: '/goals/create',
        cta: 'Buat Target',
    },
    {
        id: 'whatsapp',
        title: 'Tautkan Bot WhatsApp AI (opsional)',
        description:
            'Catat pengeluaran langsung dari chat WhatsApp kapan saja.',
        done: props.onboarding.steps.has_whatsapp,
        href: '/settings/profile',
        cta: 'Atur Profil',
    },
]);

const completedCount = computed(
    () => checklist.value.filter((item) => item.done).length,
);

const progressPct = computed(() =>
    Math.round((completedCount.value / checklist.value.length) * 100),
);
</script>

<template>
    <section
        v-if="onboarding.show && !isDismissed"
        aria-label="Panduan memulai Finova"
        class="@container overflow-hidden rounded-xl border bg-card"
    >
        <div
            class="flex items-start justify-between gap-3 border-b px-4 py-3.5 sm:px-5"
        >
            <div class="flex min-w-0 items-start gap-3">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <Rocket class="size-4.5" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-semibold tracking-tight">
                            Mulai Cepat dengan Finova
                        </h2>
                        <span
                            class="rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground tabular-nums"
                        >
                            {{ completedCount }}/{{ checklist.length }} selesai
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-pretty text-muted-foreground">
                        Selesaikan langkah singkat ini agar dashboard dan
                        laporan Anda langsung bekerja maksimal.
                    </p>
                </div>
            </div>

            <button
                type="button"
                aria-label="Tutup panduan memulai"
                class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                @click="dismiss"
            >
                <X class="size-4" aria-hidden="true" />
            </button>
        </div>

        <progress
            class="finova-progress block h-1 w-full rounded-none"
            :value="progressPct"
            max="100"
            aria-label="Progres panduan memulai"
        />

        <div class="grid grid-cols-1 gap-px bg-border @lg:grid-cols-2">
            <div
                v-for="step in checklist"
                :key="step.id"
                class="flex items-start justify-between gap-3 bg-card p-4"
            >
                <div class="flex min-w-0 items-start gap-2.5">
                    <CheckCircle2
                        v-if="step.done"
                        class="mt-0.5 size-4.5 shrink-0 text-emerald-600 dark:text-emerald-400"
                        aria-hidden="true"
                    />
                    <Circle
                        v-else
                        class="mt-0.5 size-4.5 shrink-0 text-muted-foreground/50"
                        aria-hidden="true"
                    />
                    <div class="min-w-0">
                        <p
                            class="text-sm font-medium"
                            :class="
                                step.done
                                    ? 'text-muted-foreground line-through'
                                    : 'text-foreground'
                            "
                        >
                            {{ step.title }}
                        </p>
                        <p
                            class="mt-0.5 text-xs text-pretty text-muted-foreground"
                        >
                            {{ step.description }}
                        </p>
                    </div>
                </div>

                <Link
                    v-if="!step.done"
                    :href="step.href"
                    class="inline-flex shrink-0 items-center gap-1 rounded-lg border bg-background px-2.5 py-1.5 text-xs font-medium text-foreground transition-colors hover:border-primary/40 hover:text-primary"
                >
                    {{ step.cta }}
                    <ArrowRight class="size-3" aria-hidden="true" />
                </Link>
            </div>
        </div>
    </section>
</template>
