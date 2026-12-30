<script setup>
import NeoInput from '@/components/Common/NeoInput.vue';
import FormTitles from '@/components/Common/FormTitles.vue';
import { Wallet } from 'lucide-vue-next';
import NeoCard from '@/components/Common/NeoCard.vue';
import { useCheckout } from '../Composables/useCheckout';

const {
    form,
    paymentOptions,
} = useCheckout();

</script>

<template>
    <NeoCard bg="white" padding="p-6">
        <FormTitles title="Método de Pago" subtitle="Elige cómo deseas liquidar tu pedido" :icon="Wallet" />

        <div class="mt-4 ">
            <NeoInput type="radio" id="payment_method" v-model="form.payment_method" :options="paymentOptions"
                :error="form.errors?.payment_method" required />

            <!--p v-if="form.payment_method === 1"
                                class="text-xs font-bold text-bull-blue/80 mt-4 uppercase">
                                <span class="text-xs font-bold text-bull-pink">*</span> Apartaremos tu pedido. Deberás
                                liquidarlo en efectivo el día del evento.
                            </p-->
            <p v-if="form.payment_method === 2" class="text-xs font-bold text-bull-blue/80 mt-4 uppercase">
                <span class="text-xs font-bold text-bull-pink">*</span> Serás redirigido a la pasarela
                segura de Stripe para completar tu pago.
            </p>
        </div>
    </NeoCard>

</template>