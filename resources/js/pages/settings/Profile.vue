<script setup lang="ts">
import { Form, Head, router, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    Check,
    ChevronDown,
    Database,
    Download,
    Globe,
    KeyRound,
    Loader2,
    Mail,
    MessageSquare,
    Save,
    Send,
    TriangleAlert,
    UserRound,
} from '@lucide/vue';
import { computed, onUnmounted, ref, watch } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan',
                href: edit(),
            },
            {
                title: 'Profil',
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
    whatsappOtpPending?: boolean;
    mailDriverIsLog?: boolean;
    whatsappDriverIsMock?: boolean;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);
const pageErrors = computed(
    () => (page.props.errors ?? {}) as Record<string, string | undefined>,
);

const fieldClass = 'min-h-11 text-base sm:min-h-10 sm:text-sm';
const selectClass =
    'min-h-11 w-full appearance-none rounded-lg border border-input bg-background py-2 pr-10 pl-3 text-base text-foreground transition-colors focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-ring/25 focus-visible:outline-none sm:min-h-10 sm:text-sm';

const currencies = [
    {
        value: 'IDR',
        label: 'IDR — Rupiah Indonesia (Rp)',
        sample: 'Rp 1.500.000',
    },
    { value: 'USD', label: 'USD — Dolar Amerika ($)', sample: '$1,500' },
    { value: 'SGD', label: 'SGD — Dolar Singapura (S$)', sample: 'S$1,500' },
    { value: 'EUR', label: 'EUR — Euro (€)', sample: '€1.500' },
];

const timezones = [
    { value: 'Asia/Jakarta', label: 'Asia/Jakarta (WIB · UTC+7)' },
    { value: 'Asia/Makassar', label: 'Asia/Makassar (WITA · UTC+8)' },
    { value: 'Asia/Jayapura', label: 'Asia/Jayapura (WIT · UTC+9)' },
    { value: 'UTC', label: 'UTC (Waktu Universal Terkoordinasi)' },
];

const dateFormats = [
    { value: 'd/m/Y', label: 'DD/MM/YYYY (31/12/2026)', sample: '31/12/2026' },
    { value: 'Y-m-d', label: 'YYYY-MM-DD (2026-12-31)', sample: '2026-12-31' },
    { value: 'm/d/Y', label: 'MM/DD/YYYY (12/31/2026)', sample: '12/31/2026' },
];

const cyclePresets = [
    { day: 1, label: 'Tgl 1' },
    { day: 25, label: 'Tgl 25' },
    { day: 28, label: 'Tgl 28' },
];

const whatsappNumber = ref<string>(
    (user.value.whatsapp_number as string) ?? '',
);
const selectedCurrency = ref<string>(user.value.default_currency ?? 'IDR');
const selectedTimezone = ref<string>(user.value.timezone ?? 'Asia/Jakarta');
const selectedDateFormat = ref<string>(user.value.date_format ?? 'd/m/Y');
const monthStartDay = ref<string>(String(user.value.month_start_day || 1));

watch(
    () => user.value,
    (nextUser) => {
        whatsappNumber.value = (nextUser.whatsapp_number as string) ?? '';
        selectedCurrency.value = nextUser.default_currency ?? 'IDR';
        selectedTimezone.value = nextUser.timezone ?? 'Asia/Jakarta';
        selectedDateFormat.value = nextUser.date_format ?? 'd/m/Y';
        monthStartDay.value = String(nextUser.month_start_day || 1);
    },
    { deep: true },
);

const currencySample = computed(
    () =>
        currencies.find((c) => c.value === selectedCurrency.value)?.sample ??
        'Rp 1.500.000',
);

const dateSample = computed(
    () =>
        dateFormats.find((d) => d.value === selectedDateFormat.value)?.sample ??
        '31/12/2026',
);

const cyclePreviewLabel = computed(() => {
    const num = Math.min(28, Math.max(1, Number(monthStartDay.value) || 1));

    if (num === 1) {
        return 'Tanggal 1 – akhir bulan';
    }

    return `Tanggal ${num} – ${num - 1} bulan berikutnya`;
});

// Email verification action state
const sendingEmailVerification = ref(false);
const sendEmailVerification = () => {
    sendingEmailVerification.value = true;
    router.post(
        send().url,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                sendingEmailVerification.value = false;
            },
        },
    );
};

