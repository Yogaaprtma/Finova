<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BadgeCheck,
    CalendarClock,
    LogOut,
    MessageSquare,
    Palette,
    ShieldCheck,
    TriangleAlert,
    User,
} from '@lucide/vue';
import dayjs from 'dayjs';
import 'dayjs/locale/id';
import type { Component } from 'vue';
import { computed } from 'vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { logout } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';

type SettingsNavItem = {
    title: string;
    description: string;
    href: string;
    icon: Component;
};

const navItems: SettingsNavItem[] = [
    {
        title: 'Profil',
        description: 'Identitas & preferensi keuangan',
        href: editProfile().url,
        icon: User,
    },
    {
        title: 'Keamanan',
        description: 'Kata sandi, 2FA & passkey',
        href: editSecurity().url,
        icon: ShieldCheck,
    },
    {
        title: 'Tampilan',
        description: 'Mode terang, gelap & sistem',
        href: editAppearance().url,
        icon: Palette,
    },
];

const page = usePage();
const user = computed(() => page.props.auth.user);
const mustVerifyEmail = computed(() =>
    Boolean(page.props.auth?.mustVerifyEmail || page.props.mustVerifyEmail),
);
const { isCurrentOrParentUrl } = useCurrentUrl();

const userInitials = computed(() => {
    const raw = (user.value?.name || 'U').trim();
    const parts = raw.split(/\s+/).filter(Boolean);

    if (parts.length >= 2) {
        return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
    }

    return raw.slice(0, 2).toUpperCase();
});

const joinedLabel = computed(() => {
    if (!user.value?.created_at) {
        return null;
    }

    const parsed = dayjs(user.value.created_at).locale('id');

    return parsed.isValid() ? parsed.format('MMMM YYYY') : null;
});

const handleLogout = () => {
    router.flushAll();
};
</script>

