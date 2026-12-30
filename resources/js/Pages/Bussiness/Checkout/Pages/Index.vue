<script setup>
import { Head } from '@inertiajs/vue3';
import MainLayout from '@/Layouts/Lobby/MainLayout.vue';
import { Button } from '@/components/ui/button';
import { Undo2 } from 'lucide-vue-next';
import ContactInfo from '../Components/ContactInfo.vue';
import ShippingInfo from '../Components/ShippingInfo.vue';
import PaymentMethod from '../Components/PaymentMethod.vue';
import Resume from '../Components/Resume.vue';
import { provideCheckout } from '../Composables/useCheckout';

const props = defineProps({
    addresses: {
        type: Object,
        default: () => []
    }
});
provideCheckout(props);

</script>

<template>

    <Head title="Finalizar Compra" />
    <MainLayout disableNav>
        <section class="bg-bull-blue text-bull-cream py-12 px-4 border-b-4 border-bull-blue">
            <div class="max-w-7xl mx-auto flex flex-col items-start gap-6">
                <div>
                    <h1 class="text-4xl md:text-6xl font-black uppercase tracking-tighter">
                        <p class="text-sm font-bold uppercase tracking-[0.3em] text-bull-neon">Bullshop · Compra</p>
                        Finalizar<span class="text-bull-neon"> Compra</span>
                    </h1>
                    <p class="mt-4 text-bull-cream/80 font-medium max-w-xl">
                        Revisa tu pedido, ingresa tus datos y procede al pago. Asegúrate de que toda la información sea
                        correcta antes de continuar.
                    </p>
                </div>
            </div>
        </section>
        <section class="max-w-7xl mx-auto px-4 py-12">
            <div class="flex items-center gap-4 mb-8">
                <Button variant="neo-pink" routeName="collection.index" shape="pill"
                    title="Cancelar y regresar a la tienda">
                    <Undo2 />
                    <span class="sm:hidden">Cancelar</span>
                    <span class="hidden sm:block">Cancelar</span>
                </Button>
            </div>

            <!-- Grid de 2 Columnas -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">

                <!-- COLUMNA IZQUIERDA: Formularios (7 columnas) -->
                <div class="flex flex-col gap-8">

                    <!-- Sección: Contacto -->
                    <ContactInfo />

                    <!-- Sección: Dirección de Envío -->
                    <ShippingInfo />
                </div>

                <div class="grid grid-cols-1 gap-8">
                    <PaymentMethod />

                    <Resume />
                </div>

            </div>
        </section>
    </MainLayout>
</template>