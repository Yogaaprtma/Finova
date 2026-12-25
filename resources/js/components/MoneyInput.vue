<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { getCurrencySymbol } from '@/lib/accounts';

const props = withDefaults(
    defineProps<{
        modelValue: number | string | null;
        currency?: string;
        placeholder?: string;
        disabled?: boolean;
        required?: boolean;
        id?: string;
        size?: 'default' | 'lg';
        allowDecimal?: boolean;
        maxDecimals?: number;
    }>(),
    {
        currency: 'IDR',
        placeholder: '0',
        disabled: false,
        required: false,
        id: 'amount',
        size: 'default',
        allowDecimal: false,
        maxDecimals: 4,
    },
);

const emit = defineEmits<{
    (e: 'update:modelValue', value: number | null): void;
}>();

const currencyPrefix = computed(() => getCurrencySymbol(props.currency));

const isFocused = ref(false);

const cleanParseDecimal = (
    val: string | number | null | undefined,
): number | null => {
    if (val === null || val === undefined || val === '') {
        return null;
    }

    let s = String(val)
        .trim()
        .replace(/^[^\d.,+-]+/, '')
        .trim();

    if (!s) {
        return null;
    }

    if (s.includes('.') && s.includes(',')) {
        const lastDot = s.lastIndexOf('.');
        const lastComma = s.lastIndexOf(',');

        if (lastDot > lastComma) {
            // 4,205.63 (Stockbit / US format: comma is thousand, dot is decimal)
            s = s.replace(/,/g, '');
        } else {
            // 4.205,63 (ID / EU format: dot is thousand, comma is decimal)
            s = s.replace(/\./g, '').replace(',', '.');
        }
    } else if (s.includes(',')) {
        const parts = s.split(',');

        if (parts.length > 2) {
            s = s.replace(/,/g, '');
        } else if (parts[1].length === 3 && /^[1-9]\d{0,2}$/.test(parts[0])) {
            s = s.replace(',', '');
        } else {
            s = s.replace(',', '.');
        }
    } else if (s.includes('.')) {
        const parts = s.split('.');

        if (parts.length > 2) {
            s = s.replace(/\./g, '');
        } else if (parts[1].length === 3 && /^[1-9]\d{0,2}$/.test(parts[0])) {
            s = s.replace('.', '');
        }
    }

    const n = parseFloat(s);

    return isNaN(n) ? null : n;
};

const formatNumber = (val: number | string | null): string => {
    if (val === null || val === undefined || val === '') {
        return '';
    }

    if (props.allowDecimal) {
        const num = typeof val === 'number' ? val : cleanParseDecimal(val);

        if (num === null || isNaN(num)) {
            return '';
        }

        return new Intl.NumberFormat('id-ID', {
            minimumFractionDigits: 0,
            maximumFractionDigits: props.maxDecimals,
        }).format(num);
    }

    const num =
        typeof val === 'number'
            ? val
            : parseInt(String(val).replace(/\D/g, ''), 10);

    if (isNaN(num)) {
        return '';
    }

    return new Intl.NumberFormat('id-ID').format(num);
};

const displayValue = ref(formatNumber(props.modelValue));

watch(
    () => props.modelValue,
    (newVal) => {
        if (isFocused.value && props.allowDecimal) {
            return;
        }

        const formatted = formatNumber(newVal);

        if (formatted !== displayValue.value) {
            displayValue.value = formatted;
        }
    },
);

const onFocus = () => {
    isFocused.value = true;

    if (
        props.allowDecimal &&
        props.modelValue !== null &&
        props.modelValue !== undefined &&
        props.modelValue !== ''
    ) {
        const num =
            typeof props.modelValue === 'number'
                ? props.modelValue
                : cleanParseDecimal(props.modelValue);

        displayValue.value =
            num !== null && !isNaN(num) ? String(num).replace('.', ',') : '';
    }
};

const onBlur = () => {
    isFocused.value = false;
    displayValue.value = formatNumber(props.modelValue);
};

const onInput = (event: Event) => {
    const input = event.target as HTMLInputElement;

    if (!props.allowDecimal) {
        const rawDigits = input.value.replace(/\D/g, '');

        if (!rawDigits) {
            displayValue.value = '';
            input.value = '';
            emit('update:modelValue', null);

            return;
        }

        const numericValue = parseInt(rawDigits, 10);
        const formatted = formatNumber(numericValue);
        displayValue.value = formatted;
        input.value = formatted;
        emit('update:modelValue', numericValue);

        return;
    }

    const raw = input.value;
    displayValue.value = raw;
    const num = cleanParseDecimal(raw);
    emit('update:modelValue', num);
};
</script>

<template>
    <div class="relative w-full">
        <!-- Large Hero Style (for Transaction Create / Edit) -->
        <div v-if="size === 'lg'" class="relative mx-auto max-w-xs">
            <div
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-2xl font-semibold text-muted-foreground"
            >
                {{ currencyPrefix }}
            </div>
            <input
                :id="id"
                type="text"
                :inputmode="allowDecimal ? 'decimal' : 'numeric'"
                :value="displayValue"
                @input="onInput"
                @focus="onFocus"
                @blur="onBlur"
                :placeholder="placeholder"
                :disabled="disabled"
                :required="required"
                class="flex h-16 w-full rounded-md border-0 border-b-2 border-input bg-transparent py-2 pr-3 pl-14 text-center text-4xl font-bold focus-visible:border-primary focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
            />
        </div>

        <!-- Default Input Style (for Account forms, etc.) -->
        <div v-else class="relative">
            <div
                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm font-medium text-muted-foreground"
            >
                {{ currencyPrefix }}
            </div>
            <input
                :id="id"
                type="text"
                :inputmode="allowDecimal ? 'decimal' : 'numeric'"
                :value="displayValue"
                @input="onInput"
                @focus="onFocus"
                @blur="onBlur"
                :placeholder="placeholder"
                :disabled="disabled"
                :required="required"
                class="flex h-11 w-full rounded-lg border border-input bg-background py-2 pr-3.5 pl-11 text-base ring-offset-background transition-colors file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:border-primary focus-visible:ring-2 focus-visible:ring-ring/20 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50 sm:h-10 sm:text-sm"
            />
        </div>
    </div>
</template>
