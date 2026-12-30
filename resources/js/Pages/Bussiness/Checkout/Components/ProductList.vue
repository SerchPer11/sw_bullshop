<script setup>
import { useCheckout } from '../Composables/useCheckout';

const { cartStore } = useCheckout();

</script>

<template>
    <div class="flex flex-col gap-4 max-h-64 overflow-y-auto pr-2 mt-4">
        <div v-for="item in cartStore.items" :key="item.uniqueKey"
            class="flex items-center gap-4 border-b-2 border-bull-blue/20 pb-4">
            <div class="h-16 w-16 border-2 border-bull-blue relative flex-shrink-0">
                <img :src="item.image" loading="lazy" decoding="async" class="h-full w-full object-cover" />
            </div>
            <div class="flex-grow">
                <p class="font-black text-sm uppercase text-bull-blue line-clamp-1">{{ item.name }}
                </p>
                <p class="text-xs font-bold text-bull-blue/60">{{ item.details }}</p>
                <p class="text-sm font-bold text-bull-blue/80">Cantidad: {{ item.quantity }} </p>
            </div>
            <span v-if="item?.compared_price" class="font-bold text-bull-pink/50 line-through">
                ${{ item?.compared_price * item.quantity }}
            </span>
            <span class="font-black text-bull-blue whitespace-nowrap">${{ item.price * item.quantity
            }}</span>
        </div>
    </div>
</template>