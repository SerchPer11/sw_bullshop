<script setup>
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { ShoppingBag, Star, Info, ListPlus, PackageOpen, Flame, Sparkles, BellRing, Ban } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useCartStore } from '@/Stores/useCartStore';
import { error422 } from '@/lib/alerts';
import { useLoading } from '@/Hooks/useLoading';
import Carousel from '@/components/Common/Carousel.vue';
import PostAddToCartModal from '@/components/Lobby/ShoppingBag/PostAddToCartModal.vue';
import WaitlistModal from '@/components/Common/WaitlistModal.vue';

const showWaitlist = ref(false);

const props = defineProps({
    product: {
        type: Object,
        required: true
    },
    routeName: {
        type: String,
        required: false
    },
    isFeatured: {
        type: Boolean,
        default: true
    },
    stopAutoplay: {
        type: Function,
        required: false
    },
    startAutoplay: {
        type: Function,
        required: false
    }
});

const { isLoading, setLoading } = useLoading();

const cartStore = useCartStore();
const showCartModal = ref(false);
const addedItem = ref(null);

const directVariant = computed(() => props.product.variants?.[0]);

const productPhotos = computed(() => {
    if (Array.isArray(props.product.photos) && props.product.photos.length > 0) {
        return props.product.photos;
    }
    return [{ url: '/placeholder.png' }];
});

const addToCart = () => {
    if (props.product.has_multiple_options || props.product.is_bundle) {
        return;
    }

    setLoading(true);

    if (!directVariant.value) {
        setLoading(false);
        error422('Error al agregar al carrito', 'Este producto no tiene una variante disponible.');
        return;
    }

    if (props.product?.limit_per_user) {
        const existingItem = cartStore.items.find(
            (item) => item.uniqueKey === `variant-${directVariant.value.id}` || item.slug === props.product.slug
        );
        if (existingItem && existingItem.quantity >= props.product.limit_per_user) {
            setLoading(false);
            error422('Límite alcanzado', `Solo puedes comprar ${props.product.limit_per_user} unidad(es) de este producto.`);
            return;
        }
    }

    const unitPrice = Number(directVariant.value?.price ?? props.product.display_price ?? 0);

    cartStore.addVariant(props.product, directVariant.value);

    addedItem.value = {
        name: props.product.name,
        variantName: directVariant.value?.name ?? 'Estándar',
        quantity: 1,
        unitPrice,
        subtotal: unitPrice,
        image: props.product.photos?.[0]?.url || '/placeholder.png',
    };

    setTimeout(() => {
        setLoading(false);
        showCartModal.value = true;
    }, 100);
};

const discountPercentage = computed(() => {

    // CAMBIO 1: Usar display_price en lugar de price
    if (!props.product.display_price || !props.product.compare_at_price || props.product.compare_at_price <= props.product.display_price) {
        return null;
    }
    const discount = ((props.product.compare_at_price - props.product.display_price) / props.product.compare_at_price) * 100;
    return Math.round(discount);
});
</script>

