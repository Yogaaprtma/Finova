<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, Loader2, Save } from '@lucide/vue';
import { computed } from 'vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    ACCOUNT_CURRENCIES,
    getAccountTintStyle,
    getAccountTypeMeta,
} from '@/lib/accounts';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Rekening', href: '/accounts' },
            { title: 'Tambah Rekening', href: '/accounts/create' },
        ],
    },
});

const props = defineProps<{
    accountTypes: string[];
}>();

const typeOptions = computed(() => {
    const types = props.accountTypes?.length
        ? props.accountTypes
        : ['cash', 'bank', 'ewallet'];

    return types.map((type) => getAccountTypeMeta(type));
});

const form = useForm({
    name: '',
    type: 'cash',
    currency: 'IDR',
    initial_balance: 0,
    description: '',
});

const submit = () => {
    form.post('/accounts');
};
</script>

<template>
    <Head title="Tambah Rekening" />

    <div
        class="mx-auto flex h-full w-full max-w-3xl flex-1 flex-col gap-4 p-4 md:p-6 lg:gap-5 lg:p-8"
    >
        <!-- Header -->
        <div class="flex items-center gap-3">
            <Link
                href="/accounts"
                aria-label="Kembali ke daftar rekening"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none sm:size-9"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight">
                    Tambah Rekening
                </h1>
                <p class="mt-0.5 text-sm text-muted-foreground">
                    Tambahkan rekening bank, uang tunai, atau dompet digital
                    untuk memantau saldo.
                </p>
            </div>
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
                        Pilih jenis sumber dana dan beri nama untuk mengenali
                        rekening ini.
                    </p>
                </div>

                <!-- Account Type Selector -->
                <div>
                    <label
                        id="account-type-label"
                        class="mb-2 block text-sm font-medium text-foreground"
                    >
                        Tipe Rekening
                    </label>
                    <div
                        role="radiogroup"
                        aria-labelledby="account-type-label"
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
                            for="account-name"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Nama Rekening
                            <span class="text-destructive">*</span>
                        </label>
                        <input
                            id="account-name"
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
                            for="account-currency"
                            class="mb-1.5 block text-sm font-medium text-foreground"
                        >
                            Mata Uang
                            <span class="text-destructive">*</span>
                        </label>
                        <select
                            id="account-currency"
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

            <!-- Section 2: Balance & Notes -->
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-sm font-semibold text-foreground">
                        Saldo Awal & Catatan
                    </h2>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Tentukan nominal saldo awal saat rekening ini dibuat.
                    </p>
                </div>

                <div>
                    <label
                        for="initial-balance"
                        class="mb-1.5 block text-sm font-medium text-foreground"
                    >
                        Saldo Awal
                        <span class="text-destructive">*</span>
                    </label>
                    <MoneyInput
                        id="initial-balance"
                        v-model="form.initial_balance"
                        :currency="form.currency"
                        placeholder="0"
                        required
                    />
                    <p class="mt-1.5 text-xs text-muted-foreground">
                        Jika tidak nol, entri penyesuaian saldo awal otomatis
                        dicatat ke riwayat transaksi.
                    </p>
                    <p
                        v-if="form.errors.initial_balance"
                        class="mt-1.5 text-xs text-destructive"
                    >
                        {{ form.errors.initial_balance }}
                    </p>
                </div>

                <div>
                    <label
                        for="account-description"
                        class="mb-1.5 flex items-center justify-between text-sm font-medium text-foreground"
                    >
                        <span>Deskripsi / Catatan</span>
                        <span class="text-xs font-normal text-muted-foreground">
                            Opsional
                        </span>
                    </label>
                    <textarea
                        id="account-description"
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
            </div>

            <!-- Actions Footer -->
            <div
                class="flex flex-col-reverse gap-2 bg-muted/20 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <span class="text-xs text-muted-foreground">
                    Kolom bertanda
                    <span class="text-destructive">*</span> wajib diisi.
                </span>
                <div
                    class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center"
                >
                    <Link
                        href="/accounts"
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
                        Simpan Rekening
                    </button>
                </div>
            </div>
        </form>
    </div>
</template>
