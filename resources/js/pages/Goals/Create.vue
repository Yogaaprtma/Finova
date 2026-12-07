<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, Loader2, Save } from '@lucide/vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import InputError from '@/components/InputError.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    getGoalTintStyle,
    GOAL_COLOR_OPTIONS,
    GOAL_ICON_OPTIONS,
} from '@/lib/goals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Target Tabungan', href: '/goals' },
            { title: 'Buat Target', href: '/goals/create' },
        ],
    },
});

const initialParams =
    typeof window !== 'undefined'
        ? new URLSearchParams(window.location.search)
        : null;
const initialName = initialParams?.get('name') ?? '';
const rawTarget = Number(initialParams?.get('target_amount') ?? '');
const initialTarget =
    Number.isFinite(rawTarget) && rawTarget > 0 ? Math.round(rawTarget) : null;

const form = useForm({
    name: initialName,
    target_amount: initialTarget as number | null,
    current_amount: 0 as number | null,
    target_date: '',
    icon: initialName.toLowerCase().includes('darurat')
        ? 'shield'
        : 'piggy-bank',
    color: '#3b63f6',
    notes: '',
});

const submit = () => {
    form.post('/goals');
};
</script>

<template>
    <Head title="Buat Target Tabungan" />

    <div
        class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <div class="flex items-start gap-3">
            <Link
                href="/goals"
                aria-label="Kembali ke daftar target tabungan"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Buat Target Tabungan
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Tentukan impian finansial, nominal target, dan tenggat waktu
                    pencapaian Anda.
                </p>
            </div>
        </div>

        <form
            class="overflow-hidden rounded-xl border bg-card"
            @submit.prevent="submit"
        >
            <!-- Live Preview -->
            <div class="flex items-center gap-3.5 border-b px-4 py-4 sm:px-6">
                <div
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl"
                    :style="getGoalTintStyle(form.color)"
                >
                    <CategoryIcon :icon="form.icon" class-name="size-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-foreground">
                        {{ form.name.trim() || 'Pratinjau Target Tabungan' }}
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        Target:
                        <MoneyDisplay
                            :amount="form.target_amount || 0"
                            disable-mask
                        />
                    </p>
                </div>
            </div>

            <div class="space-y-5 p-4 sm:p-6">
                <div class="space-y-1.5">
                    <label for="goal-name" class="text-sm font-medium">
                        Nama Target
                    </label>
                    <input
                        id="goal-name"
                        v-model="form.name"
                        type="text"
                        required
                        maxlength="120"
                        placeholder="cth. Dana Darurat 6 Bulan, Liburan ke Jepang, DP Rumah"
                        class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="goal-target" class="text-sm font-medium">
                            Nominal Target
                        </label>
                        <MoneyInput
                            id="goal-target"
                            v-model="form.target_amount"
                            placeholder="15.000.000"
                        />
                        <InputError :message="form.errors.target_amount" />
                    </div>

                    <div class="space-y-1.5">
                        <label for="goal-current" class="text-sm font-medium">
                            Dana Awal Tersedia (Opsional)
                        </label>
                        <MoneyInput
                            id="goal-current"
                            v-model="form.current_amount"
                            placeholder="0"
                        />
                        <InputError :message="form.errors.current_amount" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="goal-date" class="text-sm font-medium">
                        Tenggat Waktu (Opsional)
                    </label>
                    <input
                        id="goal-date"
                        v-model="form.target_date"
                        type="date"
                        class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base tabular-nums focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                    />
                    <p class="text-xs text-muted-foreground">
                        Jika diisi, Finova otomatis menghitung rekomendasi
                        setoran bulanan agar target tercapai tepat waktu.
                    </p>
                    <InputError :message="form.errors.target_date" />
                </div>

                <!-- Icon Picker -->
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium">Ikon</legend>
                    <div class="grid grid-cols-6 gap-2">
                        <label
                            v-for="opt in GOAL_ICON_OPTIONS"
                            :key="opt.value"
                            :title="opt.label"
                            class="finova-choice-card relative flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-background hover:bg-accent/50"
                        >
                            <input
                                v-model="form.icon"
                                type="radio"
                                name="goal_icon"
                                :value="opt.value"
                                :aria-label="opt.label"
                                class="sr-only"
                            />
                            <CategoryIcon
                                :icon="opt.value"
                                class-name="size-4.5"
                                :style="
                                    form.icon === opt.value
                                        ? { color: form.color }
                                        : undefined
                                "
                            />
                            <span
                                v-if="form.icon === opt.value"
                                class="absolute -top-1.5 -right-1.5 flex size-4 items-center justify-center rounded-full bg-primary text-primary-foreground"
                                aria-hidden="true"
                            >
                                <Check class="size-2.5" />
                            </span>
                        </label>
                    </div>
                </fieldset>

                <!-- Color Picker -->
                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium">Warna Aksen</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="opt in GOAL_COLOR_OPTIONS"
                            :key="opt.value"
                            :title="opt.label"
                            class="relative flex size-10 cursor-pointer items-center justify-center rounded-full"
                        >
                            <input
                                v-model="form.color"
                                type="radio"
                                name="goal_color"
                                :value="opt.value"
                                :aria-label="`Pilih warna ${opt.label}`"
                                class="sr-only"
                            />
                            <span
                                class="flex size-8 items-center justify-center rounded-full text-white"
                                :class="
                                    form.color === opt.value
                                        ? 'ring-2 ring-foreground ring-offset-2 ring-offset-card'
                                        : ''
                                "
                                :style="{ backgroundColor: opt.value }"
                            >
                                <Check
                                    v-if="form.color === opt.value"
                                    class="size-4 stroke-[2.75]"
                                />
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div class="space-y-1.5">
                    <label for="goal-notes" class="text-sm font-medium">
                        Catatan (Opsional)
                    </label>
                    <textarea
                        id="goal-notes"
                        v-model="form.notes"
                        rows="2"
                        placeholder="Motivasi atau rincian rencana tabungan..."
                        class="w-full rounded-lg border border-input bg-background px-3 py-2 text-base focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:text-sm"
                    />
                    <InputError :message="form.errors.notes" />
                </div>
            </div>

            <div
                class="flex flex-col-reverse items-stretch justify-end gap-2.5 border-t px-4 py-4 sm:flex-row sm:items-center sm:px-6"
            >
                <Link
                    href="/goals"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Save v-else class="size-4" aria-hidden="true" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Target' }}
                </button>
            </div>
        </form>
    </div>
</template>
