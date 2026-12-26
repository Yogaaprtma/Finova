<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { Loader2, Trash2 } from '@lucide/vue';
import { useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

const passwordInput = useTemplateRef('passwordInput');
</script>

<template>
    <section
        aria-labelledby="delete-account-heading"
        class="overflow-hidden rounded-xl border border-destructive/30 bg-card text-card-foreground"
    >
        <div
            class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between sm:gap-6 sm:p-6"
        >
            <div class="flex min-w-0 items-start gap-3">
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-destructive/10 text-destructive"
                    aria-hidden="true"
                >
                    <Trash2 class="size-4.5" />
                </span>
                <div class="min-w-0">
                    <h2
                        id="delete-account-heading"
                        class="text-base font-semibold tracking-tight"
                    >
                        Hapus Akun
                    </h2>
                    <p
                        class="mt-0.5 text-xs text-pretty text-muted-foreground sm:max-w-lg sm:text-sm"
                    >
                        Hapus akun Anda beserta seluruh catatan keuangan —
                        termasuk rekening, transaksi, aset, utang, dan anggaran
                        — secara permanen. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>

            <Dialog>
                <DialogTrigger as-child>
                    <Button
                        variant="destructive"
                        class="min-h-11 w-full shrink-0 text-sm font-medium sm:min-h-10 sm:w-auto"
                        data-test="delete-user-button"
                    >
                        Hapus Akun
                    </Button>
                </DialogTrigger>

                <DialogContent class="sm:max-w-md">
                    <Form
                        v-bind="ProfileController.destroy.form()"
                        reset-on-success
                        :options="{
                            preserveScroll: true,
                        }"
                        class="space-y-5"
                        v-slot="{ errors, processing, reset, clearErrors }"
                        @error="() => passwordInput?.focus()"
                    >
                        <DialogHeader class="space-y-1.5">
                            <DialogTitle class="text-lg font-semibold">
                                Hapus akun Anda secara permanen?
                            </DialogTitle>
                            <DialogDescription
                                class="text-sm text-pretty text-muted-foreground"
                            >
                                Seluruh data dan riwayat keuangan Anda akan
                                dihapus permanen dan tidak bisa dipulihkan.
                                Masukkan kata sandi untuk konfirmasi.
                            </DialogDescription>
                        </DialogHeader>

                        <div class="space-y-1.5">
                            <Label for="password" class="text-sm font-medium">
                                Kata Sandi
                            </Label>
                            <PasswordInput
                                id="password"
                                ref="passwordInput"
                                name="password"
                                placeholder="Masukkan kata sandi Anda"
                                autocomplete="current-password"
                                class="min-h-11 text-base sm:min-h-10 sm:text-sm"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <DialogFooter>
                            <DialogClose as-child>
                                <Button
                                    type="button"
                                    variant="outline"
                                    class="min-h-11 w-full text-sm sm:min-h-10 sm:w-auto"
                                    @click="
                                        () => {
                                            clearErrors();
                                            reset();
                                        }
                                    "
                                >
                                    Batal
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                class="min-h-11 w-full gap-2 text-sm sm:min-h-10 sm:w-auto"
                                :disabled="processing"
                                data-test="confirm-delete-user-button"
                            >
                                <Loader2
                                    v-if="processing"
                                    class="size-4 animate-spin"
                                    aria-hidden="true"
                                />
                                Hapus Permanen
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </section>
</template>