<template>
    <div
        class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-5 px-4 pt-4 pb-[calc(6rem+env(safe-area-inset-bottom))] sm:px-6 sm:pt-6 lg:gap-6 lg:px-8 lg:pt-8 lg:pb-10"
    >
        <!-- Page Header -->
        <header
            class="flex flex-col items-start justify-between gap-2 sm:flex-row sm:items-end"
        >
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Pengaturan Akun
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Kelola profil pribadi, preferensi finansial, keamanan login,
                    dan tampilan aplikasi Finova Anda.
                </p>
            </div>
        </header>

        <!-- Account Identity Overview Card -->
        <section
            aria-label="Ringkasan akun"
            class="@container overflow-hidden rounded-xl border bg-card"
        >
            <div
                class="flex flex-col gap-4 p-4 sm:p-5 @xl:flex-row @xl:items-center @xl:justify-between"
            >
                <div class="flex min-w-0 items-center gap-3.5">
                    <Avatar
                        class="size-12 shrink-0 rounded-xl border bg-primary/10 text-primary sm:size-14"
                    >
                        <AvatarImage
                            v-if="user.avatar"
                            :src="user.avatar"
                            :alt="user.name"
                        />
                        <AvatarFallback
                            class="rounded-xl bg-primary/10 text-sm font-semibold text-primary sm:text-base"
                        >
                            {{ userInitials }}
                        </AvatarFallback>
                    </Avatar>

                    <div class="min-w-0">
                        <div
                            class="flex flex-wrap items-center gap-x-2 gap-y-1"
                        >
                            <p
                                class="truncate text-base font-semibold tracking-tight text-foreground sm:text-lg"
                            >
                                {{ user.name }}
                            </p>
                            <span
                                v-if="user.email_verified_at"
                                class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                            >
                                <BadgeCheck
                                    class="size-3 shrink-0"
                                    aria-hidden="true"
                                />
                                Email Terverifikasi
                            </span>
                            <span
                                v-else-if="mustVerifyEmail"
                                class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 dark:bg-amber-500/15 dark:text-amber-300"
                            >
                                <TriangleAlert
                                    class="size-3 shrink-0"
                                    aria-hidden="true"
                                />
                                Email Belum Verifikasi
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                            >
                                <BadgeCheck
                                    class="size-3 shrink-0"
                                    aria-hidden="true"
                                />
                                Akun Aktif
                            </span>
                        </div>

                        <p
                            class="mt-0.5 truncate text-xs text-muted-foreground sm:text-sm"
                        >
                            {{ user.email }}
                            <span v-if="joinedLabel" class="hidden sm:inline">
                                · Bergabung {{ joinedLabel }}
                            </span>
                        </p>
                    </div>
                </div>

                <!-- Quick Status Chips -->
                <div class="flex flex-wrap items-center gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-lg border bg-background px-2.5 py-1.5 text-xs font-medium text-foreground tabular-nums"
                    >
                        <CalendarClock
                            class="size-3.5 shrink-0 text-primary"
                            aria-hidden="true"
                        />
                        {{ user.default_currency || 'IDR' }} · Siklus Tgl
                        {{ user.month_start_day || 1 }}
                    </span>

                    <span
                        class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-medium"
                        :class="
                            user.whatsapp_number && user.whatsapp_verified
                                ? 'border-emerald-500/25 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                : user.whatsapp_number
                                  ? 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300'
                                  : 'bg-background text-muted-foreground'
                        "
                    >
                        <BadgeCheck
                            v-if="
                                user.whatsapp_number && user.whatsapp_verified
                            "
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <TriangleAlert
                            v-else-if="user.whatsapp_number"
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        <MessageSquare
                            v-else
                            class="size-3.5 shrink-0"
                            aria-hidden="true"
                        />
                        {{
                            user.whatsapp_number && user.whatsapp_verified
                                ? 'WA Terverifikasi'
                                : user.whatsapp_number
                                  ? 'WA Belum Verifikasi'
                                  : 'Bot WA Belum Tertaut'
                        }}
                    </span>
                </div>
            </div>
        </section>

        <!-- Mobile (< md): Clean Hairline-Bottom Horizontal Tabs -->
        <div class="border-b border-border md:hidden">
            <nav
                aria-label="Bagian pengaturan"
                class="finova-scroll-fade -mb-px flex items-center gap-1"
            >
                <Link
                    v-for="item in navItems"
                    :key="toUrl(item.href)"
                    :href="item.href"
                    :aria-current="
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    "
                    class="relative inline-flex min-h-11 flex-1 shrink-0 items-center justify-center gap-2 px-3 text-sm whitespace-nowrap transition-colors focus-visible:rounded-md focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                    :class="
                        isCurrentOrParentUrl(item.href)
                            ? 'font-semibold text-foreground after:absolute after:inset-x-0 after:bottom-0 after:h-0.5 after:bg-primary'
                            : 'font-medium text-muted-foreground hover:text-foreground'
                    "
                >
                    <component
                        :is="item.icon"
                        class="size-4 shrink-0"
                        :class="
                            isCurrentOrParentUrl(item.href)
                                ? 'text-primary'
                                : 'text-muted-foreground'
                        "
                        aria-hidden="true"
                    />
                    <span>{{ item.title }}</span>
                </Link>
            </nav>
        </div>

        <!-- Tablet (md to < lg): 3-Column Architectural Section Cards -->
        <nav
            aria-label="Bagian pengaturan"
            class="hidden grid-cols-3 gap-3 md:grid lg:hidden"
        >
            <Link
                v-for="item in navItems"
                :key="toUrl(item.href)"
                :href="item.href"
                :aria-current="
                    isCurrentOrParentUrl(item.href) ? 'page' : undefined
                "
                class="flex min-h-14 items-center gap-3 rounded-xl border bg-card p-3.5 transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                :class="
                    isCurrentOrParentUrl(item.href)
                        ? 'border-primary bg-primary/[0.04]'
                        : 'border-border hover:border-foreground/20'
                "
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                    :class="
                        isCurrentOrParentUrl(item.href)
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                    aria-hidden="true"
                >
                    <component :is="item.icon" class="size-4" />
                </span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-foreground">
                        {{ item.title }}
                    </span>
                    <span class="block truncate text-xs text-muted-foreground">
                        {{ item.description }}
                    </span>
                </span>
            </Link>
        </nav>

        <!-- Desktop Body Layout (Sticky Left Rail + Content) -->
        <div class="flex flex-col lg:flex-row lg:items-start lg:gap-8">
            <aside class="hidden w-60 shrink-0 lg:sticky lg:top-6 lg:block">
                <div class="overflow-hidden rounded-xl border bg-card p-2">
                    <nav aria-label="Bagian pengaturan" class="space-y-1">
                        <Link
                            v-for="item in navItems"
                            :key="toUrl(item.href)"
                            :href="item.href"
                            :aria-current="
                                isCurrentOrParentUrl(item.href)
                                    ? 'page'
                                    : undefined
                            "
                            class="flex items-center gap-3 rounded-lg px-3 py-2.5 transition-colors focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                            :class="
                                isCurrentOrParentUrl(item.href)
                                    ? 'bg-primary/10 text-foreground'
                                    : 'text-muted-foreground hover:bg-accent hover:text-foreground'
                            "
                        >
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg"
                                :class="
                                    isCurrentOrParentUrl(item.href)
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted text-muted-foreground'
                                "
                                aria-hidden="true"
                            >
                                <component :is="item.icon" class="size-4" />
                            </span>
                            <span class="min-w-0">
                                <span
                                    class="block text-sm leading-tight"
                                    :class="
                                        isCurrentOrParentUrl(item.href)
                                            ? 'font-semibold text-foreground'
                                            : 'font-medium'
                                    "
                                >
                                    {{ item.title }}
                                </span>
                                <span
                                    class="mt-0.5 block truncate text-[11px] text-muted-foreground"
                                >
                                    {{ item.description }}
                                </span>
                            </span>
                        </Link>
                    </nav>

                    <div class="mt-2 border-t pt-2">
                        <Link
                            :href="logout()"
                            as="button"
                            class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-muted-foreground transition-colors hover:bg-destructive/10 hover:text-destructive focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
                            @click="handleLogout"
                        >
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-muted/80"
                                aria-hidden="true"
                            >
                                <LogOut class="size-4" />
                            </span>
                            <span>Keluar Akun</span>
                        </Link>
                    </div>
                </div>
            </aside>

            <!-- Active Settings Section Content -->
            <div class="min-w-0 flex-1 space-y-5 lg:space-y-6">
                <slot />
            </div>
        </div>
    </div>
</template>
