<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowDownRight,
    ArrowLeft,
    ArrowUpRight,
    Calendar,
    Loader2,
    Save,
} from '@lucide/vue';
import { computed } from 'vue';
import CategoryPicker from '@/components/CategoryPicker.vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    formatAccountOptionLabel,
    formatRecurringDate,
    formatRecurringSchedule,
    FREQUENCY_OPTIONS,
    WEEKDAY_OPTIONS,
} from '@/lib/recurring';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Transaksi Berulang', href: '/recurring-transactions' },
            { title: 'Edit Jadwal', href: '#' },
        ],
    },
});

const props = defineProps<{
    recurring: {
        id: string;
        name: string;
        type: 'income' | 'expense';
        amount: number;
        currency: string;
        account_id: string;
        category_id: string | null;
        description: string;
        frequency: string;
        day_of_month: number | null;
        day_of_week: number | null;
        start_date: string;
        end_date: string | null;
        is_active: boolean;
        auto_confirm: boolean;
    };
    accounts: Array<{
        id: string;
        name: string;
        type?: string;
        current_balance?: number;
    }>;
    categories: Array<{
        id: string;
        name: string;
        type: string;
        icon?: string;
        color?: string;
    }>;
}>();

const form = useForm({
    name: props.recurring.name,
    type: props.recurring.type,
    amount: props.recurring.amount as number | null,
    currency: props.recurring.currency || 'IDR',
    account_id: props.recurring.account_id,
    category_id: props.recurring.category_id || '',
    description: props.recurring.description || '',
    frequency: props.recurring.frequency,
    day_of_month: props.recurring.day_of_month || 25,
    day_of_week:
        props.recurring.day_of_week !== null ? props.recurring.day_of_week : 1,
    start_date: props.recurring.start_date,
    end_date: props.recurring.end_date || '',
    is_active: Boolean(props.recurring.is_active),
    auto_confirm: Boolean(props.recurring.auto_confirm),
});

const onTypeChange = (newType: 'income' | 'expense') => {
    if (form.type !== newType) {
        form.type = newType;
        form.category_id = '';
    }
};

const scheduleSummary = computed(() =>
    formatRecurringSchedule(
        form.frequency,
        form.frequency === 'monthly' ? form.day_of_month : null,
        form.frequency === 'weekly' ? form.day_of_week : null,
    ),
);

const submit = () => {
    form.transform((data) => ({
        ...data,
        category_id: data.category_id || null,
        description: data.description.trim() || data.name.trim(),
        day_of_month:
            data.frequency === 'monthly'
                ? Number(data.day_of_month) || 1
                : null,
        day_of_week:
            data.frequency === 'weekly' ? Number(data.day_of_week) : null,
        end_date: data.end_date || null,
    })).put(`/recurring-transactions/${props.recurring.id}`);
};
</script>

