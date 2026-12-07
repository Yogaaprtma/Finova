<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRight,
    Bot,
    Camera,
    CheckCircle2,
    ChevronDown,
    Clock,
    Globe,
    MessageSquare,
    Shield,
    XCircle,
} from '@lucide/vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import { ref } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Aktivitas & Bot AI',
                href: '/activity',
            },
        ],
    },
});

interface AiLogItem {
    id: string;
    source: string;
    raw_message: string;
    parsed_data: Record<string, any> | null;
    confidence: number;
    ai_provider: string;
    ai_model: string;
    status: string;
    response_time_ms: number | null;
    error_message: string | null;
    created_at: string | null;
    transaction: {
        id: string;
        description: string;
        amount: number;
        type: string;
        date: string | null;
    } | null;
}

interface AuditLogItem {
    id: string;
    action: string;
    entity_type: string;
    entity_id: string | null;
    ip_address: string | null;
    created_at: string | null;
}

defineProps<{
    aiLogs: AiLogItem[];
    auditLogs: AuditLogItem[];
    aiStats: {
        total: number;
        confirmed: number;
        rejected: number;
        pending: number;
        whatsapp_count: number;
        receipt_count: number;
        avg_confidence: number;
    };
    whatsapp: {
        connected: boolean;
        number: string | null;
    };
}>();

const activeTab = ref<'ai' | 'audit' | 'guide'>('ai');

const formatDateTime = (iso?: string | null) => {
    if (!iso) {
        return '—';
    }

    const d = dayjs(iso).locale('id');

    return d.isValid() ? d.format('D MMM YYYY, HH.mm') : iso;
};

const statusBadge = (status: string) => {
    switch (status) {
        case 'confirmed':
            return {
                label: 'Terkonfirmasi',
                class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
                icon: CheckCircle2,
            };
        case 'rejected':
            return {
                label: 'Dibatalkan',
                class: 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                icon: XCircle,
            };
        default:
            return {
                label: 'Menunggu',
                class: 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                icon: Clock,
            };
    }
};

const sourceMeta = (source: string) => {
    switch (source) {
        case 'whatsapp':
            return { label: 'WhatsApp', icon: MessageSquare };
        case 'receipt':
            return { label: 'Scan Struk', icon: Camera };
        default:
            return { label: 'Web AI', icon: Globe };
    }
};

const whatsappExamples = [
    {
        prompt: 'Beli kopi susu 28rb pakai GoPay',
        desc: 'Otomatis mencatat pengeluaran, nominal Rp 28.000, dan memilih rekening GoPay.',
    },
    {
        prompt: 'Gajian 10jt masuk BCA',
        desc: 'Otomatis mencatat pemasukan Rp 10.000.000 ke rekening Bank BCA.',
    },
    {
        prompt: 'Transfer BCA ke Mandiri 1.5jt',
        desc: 'Membuat transfer antar rekening tanpa memengaruhi total kekayaan bersih.',
    },
    {
        prompt: 'Makan siang warteg 22rb kemarin tunai',
        desc: 'Memahami keterangan waktu "kemarin" serta rekening Tunai.',
    },
];
</script>

