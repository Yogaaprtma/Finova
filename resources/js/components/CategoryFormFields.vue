<script setup lang="ts">
import { Check, ChevronDown, Lock, Palette } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import InputError from '@/components/InputError.vue';
import {
    CATEGORY_COLOR_OPTIONS,
    CATEGORY_EMOJI_OPTIONS,
    CATEGORY_ICON_OPTIONS,
    getCategoryTintStyle,
    getCategoryTypeMeta,
    isLucideCategoryIcon,
} from '@/lib/categories';
import type { CategoryItem, CategoryTypeValue } from '@/lib/categories';

const props = withDefaults(
    defineProps<{
        parentCategories: CategoryItem[];
        categoryTypes: string[];
        errors: Record<string, string | undefined>;
        isSystem?: boolean;
        showActiveToggle?: boolean;
    }>(),
    {
        isSystem: false,
        showActiveToggle: false,
    },
);

const name = defineModel<string>('name', { required: true });
const type = defineModel<CategoryTypeValue>('type', { required: true });
const parentId = defineModel<string | null>('parentId', { required: true });
const icon = defineModel<string>('icon', { required: true });
const color = defineModel<string>('color', { required: true });
const isActive = defineModel<boolean>('isActive', { default: true });

const iconTab = ref<'lucide' | 'emoji'>(
    isLucideCategoryIcon(icon.value) ? 'lucide' : 'emoji',
);

const orderedTypes = computed<CategoryTypeValue[]>(() => {
    const preferred: CategoryTypeValue[] = ['expense', 'income', 'transfer'];
    const allowed = new Set(props.categoryTypes ?? ['expense', 'income']);
    const result = preferred.filter((t) => allowed.has(t));

    return result.length > 0 ? result : ['expense', 'income'];
});

const filteredParents = computed(() =>
    (props.parentCategories ?? []).filter((p) => p.type === type.value),
);

// Clear parent_id if user switches category type to one that doesn't match the selected parent
watch(type, (nextType) => {
    if (!parentId.value) {
        return;
    }

    const parent = props.parentCategories.find((p) => p.id === parentId.value);

    if (parent && parent.type !== nextType) {
        parentId.value = null;
    }
});

const selectedParent = computed(
    () => filteredParents.value.find((p) => p.id === parentId.value) ?? null,
);

const activeTypeMeta = computed(() => getCategoryTypeMeta(type.value));

const normalizedColor = computed(() =>
    (color.value || '#3b82f6').toLowerCase(),
);

const isPresetColor = computed(() =>
    CATEGORY_COLOR_OPTIONS.some(
        (opt) => opt.value.toLowerCase() === normalizedColor.value,
    ),
);
</script>

