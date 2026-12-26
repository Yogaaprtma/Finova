<script setup lang="ts">
import {
    ArrowRightLeft,
    Banknote,
    Book,
    Briefcase,
    Car,
    Circle,
    Coffee,
    CreditCard,
    Dumbbell,
    Film,
    Fuel,
    Gamepad2,
    Gift,
    GraduationCap,
    Heart,
    Home,
    MinusCircle,
    Music,
    PiggyBank,
    Plane,
    PlusCircle,
    Receipt,
    Shirt,
    ShoppingBag,
    Smartphone,
    Smile,
    Stethoscope,
    Tag,
    TrendingUp,
    Tv,
    Utensils,
    Wallet,
    Wrench,
    Zap,
} from '@lucide/vue';
import type { Component } from 'vue';
import { computed } from 'vue';

const props = defineProps<{
    icon?: string | null;
    className?: string;
}>();

const LUCIDE_ICONS: Record<string, Component> = {
    'arrow-right-left': ArrowRightLeft,
    banknote: Banknote,
    book: Book,
    briefcase: Briefcase,
    car: Car,
    circle: Circle,
    coffee: Coffee,
    'credit-card': CreditCard,
    dumbbell: Dumbbell,
    film: Film,
    fuel: Fuel,
    'gamepad-2': Gamepad2,
    gift: Gift,
    'graduation-cap': GraduationCap,
    heart: Heart,
    home: Home,
    'minus-circle': MinusCircle,
    music: Music,
    'piggy-bank': PiggyBank,
    plane: Plane,
    'plus-circle': PlusCircle,
    receipt: Receipt,
    shirt: Shirt,
    'shopping-bag': ShoppingBag,
    smartphone: Smartphone,
    smile: Smile,
    stethoscope: Stethoscope,
    tag: Tag,
    'trending-up': TrendingUp,
    tv: Tv,
    utensils: Utensils,
    wallet: Wallet,
    wrench: Wrench,
    zap: Zap,
};

const normalizedIcon = computed(() => props.icon?.trim().toLowerCase() ?? '');

const isLucide = computed(() =>
    Boolean(normalizedIcon.value && LUCIDE_ICONS[normalizedIcon.value]),
);

const lucideComponent = computed<Component>(
    () => LUCIDE_ICONS[normalizedIcon.value] ?? Tag,
);
</script>

<template>
    <component
        :is="lucideComponent"
        v-if="isLucide"
        :class="className || 'size-5'"
        aria-hidden="true"
    />
    <span
        v-else-if="icon"
        class="text-lg leading-none select-none"
        aria-hidden="true"
    >
        {{ icon }}
    </span>
    <Tag v-else :class="className || 'size-5'" aria-hidden="true" />
</template>
