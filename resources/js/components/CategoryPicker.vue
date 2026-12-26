<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check, X } from '@lucide/vue';
import { computed } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import { getCategoryTintStyle } from '@/lib/transactions';

const props = defineProps<{
    modelValue: string | null;
    categories: any[];
    type?: string;
}>();

const emit = defineEmits(['update:modelValue']);

const filteredCategories = computed(() => {
    if (!props.type || props.type === 'transfer') {
        return [];
    }

    return (props.categories ?? []).filter(
        (c) => c.type === props.type && c.is_active !== false,
    );
});

const typeIndonesianLabel = computed(() =>
    props.type === 'income' ? 'pemasukan' : 'pengeluaran',
);

const selectCategory = (id: string) => {
    emit('update:modelValue', props.modelValue === id ? '' : id);
};
</script>

<template>
    <div v-if="filteredCategories.length > 0" class="space-y-2.5">
        <div
            class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-5"
            role="radiogroup"
            :aria-label="`Pilih kategori ${typeIndonesianLabel}`"
        >
            <label
                v-for="category in filteredCategories"
                :key="category.id"
                class="relative flex min-h-[82px] cursor-pointer flex-col items-center justify-center rounded-xl border border-border bg-background p-2.5 text-center transition-colors hover:bg-accent/50 has-[:checked]:border-primary has-[:checked]:bg-primary/[0.04] has-[:checked]:ring-1 has-[:checked]:ring-primary has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-ring/40"
            >
                <input
                    type="radio"
                    name="transaction_category"
                    :value="category.id"
                    :checked="modelValue === category.id"
                    class="sr-only"
                    @click="selectCategory(category.id)"
                />
                <span
                    v-if="modelValue === category.id"
                    class="absolute top-1.5 right-1.5 flex size-4 items-center justify-center rounded-full bg-primary text-primary-foreground"
                >
                    <Check class="size-2.5" aria-hidden="true" />
                </span>
                <div
                    class="mb-1.5 flex size-9 items-center justify-center rounded-xl"
                    :style="getCategoryTintStyle(category.color)"
                    aria-hidden="true"
                >
                    <CategoryIcon :icon="category.icon" class-name="size-4" />
                </div>
                <span
                    class="line-clamp-2 w-full px-0.5 text-center text-xs leading-tight font-medium text-foreground"
                >
                    {{ category.name }}
                </span>
            </label>
        </div>

        <div v-if="modelValue" class="flex items-center justify-end">
            <button
                type="button"
                @click="emit('update:modelValue', '')"
                class="inline-flex items-center gap-1 text-xs font-medium text-muted-foreground transition-colors hover:text-foreground"
            >
                <X class="size-3.5" aria-hidden="true" />
                Hapus pilihan kategori
            </button>
        </div>
    </div>

    <div
        v-else
        class="rounded-xl border border-dashed bg-background px-4 py-5 text-center text-xs text-muted-foreground"
    >
        <p>Belum ada kategori aktif untuk {{ typeIndonesianLabel }}.</p>
        <Link
            href="/categories"
            class="mt-1.5 inline-flex font-medium text-primary hover:underline"
        >
            Kelola Kategori →
        </Link>
    </div>
</template>
