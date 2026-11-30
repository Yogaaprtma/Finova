<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, Eye, Loader2, Save } from '@lucide/vue';
import { computed } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';
import {
    ACCOUNT_CURRENCIES,
    getAccountTintStyle,
    getAccountTypeMeta,
} from '@/lib/accounts';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Rekening', href: '/accounts' },
            { title: 'Edit Rekening', href: '#' },
        ],
    },
});

const props = defineProps<{
    account: any;
    accountTypes: string[];
}>();

const typeOptions = computed(() => {
    const types = props.accountTypes?.length
        ? props.accountTypes
        : ['cash', 'bank', 'ewallet'];

    return types.map((type) => getAccountTypeMeta(type));
});

const form = useForm({
    name: props.account.name,
    type: props.account.type,
    currency: props.account.currency,
    description: props.account.description || '',
    is_active: Boolean(props.account.is_active),
});

const submit = () => {
    form.put(`/accounts/${props.account.id}`);
};
</script>

<template>
    <Head :title="`Edit ${account.name}`" />

    <div
        class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6 lg:gap-5 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    href="/accounts"
                    aria-label="Kembali ke daftar rekening"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-9"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-2xl font-semibold tracking-tight">
                        Edit Rekening
                    </h1>
                    <p class="mt-0.5 truncate text-sm text-muted-foreground">
                        Perbarui detail dan status aktif untuk
                        {{ account.name }}.
                    </p>
                </div>
            </div>

            <Link
                :href="`/accounts/${account.id}`"
                class="inline-flex h-10 shrink-0 items-center justify-center gap-1.5 rounded-lg border border-input bg-background px-3.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:h-9"
            >
                <Eye class="size-4" aria-hidden="true" />
                Lihat Detail
            </Link>
        </div>

        <!-- Form Card -->
        <form
            @submit.prevent="submit"
            class="divide-y rounded-xl border bg-card"
        >
            <!-- Section 1: Identity & Type -->
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-sm font-semibold text-foreground">
                        Identitas Rekening
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Pilih kategori rekening, nama tampilan, dan mata uang.
                    </p>
                </div>

                <!-- Account Type Selector -->
                <div>
                    <label
                        id="edit-account-type-label"
                        class="mb-2 block text-sm font-medium text-foreground"
                    >
                        Tipe Rekening
                    </label>
                    <div
                        role="radiogroup"
                        aria-labelledby="edit-account-type-label"
                        class="grid grid-cols-1 gap-2.5 sm:grid-cols-3"
                    >
                        <button
                            v-for="option in typeOptions"
                            :key="option.value"
                            type="button"
                            role="radio"
                            :aria-checked="form.type === option.value"
                            @click="form.type = option.value"
                            class="flex flex-col rounded-xl border p-3.5 text-left transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                            :class="
                                form.type === option.value
                                    ? 'border-primary bg-primary/[0.04] ring-1 ring-primary/20'
                                    : 'border-border bg-background hover:border-foreground/20 hover:bg-muted/40'
                            "
                        >
                            <div class="flex items-start justify-between gap-2">
                                <span
                                    class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                                    :style="getAccountTintStyle(option.tint)"
                                >
                                    <component
                                        :is="option.icon"
                                        class="size-4"
                                        aria-hidden="true"
                                    />
                                </span>
                                <span
                                    class="flex size-5 shrink-0 items-center justify-center rounded-full border transition-colors"
                                    :class="
                                        form.type === option.value
                                            ? 'border-primary bg-primary text-primary-foreground'
                                            : 'border-muted-foreground/30 bg-background'
                                    "
                                >
                                    <Check
                                        v-if="form.type === option.value"
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                </span>
                            </div>

                            <span
                                class="mt-3 text-sm font-medium text-foreground"
                            >
                                {{ option.label }}
                            </span>
                            <span
                                class="mt-0.5 text-xs leading-relaxed text-muted-foreground"
                            >
                                {{ option.description }}
                            </span>
                        </button>
                    </div>
                    <p
                        v-if="form.errors.type"
                        class="mt-1.5 text-xs text-destructive"
                    >
                        {{ form.errors.type }}
                    </p>
                </div>

                <!-- Account Name & Currency -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-12">
                    <div class="sm:col-span-7">
                        <label
                            for="edit-account-name"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Nama Rekening
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="edit-account-name"
                            v-model="form.name"
                            type="text"
                            required
                            autocomplete="off"
                            placeholder="Contoh: BCA Utama, Dompet Tunai, GoPay"
                            class="h-11 w-full rounded-lg border border-input bg-background px-3.5 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:h-10 sm:text-sm"
                        />
                        <p
                            v-if="form.errors.name"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="sm:col-span-5">
                        <label
                            for="edit-account-currency"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Mata Uang
                            <span class="text-destructive">*</span>
                        </label>
                        <select
                            id="edit-account-currency"
                            v-model="form.currency"
                            required
                            class="h-11 w-full rounded-lg border border-input bg-background px-3 text-base text-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:h-10 sm:text-sm"
                        >
                            <option
                                v-for="curr in ACCOUNT_CURRENCIES"
                                :key="curr.value"
                                :value="curr.value"
                            >
                                {{ curr.label }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.currency"
                            class="mt-1.5 text-xs text-destructive"
                        >
                            {{ form.errors.currency }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Read-only Current Balance Snapshot -->
            <div
                class="flex flex-col gap-2 bg-muted/30 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <div class="min-w-0">
                    <span class="text-xs font-medium text-muted-foreground">
                        Saldo Saat Ini
                    </span>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Dihitung otomatis dari transaksi sehingga tidak dapat
                        diubah langsung di halaman ini.
                    </p>
                </div>
                <MoneyDisplay
                    :amount="account.current_balance"
                    :currency="account.currency"
                    class="shrink-0 text-lg font-semibold tabular-nums"
                />
            </div>

            <!-- Section 2: Notes & Visibility -->
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-sm font-semibold text-foreground">
                        Catatan & Status
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Kelola catatan tambahan dan apakah rekening dihitung
                        dalam total saldo aktif.
                    </p>
                </div>

                <div>
                    <label
                        for="edit-account-description"
                        class="mb-1.5 flex items-center justify-between text-sm font-medium text-foreground"
                    >
                        <span>Deskripsi / Catatan</span>
                        <span class="text-xs font-normal text-muted-foreground">
                            Opsional
                        </span>
                    </label>
                    <textarea
                        id="edit-account-description"
                        v-model="form.description"
                        rows="3"
                        placeholder="Tambahkan tujuan rekening, cabang bank, atau catatan pengingat..."
                        class="w-full rounded-lg border border-input bg-background px-3.5 py-2.5 text-base text-foreground placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-primary/20 focus:outline-none sm:text-sm"
                    ></textarea>
                    <p
                        v-if="form.errors.description"
                        class="mt-1.5 text-xs text-destructive"
                    >
                        {{ form.errors.description }}
                    </p>
                </div>

                <!-- Active Switch -->
                <div
                    class="flex items-center justify-between gap-4 rounded-xl border bg-background p-4"
                >
                    <div class="min-w-0">
                        <label
                            id="active-account-label"
                            for="active-account-switch"
                            class="block cursor-pointer text-sm font-medium text-foreground"
                        >
                            Rekening Aktif
                        </label>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            Rekening aktif ditampilkan dalam pilihan transaksi
                            dan perhitungan total saldo bersih.
                        </p>
                    </div>
                    <button
                        id="active-account-switch"
                        type="button"
                        role="switch"
                        :aria-checked="form.is_active"
                        aria-labelledby="active-account-label"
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

            <!-- Actions Footer -->
            <div
                class="flex flex-col-reverse gap-2 bg-muted/20 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6"
            >
                <Link
                    :href="`/accounts/${account.id}`"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-input bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:h-10"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none disabled:pointer-events-none disabled:opacity-50 sm:h-10"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Save v-else class="size-4" aria-hidden="true" />
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</template>
