import { computed, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useFilters } from '@/Hooks/useFilters';
import { useOrderData } from './useOrderData';
import { carrierLabel } from './orderCarriers';

export function useOrderTracking(props = {}) {
    const {
        unwrapResource,
        resourceCollection,
        displayOrderStatus,
        orderItems,
        packageProducts,
        productVariants,
        itemName,
        itemType,
        itemImage,
        selectedVariantDetails,
        paymentStatusLabel,
    } = useOrderData();
    const form = useForm({
        order_number: '',
        email: '',
    });

    const selectedOrderId = ref(null);
    const ordersList = computed(() => resourceCollection(props.orders));
    const guestOrder = computed(() => unwrapResource(props.order));
    const visibleOrders = computed(() => guestOrder?.value ? [guestOrder?.value] : ordersList.value);
    const { filters } = useFilters(props.filters, 'order.my-orders');
    const pagination = computed(() => props.orders?.meta ?? {});

    function submit() {
        form.post(route('order.search'));
    }

    function toggleOrder(orderId) {
        selectedOrderId.value = selectedOrderId.value === orderId ? null : orderId;
    }

    function paymentLabel(paymentMethod) {
        if (paymentMethod === 2) return 'Tarjeta';
        if (paymentMethod === 3) return 'POS Pop-Up';
        return 'Efectivo en evento';
    }

    function statusLabel(status) {
        return {
            pending: 'Pendiente',
            preparing: 'En preparación',
            reserved: 'Apartado',
            shipped: 'Enviado',
            completed: 'Completado',
            delivered: 'Entregado (POS)',
            cancelled: 'Cancelado',
            returned: 'Devuelta',
            partially_returned: 'Devolución parcial',
            return_pending: 'Devolución en proceso',
            return_failed: 'Devolución pendiente de revisión',
        }[status] ?? status;
    }

    function statusVariant(status) {
        return {
            pending: 'neo-dark',
            preparing: 'neo-aqua',
            shipped: 'neo-blue',
            cancelled: 'neo-pink',
            delivered: 'neo-blue',
            returned: 'neo-pink',
            partially_returned: 'neo-aqua',
            return_pending: 'neo-aqua',
            return_failed: 'neo-pink',
        }[status] ?? 'default';
    }

    function totalAmountColor(status) {
        return {
            pending: 'text-gray-300',
            preparing: 'text-bull-neon',
            cancelled: 'text-bull-pink',
            delivered: 'text-bull-blue',
        }[status] ?? 'text-bull-blue';
    }

    function selectCarrier(carrier) {
        return carrierLabel(carrier);
    }

    return {
        form,
        selectedOrderId,
        visibleOrders,
        guestOrder,
        displayOrderStatus,
        filters,
        pagination,
        submit,
        toggleOrder,
        orderItems,
        packageProducts,
        productVariants,
        itemName,
        itemType,
        itemImage,
        selectedVariantDetails,
        paymentLabel,
        statusLabel,
        paymentStatusLabel,
        statusVariant,
        totalAmountColor,
        selectCarrier
    };
}
