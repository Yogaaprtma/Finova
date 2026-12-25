<script setup lang="ts">
import { computed } from 'vue';
import { usePrivacyMode } from '@/composables/usePrivacyMode';

const props = withDefaults(
    defineProps<{
        amount: number | string;
        currency?: string;
        showSign?: boolean;
        disableMask?: boolean;
        maximumFractionDigits?: number;
    }>(),
    {
        currency: 'IDR',
        showSign: false,
        disableMask: false,
        maximumFractionDigits: 0,
    },
);

const { isPrivacyHidden } = usePrivacyMode();

const isMasked = computed(() => !props.disableMask && isPrivacyHidden.value);

const numericAmount = computed(() => {
    const parsed = Number(props.amount ?? 0);

    return Number.isFinite(parsed) ? parsed : 0;
});

const formattedAmount = computed(() => {
    const formatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: props.currency,
        minimumFractionDigits: 0,
        maximumFractionDigits: props.maximumFractionDigits,
    });

    const formatted = formatter.format(numericAmount.value);

    if (props.showSign && numericAmount.value > 0) {
        return '+' + formatted;
    }

    return formatted;
});

const maskedLabel = computed(() => {
    const prefix =
        props.currency === 'IDR'
            ? 'Rp'
            : props.currency === 'USD'
              ? '$'
              : props.currency;

    return `${prefix} ••••••`;
});

const isPositive = computed(() => numericAmount.value > 0);
const isNegative = computed(() => numericAmount.value < 0);
</script>

<template>
    <span
        v-if="isMasked"
        aria-label="Nominal disembunyikan"
        class="tracking-wider select-none"
    >
        {{ maskedLabel }}
    </span>
    <span
        v-else
        :class="[
            { 'text-emerald-500': showSign && isPositive },
            { 'text-red-500': isNegative },
        ]"
    >
        {{ formattedAmount }}
    </span>
</template>