// WhatsApp OTP verification state
const otpCode = ref('');
const sendingWhatsappOtp = ref(false);
const verifyingWhatsappOtp = ref(false);
const otpCooldown = ref(0);
const otpRequested = ref(Boolean(props.whatsappOtpPending));
let otpTimer: ReturnType<typeof setInterval> | null = null;

watch(
    () => props.whatsappOtpPending,
    (pending) => {
        if (pending) {
            otpRequested.value = true;
        }
    },
);

watch(
    () => props.status,
    (nextStatus) => {
        if (nextStatus === 'whatsapp-otp-sent') {
            otpRequested.value = true;
        } else if (nextStatus === 'whatsapp-verified') {
            otpCode.value = '';
            otpRequested.value = false;
        }
    },
);

const normalizeLocalPhone = (raw: string): string => {
    const digits = raw.replace(/\D/g, '');

    if (digits.startsWith('0')) {
        return `62${digits.slice(1)}`;
    }

    return digits;
};

const isWhatsAppInputDirty = computed(() => {
    const saved = normalizeLocalPhone(
        (user.value.whatsapp_number as string) ?? '',
    );
    const current = normalizeLocalPhone(whatsappNumber.value);

    return saved !== current;
});

const startOtpCooldown = (seconds = 60) => {
    if (otpTimer) {
        clearInterval(otpTimer);
    }

    otpCooldown.value = seconds;
    otpTimer = setInterval(() => {
        if (otpCooldown.value <= 1) {
            otpCooldown.value = 0;

            if (otpTimer) {
                clearInterval(otpTimer);
                otpTimer = null;
            }
        } else {
            otpCooldown.value -= 1;
        }
    }, 1000);
};

onUnmounted(() => {
    if (otpTimer) {
        clearInterval(otpTimer);
    }
});

const sendWhatsappOtp = () => {
    if (otpCooldown.value > 0 || sendingWhatsappOtp.value) {
        return;
    }

    sendingWhatsappOtp.value = true;
    router.post(
        '/settings/whatsapp/send-otp',
        {},
        {
            preserveScroll: true,
            onSuccess: () => {
                otpRequested.value = true;
                startOtpCooldown(60);
            },
            onFinish: () => {
                sendingWhatsappOtp.value = false;
            },
        },
    );
};

