<script setup>
import NeoInput from '@/components/Common/NeoInput.vue';
import FormTitles from '@/components/Common/FormTitles.vue';
import { Pencil, Truck } from 'lucide-vue-next';
import NeoCard from '@/components/Common/NeoCard.vue';
import { useCheckout } from '../Composables/useCheckout';
import { Button } from '@/components/ui/button';

const {
    isSending,
    form,
    user,
    colonies,
    manualColony,
    editAddressData,
    isEditingAddressData,
    confirmAddressData,
    hasSavedAddress,
} = useCheckout();
</script>

<template>
    <NeoCard bg="white" padding="p-6" v-if="!user || !hasSavedAddress || isEditingAddressData">
        <FormTitles title="Información para entrega" subtitle="Ingresa los datos de la dirección de envío."
            :icon="Truck" />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
            <NeoInput label="Código Postal" id="postal_code" v-model="form.shipping.postal_code"
                placeholder="Código Postal" :required="true" class="w-full" :error="form.errors['shipping.postal_code']"
                validation="postal-code" :disabled="isSending" />
        </div>

        <div class="grid grid-cols-1 gap-4 mt-4">
            <NeoInput label="Calle" id="street" v-model="form.shipping.street" placeholder="Calle" :required="true"
                class="w-full" :error="form.errors['shipping.street']" validation="address" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
            <NeoInput label="Número exterior" id="outdoor_number" v-model="form.shipping.outdoor_number"
                placeholder="Número exterior" :required="true" class="w-full"
                :error="form.errors['shipping.outdoor_number']" validation="address" />

            <NeoInput label="Número interior (opcional)" id="indoor_number" v-model="form.shipping.indoor_number"
                placeholder="Número interior" class="w-full" :error="form.errors['shipping.indoor_number']"
                validation="address" />

            <NeoInput v-if="colonies.length > 0 && !manualColony" label="Colonia" id="colony"
                v-model="form.shipping.colony" placeholder="Colonia" :required="true" class="w-full"
                :error="form.errors['shipping.colony']" validation="address" type="select" :options="colonies" />

            <NeoInput v-else label="Colonia" id="colony" v-model="form.shipping.colony" placeholder="Escribe la colonia"
                :required="true" class="w-full" :error="form.errors['shipping.colony']" validation="address" />

            <NeoInput label="Ciudad/Municipio" id="city" v-model="form.shipping.city" placeholder="Ciudad"
                :required="true" class="w-full" :error="form.errors['shipping.city']" validation="address" />
        </div>

        <div class="mt-4 gap-4 grid">
            <NeoInput label="Estado" id="state" v-model="form.shipping.state" placeholder="Estado" :required="true"
                class="w-full" :error="form.errors['shipping.state']" validation="address" />

            <NeoInput label="Referencias (opcional)" id="references" v-model="form.shipping.references"
                placeholder="Referencias del lugar de entrega" class="w-full"
                :error="form.errors['shipping.references']" type="textarea" />
        </div>

        <div v-if="!hasSavedAddress && (user || form.create_account)" class="flex items-center gap-2 mt-4">
            <input type="checkbox" id="save_address" v-model="form.save_address"
                class="w-5 h-5 border-2 border-bull-blue text-bull-pink rounded-none focus:ring-bull-pink">
            <label for="save_address" class="font-bold text-bull-blue text-sm">Guardar mi dirección para futuras
                compras</label>
        </div>

        <div v-if="user && hasSavedAddress && isEditingAddressData" class="flex justify-end mt-6">
            <Button variant="neo-neon" shape="pill" :disabled="isSending" @click="confirmAddressData">
                Confirmar cambios
            </Button>
        </div>
    </NeoCard>

    <NeoCard v-else bg="white" padding="p-6">
        <FormTitles title="Información para entrega" subtitle="Tu dirección de envío." :icon="Truck" />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Calle y número:</p>
                <p class="text-sm font-medium text-bull-blue">
                    {{ form.shipping.street || 'N/A' }} {{ form.shipping.outdoor_number || '' }}
                    <span v-if="form.shipping.indoor_number">, Int. {{ form.shipping.indoor_number }}</span>
                </p>
            </div>
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Colonia:</p>
                <p class="text-sm font-medium text-bull-blue">{{ form.shipping.colony || 'N/A' }}</p>
            </div>
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Ciudad/Municipio:</p>
                <p class="text-sm font-medium text-bull-blue">{{ form.shipping.city || 'N/A' }}</p>
            </div>
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Estado:</p>
                <p class="text-sm font-medium text-bull-blue">{{ form.shipping.state || 'N/A' }}</p>
            </div>
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Código Postal:</p>
                <p class="text-sm font-medium text-bull-blue">{{ form.shipping.postal_code || 'N/A' }}</p>
            </div>
            <div class="flex flex-col">
                <p class="text-sm font-bold text-bull-blue">Referencias:</p>
                <p class="text-sm font-medium text-bull-blue">{{ form.shipping.references || 'N/A' }}</p>
            </div>
            <div class="flex justify-start sm:col-span-2">
                <Button variant="neo-blue" shape="pill" :icon="Pencil" @click="editAddressData"
                    title="Editar dirección">
                    Editar dirección
                </Button>
            </div>
        </div>
    </NeoCard>
</template>
