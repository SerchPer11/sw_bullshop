<script setup>
import { Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/Lobby/MainLayout.vue';
import StaffOrderHeader from '../Components/StaffOrderHeader.vue';
import StaffOrderItemsCard from '../Components/StaffOrderItemsCard.vue';
import StaffOrderCustomerCard from '../Components/StaffOrderCustomerCard.vue';
import StaffOrderOperationCard from '../Components/StaffOrderOperationCard.vue';
import StaffOrderReturnCard from '../Components/StaffOrderReturnCard.vue';
import { provideStaffOrder } from '../Composables/useStaffOrder';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    order: {
        type: Object,
        required: true,
    },
});

const { currentOrder } = provideStaffOrder(props);
</script>

<template>
    <Head :title="props.title" />

    <MainLayout>
        <StaffOrderHeader :order-number="currentOrder.order_number" />

        <section class="mx-auto grid max-w-7xl gap-8 px-4 py-8 lg:grid-cols-[1.4fr_0.8fr]">
            <!-- Columna Izquierda: Artículos con imágenes y variantes -->
            <StaffOrderItemsCard />

            <!-- Columna Derecha: Cliente y Operación / Acciones -->
            <div class="flex flex-col gap-8">
                <StaffOrderCustomerCard />
                <StaffOrderOperationCard />
                <StaffOrderReturnCard />
            </div>
        </section>
    </MainLayout>
</template>