const verifyWhatsappOtp = () => {
    if (verifyingWhatsappOtp.value) {
        return;
    }

    verifyingWhatsappOtp.value = true;
    router.post(
        '/settings/whatsapp/verify-otp',
        { otp_code: otpCode.value.replace(/\D/g, '') },
        {
            preserveScroll: true,
            onSuccess: () => {
                otpCode.value = '';
            },
            onFinish: () => {
                verifyingWhatsappOtp.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Pengaturan Profil" />

    <div class="space-y-5 lg:space-y-6">
        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-5 lg:space-y-6"
            v-slot="{ errors, processing, recentlySuccessful }"
        >
            <!-- Informasi Pribadi -->
            <section
                class="@container overflow-hidden rounded-xl border bg-card text-card-foreground"
            >
                <div class="flex items-start gap-3 border-b px-4 py-4 sm:px-6">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        aria-hidden="true"
                    >
                        <UserRound class="size-4.5" />
                    </span>
                    <div class="min-w-0">
                        <h2
                            class="text-base font-semibold tracking-tight text-balance"
                        >
                            Informasi Pribadi
                        </h2>
                        <p
                            class="mt-0.5 text-xs text-pretty text-muted-foreground sm:text-sm"
                        >
                            Nama lengkap, alamat email utama, dan nomor WhatsApp
                            yang terhubung ke akun Anda.
                        </p>
                    </div>
                </div>

                <div class="space-y-5 p-4 sm:p-6">
                    <div class="grid grid-cols-1 gap-4 @md:grid-cols-2">
                        <!-- Nama Lengkap -->
                        <div class="space-y-1.5">
                            <Label for="name" class="text-sm font-medium">
                                Nama Lengkap
                            </Label>
                            <Input
                                id="name"
                                name="name"
                                :default-value="user.name"
                                required
                                autocomplete="name"
                                placeholder="Masukkan nama lengkap"
                                :class="fieldClass"
                            />
                            <InputError :message="errors.name" />
                        </div>

                        <!-- Alamat Email -->
                        <div class="space-y-1.5">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <Label for="email" class="text-sm font-medium">
                                    Alamat Email
                                </Label>
                                <span
                                    v-if="user.email_verified_at"
                                    class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                                >
                                    <BadgeCheck
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    Email Terverifikasi
                                </span>
                                <span
                                    v-else-if="mustVerifyEmail"
                                    class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300"
                                >
                                    <TriangleAlert
                                        class="size-3"
                                        aria-hidden="true"
                                    />
                                    Belum Verifikasi
                                </span>
                            </div>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                :default-value="user.email"
                                required
                                autocomplete="username"
                                placeholder="nama@contoh.com"
                                :class="fieldClass"
                            />
                            <InputError :message="errors.email" />
                        </div>
                    </div>

                    <!-- Panel Verifikasi Email -->
                    <div
                        v-if="mustVerifyEmail && !user.email_verified_at"
                        class="rounded-xl border border-amber-500/30 bg-amber-500/[0.07] p-4 dark:bg-amber-500/10"
                    >
                        <div
                            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex items-start gap-3">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300"
                                    aria-hidden="true"
                                >
                                    <Mail class="size-4" />
                                </span>
                                <div class="space-y-0.5">
                                    <p
                                        class="text-sm font-semibold text-foreground"
                                    >
                                        Verifikasi Alamat Email
                                    </p>
                                    <p
                                        class="text-xs text-pretty text-muted-foreground"
                                    >
                                        Email
                                        <span
                                            class="font-medium text-foreground"
                                            >{{ user.email }}</span
                                        >
                                        belum terverifikasi. Kirim tautan
                                        verifikasi resmi ke kotak masuk Anda.
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                :disabled="sendingEmailVerification"
                                class="inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-amber-600 px-3.5 text-xs font-semibold text-white transition-colors hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-60"
                                @click="sendEmailVerification"
                            >
                                <Loader2
                                    v-if="sendingEmailVerification"
                                    class="size-3.5 animate-spin"
                                    aria-hidden="true"
                                />
                                <Send
                                    v-else
                                    class="size-3.5"
                                    aria-hidden="true"
                                />
                                <span>{{
                                    sendingEmailVerification
                                        ? 'Mengirim...'
                                        : 'Kirim Email Verifikasi'
                                }}</span>
                            </button>
                        </div>

                        <p
                            v-if="status === 'verification-link-sent'"
                            role="status"
                            class="mt-3 flex items-center gap-1.5 rounded-lg border border-emerald-500/25 bg-emerald-500/10 px-3 py-2 text-xs font-medium text-emerald-700 dark:text-emerald-300"
                        >
                            <Check
                                class="size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            Tautan verifikasi baru telah dikirim ke
                            {{ user.email }}. Periksa kotak masuk atau folder
                            spam Anda.
                        </p>

                        <p
                            v-if="mailDriverIsLog"
                            class="mt-2.5 text-[11px] text-muted-foreground"
                        >
                            Mode lokal (<code>MAIL_MAILER=log</code>): tautan
                            verifikasi dicatat di
                            <code>storage/logs/laravel.log</code>. Atur
                            <code>MAIL_MAILER=smtp</code> (Gmail/Resend) di
                            <code>.env</code> untuk mengirim ke inbox asli.
                        </p>
                    </div>

                    <!-- Integrasi WhatsApp AI -->
                    <div class="border-t pt-5">
                        <div
                            class="mb-2 flex flex-wrap items-center justify-between gap-2"
                        >
                            <Label
                                for="whatsapp_number"
                                class="text-sm font-medium"
                            >
                                Nomor WhatsApp
                            </Label>
                            <span
                                class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-medium"
                                :class="
                                    user.whatsapp_number &&
                                    user.whatsapp_verified
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                        : user.whatsapp_number
                                          ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300'
                                          : 'bg-muted text-muted-foreground'
                                "
                            >
                                <BadgeCheck
                                    v-if="
                                        user.whatsapp_number &&
                                        user.whatsapp_verified
                                    "
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                <TriangleAlert
                                    v-else-if="user.whatsapp_number"
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                <MessageSquare
                                    v-else
                                    class="size-3"
                                    aria-hidden="true"
                                />
                                {{
                                    user.whatsapp_number &&
                                    user.whatsapp_verified
                                        ? 'WA Terverifikasi · Finova AI Bot'
                                        : user.whatsapp_number
                                          ? 'Menunggu Verifikasi OTP'
                                          : 'Integrasi Bot AI (Opsional)'
                                }}
                            </span>
                        </div>

                        <Input
                            id="whatsapp_number"
                            v-model="whatsappNumber"
                            type="tel"
                            inputmode="tel"
                            name="whatsapp_number"
                            autocomplete="tel"
                            placeholder="cth. 081234567890"
                            :class="fieldClass"
                        />
                        <InputError :message="errors.whatsapp_number" />
                        <p
                            class="mt-1.5 text-xs text-pretty text-muted-foreground sm:text-sm"
                        >
                            Tautkan dan verifikasi nomor WhatsApp aktif agar
                            Anda dapat mencatat pengeluaran dan pemasukan secara
                            otomatis lewat chat Finova AI Bot.
                        </p>

                        <!-- Panel Verifikasi OTP WhatsApp -->
                        <div
                            v-if="
                                user.whatsapp_number && !user.whatsapp_verified
                            "
                            class="mt-3.5 rounded-xl border border-amber-500/30 bg-amber-500/[0.07] p-4 dark:bg-amber-500/10"
                        >
                            <div
                                class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="flex items-start gap-3">
                                    <span
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-amber-500/15 text-amber-700 dark:text-amber-300"
                                        aria-hidden="true"
                                    >
                                        <KeyRound class="size-4" />
                                    </span>
                                    <div class="space-y-0.5">
                                        <p
                                            class="text-sm font-semibold text-foreground"
                                        >
                                            Verifikasi Nomor WhatsApp (OTP 6
                                            Digit)
                                        </p>
                                        <p
                                            class="text-xs text-pretty text-muted-foreground"
                                        >
                                            Kirim kode OTP ke
                                            <span
                                                class="font-medium text-foreground tabular-nums"
                                                >{{
                                                    user.whatsapp_number
                                                }}</span
                                            >
                                            untuk mengaktifkan pencatatan
                                            otomatis Finova AI Bot.
                                        </p>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    :disabled="
                                        sendingWhatsappOtp ||
                                        otpCooldown > 0 ||
                                        isWhatsAppInputDirty
                                    "
                                    class="inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-primary px-3.5 text-xs font-semibold text-primary-foreground transition-colors hover:bg-primary/90 disabled:cursor-not-allowed disabled:opacity-60"
                                    @click="sendWhatsappOtp"
                                >
                                    <Loader2
                                        v-if="sendingWhatsappOtp"
                                        class="size-3.5 animate-spin"
                                        aria-hidden="true"
                                    />
                                    <Send
                                        v-else
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    <span>{{
                                        sendingWhatsappOtp
                                            ? 'Mengirim...'
                                            : otpCooldown > 0
                                              ? `Kirim Ulang (${otpCooldown}d)`
                                              : otpRequested
                                                ? 'Kirim Ulang OTP'
                                                : 'Kirim Kode OTP'
                                    }}</span>
                                </button>
                            </div>

                            <p
                                v-if="isWhatsAppInputDirty"
                                class="mt-2.5 text-xs font-medium text-amber-700 dark:text-amber-300"
                            >
                                Anda mengubah nomor WhatsApp. Klik
                                <strong>Simpan Perubahan</strong> terlebih
                                dahulu sebelum mengirim kode OTP.
                            </p>

                            <InputError
                                class="mt-2"
                                :message="pageErrors.whatsapp_otp"
                            />

                            <!-- Input Kode OTP 6 Digit -->
                            <div
                                v-if="!isWhatsAppInputDirty"
                                class="mt-3.5 flex flex-col gap-2 border-t border-amber-500/20 pt-3.5 sm:flex-row sm:items-center"
                            >
                                <div class="flex-1">
                                    <Label for="otp_code" class="sr-only">
                                        Kode OTP WhatsApp 6 digit
                                    </Label>
                                    <Input
                                        id="otp_code"
                                        v-model="otpCode"
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="one-time-code"
                                        maxlength="6"
                                        placeholder="Masukkan 6 digit kode OTP"
                                        class="min-h-10 font-mono text-base tracking-[0.25em] tabular-nums sm:text-sm"
                                        @keydown.enter.prevent="
                                            verifyWhatsappOtp
                                        "
                                    />
                                </div>
                                <button
                                    type="button"
                                    :disabled="
                                        verifyingWhatsappOtp ||
                                        otpCode.replace(/\D/g, '').length !== 6
                                    "
                                    class="inline-flex min-h-10 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-semibold text-white transition-colors hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-55"
                                    @click="verifyWhatsappOtp"
                                >
                                    <Loader2
                                        v-if="verifyingWhatsappOtp"
                                        class="size-3.5 animate-spin"
                                        aria-hidden="true"
                                    />
                                    <Check
                                        v-else
                                        class="size-3.5"
                                        aria-hidden="true"
                                    />
                                    <span>{{
                                        verifyingWhatsappOtp
                                            ? 'Memverifikasi...'
                                            : 'Verifikasi OTP'
                                    }}</span>
                                </button>
                            </div>

                            <InputError
                                class="mt-2"
                                :message="pageErrors.otp_code"
                            />

                            <p
                                v-if="status === 'whatsapp-otp-sent'"
                                role="status"
                                class="mt-2.5 flex items-center gap-1.5 text-xs font-medium text-emerald-700 dark:text-emerald-300"
                            >
                                <Check
                                    class="size-3.5 shrink-0"
                                    aria-hidden="true"
                                />
                                Kode OTP 6 digit aktif selama 5 menit. Masukkan
                                kode yang diterima di WhatsApp Anda.
                            </p>

                            <p
                                v-if="whatsappDriverIsMock"
                                class="mt-2 text-[11px] text-muted-foreground"
                            >
                                Mode lokal (<code>FONNTE_TOKEN</code> belum
                                diisi): kode OTP dicatat di
                                <code>storage/logs/laravel.log</code>. Isi
                                <code>FONNTE_TOKEN</code> di <code>.env</code>
                                untuk mengirim langsung ke WhatsApp asli.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Preferensi Keuangan & Wilayah -->
            <section
                class="@container overflow-hidden rounded-xl border bg-card text-card-foreground"
            >
                <div class="flex items-start gap-3 border-b px-4 py-4 sm:px-6">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                        aria-hidden="true"
                    >
                        <Globe class="size-4.5" />
                    </span>
                    <div class="min-w-0">
                        <h2
                            class="text-base font-semibold tracking-tight text-balance"
                        >
                            Preferensi Keuangan &amp; Wilayah
                        </h2>
                        <p
                            class="mt-0.5 text-xs text-pretty text-muted-foreground sm:text-sm"
                        >
                            Atur mata uang utama, zona waktu, format tanggal,
                            dan awal siklus anggaran bulanan Anda.
                        </p>
                    </div>
                </div>

                <!-- Live Format Preview Strip -->
                <div
                    class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-b px-4 py-3 text-xs text-muted-foreground sm:px-6"
                >
                    <span class="font-medium text-foreground">
                        Pratinjau:
                    </span>
                    <span class="tabular-nums">{{ currencySample }}</span>
                    <span aria-hidden="true">·</span>
                    <span class="tabular-nums">{{ dateSample }}</span>
                    <span aria-hidden="true">·</span>
                    <span class="tabular-nums">{{ cyclePreviewLabel }}</span>
                </div>

                <div class="grid grid-cols-1 gap-4 p-4 sm:p-6 @md:grid-cols-2">
                    <!-- Mata Uang Utama -->
                    <div class="space-y-1.5">
                        <Label
                            for="default_currency"
                            class="text-sm font-medium"
                        >
                            Mata Uang Utama
                        </Label>
                        <div class="relative">
                            <select
                                id="default_currency"
                                v-model="selectedCurrency"
                                name="default_currency"
                                :class="selectClass"
                                required
                            >
                                <option
                                    v-for="opt in currencies"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                        <InputError :message="errors.default_currency" />
                    </div>

                    <!-- Zona Waktu -->
                    <div class="space-y-1.5">
                        <Label for="timezone" class="text-sm font-medium">
                            Zona Waktu
                        </Label>
                        <div class="relative">
                            <select
                                id="timezone"
                                v-model="selectedTimezone"
                                name="timezone"
                                :class="selectClass"
                                required
                            >
                                <option
                                    v-for="opt in timezones"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                        <InputError :message="errors.timezone" />
                    </div>

                    <!-- Format Tanggal -->
                    <div class="space-y-1.5">
                        <Label for="date_format" class="text-sm font-medium">
                            Format Tanggal
                        </Label>
                        <div class="relative">
                            <select
                                id="date_format"
                                v-model="selectedDateFormat"
                                name="date_format"
                                :class="selectClass"
                                required
                            >
                                <option
                                    v-for="opt in dateFormats"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <ChevronDown
                                class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                                aria-hidden="true"
                            />
                        </div>
                        <InputError :message="errors.date_format" />
                    </div>

                    <!-- Tanggal Awal Siklus Bulanan -->
                    <div class="space-y-1.5">
                        <Label
                            for="month_start_day"
                            class="text-sm font-medium"
                        >
                            Tanggal Awal Siklus Bulanan
                        </Label>
                        <div class="flex items-center gap-2">
                            <Input
                                id="month_start_day"
                                v-model="monthStartDay"
                                type="number"
                                inputmode="numeric"
                                min="1"
                                max="28"
                                name="month_start_day"
                                required
                                placeholder="1"
                                :class="[fieldClass, 'tabular-nums']"
                            />
                            <div
                                class="flex shrink-0 items-center gap-1"
                                role="group"
                                aria-label="Pilihan cepat tanggal awal siklus"
                            >
                                <button
                                    v-for="preset in cyclePresets"
                                    :key="preset.day"
                                    type="button"
                                    class="inline-flex min-h-11 items-center justify-center rounded-lg border px-2.5 text-xs font-medium tabular-nums transition-colors sm:min-h-10"
                                    :class="
                                        Number(monthStartDay) === preset.day
                                            ? 'border-primary bg-primary/10 text-primary'
                                            : 'border-input bg-background text-muted-foreground hover:text-foreground'
                                    "
                                    @click="monthStartDay = String(preset.day)"
                                >
                                    {{ preset.label }}
                                </button>
                            </div>
                        </div>
                        <InputError :message="errors.month_start_day" />
                        <p class="text-xs text-pretty text-muted-foreground">
                            Pilih tanggal 1–28, misalnya sesuai tanggal gajian
                            bulanan Anda.
                        </p>
                    </div>
                </div>

                <!-- Card Save Footer -->
                <div
                    class="flex flex-col-reverse items-stretch justify-between gap-3 border-t px-4 py-3.5 sm:flex-row sm:items-center sm:px-6"
                >
                    <div
                        class="flex items-center justify-center sm:justify-start"
                    >
                        <Transition
                            enter-active-class="transition-opacity duration-150"
                            leave-active-class="transition-opacity duration-300"
                            enter-from-class="opacity-0"
                            leave-to-class="opacity-0"
                        >
                            <p
                                v-if="recentlySuccessful"
                                role="status"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 dark:text-emerald-400"
                            >
                                <Check class="size-4" aria-hidden="true" />
                                Perubahan profil tersimpan
                            </p>
                            <p
                                v-else
                                class="hidden text-xs text-muted-foreground sm:block"
                            >
                                Perubahan langsung diterapkan ke seluruh
                                dashboard dan laporan.
                            </p>
                        </Transition>
                    </div>

                    <button
                        type="submit"
                        :disabled="processing"
                        data-test="update-profile-button"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-10 sm:w-auto"
                    >
                        <Loader2
                            v-if="processing"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        <Save v-else class="size-4" aria-hidden="true" />
                        <span>{{
                            processing ? 'Menyimpan...' : 'Simpan Perubahan'
                        }}</span>
                    </button>
                </div>
            </section>
        </Form>

        <!-- Backup & Portabilitas Data -->
        <section class="overflow-hidden rounded-xl border bg-card">
            <div class="flex items-start gap-3 border-b px-4 py-4 sm:px-6">
                <div
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <Database class="size-4.5" />
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm font-semibold text-foreground">
                        Backup &amp; Portabilitas Data
                    </h2>
                    <p class="mt-0.5 text-xs text-pretty text-muted-foreground">
                        Unduh salinan lengkap seluruh data keuangan Anda dalam
                        format JSON terstruktur untuk arsip pribadi.
                    </p>
                </div>
            </div>

            <div
                class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6"
            >
                <p class="text-xs leading-relaxed text-muted-foreground">
                    Mencakup preferensi akun, rekening, kategori, seluruh
                    transaksi &amp; entri, aset investasi, utang, anggaran,
                    jadwal berulang, target tabungan, serta catatan piutang
                    (tanpa kata sandi atau kunci keamanan).
                </p>
                <a
                    href="/settings/export-backup"
                    class="finova-pressable inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-lg border bg-card px-4 py-2 text-sm font-medium text-foreground transition-colors hover:bg-accent sm:min-h-10"
                >
                    <Download class="size-4" aria-hidden="true" />
                    Unduh Backup JSON
                </a>
            </div>
        </section>

        <!-- Zona Berbahaya -->
        <DeleteUser />
    </div>
</template>
