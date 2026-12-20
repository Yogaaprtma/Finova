<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    Download,
    FileSpreadsheet,
    Loader2,
    RefreshCw,
    Upload,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Transaksi', href: '/transactions' },
            { title: 'Impor Mutasi CSV', href: '/transactions/import' },
        ],
    },
});

interface ImportAccount {
    id: string;
    name: string;
    type: string;
    current_balance: number;
}

interface ImportCategory {
    id: string;
    name: string;
    type: string;
}

interface PreviewRow {
    row_number: number;
    date: string;
    type: 'income' | 'expense';
    description: string;
    amount: number;
    category_id: string | null;
    category_raw: string;
    notes: string | null;
    is_duplicate: boolean;
    selected: boolean;
}

interface PreviewSummary {
    total_rows: number;
    valid_rows: number;
    ready_rows: number;
    duplicate_rows: number;
    skipped_rows: number;
    total_income: number;
    total_expense: number;
}

const props = defineProps<{
    accounts: ImportAccount[];
    categories: ImportCategory[];
}>();

const selectedAccountId = ref<string>(props.accounts[0]?.id ?? '');
const isDragging = ref(false);
const isParsing = ref(false);
const isCommitting = ref(false);
const parseError = ref<string | null>(null);
const fileName = ref<string>('');
const detectedDelimiter = ref<string>(',');
const truncated = ref(false);
const previewRows = ref<PreviewRow[]>([]);
const previewSummary = ref<PreviewSummary | null>(null);
const rowFilter = ref<'all' | 'ready' | 'duplicate'>('all');
const fileInputRef = ref<HTMLInputElement | null>(null);

const step = computed(() => (previewRows.value.length > 0 ? 2 : 1));

const filteredRows = computed(() => {
    if (rowFilter.value === 'ready') {
        return previewRows.value.filter((r) => !r.is_duplicate);
    }

    if (rowFilter.value === 'duplicate') {
        return previewRows.value.filter((r) => r.is_duplicate);
    }

    return previewRows.value;
});

const selectedRows = computed(() =>
    previewRows.value.filter((r) => r.selected),
);

const selectedTotals = computed(() => {
    let income = 0;
    let expense = 0;

    for (const row of selectedRows.value) {
        if (row.type === 'income') {
            income += row.amount;
        } else {
            expense += row.amount;
        }
    }

    return { income, expense };
});

const categoriesForType = (type: 'income' | 'expense') =>
    props.categories.filter((c) => c.type === type);

const getCsrfHeaders = (): Record<string, string> => {
    const headers: Record<string, string> = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

    const metaToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    if (metaToken) {
        headers['X-CSRF-TOKEN'] = metaToken;
    }

    const xsrfCookie = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];

    if (xsrfCookie) {
        headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrfCookie);
    }

    return headers;
};

const uploadFileForPreview = async (file: File) => {
    parseError.value = null;
    isParsing.value = true;
    fileName.value = file.name;

    try {
        const formData = new FormData();
        formData.append('file', file);

        const res = await fetch('/transactions/import/preview', {
            method: 'POST',
            headers: getCsrfHeaders(),
            credentials: 'same-origin',
            body: formData,
        });

        const data = await res.json();

        if (!res.ok) {
            parseError.value =
                data?.message ||
                data?.errors?.file?.[0] ||
                'Berkas CSV tidak dapat diproses.';
            previewRows.value = [];
            previewSummary.value = null;

            return;
        }

        previewRows.value = Array.isArray(data.rows) ? data.rows : [];
        previewSummary.value = data.summary ?? null;
        detectedDelimiter.value = data.delimiter ?? ',';
        truncated.value = Boolean(data.truncated);
        rowFilter.value = 'all';

        if (previewRows.value.length === 0) {
            parseError.value =
                'Tidak ditemukan baris transaksi yang valid pada berkas CSV ini.';
        }
    } catch {
        parseError.value =
            'Terjadi kesalahan jaringan saat membaca berkas CSV.';
    } finally {
        isParsing.value = false;
    }
};

const handleFileChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];

    if (file) {
        uploadFileForPreview(file);
    }

    input.value = '';
};

const handleDrop = (event: DragEvent) => {
    isDragging.value = false;
    const file = event.dataTransfer?.files?.[0];

    if (file) {
        uploadFileForPreview(file);
    }
};

const toggleRowType = (row: PreviewRow) => {
    row.type = row.type === 'income' ? 'expense' : 'income';
    row.category_id = null;
};

const selectAllNonDuplicates = () => {
    for (const row of previewRows.value) {
        row.selected = !row.is_duplicate;
    }
};

const clearSelection = () => {
    for (const row of previewRows.value) {
        row.selected = false;
    }
};

const resetUpload = () => {
    previewRows.value = [];
    previewSummary.value = null;
    parseError.value = null;
    fileName.value = '';
};

const commitImport = () => {
    if (!selectedAccountId.value || selectedRows.value.length === 0) {
        return;
    }

    isCommitting.value = true;
    router.post(
        '/transactions/import/commit',
        {
            account_id: selectedAccountId.value,
            rows: selectedRows.value.map((r) => ({
                date: r.date,
                type: r.type,
                description: r.description,
                amount: r.amount,
                category_id: r.category_id || null,
                notes: r.notes || null,
            })),
        },
        {
            onFinish: () => {
                isCommitting.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Impor Mutasi CSV" />

    <div
        class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-5 p-4 pb-24 md:p-6 md:pb-8 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="flex items-start gap-3">
                <Link
                    href="/transactions"
                    aria-label="Kembali ke daftar transaksi"
                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                >
                    <ArrowLeft class="size-4" aria-hidden="true" />
                </Link>
                <div class="min-w-0">
                    <h1
                        class="text-2xl font-semibold tracking-tight text-balance"
                    >
                        Impor Mutasi CSV
                    </h1>
                    <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                        Unggah mutasi bank atau catatan CSV sekaligus dengan
                        deteksi duplikat dan pencocokan kategori otomatis.
                    </p>
                </div>
            </div>

            <a
                href="/transactions/import/template"
                class="inline-flex min-h-10 shrink-0 items-center justify-center gap-1.5 rounded-lg border bg-card px-3.5 py-2 text-sm font-medium text-foreground transition-colors hover:bg-accent"
            >
                <Download class="size-4" aria-hidden="true" />
                Unduh Template CSV
            </a>
        </div>

        <!-- Stepper -->
        <ol
            aria-label="Langkah impor"
            class="grid grid-cols-2 divide-x overflow-hidden rounded-xl border bg-card text-xs sm:text-sm"
        >
            <li
                class="flex items-center gap-2.5 px-4 py-3"
                :class="
                    step === 1
                        ? 'bg-primary/5 font-semibold text-foreground'
                        : 'text-muted-foreground'
                "
            >
                <span
                    class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                    :class="
                        step >= 1
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    1
                </span>
                <span>Pilih Rekening &amp; Unggah CSV</span>
            </li>
            <li
                class="flex items-center gap-2.5 px-4 py-3"
                :class="
                    step === 2
                        ? 'bg-primary/5 font-semibold text-foreground'
                        : 'text-muted-foreground'
                "
            >
                <span
                    class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                    :class="
                        step === 2
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    2
                </span>
                <span>Tinjau Baris &amp; Konfirmasi Impor</span>
            </li>
        </ol>

        <!-- No Account Warning -->
        <div
            v-if="accounts.length === 0"
            class="flex flex-col items-start justify-between gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 sm:flex-row sm:items-center"
        >
            <div class="flex items-start gap-2.5 text-sm">
                <AlertTriangle
                    class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-400"
                    aria-hidden="true"
                />
                <p class="text-foreground">
                    Anda belum memiliki rekening aktif. Buat minimal satu
                    rekening terlebih dahulu agar transaksi impor dapat
                    disimpan.
                </p>
            </div>
            <Link
                href="/accounts/create"
                class="inline-flex min-h-10 shrink-0 items-center rounded-lg bg-primary px-3.5 py-1.5 text-xs font-medium text-primary-foreground hover:bg-primary/90"
            >
                Buat Rekening
            </Link>
        </div>

        <!-- Step 1: Account + Dropzone -->
        <section
            v-if="step === 1"
            class="finova-panel-in space-y-5 rounded-xl border bg-card p-5 sm:p-6"
        >
            <div class="max-w-md space-y-1.5">
                <label
                    for="import-account"
                    class="text-sm font-medium text-foreground"
                >
                    Rekening Tujuan Impor
                </label>
                <select
                    id="import-account"
                    v-model="selectedAccountId"
                    :disabled="accounts.length === 0"
                    class="flex min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base sm:min-h-10 sm:text-sm"
                >
                    <option
                        v-for="acc in accounts"
                        :key="acc.id"
                        :value="acc.id"
                    >
                        {{ acc.name }}
                    </option>
                </select>
                <p class="text-xs text-muted-foreground">
                    Seluruh transaksi yang dikonfirmasi akan masuk ke rekening
                    ini dan otomatis memperbarui saldo.
                </p>
            </div>

            <!-- File Dropzone -->
            <div
                class="relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed px-6 py-12 text-center transition-colors"
                :class="
                    isDragging
                        ? 'border-primary bg-primary/5'
                        : 'border-border hover:border-foreground/30'
                "
                @dragover.prevent="isDragging = true"
                @dragleave.prevent="isDragging = false"
                @drop.prevent="handleDrop"
            >
                <input
                    ref="fileInputRef"
                    type="file"
                    accept=".csv,text/csv,.txt"
                    class="sr-only"
                    @change="handleFileChange"
                />

                <div
                    class="flex size-12 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                >
                    <Loader2
                        v-if="isParsing"
                        class="size-6 animate-spin text-primary"
                        aria-hidden="true"
                    />
                    <FileSpreadsheet v-else class="size-6" aria-hidden="true" />
                </div>

                <h2 class="mt-4 text-base font-semibold text-foreground">
                    {{
                        isParsing
                            ? `Membaca ${fileName}...`
                            : 'Tarik berkas CSV ke sini atau pilih dari perangkat'
                    }}
                </h2>
                <p class="mt-1 max-w-md text-xs text-muted-foreground">
                    Mendukung pemisah koma (<code>,</code>) maupun titik koma
                    (<code>;</code>), format nominal Rupiah, dan kolom
                    Debit/Kredit bank. Maksimal 500 baris (2 MB).
                </p>

                <button
                    type="button"
                    :disabled="isParsing || accounts.length === 0"
                    class="finova-pressable mt-5 inline-flex min-h-11 items-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10"
                    @click="fileInputRef?.click()"
                >
                    <Upload class="size-4" aria-hidden="true" />
                    Pilih Berkas CSV
                </button>
            </div>

            <p
                v-if="parseError"
                role="alert"
                class="flex items-start gap-2 rounded-lg border border-destructive/30 bg-destructive/10 px-3.5 py-2.5 text-sm text-destructive"
            >
                <AlertTriangle
                    class="mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />
                <span>{{ parseError }}</span>
            </p>
        </section>

        <!-- Step 2: Review & Commit Table -->
        <section v-else class="finova-panel-in space-y-4">
            <!-- Summary Strip -->
            <div
                class="grid grid-cols-2 divide-y overflow-hidden rounded-xl border bg-card sm:grid-cols-4 sm:divide-x sm:divide-y-0"
            >
                <div class="p-4">
                    <p class="text-xs text-muted-foreground">Dipilih Diimpor</p>
                    <p class="mt-1 text-lg font-semibold tabular-nums">
                        {{ selectedRows.length }}
                        <span class="text-xs font-normal text-muted-foreground">
                            / {{ previewRows.length }} baris
                        </span>
                    </p>
                </div>
                <div class="border-l p-4 sm:border-l-0">
                    <p class="text-xs text-muted-foreground">
                        Terdeteksi Duplikat
                    </p>
                    <p
                        class="mt-1 text-lg font-semibold tabular-nums"
                        :class="
                            (previewSummary?.duplicate_rows ?? 0) > 0
                                ? 'text-amber-600 dark:text-amber-400'
                                : 'text-foreground'
                        "
                    >
                        {{ previewSummary?.duplicate_rows ?? 0 }} baris
                    </p>
                </div>
                <div class="p-4">
                    <p class="text-xs text-muted-foreground">
                        Total Pemasukan Terpilih
                    </p>
                    <p
                        class="mt-1 text-base font-semibold whitespace-nowrap text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                    >
                        +<MoneyDisplay
                            :amount="selectedTotals.income"
                            disable-mask
                        />
                    </p>
                </div>
                <div class="border-l p-4 sm:border-l-0">
                    <p class="text-xs text-muted-foreground">
                        Total Pengeluaran Terpilih
                    </p>
                    <p
                        class="mt-1 text-base font-semibold whitespace-nowrap tabular-nums sm:text-lg"
                    >
                        -<MoneyDisplay
                            :amount="selectedTotals.expense"
                            disable-mask
                        />
                    </p>
                </div>
            </div>

            <div
                v-if="truncated"
                class="rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-2.5 text-xs text-amber-800 dark:text-amber-300"
            >
                Berkas Anda memiliki lebih dari 500 baris. Hanya 500 baris
                pertama yang ditampilkan pada sesi impor ini.
            </div>

            <!-- Controls Bar -->
            <div
                class="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-medium text-muted-foreground">
                        Berkas:
                        <strong class="text-foreground">{{ fileName }}</strong>
                        (pemisah
                        <code>{{
                            detectedDelimiter === '\t'
                                ? 'TAB'
                                : detectedDelimiter
                        }}</code
                        >)
                    </span>
                    <div class="flex items-center gap-1">
                        <button
                            v-for="tab in [
                                { id: 'all', label: 'Semua' },
                                { id: 'ready', label: 'Baru' },
                                { id: 'duplicate', label: 'Duplikat' },
                            ] as const"
                            :key="tab.id"
                            type="button"
                            class="rounded-md px-2.5 py-1 text-xs font-medium transition-colors"
                            :class="
                                rowFilter === tab.id
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground hover:text-foreground'
                            "
                            @click="rowFilter = tab.id"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-model="selectedAccountId"
                        aria-label="Rekening tujuan impor"
                        class="min-h-9 rounded-lg border border-input bg-background px-2.5 text-xs font-medium"
                    >
                        <option
                            v-for="acc in accounts"
                            :key="acc.id"
                            :value="acc.id"
                        >
                            Rekening: {{ acc.name }}
                        </option>
                    </select>
                    <button
                        type="button"
                        class="rounded-lg border px-2.5 py-1.5 text-xs font-medium text-foreground hover:bg-accent"
                        @click="selectAllNonDuplicates"
                    >
                        Pilih Non-Duplikat
                    </button>
                    <button
                        type="button"
                        class="rounded-lg border px-2.5 py-1.5 text-xs font-medium text-muted-foreground hover:bg-accent hover:text-foreground"
                        @click="clearSelection"
                    >
                        Hapus Pilihan
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 text-xs font-medium text-muted-foreground hover:bg-accent hover:text-foreground"
                        @click="resetUpload"
                    >
                        <RefreshCw class="size-3.5" aria-hidden="true" />
                        Ganti File
                    </button>
                </div>
            </div>

            <!-- Responsive Preview List (Mobile Cards + Desktop Table) -->
            <div class="overflow-hidden rounded-xl border bg-card">
                <!-- Mobile Card Layout (< md) -->
                <div class="divide-y md:hidden">
                    <div
                        v-for="row in filteredRows"
                        :key="`mobile-${row.row_number}-${row.date}-${row.description}`"
                        class="space-y-3 p-4 transition-opacity"
                        :class="{ 'opacity-60': !row.selected }"
                    >
                        <!-- Row 1: Checkbox + Description + Amount -->
                        <div class="flex items-start gap-3">
                            <input
                                v-model="row.selected"
                                type="checkbox"
                                class="finova-checkbox mt-0.5 shrink-0"
                                :aria-label="`Pilih baris ${row.row_number}: ${row.description}`"
                            />
                            <div class="min-w-0 flex-1">
                                <div
                                    class="flex items-start justify-between gap-2"
                                >
                                    <p
                                        class="text-sm leading-snug font-medium break-words text-foreground"
                                    >
                                        {{ row.description }}
                                    </p>
                                    <span
                                        class="shrink-0 text-sm font-semibold whitespace-nowrap tabular-nums"
                                        :class="
                                            row.type === 'income'
                                                ? 'text-emerald-600 dark:text-emerald-400'
                                                : 'text-foreground'
                                        "
                                    >
                                        {{ row.type === 'income' ? '+' : '-'
                                        }}<MoneyDisplay
                                            :amount="row.amount"
                                            disable-mask
                                        />
                                    </span>
                                </div>

                                <div
                                    class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground"
                                >
                                    <span class="tabular-nums">{{
                                        row.date
                                    }}</span>
                                    <span
                                        v-if="row.is_duplicate"
                                        class="inline-flex items-center rounded-md border border-amber-500/30 bg-amber-500/10 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 dark:text-amber-400"
                                    >
                                        Duplikat
                                    </span>
                                </div>

                                <p
                                    v-if="row.notes"
                                    class="mt-1 text-xs break-words text-muted-foreground"
                                >
                                    {{ row.notes }}
                                </p>
                            </div>
                        </div>

                        <!-- Row 2: Type Toggle + Category Select -->
                        <div class="flex items-center gap-2 pl-7">
                            <button
                                type="button"
                                class="inline-flex min-h-9 shrink-0 items-center rounded-lg border px-2.5 py-1 text-xs font-medium whitespace-nowrap transition-colors"
                                :class="
                                    row.type === 'income'
                                        ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                        : 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-400'
                                "
                                title="Ketuk untuk mengubah jenis transaksi"
                                @click="toggleRowType(row)"
                            >
                                {{
                                    row.type === 'income'
                                        ? 'Pemasukan'
                                        : 'Pengeluaran'
                                }}
                            </button>

                            <select
                                v-model="row.category_id"
                                aria-label="Kategori transaksi"
                                class="min-h-9 min-w-0 flex-1 rounded-lg border border-input bg-background px-2.5 text-xs"
                            >
                                <option :value="null">Tanpa kategori</option>
                                <option
                                    v-for="cat in categoriesForType(row.type)"
                                    :key="cat.id"
                                    :value="cat.id"
                                >
                                    {{ cat.name }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div
                        v-if="filteredRows.length === 0"
                        class="px-4 py-8 text-center text-sm text-muted-foreground"
                    >
                        Tidak ada baris pada filter ini.
                    </div>
                </div>

                <!-- Desktop Table Layout (>= md) -->
                <div class="hidden overflow-x-auto md:block" tabindex="0">
                    <table class="w-full border-collapse text-sm">
                        <thead
                            class="border-b bg-muted/40 text-xs text-muted-foreground"
                        >
                            <tr>
                                <th
                                    class="w-12 px-4 py-3 text-center font-medium"
                                >
                                    Pilih
                                </th>
                                <th class="px-4 py-3 text-left font-medium">
                                    Tanggal
                                </th>
                                <th class="px-4 py-3 text-left font-medium">
                                    Deskripsi
                                </th>
                                <th class="px-4 py-3 text-left font-medium">
                                    Jenis
                                </th>
                                <th class="px-4 py-3 text-left font-medium">
                                    Kategori
                                </th>
                                <th class="px-4 py-3 text-right font-medium">
                                    Nominal
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="row in filteredRows"
                                :key="`${row.row_number}-${row.date}-${row.description}`"
                                class="transition-colors hover:bg-muted/20"
                                :class="{
                                    'opacity-60': !row.selected,
                                }"
                            >
                                <td class="px-4 py-3 text-center">
                                    <input
                                        v-model="row.selected"
                                        type="checkbox"
                                        class="finova-checkbox"
                                        :aria-label="`Pilih baris ${row.row_number}: ${row.description}`"
                                    />
                                </td>
                                <td
                                    class="px-4 py-3 whitespace-nowrap text-muted-foreground tabular-nums"
                                >
                                    {{ row.date }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="max-w-[260px] truncate font-medium text-foreground"
                                        >
                                            {{ row.description }}
                                        </span>
                                        <span
                                            v-if="row.is_duplicate"
                                            class="inline-flex shrink-0 items-center rounded-md border border-amber-500/30 bg-amber-500/10 px-1.5 py-0.5 text-[10px] font-medium text-amber-700 dark:text-amber-400"
                                        >
                                            Duplikat
                                        </span>
                                    </div>
                                    <p
                                        v-if="row.notes"
                                        class="max-w-[260px] truncate text-xs text-muted-foreground"
                                    >
                                        {{ row.notes }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <button
                                        type="button"
                                        class="inline-flex items-center rounded-md border px-2 py-1 text-xs font-medium transition-colors"
                                        :class="
                                            row.type === 'income'
                                                ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'
                                                : 'border-rose-500/30 bg-rose-500/10 text-rose-700 dark:text-rose-400'
                                        "
                                        title="Klik untuk mengubah jenis transaksi"
                                        @click="toggleRowType(row)"
                                    >
                                        {{
                                            row.type === 'income'
                                                ? 'Pemasukan'
                                                : 'Pengeluaran'
                                        }}
                                    </button>
                                </td>
                                <td class="px-4 py-3">
                                    <select
                                        v-model="row.category_id"
                                        aria-label="Kategori transaksi"
                                        class="h-8 max-w-[180px] rounded-md border border-input bg-background px-2 text-xs"
                                    >
                                        <option :value="null">
                                            Tanpa kategori
                                        </option>
                                        <option
                                            v-for="cat in categoriesForType(
                                                row.type,
                                            )"
                                            :key="cat.id"
                                            :value="cat.id"
                                        >
                                            {{ cat.name }}
                                        </option>
                                    </select>
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-semibold whitespace-nowrap tabular-nums"
                                    :class="
                                        row.type === 'income'
                                            ? 'text-emerald-600 dark:text-emerald-400'
                                            : 'text-foreground'
                                    "
                                >
                                    {{ row.type === 'income' ? '+' : '-'
                                    }}<MoneyDisplay
                                        :amount="row.amount"
                                        disable-mask
                                    />
                                </td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td
                                    colspan="6"
                                    class="px-4 py-8 text-center text-sm text-muted-foreground"
                                >
                                    Tidak ada baris pada filter ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Sticky Action Footer -->
                <div
                    class="flex flex-col-reverse gap-3 border-t bg-muted/20 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
                >
                    <p class="text-xs text-muted-foreground">
                        Klik label <strong>Pemasukan / Pengeluaran</strong> jika
                        ingin menukar jenis transaksi sebelum disimpan.
                    </p>
                    <div
                        class="grid grid-cols-2 gap-2 sm:flex sm:items-center sm:justify-end"
                    >
                        <button
                            type="button"
                            class="inline-flex min-h-11 items-center justify-center rounded-lg border bg-card px-4 py-2 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                            @click="resetUpload"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            :disabled="
                                isCommitting ||
                                selectedRows.length === 0 ||
                                !selectedAccountId
                            "
                            class="finova-pressable inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-sm font-medium whitespace-nowrap text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10 sm:px-5"
                            @click="commitImport"
                        >
                            <Loader2
                                v-if="isCommitting"
                                class="size-4 animate-spin"
                                aria-hidden="true"
                            />
                            <CheckCircle2
                                v-else
                                class="size-4"
                                aria-hidden="true"
                            />
                            Impor {{ selectedRows.length }} Transaksi
                        </button>
                    </div>
                </div>
            </div>
        </section>
    </div>
</template>
