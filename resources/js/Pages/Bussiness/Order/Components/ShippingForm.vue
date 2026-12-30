<script setup>
import NeoCard from '@/components/Common/NeoCard.vue';
import FormTitles from '@/components/Common/FormTitles.vue';
import NeoInput from '@/components/Common/NeoInput.vue';
import { Truck } from 'lucide-vue-next';
import { useStaffOrder } from '../Composables/useStaffOrder';

const {
    form,
    carrierOptions,
    canEditShipping,
    hasShippingDetails,
    canConfirmDelivery,
    shippingCarrierLabel,
} = useStaffOrder();
</script>

<template>
    <NeoCard v-if="canEditShipping" bg="white" padding="p-6" class="flex flex-col gap-4">
        <FormTitles title="Datos de envío" subtitle="Información sobre el envío del pedido." :icon="Truck" />

        <NeoInput label="Paquetería" id="shipping_carrier" v-model="form.shipping_carrier"
            placeholder="Selecciona una paquetería" :required="true" class="w-full"
            :error="form.errors?.shipping_carrier" :options="carrierOptions" type="select" />

        <NeoInput label="Número de guía" id="shipping_tracking_number" v-model="form.tracking_number"
            placeholder="Número de guía" :required="true" class="w-full" :error="form.errors?.tracking_number"
            validation="alphanumeric" />

        <NeoInput label="URL de seguimiento" id="shipping_tracking_url" v-model="form.tracking_url"
            placeholder="URL de seguimiento" class="w-full" :error="form.errors?.tracking_url" validation="url" />
    </NeoCard>

    <NeoCard v-else-if="hasShippingDetails" bg="white" padding="p-6" class="flex flex-col gap-4">
        <FormTitles title="Datos de envío" subtitle="Información sobre el envío del pedido." :icon="Truck" />

        <div class="grid grid-cols-2 gap-4 mt-4 mx-auto w-full">
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Nombre:</p>
                <p class="text-sm font-medium text-bull-blue w-auto text-left">{{ shippingCarrierLabel }} </p>
            </div>
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Número de guía:</p>
                <p class="text-sm font-medium text-bull-blue w-auto text-left">{{ form.tracking_number }} </p>
            </div>

        </div>

        <div class="flex flex-col col-span-2 gap-1 mt-4 mx-auto w-full line-clamp-1">
            <p class="text-sm font-bold text-bull-blue">URL de seguimiento:</p>
            <a v-if="form.tracking_url" class="text-sm font-medium text-bull-blue w-auto text-left break-all underline truncate"
                :href="form.tracking_url" target="_blank" rel="noopener noreferrer">{{ form.tracking_url }}</a>
            <p v-else class="text-sm font-medium text-bull-blue/60">No disponible</p>
        </div>

        <NeoInput v-if="canConfirmDelivery" label="Fecha real de entrega" id="delivered_at" v-model="form.delivered_at"
            placeholder="Fecha de entrega" :required="true" class="w-full" :error="form.errors?.delivered_at"
            validation="date" type="date" />
        <p v-else-if="form.delivered_at" class="text-sm font-bold text-bull-blue">
            Fecha de entrega confirmada: {{ form.delivered_at }}
        </p>

    </NeoCard>
</template>