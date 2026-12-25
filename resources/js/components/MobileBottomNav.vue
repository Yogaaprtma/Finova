<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    ArrowRightLeft,
    Calculator,
    CalendarDays,
    ChartColumn,
    CreditCard,
    Eye,
    EyeOff,
    HandCoins,
    LayoutGrid,
    Menu,
    PiggyBank,
    PlusCircle,
    Repeat,
    Settings,
    Tags,
    Target,
    TrendingUp,
    Wallet,
} from '@lucide/vue';
import { ref } from 'vue';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { usePrivacyMode } from '@/composables/usePrivacyMode';
import { dashboard } from '@/routes';

const { isCurrentUrl } = useCurrentUrl();
const { isPrivacyHidden, togglePrivacyMode } = usePrivacyMode();
const isMenuOpen = ref(false);

const isActive = (href: string) => {
    if (href === String(dashboard())) {
        return isCurrentUrl(href);
    }

    if (typeof window === 'undefined') {
        return false;
    }

    return window.location.pathname.startsWith(href);
};

const menuShortcuts = [
    { title: 'Rekening', href: '/accounts', icon: Wallet },
    { title: 'Aset & Investasi', href: '/assets', icon: TrendingUp },
    { title: 'Utang', href: '/liabilities', icon: CreditCard },
    { title: 'Anggaran', href: '/budgets', icon: PiggyBank },
    { title: 'Target Tabungan', href: '/goals', icon: Target },
    { title: 'Piutang', href: '/receivables', icon: HandCoins },
    { title: 'Kalender', href: '/calendar', icon: CalendarDays },
    { title: 'Simulasi & Skor', href: '/tools', icon: Calculator },
    { title: 'Berulang', href: '/recurring-transactions', icon: Repeat },
    { title: 'Kategori', href: '/categories', icon: Tags },
    { title: 'Bot AI & Log', href: '/activity', icon: Activity },
    { title: 'Pengaturan', href: '/settings/profile', icon: Settings },
];
</script>

<template>
    <nav
        aria-label="Navigasi utama"
        class="pb-safe-area-inset-bottom fixed right-0 bottom-0 left-0 z-50 flex items-center justify-around border-t border-border bg-background/85 backdrop-blur-md md:hidden print:hidden"
    >
        <Link
            :href="dashboard()"
            class="flex min-h-12 min-w-[60px] flex-col items-center justify-center gap-1 px-2.5 py-2"
            :class="
                isActive(String(dashboard()))
                    ? 'text-primary'
                    : 'text-muted-foreground hover:text-foreground'
            "
        >
            <LayoutGrid
                class="size-5.5"
                :class="isActive(String(dashboard())) ? 'stroke-[2.25px]' : ''"
                aria-hidden="true"
            />
            <span class="text-[10px] font-medium">Beranda</span>
        </Link>

        <Link
            href="/transactions"
            class="flex min-h-12 min-w-[60px] flex-col items-center justify-center gap-1 px-2.5 py-2"
            :class="
                isActive('/transactions') && !isActive('/transactions/create')
                    ? 'text-primary'
                    : 'text-muted-foreground hover:text-foreground'
            "
        >
            <ArrowRightLeft
                class="size-5.5"
                :class="
                    isActive('/transactions') &&
                    !isActive('/transactions/create')
                        ? 'stroke-[2.25px]'
                        : ''
                "
                aria-hidden="true"
            />
            <span class="text-[10px] font-medium">Transaksi</span>
        </Link>

        <!-- Floating Quick Transaction Button -->
        <div class="relative -top-5 flex justify-center">
            <Link
                href="/transactions/create"
                aria-label="Catat transaksi baru"
                class="flex size-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg ring-4 shadow-primary/30 ring-background transition-transform hover:scale-105 active:scale-95"
            >
                <PlusCircle class="size-7" aria-hidden="true" />
            </Link>
        </div>

        <Link
            href="/reports"
            class="flex min-h-12 min-w-[60px] flex-col items-center justify-center gap-1 px-2.5 py-2"
            :class="
                isActive('/reports')
                    ? 'text-primary'
                    : 'text-muted-foreground hover:text-foreground'
            "
        >
            <ChartColumn
                class="size-5.5"
                :class="isActive('/reports') ? 'stroke-[2.25px]' : ''"
                aria-hidden="true"
            />
            <span class="text-[10px] font-medium">Laporan</span>
        </Link>

        <button
            type="button"
            aria-label="Buka semua menu Finova"
            class="flex min-h-12 min-w-[60px] flex-col items-center justify-center gap-1 px-2.5 py-2"
            :class="
                isMenuOpen
                    ? 'text-primary'
                    : 'text-muted-foreground hover:text-foreground'
            "
            @click="isMenuOpen = true"
        >
            <Menu class="size-5.5" aria-hidden="true" />
            <span class="text-[10px] font-medium">Lainnya</span>
        </button>
    </nav>

    <!-- Bottom Sheet Drawer for All Modules -->
    <Sheet v-model:open="isMenuOpen">
        <SheetContent
            side="bottom"
            class="pb-safe rounded-t-2xl px-4 pt-4 pb-6 md:hidden"
        >
            <SheetHeader class="mb-3 text-left">
                <SheetTitle class="text-base font-semibold">
                    Semua Menu Finova
                </SheetTitle>
                <SheetDescription class="text-xs">
                    Akses cepat seluruh modul keuangan dan pengaturan akun Anda.
                </SheetDescription>
            </SheetHeader>

            <div class="grid grid-cols-3 gap-2">
                <Link
                    v-for="item in menuShortcuts"
                    :key="item.href"
                    :href="item.href"
                    class="flex min-h-20 flex-col items-center justify-center gap-1.5 rounded-xl border p-2.5 text-center transition-colors"
                    :class="
                        isActive(item.href)
                            ? 'border-primary bg-primary/10 text-primary'
                            : 'border-border bg-card text-foreground hover:bg-accent'
                    "
                    @click="isMenuOpen = false"
                >
                    <component
                        :is="item.icon"
                        class="size-5 shrink-0"
                        aria-hidden="true"
                    />
                    <span class="text-[11px] leading-tight font-medium">
                        {{ item.title }}
                    </span>
                </Link>
            </div>

            <div class="mt-3 border-t pt-3">
                <button
                    type="button"
                    class="flex min-h-11 w-full items-center justify-between rounded-xl border bg-card px-3.5 text-sm font-medium text-foreground transition-colors hover:bg-accent"
                    @click="togglePrivacyMode"
                >
                    <span class="inline-flex items-center gap-2.5">
                        <EyeOff
                            v-if="isPrivacyHidden"
                            class="size-4 text-primary"
                            aria-hidden="true"
                        />
                        <Eye
                            v-else
                            class="size-4 text-muted-foreground"
                            aria-hidden="true"
                        />
                        Mode Privasi (Sembunyikan Saldo)
                    </span>
                    <span
                        class="rounded-md px-2 py-0.5 text-xs font-medium"
                        :class="
                            isPrivacyHidden
                                ? 'bg-primary/10 text-primary'
                                : 'bg-muted text-muted-foreground'
                        "
                    >
                        {{ isPrivacyHidden ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </button>
            </div>
        </SheetContent>
    </Sheet>
</template>
