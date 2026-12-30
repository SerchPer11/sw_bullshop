<script setup>
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import NeoInput from '@/components/Common/NeoInput.vue';
import { useCheckout } from '../Composables/useCheckout';


const {
    isSending,
    isLoading,
    form,
    couponCode,
    appliedCoupon,
    couponError,
    isApplyingCoupon,
    applyCoupon,
    removeCoupon,
} = useCheckout();

</script>

<template>
    <div class="flex flex-col gap-2 mb-6 pt-6 border-bull-blue/20">
        <div v-if="!appliedCoupon" class="flex gap-2">
            <NeoInput v-if="!appliedCoupon" label="Código de descuento" v-model="couponCode" type="text"
                placeholder="DESCUENTO2023" class="w-full uppercase font-bold" :error="form.errors?.coupon" uppercase />
            <Button variant="neo-blue" @click="applyCoupon" :disabled="isApplyingCoupon || !couponCode || isSending"
                class="mt-8" :loading="isLoading" loadingText="Aplicando">Aplicar</Button>
        </div>
        <div v-else class="flex justify-between items-center bg-bull-neon/20 border-2 border-bull-neon p-3">
            <div class="flex items-center gap-2">
                <Badge variant="neo-neon" shape="pill">{{ appliedCoupon.code }}</Badge>
            </div>
            <button @click="removeCoupon" class="text-xs font-bold text-bull-blue hover:underline">Quitar</button>
        </div>
        <span v-if="couponError" class="text-red-500 text-xs font-bold">{{ couponError }}</span>
    </div>
</template>