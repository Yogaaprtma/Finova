<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Check, Loader2, Save, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import CategoryIcon from '@/components/CategoryIcon.vue';
import InputError from '@/components/InputError.vue';
import MoneyInput from '@/components/MoneyInput.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { GOAL_COLOR_OPTIONS, GOAL_ICON_OPTIONS } from '@/lib/goals';
import type { SavingsGoalItem } from '@/lib/goals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Target Tabungan', href: '/goals' },
            { title: 'Edit Target', href: '#' },
        ],
    },
});

const props = defineProps<{
    goal: SavingsGoalItem;
}>();

const form = useForm({
    name: props.goal.name,
    target_amount: props.goal.target_amount as number | null,
    target_date: props.goal.target_date || '',
    icon: props.goal.icon || 'piggy-bank',
    color: props.goal.color || '#3b63f6',
    status: props.goal.status,
    notes: props.goal.notes || '',
});

const showDeleteDialog = ref(false);
const isDeleting = ref(false);

const submit = () => {
    form.put(`/goals/${props.goal.id}`);
};

const executeDelete = () => {
    isDeleting.value = true;
    router.delete(`/goals/${props.goal.id}`, {
        onFinish: () => {
            isDeleting.value = false;
            showDeleteDialog.value = false;
        },
    });
};
</script>

