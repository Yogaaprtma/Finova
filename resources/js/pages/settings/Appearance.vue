<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Monitor, Moon, Palette, Sun } from '@lucide/vue';
import { computed } from 'vue';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import { useAppearance } from '@/composables/useAppearance';
import { edit } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Pengaturan',
                href: editProfile(),
            },
            {
                title: 'Tampilan',
                href: edit(),
            },
        ],
    },
});

const { appearance, resolvedAppearance } = useAppearance();

const activeStatusText = computed(() => {
    const activeLabel =
        resolvedAppearance.value === 'dark' ? 'Mode Gelap' : 'Mode Terang';

    if (appearance.value === 'system') {
        return `${activeLabel} (mengikuti pengaturan perangkat)`;
    }

    return activeLabel;
});
</script>

<template>
    <Head title="Pengaturan Tampilan" />

    <div class="space-y-5 lg:space-y-6">
        <section
            class="overflow-hidden rounded-xl border bg-card text-card-foreground"
        >
            <div class="flex items-start gap-3 border-b px-4 py-4 sm:px-6">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                    aria-hidden="true"
                >
                    <Palette class="size-4.5" />
                </span>
                <div class="min-w-0">
                    <h2
                        class="text-base font-semibold tracking-tight text-balance"
                    >
                        Tema Aplikasi
                    </h2>
                    <p
                        class="mt-0.5 text-xs text-pretty text-muted-foreground sm:text-sm"
                    >
                        Pilih tampilan warna yang paling nyaman untuk memantau
                        keuangan Anda di web, tablet, maupun ponsel.
                    </p>
                </div>
            </div>

            <div class="p-4 sm:p-6">
                <AppearanceTabs />
            </div>

            <div
                class="flex flex-wrap items-center justify-between gap-2 border-t px-4 py-3.5 text-xs text-muted-foreground sm:px-6"
            >
                <span class="inline-flex items-center gap-1.5 font-medium">
                    <Monitor
                        v-if="appearance === 'system'"
                        class="size-3.5 text-primary"
                        aria-hidden="true"
                    />
                    <Moon
                        v-else-if="resolvedAppearance === 'dark'"
                        class="size-3.5 text-primary"
                        aria-hidden="true"
                    />
                    <Sun
                        v-else
                        class="size-3.5 text-primary"
                        aria-hidden="true"
                    />
                    Aktif saat ini:
                    <span class="text-foreground">{{ activeStatusText }}</span>
                </span>

                <span>Preferensi tersimpan otomatis di perangkat ini.</span>
            </div>
        </section>
    </div>
</template>
