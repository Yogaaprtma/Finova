<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Loader2, Save, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import CategoryFormFields from '@/components/CategoryFormFields.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { CategoryItem } from '@/lib/categories';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Kategori',
                href: '/categories',
            },
            {
                title: 'Edit Kategori',
                href: '#',
            },
        ],
    },
});

const props = defineProps<{
    category: CategoryItem;
    parentCategories: CategoryItem[];
    categoryTypes: string[];
}>();

const form = useForm({
    name: props.category.name,
    type: props.category.type,
    parent_id: props.category.parent_id as string | null,
    icon: props.category.icon || 'tag',
    color: props.category.color || '#3b82f6',
    is_active: props.category.is_active,
    sort_order: props.category.sort_order ?? 0,
});

const submit = () => {
    form.put(`/categories/${props.category.id}`);
};

const showDeleteDialog = ref(false);
const isDeleting = ref(false);

const executeDelete = () => {
    isDeleting.value = true;
    router.delete(`/categories/${props.category.id}`, {
        onFinish: () => {
            isDeleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Edit ${category.name}`" />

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
                    Edit Kategori
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Perbarui nama, ikon, warna, atau status aktif kategori
                    <span class="font-medium text-foreground">
                        {{ category.name }} </span
                    >.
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
                :is-system="category.is_system"
                show-active-toggle
            />

            <div
                class="flex flex-col-reverse items-stretch justify-between gap-3 border-t px-4 py-4 sm:flex-row sm:items-center sm:px-6"
            >
                <div>
                    <button
                        v-if="!category.is_system"
                        type="button"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-1.5 rounded-lg border border-destructive/30 px-3.5 text-sm font-medium text-destructive transition-colors hover:bg-destructive/10 sm:min-h-10 sm:w-auto"
                        @click="showDeleteDialog = true"
                    >
                        <Trash2 class="size-4" aria-hidden="true" />
                        Hapus Kategori
                    </button>
                </div>

                <div
                    class="flex flex-col-reverse items-stretch gap-2.5 sm:flex-row sm:items-center"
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
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Simpan Perubahan'
                        }}
                    </button>
                </div>
            </div>
        </form>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="showDeleteDialog">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Kategori?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus kategori
                        <span class="font-semibold text-foreground">
                            "{{ category.name }}" </span
                        >? Transaksi yang sudah menggunakan kategori ini tetap
                        tersimpan sebagai Tanpa Kategori.
                    </DialogDescription>
                </DialogHeader>

                <DialogFooter>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground transition-colors hover:bg-accent disabled:opacity-50 sm:min-h-10"
                        @click="showDeleteDialog = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-destructive px-4 text-sm font-medium text-destructive-foreground transition-colors hover:bg-destructive/90 disabled:opacity-50 sm:min-h-10"
                        @click="executeDelete"
                    >
                        <Loader2
                            v-if="isDeleting"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        {{ isDeleting ? 'Menghapus...' : 'Hapus Kategori' }}
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
