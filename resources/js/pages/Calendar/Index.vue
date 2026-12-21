<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowDownLeft,
    ArrowRight,
    ArrowRightLeft,
    ArrowUpRight,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    CreditCard,
    HandCoins,
    Plus,
    Repeat,
    Target,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import MoneyDisplay from '@/components/MoneyDisplay.vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Kalender Keuangan', href: '/calendar' }],
    },
});

interface CalendarEvent {
    id: string;
    kind: 'transaction' | 'recurring' | 'liability' | 'goal' | 'receivable';
    subtype: string;
    title: string;
    subtitle: string;
    amount: number;
    href: string;
}

interface CalendarDayData {
    date: string;
    income: number;
    expense: number;
    events: CalendarEvent[];
}

interface CalendarPayload {
    month: string;
    prev_month: string;
    next_month: string;
    first_day_of_week: number;
    days_in_month: number;
    today: string;
    summary: {
        total_income: number;
        total_expense: number;
        net: number;
        upcoming_bills_total: number;
        active_days: number;
    };
    days: Record<string, CalendarDayData>;
}

const props = defineProps<{
    calendar: CalendarPayload;
}>();

const WEEKDAYS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const pickInitialDate = (cal: CalendarPayload): string => {
    if (cal.today.startsWith(cal.month)) {
        return cal.today;
    }

    const activeDates = Object.keys(cal.days);

    if (activeDates.length > 0) {
        return activeDates[0];
    }

    return `${cal.month}-01`;
};

const selectedDate = ref<string>(pickInitialDate(props.calendar));

watch(
    () => props.calendar.month,
    () => {
        selectedDate.value = pickInitialDate(props.calendar);
    },
);

const monthTitle = computed(() => {
    const parsed = new Date(`${props.calendar.month}-01T00:00:00`);

    if (Number.isNaN(parsed.getTime())) {
        return props.calendar.month;
    }

    return new Intl.DateTimeFormat('id-ID', {
        month: 'long',
        year: 'numeric',
    }).format(parsed);
});

