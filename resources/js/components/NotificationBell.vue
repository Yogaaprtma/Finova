<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Bell,
    CheckCircle2,
    Clock,
    CreditCard,
    HandCoins,
    PiggyBank,
    Repeat,
    Target,
} from '@lucide/vue';
import { onMounted, ref } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

interface NotificationAlert {
    id: string;
    type: 'budget' | 'recurring' | 'liability' | 'goal' | 'receivable';
    severity: 'danger' | 'warning' | 'info' | 'success';
    title: string;
    message: string;
    href: string;
    meta: string;
}

const alerts = ref<NotificationAlert[]>([]);
const urgentCount = ref(0);
const isLoading = ref(false);
const hasLoaded = ref(false);

const fetchAlerts = async () => {
    isLoading.value = true;

    try {
        const res = await fetch('/notifications', {
            headers: { Accept: 'application/json' },
        });

        if (res.ok) {
            const json = await res.json();
            alerts.value = Array.isArray(json.items) ? json.items : [];
            urgentCount.value = Number(json.urgent_count || 0);
            hasLoaded.value = true;
        }
    } catch {
        // Ignore transient network errors
    } finally {
        isLoading.value = false;
    }
};

const iconForType = (type: NotificationAlert['type']) => {
    switch (type) {
        case 'budget':
            return PiggyBank;
        case 'recurring':
            return Repeat;
        case 'liability':
            return CreditCard;
        case 'goal':
            return Target;
        case 'receivable':
            return HandCoins;
        default:
            return Clock;
    }
};

const toneClasses = (severity: NotificationAlert['severity']) => {
    switch (severity) {
        case 'danger':
            return 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400';
        case 'warning':
            return 'bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400';
        case 'success':
            return 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400';
        default:
            return 'bg-primary/10 text-primary';
    }
};

onMounted(fetchAlerts);
</script>

<template>
    <DropdownMenu @update:open="(open) => open && fetchAlerts()">
        <DropdownMenuTrigger as-child>
            <button
                type="button"
                aria-label="Notifikasi dan pengingat"
                title="Notifikasi & Pengingat"
                class="relative inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
            >
                <Bell class="size-4.5" aria-hidden="true" />
                <span
                    v-if="alerts.length > 0"
                    class="absolute top-1.5 right-1.5 flex size-2 rounded-full"
                    :class="urgentCount > 0 ? 'bg-rose-500' : 'bg-primary'"
                    aria-hidden="true"
                />
            </button>
        </DropdownMenuTrigger>

        <DropdownMenuContent align="end" class="w-80 p-0 sm:w-96">
            <div class="flex items-center justify-between border-b px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-foreground">
                        Pengingat &amp; Notifikasi
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Anggaran, tagihan rutin, utang, piutang, dan target
                    </p>
                </div>
                <span
                    v-if="alerts.length > 0"
                    class="rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-muted-foreground tabular-nums"
                >
                    {{ alerts.length }}
                </span>
            </div>

            <div class="max-h-80 overflow-y-auto">
                <div v-if="isLoading && !hasLoaded" class="space-y-2 p-4">
                    <div class="h-12 animate-pulse rounded-lg bg-muted" />
                    <div class="h-12 animate-pulse rounded-lg bg-muted" />
                </div>

                <div
                    v-else-if="alerts.length === 0"
                    class="flex flex-col items-center justify-center px-4 py-8 text-center"
                >
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                        aria-hidden="true"
                    >
                        <CheckCircle2 class="size-5" />
                    </div>
                    <p class="mt-2.5 text-sm font-medium text-foreground">
                        Semua terpantau aman
                    </p>
                    <p class="mt-0.5 text-xs text-pretty text-muted-foreground">
                        Belum ada tagihan mendesak atau anggaran yang melewati
                        batas saat ini.
                    </p>
                </div>

                <div v-else class="divide-y divide-border">
                    <Link
                        v-for="item in alerts"
                        :key="item.id"
                        :href="item.href"
                        class="flex items-start gap-3 px-4 py-3 transition-colors hover:bg-accent/60"
                    >
                        <span
                            class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg"
                            :class="toneClasses(item.severity)"
                            aria-hidden="true"
                        >
                            <AlertTriangle
                                v-if="item.severity === 'danger'"
                                class="size-4"
                            />
                            <component
                                :is="iconForType(item.type)"
                                v-else
                                class="size-4"
                            />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p
                                class="text-xs font-semibold text-foreground sm:text-sm"
                            >
                                {{ item.title }}
                            </p>
                            <p
                                class="mt-0.5 text-xs text-pretty text-muted-foreground"
                            >
                                {{ item.message }}
                            </p>
                            <p
                                class="mt-1 text-[11px] font-medium text-muted-foreground/80"
                            >
                                {{ item.meta }}
                            </p>
                        </div>
                    </Link>
                </div>
            </div>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
