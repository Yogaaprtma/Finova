<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Loader2, Save } from '@lucide/vue';
import CategoryFormFields from '@/components/CategoryFormFields.vue';
import type { CategoryItem, CategoryTypeValue } from '@/lib/categories';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kategori',
                href: '/categories',
            },
            {
                title: 'Tambah Kategori',
                href: '/categories/create',
            },
        ],
    },
});

const props = defineProps<{
    parentCategories: CategoryItem[];
    categoryTypes: string[];
}>();

const resolveInitialSelection = (): {
    type: CategoryTypeValue;
    parentId: string | null;
} => {
    if (typeof window === 'undefined') {
        return { type: 'expense', parentId: null };
    }

    const params = new URLSearchParams(window.location.search);
    const queryParentId = params.get('parent_id');
    const queryType = params.get('type');

    if (queryParentId) {
        const matchedParent = props.parentCategories.find(
            (p) => p.id === queryParentId,
        );

        if (matchedParent) {
            return {
                type: matchedParent.type,
                parentId: matchedParent.id,
            };
        }
    }

    if (
        queryType &&
        (props.categoryTypes ?? ['expense', 'income']).includes(queryType)
    ) {
        return {
            type: queryType as CategoryTypeValue,
            parentId: null,
        };
    }

    return { type: 'expense', parentId: null };
};

const initial = resolveInitialSelection();

const form = useForm({
    name: '',
    type: initial.type,
    parent_id: initial.parentId as string | null,
    icon: 'tag',
    color: '#3b82f6',
    is_active: true,
    sort_order: 0,
});

const submit = () => {
    form.post('/categories');
};
</script>

<template>
    <Head title="Tambah Kategori" />

    <div
        class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <!-- Header -->
        <div class="flex items-start gap-3">
            <Link
                href="/categories"
                aria-label="Kembali ke daftar kategori"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Tambah Kategori
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Buat kategori baru atau subkategori untuk mengelompokkan
                    transaksi Anda.
                </p>
            </div>
        </div>

        <!-- Form Card -->
        <form
            class="overflow-hidden rounded-xl border bg-card"
            @submit.prevent="submit"
        >
            <CategoryFormFields
                v-model:name="form.name"
                v-model:type="form.type"
                v-model:parent-id="form.parent_id"
                v-model:icon="form.icon"
                v-model:color="form.color"
                v-model:is-active="form.is_active"
                :parent-categories="parentCategories"
                :category-types="categoryTypes"
                :errors="form.errors"
            />

            <div
                class="flex flex-col-reverse items-stretch justify-end gap-2.5 border-t px-4 py-4 sm:flex-row sm:items-center sm:px-6"
            >
                <Link
                    href="/categories"
                    class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent sm:min-h-10"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 sm:min-h-10"
                >
                    <Loader2
                        v-if="form.processing"
                        class="size-4 animate-spin"
                        aria-hidden="true"
                    />
                    <Save v-else class="size-4" aria-hidden="true" />
                    {{ form.processing ? 'Menyimpan...' : 'Simpan Kategori' }}
                </button>
            </div>
        </form>
    </div>
</template>