const selectedDateLabel = computed(() => {
    const parsed = new Date(`${selectedDate.value}T00:00:00`);

    if (Number.isNaN(parsed.getTime())) {
        return selectedDate.value;
    }

    return new Intl.DateTimeFormat('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(parsed);
});

const leadingBlanks = computed(() =>
    Math.max(0, props.calendar.first_day_of_week - 1),
);

interface GridCell {
    day: number;
    date: string;
    isToday: boolean;
    data: CalendarDayData | null;
    hasIncome: boolean;
    hasExpense: boolean;
    hasBill: boolean;
    hasGoal: boolean;
    hasReceivable: boolean;
}

const gridCells = computed<GridCell[]>(() => {
    const cells: GridCell[] = [];

    for (let day = 1; day <= props.calendar.days_in_month; day++) {
        const dateStr = `${props.calendar.month}-${String(day).padStart(2, '0')}`;
        const data = props.calendar.days[dateStr] ?? null;
        const events = data?.events ?? [];

        cells.push({
            day,
            date: dateStr,
            isToday: dateStr === props.calendar.today,
            data,
            hasIncome:
                (data?.income ?? 0) > 0 ||
                events.some(
                    (e) => e.kind === 'recurring' && e.subtype === 'income',
                ),
            hasExpense: (data?.expense ?? 0) > 0,
            hasBill: events.some(
                (e) =>
                    e.kind === 'liability' ||
                    (e.kind === 'recurring' && e.subtype !== 'income'),
            ),
            hasGoal: events.some((e) => e.kind === 'goal'),
            hasReceivable: events.some((e) => e.kind === 'receivable'),
        });
    }

    return cells;
});

const selectedDayData = computed<CalendarDayData>(
    () =>
        props.calendar.days[selectedDate.value] ?? {
            date: selectedDate.value,
            income: 0,
            expense: 0,
            events: [],
        },
);

const navigateMonth = (targetMonth: string) => {
    router.get(
        '/calendar',
        { month: targetMonth },
        { preserveScroll: true, preserveState: true },
    );
};

const goToCurrentMonth = () => {
    const currentYm = props.calendar.today.slice(0, 7);

    if (currentYm === props.calendar.month) {
        selectedDate.value = props.calendar.today;

        return;
    }

    navigateMonth(currentYm);
};

const eventBadgeStyle = (event: CalendarEvent) => {
    if (event.kind === 'transaction') {
        if (event.subtype === 'income' || event.subtype === 'asset_sale') {
            return {
                bg: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                amountClass: 'text-emerald-600 dark:text-emerald-400',
                prefix: '+',
                icon: ArrowDownLeft,
            };
        }

        if (event.subtype === 'transfer' || event.subtype === 'adjustment') {
            return {
                bg: 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
                amountClass: 'text-foreground',
                prefix: '',
                icon: ArrowRightLeft,
            };
        }

        if (event.subtype === 'liability_increase') {
            return {
                bg: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
                amountClass: 'text-foreground',
                prefix: '',
                icon: CreditCard,
            };
        }

        return {
            bg: 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
            amountClass: 'text-foreground',
            prefix: '-',
            icon: ArrowUpRight,
        };
    }

    if (event.kind === 'recurring') {
        return {
            bg: 'bg-amber-500/10 text-amber-700 dark:text-amber-400',
            amountClass: 'text-amber-700 dark:text-amber-400',
            prefix: event.subtype === 'income' ? '+' : '',
            icon: Repeat,
        };
    }

    if (event.kind === 'liability') {
        return {
            bg: 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
            amountClass: 'text-rose-600 dark:text-rose-400',
            prefix: '',
            icon: CreditCard,
        };
    }

    if (event.kind === 'goal') {
        return {
            bg: 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
            amountClass: 'text-blue-600 dark:text-blue-400',
            prefix: '',
            icon: Target,
        };
    }

    return {
        bg: 'bg-violet-500/10 text-violet-600 dark:text-violet-400',
        amountClass: 'text-violet-600 dark:text-violet-400',
        prefix: '',
        icon: HandCoins,
    };
};
</script>

<template>
    <Head title="Kalender Keuangan" />

    <div
        class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header + Month Switcher -->
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Kalender Keuangan
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Lihat transaksi harian, jadwal tagihan rutin, jatuh tempo
                    utang, target, dan piutang dalam satu tampilan.
                </p>
            </div>

            <div class="flex items-center gap-1.5 self-start sm:self-auto">
                <button
                    type="button"
                    aria-label="Bulan sebelumnya"
                    class="inline-flex size-10 items-center justify-center rounded-lg border bg-card text-foreground transition-colors hover:bg-accent"
                    @click="navigateMonth(calendar.prev_month)"
                >
                    <ChevronLeft class="size-4" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    class="inline-flex min-h-10 min-w-36 items-center justify-center rounded-lg border bg-card px-3.5 text-sm font-semibold text-foreground capitalize transition-colors hover:bg-accent"
                    @click="goToCurrentMonth"
                >
                    {{ monthTitle }}
                </button>
                <button
                    type="button"
                    aria-label="Bulan berikutnya"
                    class="inline-flex size-10 items-center justify-center rounded-lg border bg-card text-foreground transition-colors hover:bg-accent"
                    @click="navigateMonth(calendar.next_month)"
                >
                    <ChevronRight class="size-4" aria-hidden="true" />
                </button>
            </div>
        </div>

        <!-- Hairline 4-Metric Month Summary -->
        <section
            aria-label="Ringkasan bulan ini"
            class="grid grid-cols-2 divide-y overflow-hidden rounded-xl border bg-card sm:grid-cols-4 sm:divide-x sm:divide-y-0"
        >
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Pemasukan Bulan Ini
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight text-emerald-600 tabular-nums sm:text-xl dark:text-emerald-400"
                >
                    <MoneyDisplay :amount="calendar.summary.total_income" />
                </p>
            </div>
            <div class="border-l p-4 sm:border-l-0 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Pengeluaran Bulan Ini
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight text-foreground tabular-nums sm:text-xl"
                >
                    <MoneyDisplay :amount="calendar.summary.total_expense" />
                </p>
            </div>
            <div class="p-4 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Arus Kas Bersih
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight tabular-nums sm:text-xl"
                    :class="
                        calendar.summary.net >= 0
                            ? 'text-emerald-600 dark:text-emerald-400'
                            : 'text-rose-600 dark:text-rose-400'
                    "
                >
                    {{ calendar.summary.net > 0 ? '+' : ''
                    }}<MoneyDisplay :amount="calendar.summary.net" />
                </p>
            </div>
            <div class="border-l p-4 sm:border-l-0 sm:p-5">
                <p class="text-xs font-medium text-muted-foreground">
                    Est. Tagihan &amp; Cicilan
                </p>
                <p
                    class="mt-1.5 text-lg font-semibold tracking-tight text-amber-700 tabular-nums sm:text-xl dark:text-amber-400"
                >
                    <MoneyDisplay
                        :amount="calendar.summary.upcoming_bills_total"
                    />
                </p>
            </div>
        </section>

        <!-- Split Calendar Grid + Day Inspector -->
        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">
            <!-- Calendar Grid -->
            <section
                aria-label="Grid tanggal bulanan"
                class="overflow-hidden rounded-xl border bg-card lg:col-span-7 xl:col-span-8"
            >
                <div
                    class="grid grid-cols-7 border-b bg-muted/20 text-center text-xs font-medium text-muted-foreground"
                >
                    <div
                        v-for="dayName in WEEKDAYS"
                        :key="dayName"
                        class="py-2.5"
                    >
                        {{ dayName }}
                    </div>
                </div>

                <div class="grid grid-cols-7 gap-px bg-border">
                    <div
                        v-for="blank in leadingBlanks"
                        :key="`blank-${blank}`"
                        class="min-h-14 bg-muted/15 sm:min-h-20"
                        aria-hidden="true"
                    />

                    <button
                        v-for="cell in gridCells"
                        :key="cell.date"
                        type="button"
                        class="group relative flex min-h-14 flex-col justify-between bg-card p-1.5 text-left transition-colors hover:bg-accent/50 focus-visible:z-10 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:min-h-20 sm:p-2"
                        :class="{
                            'bg-primary/5 ring-2 ring-primary ring-inset':
                                selectedDate === cell.date,
                        }"
                        :aria-label="`Tanggal ${cell.day}, ${cell.data?.events.length ?? 0} aktivitas`"
                        :aria-pressed="selectedDate === cell.date"
                        @click="selectedDate = cell.date"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span
                                class="inline-flex size-6 items-center justify-center rounded-full text-xs font-medium tabular-nums"
                                :class="
                                    cell.isToday
                                        ? 'bg-primary font-semibold text-primary-foreground'
                                        : selectedDate === cell.date
                                          ? 'font-semibold text-primary'
                                          : 'text-foreground'
                                "
                            >
                                {{ cell.day }}
                            </span>

                            <span
                                v-if="cell.data && cell.data.events.length > 0"
                                class="hidden text-[10px] font-medium text-muted-foreground tabular-nums sm:inline"
                            >
                                {{ cell.data.events.length }}
                            </span>
                        </div>

                        <!-- Dot indicators -->
                        <div
                            class="mt-auto flex flex-wrap items-center gap-1 pt-1"
                        >
                            <span
                                v-if="cell.hasIncome"
                                class="size-1.5 rounded-full bg-emerald-500"
                                title="Pemasukan"
                            />
                            <span
                                v-if="cell.hasExpense"
                                class="size-1.5 rounded-full bg-rose-500"
                                title="Pengeluaran"
                            />
                            <span
                                v-if="cell.hasBill"
                                class="size-1.5 rounded-full bg-amber-500"
                                title="Tagihan / Jatuh Tempo"
                            />
                            <span
                                v-if="cell.hasGoal"
                                class="size-1.5 rounded-full bg-blue-500"
                                title="Tenggat Target"
                            />
                            <span
                                v-if="cell.hasReceivable"
                                class="size-1.5 rounded-full bg-violet-500"
                                title="Jatuh Tempo Piutang"
                            />
                        </div>
                    </button>
                </div>

                <!-- Legend -->
                <div
                    class="flex flex-wrap items-center gap-x-4 gap-y-1.5 border-t px-4 py-3 text-[11px] text-muted-foreground"
                >
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-emerald-500" />
                        Pemasukan
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-rose-500" />
                        Pengeluaran
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-amber-500" />
                        Tagihan / Utang
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-blue-500" />
                        Target Tabungan
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2 rounded-full bg-violet-500" />
                        Piutang
                    </span>
                </div>
            </section>

            <!-- Selected Day Inspector -->
            <aside
                aria-label="Rincian aktivitas tanggal terpilih"
                class="flex flex-col overflow-hidden rounded-xl border bg-card lg:col-span-5 xl:col-span-4"
            >
                <div class="border-b px-5 py-4">
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p
                                class="text-[11px] font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Rincian Harian
                            </p>
                            <h2
                                class="mt-0.5 truncate text-base font-semibold text-foreground capitalize"
                            >
                                {{ selectedDateLabel }}
                            </h2>
                        </div>
                        <Link
                            href="/transactions/create"
                            class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
                            title="Catat transaksi baru"
                            aria-label="Catat transaksi baru"
                        >
                            <Plus class="size-4" aria-hidden="true" />
                        </Link>
                    </div>

                    <div
                        v-if="
                            selectedDayData.income > 0 ||
                            selectedDayData.expense > 0
                        "
                        class="mt-3 grid grid-cols-2 divide-x rounded-lg border text-xs"
                    >
                        <div class="px-3 py-2">
                            <p class="text-muted-foreground">Masuk</p>
                            <p
                                class="mt-0.5 font-semibold text-emerald-600 tabular-nums dark:text-emerald-400"
                            >
                                +<MoneyDisplay
                                    :amount="selectedDayData.income"
                                />
                            </p>
                        </div>
                        <div class="px-3 py-2">
                            <p class="text-muted-foreground">Keluar</p>
                            <p class="mt-0.5 font-semibold tabular-nums">
                                -<MoneyDisplay
                                    :amount="selectedDayData.expense"
                                />
                            </p>
                        </div>
                    </div>
                </div>

                <div :key="selectedDate" class="finova-panel-in flex-1">
                    <div
                        v-if="selectedDayData.events.length === 0"
                        class="flex flex-col items-center justify-center px-6 py-12 text-center"
                    >
                        <div
                            class="flex size-10 items-center justify-center rounded-xl bg-muted text-muted-foreground"
                        >
                            <CalendarDays class="size-5" aria-hidden="true" />
                        </div>
                        <p class="mt-3 text-sm font-medium text-foreground">
                            Belum ada jadwal atau transaksi
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Hari ini masih bersih dari transaksi dan tagihan.
                        </p>
                        <Link
                            href="/transactions/create"
                            class="mt-4 inline-flex min-h-10 items-center gap-1.5 rounded-lg border bg-card px-3.5 py-1.5 text-xs font-medium text-foreground transition-colors hover:bg-accent"
                        >
                            <Plus class="size-3.5" aria-hidden="true" />
                            Catat Transaksi
                        </Link>
                    </div>

                    <ul v-else class="divide-y">
                        <li
                            v-for="event in selectedDayData.events"
                            :key="event.id"
                        >
                            <Link
                                :href="event.href"
                                class="flex items-center justify-between gap-3 px-5 py-3.5 transition-colors hover:bg-accent/50"
                            >
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        class="flex size-8 shrink-0 items-center justify-center rounded-lg"
                                        :class="eventBadgeStyle(event).bg"
                                    >
                                        <component
                                            :is="eventBadgeStyle(event).icon"
                                            class="size-4"
                                            aria-hidden="true"
                                        />
                                    </span>
                                    <div class="min-w-0">
                                        <p
                                            class="truncate text-sm font-medium text-foreground"
                                        >
                                            {{ event.title }}
                                        </p>
                                        <p
                                            class="truncate text-xs text-muted-foreground"
                                        >
                                            {{ event.subtitle }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-1.5">
                                    <span
                                        class="text-sm font-semibold tabular-nums"
                                        :class="
                                            eventBadgeStyle(event).amountClass
                                        "
                                    >
                                        {{ eventBadgeStyle(event).prefix
                                        }}<MoneyDisplay
                                            :amount="event.amount"
                                        />
                                    </span>
                                    <ArrowRight
                                        class="size-3.5 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                </div>
                            </Link>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</template>