<template>
    <div class="flex flex-col">
        <!-- Live Preview Strip -->
        <div
            class="flex items-center justify-between gap-3 border-b px-4 py-4 sm:px-6"
        >
            <div class="flex min-w-0 items-center gap-3.5">
                <div
                    class="flex size-11 shrink-0 items-center justify-center rounded-xl transition-colors"
                    :style="getCategoryTintStyle(color)"
                >
                    <CategoryIcon :icon="icon" class-name="size-5" />
                </div>
                <div class="min-w-0">
                    <p
                        class="truncate text-sm font-semibold text-foreground sm:text-base"
                        :class="{
                            'text-muted-foreground line-through': !isActive,
                        }"
                    >
                        {{ name.trim() || 'Pratinjau Kategori' }}
                    </p>
                    <div
                        class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted-foreground"
                    >
                        <span
                            class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] font-medium"
                            :class="activeTypeMeta.badgeClass"
                        >
                            {{ activeTypeMeta.label }}
                        </span>
                        <span v-if="selectedParent" class="truncate">
                            Sub dari {{ selectedParent.name }}
                        </span>
                        <span v-else>Kategori utama</span>
                        <span
                            v-if="!isActive"
                            class="text-amber-600 dark:text-amber-400"
                        >
                            · Nonaktif
                        </span>
                    </div>
                </div>
            </div>

            <span
                class="hidden shrink-0 font-mono text-xs text-muted-foreground uppercase sm:inline"
            >
                {{ normalizedColor }}
            </span>
        </div>

        <!-- Form Body -->
        <div class="flex flex-col gap-6 p-4 sm:p-6">
            <!-- Jenis Kategori (Layout-stable Choice Cards) -->
            <fieldset class="flex flex-col gap-2">
                <legend class="text-sm font-medium text-foreground">
                    Jenis Kategori
                </legend>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <label
                        v-for="t in orderedTypes"
                        :key="t"
                        class="finova-choice-card relative flex min-h-14 cursor-pointer items-center gap-3 rounded-xl bg-background px-3.5 py-3"
                    >
                        <input
                            v-model="type"
                            type="radio"
                            name="category_type"
                            :value="t"
                            :disabled="isSystem"
                            class="sr-only"
                        />
                        <span
                            class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                            :class="getCategoryTypeMeta(t).badgeClass"
                            aria-hidden="true"
                        >
                            <component
                                :is="getCategoryTypeMeta(t).icon"
                                class="size-4"
                            />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span
                                class="block text-sm font-semibold text-foreground"
                            >
                                {{ getCategoryTypeMeta(t).label }}
                            </span>
                            <span
                                class="block truncate text-xs text-muted-foreground"
                            >
                                {{ getCategoryTypeMeta(t).description }}
                            </span>
                        </span>
                        <span
                            v-if="type === t"
                            class="flex size-5 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground"
                            aria-hidden="true"
                        >
                            <Check class="size-3" />
                        </span>
                    </label>
                </div>

                <p
                    v-if="isSystem"
                    class="inline-flex items-center gap-1.5 text-xs text-muted-foreground"
                >
                    <Lock class="size-3.5 shrink-0" aria-hidden="true" />
                    Jenis kategori bawaan sistem tidak dapat diubah.
                </p>
                <InputError :message="errors.type" />
            </fieldset>

            <!-- Nama & Kategori Induk -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="budget-field-group flex flex-col gap-1.5">
                    <label
                        for="category-name"
                        class="text-sm font-medium text-foreground"
                    >
                        Nama Kategori
                    </label>
                    <input
                        id="category-name"
                        v-model="name"
                        type="text"
                        required
                        maxlength="255"
                        autocomplete="off"
                        placeholder="cth. Belanja Bulanan, Gaji, Kopi"
                        class="min-h-11 w-full rounded-lg border border-input bg-background px-3 py-2 text-base text-foreground transition-colors placeholder:text-muted-foreground focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                    />
                    <InputError :message="errors.name" />
                </div>

                <div class="flex flex-col gap-1.5">
                    <label
                        for="category-parent"
                        class="text-sm font-medium text-foreground"
                    >
                        Kategori Induk
                        <span class="font-normal text-muted-foreground">
                            (Opsional)
                        </span>
                    </label>
                    <div class="relative">
                        <select
                            id="category-parent"
                            v-model="parentId"
                            class="min-h-11 w-full appearance-none rounded-lg border border-input bg-background py-2 pr-9 pl-3 text-base text-foreground transition-colors focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        >
                            <option :value="null">
                                Tanpa induk (Kategori utama)
                            </option>
                            <option
                                v-for="parent in filteredParents"
                                :key="parent.id"
                                :value="parent.id"
                            >
                                {{ parent.name }}
                            </option>
                        </select>
                        <ChevronDown
                            class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-muted-foreground"
                            aria-hidden="true"
                        />
                    </div>
                    <p
                        v-if="filteredParents.length === 0"
                        class="text-xs text-muted-foreground"
                    >
                        Belum ada kategori induk untuk
                        {{ activeTypeMeta.label.toLowerCase() }}.
                    </p>
                    <InputError :message="errors.parent_id" />
                </div>
            </div>

            <!-- Pilih Ikon (Vektor & Emoji) -->
            <fieldset class="flex flex-col gap-2.5">
                <div class="flex items-center justify-between gap-2">
                    <legend class="text-sm font-medium text-foreground">
                        Ikon Kategori
                    </legend>
                    <div
                        class="inline-flex rounded-lg border bg-background p-0.5 text-xs"
                        role="group"
                        aria-label="Mode pilihan ikon"
                    >
                        <button
                            type="button"
                            class="rounded-md px-2.5 py-1 font-medium transition-colors"
                            :class="
                                iconTab === 'lucide'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="iconTab = 'lucide'"
                        >
                            Ikon Vektor
                        </button>
                        <button
                            type="button"
                            class="rounded-md px-2.5 py-1 font-medium transition-colors"
                            :class="
                                iconTab === 'emoji'
                                    ? 'bg-primary text-primary-foreground'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            @click="iconTab = 'emoji'"
                        >
                            Emoji
                        </button>
                    </div>
                </div>

                <!-- Vector Icon Radio Grid -->
                <div
                    v-if="iconTab === 'lucide'"
                    class="grid grid-cols-5 gap-2 sm:grid-cols-7"
                >
                    <label
                        v-for="opt in CATEGORY_ICON_OPTIONS"
                        :key="opt.value"
                        :title="opt.label"
                        class="finova-choice-card relative flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-background transition-colors hover:bg-accent/50"
                    >
                        <input
                            v-model="icon"
                            type="radio"
                            name="category_icon"
                            :value="opt.value"
                            :aria-label="opt.label"
                            class="sr-only"
                        />
                        <CategoryIcon
                            :icon="opt.value"
                            class-name="size-4.5"
                            :style="icon === opt.value ? { color } : undefined"
                        />
                        <span
                            v-if="icon === opt.value"
                            class="absolute -top-1.5 -right-1.5 flex size-4 items-center justify-center rounded-full bg-primary text-primary-foreground"
                            aria-hidden="true"
                        >
                            <Check class="size-2.5" />
                        </span>
                    </label>
                </div>

                <!-- Emoji Radio Grid -->
                <div v-else class="grid grid-cols-5 gap-2 sm:grid-cols-8">
                    <label
                        v-for="opt in CATEGORY_EMOJI_OPTIONS"
                        :key="opt.value"
                        :title="opt.label"
                        class="finova-choice-card relative flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-background text-lg transition-colors hover:bg-accent/50"
                    >
                        <input
                            v-model="icon"
                            type="radio"
                            name="category_icon"
                            :value="opt.value"
                            :aria-label="`Emoji ${opt.label}`"
                            class="sr-only"
                        />
                        <span aria-hidden="true">{{ opt.value }}</span>
                        <span
                            v-if="icon === opt.value"
                            class="absolute -top-1.5 -right-1.5 flex size-4 items-center justify-center rounded-full bg-primary text-primary-foreground"
                            aria-hidden="true"
                        >
                            <Check class="size-2.5" />
                        </span>
                    </label>
                </div>

                <InputError :message="errors.icon" />
            </fieldset>

            <!-- Pilih Warna -->
            <fieldset class="flex flex-col gap-2.5">
                <legend class="text-sm font-medium text-foreground">
                    Warna Aksen
                </legend>
                <div class="flex flex-wrap items-center gap-2">
                    <label
                        v-for="opt in CATEGORY_COLOR_OPTIONS"
                        :key="opt.value"
                        :title="opt.label"
                        class="relative flex size-10 cursor-pointer items-center justify-center rounded-full transition-transform hover:scale-105 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ring"
                    >
                        <input
                            v-model="color"
                            type="radio"
                            name="category_color"
                            :value="opt.value"
                            :aria-label="`Pilih warna ${opt.label}`"
                            class="sr-only"
                        />
                        <span
                            class="flex size-8 items-center justify-center rounded-full text-white"
                            :class="
                                normalizedColor === opt.value.toLowerCase()
                                    ? 'ring-2 ring-foreground ring-offset-2 ring-offset-card'
                                    : ''
                            "
                            :style="{ backgroundColor: opt.value }"
                            aria-hidden="true"
                        >
                            <Check
                                v-if="
                                    normalizedColor === opt.value.toLowerCase()
                                "
                                class="size-4 stroke-[2.75]"
                            />
                        </span>
                    </label>

                    <!-- Custom Hex Color Picker -->
                    <label
                        title="Pilih warna kustom"
                        class="relative flex size-10 cursor-pointer items-center justify-center rounded-full has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ring"
                    >
                        <input
                            v-model="color"
                            type="color"
                            aria-label="Pilih warna kustom"
                            class="sr-only"
                        />
                        <span
                            class="flex size-8 items-center justify-center rounded-full border border-dashed border-muted-foreground/50 text-muted-foreground transition-colors hover:border-foreground hover:text-foreground"
                            :class="
                                !isPresetColor
                                    ? 'border-solid text-white ring-2 ring-foreground ring-offset-2 ring-offset-card'
                                    : 'bg-background'
                            "
                            :style="
                                !isPresetColor
                                    ? { backgroundColor: color }
                                    : undefined
                            "
                            aria-hidden="true"
                        >
                            <Check
                                v-if="!isPresetColor"
                                class="size-4 stroke-[2.75]"
                            />
                            <Palette v-else class="size-4" />
                        </span>
                    </label>
                </div>
                <InputError :message="errors.color" />
            </fieldset>

            <!-- Status Aktif (Edit Mode) -->
            <div v-if="showActiveToggle" class="border-t pt-4">
                <label
                    for="category-is-active"
                    class="inline-flex min-h-11 cursor-pointer items-start gap-3"
                >
                    <input
                        id="category-is-active"
                        v-model="isActive"
                        type="checkbox"
                        class="finova-checkbox mt-0.5"
                    />
                    <span class="flex flex-col">
                        <span class="text-sm font-medium text-foreground">
                            Kategori Aktif
                        </span>
                        <span class="text-xs text-pretty text-muted-foreground">
                            Tampilkan kategori ini saat mencatat transaksi,
                            transaksi berulang, atau anggaran baru.
                        </span>
                    </span>
                </label>
                <InputError :message="errors.is_active" />
            </div>
        </div>
    </div>
</template>