<template>
    <Head :title="`Edit ${goal.name}`" />

    <div
        class="mx-auto flex w-full max-w-2xl flex-1 flex-col gap-5 p-4 md:p-6 lg:gap-6 lg:p-8"
    >
        <div class="flex items-start gap-3">
            <Link
                :href="`/goals/${goal.id}`"
                aria-label="Kembali ke detail target"
                class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg border bg-card text-muted-foreground transition-colors hover:bg-accent hover:text-foreground"
            >
                <ArrowLeft class="size-4" aria-hidden="true" />
            </Link>
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight text-balance">
                    Edit Target Tabungan
                </h1>
                <p class="mt-0.5 text-sm text-pretty text-muted-foreground">
                    Perbarui detail atau status target
                    <span class="font-medium text-foreground">{{
                        goal.name
                    }}</span
                    >.
                </p>
            </div>
        </div>

        <form
            class="overflow-hidden rounded-xl border bg-card"
            @submit.prevent="submit"
        >
            <div class="space-y-5 p-4 sm:p-6">
                <div class="space-y-1.5">
                    <label for="goal-name" class="text-sm font-medium">
                        Nama Target
                    </label>
                    <input
                        id="goal-name"
                        v-model="form.name"
                        type="text"
                        required
                        maxlength="120"
                        class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                    />
                    <InputError :message="form.errors.name" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="goal-target" class="text-sm font-medium">
                            Nominal Target
                        </label>
                        <MoneyInput
                            id="goal-target"
                            v-model="form.target_amount"
                        />
                        <InputError :message="form.errors.target_amount" />
                    </div>

                    <div class="space-y-1.5">
                        <label for="goal-date" class="text-sm font-medium">
                            Tenggat Waktu (Opsional)
                        </label>
                        <input
                            id="goal-date"
                            v-model="form.target_date"
                            type="date"
                            class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base tabular-nums focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:min-h-10 sm:text-sm"
                        />
                        <InputError :message="form.errors.target_date" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="goal-status" class="text-sm font-medium">
                        Status Target
                    </label>
                    <select
                        id="goal-status"
                        v-model="form.status"
                        class="min-h-11 w-full rounded-lg border border-input bg-background px-3 text-base sm:min-h-10 sm:text-sm"
                    >
                        <option value="active">Berjalan</option>
                        <option value="paused">Dijeda</option>
                        <option value="completed">Tercapai</option>
                    </select>
                </div>

                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium">Ikon</legend>
                    <div class="grid grid-cols-6 gap-2">
                        <label
                            v-for="opt in GOAL_ICON_OPTIONS"
                            :key="opt.value"
                            :title="opt.label"
                            class="finova-choice-card relative flex min-h-11 cursor-pointer items-center justify-center rounded-xl bg-background hover:bg-accent/50"
                        >
                            <input
                                v-model="form.icon"
                                type="radio"
                                name="goal_icon"
                                :value="opt.value"
                                :aria-label="opt.label"
                                class="sr-only"
                            />
                            <CategoryIcon
                                :icon="opt.value"
                                class-name="size-4.5"
                                :style="
                                    form.icon === opt.value
                                        ? { color: form.color }
                                        : undefined
                                "
                            />
                            <span
                                v-if="form.icon === opt.value"
                                class="absolute -top-1.5 -right-1.5 flex size-4 items-center justify-center rounded-full bg-primary text-primary-foreground"
                                aria-hidden="true"
                            >
                                <Check class="size-2.5" />
                            </span>
                        </label>
                    </div>
                </fieldset>

                <fieldset class="space-y-2">
                    <legend class="text-sm font-medium">Warna Aksen</legend>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="opt in GOAL_COLOR_OPTIONS"
                            :key="opt.value"
                            :title="opt.label"
                            class="relative flex size-10 cursor-pointer items-center justify-center rounded-full"
                        >
                            <input
                                v-model="form.color"
                                type="radio"
                                name="goal_color"
                                :value="opt.value"
                                :aria-label="`Pilih warna ${opt.label}`"
                                class="sr-only"
                            />
                            <span
                                class="flex size-8 items-center justify-center rounded-full text-white"
                                :class="
                                    form.color === opt.value
                                        ? 'ring-2 ring-foreground ring-offset-2 ring-offset-card'
                                        : ''
                                "
                                :style="{ backgroundColor: opt.value }"
                            >
                                <Check
                                    v-if="form.color === opt.value"
                                    class="size-4 stroke-[2.75]"
                                />
                            </span>
                        </label>
                    </div>
                </fieldset>

                <div class="space-y-1.5">
                    <label for="goal-notes" class="text-sm font-medium">
                        Catatan (Opsional)
                    </label>
                    <textarea
                        id="goal-notes"
                        v-model="form.notes"
                        rows="2"
                        class="w-full rounded-lg border border-input bg-background px-3 py-2 text-base focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none sm:text-sm"
                    />
                </div>
            </div>

            <div
                class="flex flex-col-reverse items-stretch justify-between gap-3 border-t px-4 py-4 sm:flex-row sm:items-center sm:px-6"
            >
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg border border-destructive/30 px-3.5 text-sm font-medium text-destructive hover:bg-destructive/10 sm:min-h-10"
                    @click="showDeleteDialog = true"
                >
                    <Trash2 class="size-4" aria-hidden="true" />
                    Hapus Target
                </button>

                <div
                    class="flex flex-col-reverse items-stretch gap-2.5 sm:flex-row sm:items-center"
                >
                    <Link
                        :href="`/goals/${goal.id}`"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground hover:bg-primary/90 disabled:opacity-50 sm:min-h-10"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        <Save v-else class="size-4" aria-hidden="true" />
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>

        <Dialog v-model:open="showDeleteDialog">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Hapus Target Tabungan?</DialogTitle>
                    <DialogDescription>
                        Yakin ingin menghapus target "{{ goal.name }}" beserta
                        riwayat setorannya?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter>
                    <button
                        type="button"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border px-4 text-sm font-medium text-foreground hover:bg-accent sm:min-h-10"
                        @click="showDeleteDialog = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="isDeleting"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-lg bg-destructive px-4 text-sm font-medium text-destructive-foreground hover:bg-destructive/90 disabled:opacity-50 sm:min-h-10"
                        @click="executeDelete"
                    >
                        <Loader2
                            v-if="isDeleting"
                            class="size-4 animate-spin"
                            aria-hidden="true"
                        />
                        Hapus Target
                    </button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </div>
</template>