<template>
    <Head title="Aktivitas & Bot AI" />

    <div
        class="mx-auto flex h-full w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div
            class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Aktivitas &amp; Bot AI
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Pantau riwayat pencatatan otomatis dari Web AI, Scan Struk,
                    Bot WhatsApp, serta log keamanan akun Anda.
                </p>
            </div>

            <Link
                href="/settings/profile"
                class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg border bg-card px-3.5 text-xs font-medium text-foreground transition-colors hover:bg-accent"
            >
                <MessageSquare
                    class="size-3.5"
                    :class="
                        whatsapp.connected
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-muted-foreground'
                    "
                    aria-hidden="true"
                />
                <span>
                    {{
                        whatsapp.connected
                            ? 'WhatsApp Terhubung'
                            : 'Tautkan WhatsApp Bot'
                    }}
                </span>
            </Link>
        </div>

        <!-- Ringkasan Statistik AI -->
        <section
            aria-label="Ringkasan statistik AI"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div class="grid grid-cols-2 gap-px bg-border @md:grid-cols-4">
                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Total Diproses AI
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight tabular-nums sm:text-lg"
                    >
                        {{ aiStats.total }}
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        {{ aiStats.whatsapp_count }} WA ·
                        {{ aiStats.receipt_count }} Struk
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Terkonfirmasi
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-lg dark:text-emerald-400"
                    >
                        {{ aiStats.confirmed }}
                    </p>
                    <p
                        class="mt-0.5 text-xs text-muted-foreground tabular-nums"
                    >
                        Tersimpan sebagai transaksi
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Rata-rata Akurasi
                    </p>
                    <p
                        class="mt-1 text-base font-semibold tracking-tight text-primary tabular-nums sm:text-lg"
                    >
                        {{ aiStats.avg_confidence }}%
                    </p>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Skor keyakinan parser AI
                    </p>
                </div>

                <div class="bg-card px-4 py-3.5 sm:px-5">
                    <p class="text-xs font-medium text-muted-foreground">
                        Status Bot WhatsApp
                    </p>
                    <p
                        class="mt-1 text-sm font-semibold sm:text-base"
                        :class="
                            whatsapp.connected
                                ? 'text-emerald-600 dark:text-emerald-400'
                                : 'text-muted-foreground'
                        "
                    >
                        {{ whatsapp.connected ? 'Aktif' : 'Belum Tertaut' }}
                    </p>
                    <p class="mt-0.5 truncate text-xs text-muted-foreground">
                        {{ whatsapp.number || 'Atur di Pengaturan Profil' }}
                    </p>
                </div>
            </div>
        </section>

        <!-- Tabs -->
        <div class="border-b border-border">
            <div
                role="tablist"
                aria-label="Tab aktivitas"
                class="finova-scroll-fade -mb-px flex items-center gap-1"
            >
                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'ai'"
                    class="relative inline-flex min-h-11 shrink-0 items-center gap-2 px-3.5 text-sm whitespace-nowrap transition-colors"
                    :class="
                        activeTab === 'ai'
                            ? 'font-semibold text-foreground after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary'
                            : 'font-medium text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'ai'"
                >
                    <Bot class="size-4" aria-hidden="true" />
                    <span>Log AI &amp; Struk</span>
                    <span
                        class="rounded-full bg-muted px-1.5 py-0.5 text-[11px] tabular-nums"
                    >
                        {{ aiLogs.length }}
                    </span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'audit'"
                    class="relative inline-flex min-h-11 shrink-0 items-center gap-2 px-3.5 text-sm whitespace-nowrap transition-colors"
                    :class="
                        activeTab === 'audit'
                            ? 'font-semibold text-foreground after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary'
                            : 'font-medium text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'audit'"
                >
                    <Shield class="size-4" aria-hidden="true" />
                    <span>Log Audit Akun</span>
                    <span
                        class="rounded-full bg-muted px-1.5 py-0.5 text-[11px] tabular-nums"
                    >
                        {{ auditLogs.length }}
                    </span>
                </button>

                <button
                    type="button"
                    role="tab"
                    :aria-selected="activeTab === 'guide'"
                    class="relative inline-flex min-h-11 shrink-0 items-center gap-2 px-3.5 text-sm whitespace-nowrap transition-colors"
                    :class="
                        activeTab === 'guide'
                            ? 'font-semibold text-foreground after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary'
                            : 'font-medium text-muted-foreground hover:text-foreground'
                    "
                    @click="activeTab = 'guide'"
                >
                    <MessageSquare class="size-4" aria-hidden="true" />
                    <span>Panduan Bot WhatsApp</span>
                </button>
            </div>
        </div>

        <!-- TAB 1: AI Logs -->
        <section
            v-if="activeTab === 'ai'"
            class="overflow-hidden rounded-xl border bg-card"
        >
            <div
                v-if="aiLogs.length === 0"
                class="flex flex-col items-center justify-center px-6 py-12 text-center"
            >
                <div
                    class="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <Bot class="size-5" />
                </div>
                <p class="mt-3 text-sm font-semibold text-foreground">
                    Belum ada riwayat parsing AI
                </p>
                <p
                    class="mt-1 max-w-sm text-xs text-pretty text-muted-foreground"
                >
                    Coba catat transaksi cepat lewat kotak AI di Dashboard, scan
                    foto struk belanja, atau kirim pesan ke Bot WhatsApp.
                </p>
                <Link
                    href="/dashboard"
                    class="mt-4 inline-flex min-h-10 items-center gap-1.5 rounded-lg bg-primary px-4 text-sm font-medium text-primary-foreground hover:bg-primary/90"
                >
                    Coba Catat Cepat AI
                    <ArrowRight class="size-4" aria-hidden="true" />
                </Link>
            </div>

            <div v-else class="divide-y divide-border">
                <div
                    v-for="log in aiLogs"
                    :key="log.id"
                    class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
                >
                    <div class="flex min-w-0 items-start gap-3">
                        <span
                            class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground"
                            aria-hidden="true"
                        >
                            <component
                                :is="sourceMeta(log.source).icon"
                                class="size-4"
                            />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-foreground">
                                "{{ log.raw_message }}"
                            </p>
                            <div
                                class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground tabular-nums"
                            >
                                <span>{{ sourceMeta(log.source).label }}</span>
                                <span>·</span>
                                <span>{{
                                    formatDateTime(log.created_at)
                                }}</span>
                                <span>·</span>
                                <span>
                                    Akurasi
                                    {{ Math.round(log.confidence * 100) }}%
                                </span>
                                <span v-if="log.response_time_ms">
                                    · {{ log.response_time_ms }} ms
                                </span>
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex shrink-0 items-center justify-between gap-3 sm:justify-end"
                    >
                        <span
                            class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-medium"
                            :class="statusBadge(log.status).class"
                        >
                            <component
                                :is="statusBadge(log.status).icon"
                                class="size-3.5"
                                aria-hidden="true"
                            />
                            {{ statusBadge(log.status).label }}
                        </span>

                        <Link
                            v-if="log.transaction"
                            :href="`/transactions/${log.transaction.id}`"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-primary tabular-nums hover:underline"
                        >
                            <MoneyDisplay :amount="log.transaction.amount" />
                            <ArrowRight class="size-3.5" aria-hidden="true" />
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 2: Audit Logs -->
        <section
            v-else-if="activeTab === 'audit'"
            class="overflow-hidden rounded-xl border bg-card"
        >
            <div
                v-if="auditLogs.length === 0"
                class="flex flex-col items-center justify-center px-6 py-12 text-center"
            >
                <div
                    class="flex size-11 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                    aria-hidden="true"
                >
                    <Activity class="size-5" />
                </div>
                <p class="mt-3 text-sm font-semibold text-foreground">
                    Belum ada catatan audit
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    Aktivitas penting pada akun Anda akan tercatat secara
                    otomatis di sini.
                </p>
            </div>

            <div v-else class="divide-y divide-border">
                <div
                    v-for="entry in auditLogs"
                    :key="entry.id"
                    class="flex items-center justify-between gap-3 px-4 py-3.5 sm:px-5"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-foreground">
                            {{ entry.action }}
                            <span class="font-normal text-muted-foreground">
                                · {{ entry.entity_type }}
                            </span>
                        </p>
                        <p class="mt-0.5 text-xs text-muted-foreground">
                            {{ formatDateTime(entry.created_at) }}
                            <span v-if="entry.ip_address">
                                · IP {{ entry.ip_address }}
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- TAB 3: WhatsApp Bot Guide (Collapsible Details) -->
        <section v-else class="space-y-4">
            <div class="rounded-xl border bg-card p-4 sm:p-6">
                <h2 class="text-base font-semibold tracking-tight">
                    Cara Menggunakan Finova AI &amp; Bot WhatsApp
                </h2>
                <p class="mt-1 text-sm text-pretty text-muted-foreground">
                    Catat pengeluaran, pemasukan, dan transfer dengan bahasa
                    sehari-hari — baik lewat kotak Catat Cepat di web maupun
                    lewat pesan WhatsApp.
                </p>

                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div
                        v-for="ex in whatsappExamples"
                        :key="ex.prompt"
                        class="rounded-xl border bg-background p-3.5"
                    >
                        <p class="font-mono text-xs font-semibold text-primary">
                            "{{ ex.prompt }}"
                        </p>
                        <p
                            class="mt-1 text-xs text-pretty text-muted-foreground"
                        >
                            {{ ex.desc }}
                        </p>
                    </div>
                </div>

                <!-- Collapsible FAQ via native <details> -->
                <div class="mt-5 divide-y divide-border rounded-xl border">
                    <details class="group p-4">
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-medium text-foreground"
                        >
                            <span>
                                Bagaimana cara menautkan nomor WhatsApp saya?
                            </span>
                            <ChevronDown
                                class="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180"
                                aria-hidden="true"
                            />
                        </summary>
                        <p
                            class="mt-2.5 text-xs leading-relaxed text-pretty text-muted-foreground"
                        >
                            Buka menu
                            <Link
                                href="/settings/profile"
                                class="font-medium text-primary hover:underline"
                            >
                                Pengaturan → Profil </Link
                            >, lalu masukkan nomor WhatsApp aktif Anda (contoh:
                            081234567890) dan klik Simpan Perubahan.
                        </p>
                    </details>

                    <details class="group p-4">
                        <summary
                            class="flex cursor-pointer list-none items-center justify-between gap-2 text-sm font-medium text-foreground"
                        >
                            <span>
                                Bagaimana cara scan struk belanja otomatis?
                            </span>
                            <ChevronDown
                                class="size-4 shrink-0 text-muted-foreground transition-transform group-open:rotate-180"
                                aria-hidden="true"
                            />
                        </summary>
                        <p
                            class="mt-2.5 text-xs leading-relaxed text-pretty text-muted-foreground"
                        >
                            Di Dashboard atau halaman Transaksi, klik ikon
                            kamera di samping kotak Catat Cepat, lalu foto atau
                            pilih gambar struk belanja (JPG/PNG/WebP maks. 5
                            MB). Finova akan mengekstrak nama toko, total bayar,
                            tanggal, dan kategori untuk Anda konfirmasi.
                        </p>
                    </details>
                </div>
            </div>
        </section>
    </div>
</template>