<template>
    <div :class="[
        'group relative border-4 flex flex-col transition-all h-full',
        product.is_featured && isFeatured
            ? 'bg-bull-pink border-bull-pink shadow-[8px_8px_0px_0px_rgba(0,39,49,1)]'
            : 'bg-bull-neon border-bull-blue shadow-[6px_6px_0px_0px_rgba(0,39,49,1)]'
    ]">

        <!-- Badges Superiores -->
        <div class="pointer-events-none absolute top-3 left-3 z-20 flex flex-col gap-1 items-start">
            <Badge v-if="product.is_new" variant="neo-neon" shape="pill" class="gap-1">
                <Sparkles class="w-4 h-4 " />Nuevo
            </Badge>
            <Badge v-if="!product.is_bundle && product.stock > 0 && product.stock <= 5" variant="neo-pink" shape="pill"
                class="border border-bull-blue text-bull-cream gap-2">
                <Flame class="h-4 w-4 text-bull-cream" /> ¡Solo {{ product.stock }}!
            </Badge>
            <Badge v-if="product.stock === 0" variant="neo-dark" shape="pill" class="gap-2">
                <Ban class="h-5 w-5 text-white" />
                Agotado
            </Badge>
            <Badge v-if="product.is_bundle" variant="neo-blue" shape="pill" class="gap-2">
                <PackageOpen class="h-5 w-5 text-bull-neon/80" />
                Paquete
            </Badge>
        </div>

        <!-- BADGE GIGANTE PARA EL DESTACADO -->
        <div v-if="product.is_featured && isFeatured" class="pointer-events-none absolute -top-4 -right-4 z-30">
            <span
                class="bg-bull-pink text-bull-neon font-black text-xs uppercase px-4 py-2 border-2 border-bull-blue shadow-[4px_4px_0px_0px_rgba(0,39,49,1)] flex items-center gap-1">
                <Star class="w-4 h-4 fill-bull-neon" /> Recomendado
            </span>
        </div>

        <!-- Imagen: Proporción cuadrada fija y uniforme -->
        <div class="aspect-square w-full shrink-0 bg-bull-cream border-b-4 overflow-hidden relative"
            :class="[product.is_featured && isFeatured ? 'border-bull-pink/50' : 'border-bull-blue']">

            <Carousel
                :items="productPhotos"
                :show-controls="false"
                showQuantity
                :itemsToShow="Number(1)"
                class="h-full w-full p-2"
                autoplay
                @touchstart.stop="stopAutoplay"
                @mousedown.stop="stopAutoplay"
                @pointerdown.stop="stopAutoplay"
                @touchend="startAutoplay"
                @mouseup="startAutoplay"
                @mouseleave="startAutoplay"
            >
                <template #default="{ item: photo }">
                    <img
                        :src="photo.url"
                        :alt="product.name"
                        loading="lazy"
                        decoding="async"
                        class="w-full h-full aspect-responsive object-center object-contain transition-transform duration-300"
                        :class="{
                            'group-hover:scale-105': product.stock > 0 || product.is_bundle,
                            'opacity-50 grayscale': product.stock === 0
                        }"
                    />
                </template>
            </Carousel>

            <!-- Etiqueta de Descuento (alineada con el contador showQuantity en bottom-3) -->
            <div v-if="discountPercentage"
                class="pointer-events-none absolute bottom-3 left-3 z-20 bg-bull-blue text-bull-neon font-black text-sm px-2 py-1 border-2 border-bull-neon/50 shadow-[2px_2px_0px_0px_rgba(0,39,49,1)]">
                -{{ discountPercentage }}% OFF
            </div>
        </div>

        <!-- Info -->
        <div class="p-4 flex flex-col flex-grow justify-between gap-4">
            <div>
                <h3 :class="[
                    'font-black text-lg uppercase leading-tight line-clamp-2 min-h-[2.75rem]',
                    product.is_featured && isFeatured ? 'text-white' : 'text-bull-blue'
                ]">
                    {{ product.name }}
                </h3>

                <!-- Lógica de Precios -->
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-sm font-bold opacity-80"
                        :class="product.is_featured && isFeatured ? 'text-white' : 'text-bull-blue'"
                        v-if="product.has_multiple_options && !product.is_bundle">
                        Desde
                    </span>
                    <span :class="[
                        'font-black text-xl',
                        product.is_featured && isFeatured ? 'text-bull-neon' : 'text-bull-pink'
                    ]">
                        <!-- CAMBIO 3: Usar display_price -->
                        ${{ product.display_price }}
                    </span>

                    <span v-if="product.compare_at_price" class="text-sm font-bold line-through opacity-70"
                        :class="product.is_featured && isFeatured ? 'text-white' : 'text-bull-blue'">
                        ${{ product.compare_at_price }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col gap-2">
                <!-- Botón Principal: Si tiene opciones usa la ruta, si no, es para agregar directo -->
                <Button v-if="$page?.props?.store?.online_sales_enabled" :variant="product.is_featured && isFeatured ? 'neo-neon' : 'neo-blue'" class="w-full"
                    :disabled="product.stock === 0"
                    :routeName="product.has_multiple_options || product.is_bundle ? routeName : null"
                    :parameter="product.has_multiple_options || product.is_bundle ? product.slug : null"
                    @click="addToCart" :loading="isLoading" :title="product.has_multiple_options || product.is_bundle ? 'Elegir opciones del producto' : 'Agregar a la bolsa'">
                    <ListPlus
                        v-if="product.has_multiple_options && product.stock > 0 || product.is_bundle && product.stock > 0"
                        class="w-4 h-4 mr-2" />
                    <ShoppingBag v-else-if="product.stock > 0" class="w-4 h-4 mr-2" />
                    {{ (product.stock === 0) ? 'Agotado' : ((product.has_multiple_options || product.is_bundle) ?
                        'Elegir opciones' : 'Agregar a la bolsa') }}
                </Button>

                <Button @click="showWaitlist = true" v-else variant="neo-aqua" class="w-full" title="Avisame cuando esté disponible">
                    <BellRing class="hidden md:block md:w-5 h-5" />
                    Avísarme cuando esté disponible
                    
                </Button>

                <Button v-if="routeName"
                    :variant="product.is_featured && isFeatured ? 'neo-neon-ghost' : 'neo-blue-ghost'" class="w-full"
                    :routeName="`${routeName}`" :parameter="product.slug" title="Ver detalles del producto">
                    <Info class="w-4 h-4 mr-2" />
                    Más información
                </Button>
            </div>
        </div>

        <!-- Modal de Confirmación Post-Add-To-Cart -->
        <PostAddToCartModal
            :show="showCartModal"
            :item="addedItem"
            @close="showCartModal = false"
        />
    </div>
    <WaitlistModal
        v-model:open="showWaitlist"
        :item-name="product.name"
        :item-id="product.id"
        item-type="product"
    />
</template>