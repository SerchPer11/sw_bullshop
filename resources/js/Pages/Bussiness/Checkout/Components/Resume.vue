<script setup>
import { Button } from '@/components/ui/button';
import FormTitles from '@/components/Common/FormTitles.vue';
import { ClipboardList, ShieldCheck, ArrowRight } from 'lucide-vue-next';
import NeoCard from '@/components/Common/NeoCard.vue';
import { useCheckout } from '../Composables/useCheckout';
import PaymentBadges from '../Components/PaymentBadges.vue';
import InputCoupon from './InputCoupon.vue';
import ProductList from './ProductList.vue';


const {
    isSending,
    form,
    appliedCoupon,
    getDiscountAmount,
    shippingCost,
    subtotal,
    getDiscounts,
    finalTotal,
    submitCheckout,
    isSubmitDisabled
} = useCheckout();

</script>

<template>
    <NeoCard bg="white" padding="p-6">
        <FormTitles title="Resumen del Pedido" subtitle="Revisa los detalles de tu pedido antes de finalizar"
            :icon="ClipboardList" />

        <!-- Lista de Productos -->
        <ProductList />

        <!-- Input de Cupones -->
        <InputCoupon />

        <!-- Totales -->
        <div class="flex flex-col gap-2 font-bold text-bull-blue/90 pt-4 border-t-2 border-bull-blue/20">
            <div class="flex justify-between items-end">
                <span class="text-lg font-black uppercase text-bull-blue/90">Subtotal</span>
                <span class="text-xl font-black text-bull-blue/90">${{ subtotal }}</span>
            </div>

            <div class="flex justify-between text-bull-aqua/90">
                <span class="uppercase">Envío</span>
                <span v-if="shippingCost > 0">+ ${{ shippingCost }}</span>
                <span v-else>Gratis</span>
            </div>

            <div v-if="getDiscounts > 0" class="flex justify-between text-bull-pink/90">
                <span class="uppercase">Descuento</span>
                <span>- ${{ getDiscounts }}</span>
            </div>

            <div v-if="appliedCoupon" class="flex justify-between text-bull-pink/90">
                <span>{{ appliedCoupon.code }}</span>
                <span>{{ getDiscountAmount() }}</span>
            </div>

            <div class="flex justify-between items-end mt-4 pt-4 border-t-4 border-bull-blue">
                <span class="text-xl font-black uppercase">Total Final</span>
                <span class="text-3xl font-black text-bull-blue">${{ finalTotal }}</span>
            </div>
        </div>

        <div class="flex items-start gap-2 mt-8 mb-4">
            <input type="checkbox" id="terms" v-model="form.terms_accepted"
                class="mt-1 form-checkbox text-bull-pink border-bull-blue focus:ring-bull-pink" required>
            <label for="terms" class="text-xs font-bold text-bull-blue/80 leading-tight">
                He leído y acepto los
                <a :href="route('legal.terms')" target="_blank" class="text-bull-pink hover:underline">Términos y
                    Condiciones</a>, la
                <a :href="route('legal.refunds')" target="_blank" class="text-bull-pink hover:underline">Política de
                    Devoluciones</a>, el
                <a :href="route('legal.privacy')" target="_blank" class="text-bull-pink hover:underline">Aviso de
                    Privacidad</a> y la
                <a :href="route('legal.shipping')" target="_blank" class="text-bull-pink hover:underline">Política de
                    Envíos</a>.
            </label>
        </div>

        <!-- Botón de Pago -->
        <Button variant="neo-neon" size="xl" class="w-full md:text-xl text-lg mt-2" @click="submitCheckout"
            :disabled="isSubmitDisabled"
            :loading="isSending" loadingText="Procesando" title="Finalizar Compra">
            <ShieldCheck v-if="form?.payment_method === 2" class="md:w-6 md:h-6 hidden md:block" />
            {{ form.payment_method === 1 ? 'Apartar Pedido' : `Pagar | $${finalTotal}` }}
            <ArrowRight v-if="form?.payment_method === 1" class="w-6 h-6 hidden md:block" />
        </Button>

        <PaymentBadges v-if="form?.payment_method === 2" />
    </NeoCard>

</template>