<template>
    <Head :title="`Edit ${recurring.name}`" />

    <div
        class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6 lg:gap-5 lg:p-8"
    >
        <!-- Header -->
        <div class="flex items-start gap-3">
            <Link
                href="/recurring-transactions"
                aria-label="Kembali ke daftar transaksi berulang"
                class="mt-0.5 inline-flex size-11 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-9"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Edit Transaksi Berulang
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Perbarui nominal, frekuensi, rekening, atau status aktif
                    untuk {{ recurring.name }}.
                </p>
            </div>
        </div>

        <!-- Form Card -->
        <form
            @submit.prevent="submit"
            class="divide-y rounded-xl border bg-card"
        >
            <!-- Section 1: Jenis, Nama & Nominal -->
            <div class="space-y-5 p-5 sm:p-6">
                <fieldset>
                    <legend class="mb-2 text-sm font-medium text-foreground">
                        Jenis Transaksi Rutin
                    </legend>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label
                            class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border border-border bg-background px-3 py-2.5 transition-colors hover:bg-accent/50 has-[:checked]:border-rose-500/60 has-[:checked]:bg-rose-500/[0.05] has-[:checked]:ring-1 has-[:checked]:ring-rose-500/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring/40"
                        >
                            <input
                                type="radio"
                                name="edit_recurring_type"
                                value="expense"
                                :checked="form.type === 'expense'"
                                class="sr-only"
                                @change="onTypeChange('expense')"
                            />
                            <ArrowDownRight
                                class="size-4 text-rose-600 dark:text-rose-400"
                                aria-hidden="true"
                            />
                            <span class="text-sm font-semibold text-foreground">
                                Pengeluaran Rutin
                            </span>
                        </label>

                        <label
                            class="flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-xl border border-border bg-background px-3 py-2.5 transition-colors hover:bg-accent/50 has-[:checked]:border-emerald-500/60 has-[:checked]:bg-emerald-500/[0.05] has-[:checked]:ring-1 has-[:checked]:ring-emerald-500/50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring/40"
                        >
                            <input
                                type="radio"
                                name="edit_recurring_type"
                                value="income"
                                :checked="form.type === 'income'"
                                class="sr-only"
                                @change="onTypeChange('income')"
                            />
                            <ArrowUpRight
                                class="size-4 text-emerald-600 dark:text-emerald-400"
                                aria-hidden="true"
                            />
                            <span class="text-sm font-semibold text-foreground">
                                Pemasukan Rutin
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div>
                    <label
                        for="edit-recurring-amount"
                        class="mb-2 block text-center text-xs font-medium tracking-wider text-muted-foreground uppercase"
                    >
                        Nominal Transaksi
                    </label>
                    <MoneyInput
                        id="edit-recurring-amount"
                        v-model="form.amount"
                        size="lg"
                        required
                    />
                    <p
                        v-if="form.errors.amount"
                        class="mt-1.5 text-center text-xs text-destructive"
                    >
                        {{ form.errors.amount }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="budget-field-group">
                        <label
                            for="edit-recurring-name"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Nama Jadwal
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="edit-recurring-name"
                            v-model="form.name"
                            type="text"
                            required
                            maxlength="100"
                            :aria-invalid="Boolean(form.errors.name)"
                            :aria-describedby="
                                form.errors.name
                                    ? 'edit-recurring-name-error'
                                    : undefined
                            "
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.name"
                            id="edit-recurring-name-error"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div>
                        <label
                            for="edit-recurring-account"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            {{
                                form.type === 'income'
                                    ? 'Rekening Tujuan'
                                    : 'Rekening Sumber'
                            }}
                            <span class="text-destructive">*</span>
                        </label>
                        <select
                            id="edit-recurring-account"
                            v-model="form.account_id"
                            required
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        >
                            <option value="" disabled>Pilih rekening</option>
                            <option
                                v-for="acc in accounts"
                                :key="acc.id"
                                :value="acc.id"
                            >
                                {{ formatAccountOptionLabel(acc) }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.account_id"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.account_id }}
                        </p>
                    </div>
                </div>

                <div>
                    <label
                        for="edit-recurring-description"
                        class="mb-1.5 flex items-center justify-between text-sm font-medium text-foreground"
                    >
                        <span>Keterangan Transaksi</span>
                        <span class="text-xs font-normal text-muted-foreground">
                            Opsional
                        </span>
                    </label>
                    <input
                        id="edit-recurring-description"
                        v-model="form.description"
                        type="text"
                        maxlength="255"
                        placeholder="Keterangan singkat saat transaksi dibuat"
                        class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                    />
                    <p
                        v-if="form.errors.description"
                        class="mt-1.5 text-xs text-destructive"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>

                <!-- Category Picker -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-medium text-foreground">
                            Kategori
                            <span
                                class="ml-1 text-xs font-normal text-muted-foreground"
                            >
                                (Opsional)
                            </span>
                        </span>
                        <Link
                            href="/categories"
                            class="text-xs font-medium text-muted-foreground transition-colors hover:text-primary"
                        >
                            Kelola kategori
                        </Link>
                    </div>
                    <CategoryPicker
                        v-model="form.category_id"
                        :categories="categories"
                        :type="form.type"
                    />
                    <p
                        v-if="form.errors.category_id"
                        class="text-xs text-destructive"
                    >
                        {{ form.errors.category_id }}
                    </p>
                </div>
            </div>

            <!-- Section 2: Jadwal Pengulangan & Status -->
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-sm font-semibold text-foreground">
                        Jadwal Pengulangan &amp; Status
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Sesuaikan frekuensi pencatatan dan pengaturan otomasi.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label
                            for="edit-recurring-frequency"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Frekuensi
                            <span class="text-destructive">*</span>
                        </label>
                        <select
                            id="edit-recurring-frequency"
                            v-model="form.frequency"
                            required
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        >
                            <option
                                v-for="opt in FREQUENCY_OPTIONS"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }} ({{ opt.description }})
                            </option>
                        </select>
                        <p
                            v-if="form.errors.frequency"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.frequency }}
                        </p>
                    </div>

                    <div
                        v-if="form.frequency === 'monthly'"
                        class="budget-field-group"
                    >
                        <label
                            for="edit-recurring-dom"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Tanggal Eksekusi (1–28)
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="edit-recurring-dom"
                            v-model.number="form.day_of_month"
                            type="number"
                            inputmode="numeric"
                            min="1"
                            max="28"
                            required
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground tabular-nums focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.day_of_month"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.day_of_month }}
                        </p>
                    </div>

                    <div v-if="form.frequency === 'weekly'">
                        <label
                            for="edit-recurring-dow"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Hari Eksekusi
                        </label>
                        <select
                            id="edit-recurring-dow"
                            v-model.number="form.day_of_week"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        >
                            <option
                                v-for="day in WEEKDAY_OPTIONS"
                                :key="day.value"
                                :value="day.value"
                            >
                                {{ day.label }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.day_of_week"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ form.errors.day_of_week }}
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="budget-field-group">
                        <label
                            for="edit-recurring-start"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Mulai Berlaku
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="edit-recurring-start"
                            v-model="form.start_date"
                            type="date"
                            required
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.start_date"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.start_date }}
                        </p>
                    </div>

                    <div class="budget-field-group">
                        <label
                            for="edit-recurring-end"
                            class="mb-1.5 flex items-center justify-between text-sm font-medium text-foreground"
                        >
                            <span>Berakhir Pada</span>
                            <span
                                class="text-xs font-normal text-muted-foreground"
                            >
                                Opsional
                            </span>
                        </label>
                        <input
                            id="edit-recurring-end"
                            v-model="form.end_date"
                            type="date"
                            :min="form.start_date || undefined"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.end_date"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.end_date }}
                        </p>
                    </div>
                </div>

                <!-- Live Schedule Preview -->
                <div
                    class="flex items-start gap-3 rounded-xl border bg-background p-3.5 text-xs"
                >
                    <Calendar
                        class="mt-0.5 size-4 shrink-0 text-primary"
                        aria-hidden="true"
                    />
                    <p
                        class="leading-relaxed text-pretty text-muted-foreground"
                    >
                        <strong class="font-semibold text-foreground">
                            {{
                                form.type === 'income'
                                    ? 'Pemasukan'
                                    : 'Pengeluaran'
                            }}
                        </strong>
                        sebesar
                        <strong
                            class="font-semibold text-foreground tabular-nums"
                        >
                            <MoneyDisplay :amount="form.amount || 0" />
                        </strong>
                        akan dijadwalkan
                        <strong class="font-semibold text-foreground">
                            {{ scheduleSummary.toLowerCase() }}
                        </strong>
                        mulai
                        <strong class="font-semibold text-foreground">
                            {{ formatRecurringDate(form.start_date) }} </strong
                        ><template v-if="form.end_date">
                            hingga
                            <strong class="font-semibold text-foreground">
                                {{ formatRecurringDate(form.end_date) }}
                            </strong></template
                        >.
                    </p>
                </div>

                <!-- Switches -->
                <div class="space-y-3">
                    <div
                        class="flex items-center justify-between gap-4 rounded-xl border bg-background p-4"
                    >
                        <div class="min-w-0">
                            <label
                                id="auto-confirm-edit-label"
                                for="auto-confirm-edit-switch"
                                class="block cursor-pointer text-sm font-medium text-foreground"
                            >
                                Konfirmasi Otomatis
                            </label>
                            <p
                                class="mt-0.5 text-xs text-pretty text-muted-foreground"
                            >
                                Langsung mencatat dan memperbarui saldo rekening
                                tanpa konfirmasi manual.
                            </p>
                        </div>
                        <button
                            id="auto-confirm-edit-switch"
                            type="button"
                            role="switch"
                            :aria-checked="form.auto_confirm"
                            aria-labelledby="auto-confirm-edit-label"
                            @click="form.auto_confirm = !form.auto_confirm"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none"
                            :class="
                                form.auto_confirm
                                    ? 'bg-primary'
                                    : 'bg-muted-foreground/30'
                            "
                        >
                            <span
                                class="pointer-events-none inline-block size-5 rounded-full bg-background shadow-xs transition-transform"
                                :class="
                                    form.auto_confirm
                                        ? 'translate-x-5'
                                        : 'translate-x-0'
                                "
                            ></span>
                        </button>
                    </div>

                    <div
                        class="flex items-center justify-between gap-4 rounded-xl border bg-background p-4"
                    >
                        <div class="min-w-0">
                            <label
                                id="is-active-edit-label"
                                for="is-active-edit-switch"
                                class="block cursor-pointer text-sm font-medium text-foreground"
                            >
                                Jadwal Aktif
                            </label>
                            <p
                                class="mt-0.5 text-xs text-pretty text-muted-foreground"
                            >
                                Nonaktifkan jika ingin menjeda jadwal ini untuk
                                sementara waktu.
                            </p>
                        </div>
                        <button
                            id="is-active-edit-switch"
                            type="button"
                            role="switch"
                            :aria-checked="form.is_active"
                            aria-labelledby="is-active-edit-label"
                            @click="form.is_active = !form.is_active"
                            class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none"
                            :class="
                                form.is_active
                                    ? 'bg-primary'
                                    : 'bg-muted-foreground/30'
                            "
                        >
                            <span
                                class="pointer-events-none inline-block size-5 rounded-full bg-background shadow-xs transition-transform"
                                :class="
                                    form.is_active
                                        ? 'translate-x-5'
                                        : 'translate-x-0'
                                "
                            ></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Footer Actions -->
            <div
                class="flex flex-col-reverse gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6"
            >
                <Link
                    href="/recurring-transactions"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:min-h-10"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing || !form.name || !form.amount"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:ring-offset-2 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 sm:min-h-10"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Save v-else class="size-4" aria-hidden="true" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Perubahan' }}
                </button>
            </div>
        </form>
    </div>
</template>
