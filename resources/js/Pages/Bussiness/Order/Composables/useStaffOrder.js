import { computed, inject, provide, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { useCan } from '@/Hooks/usePermissions.js';
import { useFilters } from '@/Hooks/useFilters';
import { useOrderData } from './useOrderData';
import { carrierLabel, carrierOptions } from './orderCarriers';

const staffOrderKey = Symbol('staffOrder');

export function provideStaffOrder(props) {
    const staffOrder = createStaffOrder(props);
    provide(staffOrderKey, staffOrder);
    return staffOrder;
}

export function useStaffOrder() {
    const staffOrder = inject(staffOrderKey);

    if (!staffOrder) {
        throw new Error('Staff order context is not available.');
    }

    return staffOrder;
}

export function useStaffOrderList(props) {
    const { displayOrderStatus } = useOrderData();
    const { filters } = useFilters(props.filters, 'order.staff.index');
    const orders = computed(() => props.orders?.data ?? []);
    const pagination = computed(() => props.orders?.meta ?? {});

    const statusLabel = (status) => ({
        pending: 'Pendiente de entrega',
        shipped: 'Enviado',
        preparing: 'En preparación',
        reserved: 'Reservada',
        completed: 'Completada',
        delivered: 'Entregada (POS)',
        cancelled: 'Cancelada',
        returned: 'Devuelta',
        partially_returned: 'Devolución parcial',
        return_pending: 'Devolución en proceso',
        return_failed: 'Devolución pendiente de revisión',
    }[status] ?? status);

    const paymentStatusLabel = (status) => ({
        paid: 'Pagado',
        pending: 'Pendiente de pago',
        refund_pending: 'Reembolso en proceso',
        partially_refunded: 'Reembolso parcial',
        refund_failed: 'Reembolso pendiente de revisión',
        refunded: 'Reembolsado',
        cancelled: 'Cancelado',
    }[status] ?? status);

    const statusVariant = (status) => {
        switch (status) {
            case 'shipped':
                return 'neo-blue';
            case 'preparing':
                return 'neo-aqua';
            case 'reserved':
                return 'yellow-80';
            case 'completed':
            case 'delivered':
                return 'neo-neon';
            case 'cancelled':
            case 'returned':
            case 'return_failed':
                return 'neo-pink';
            case 'partially_returned':
            case 'return_pending':
                return 'neo-aqua';
            default:
                return 'neo-dark';
        }
    };

    const paymentVariant = (status) => ({
        paid: 'neo-neon',
        refund_pending: 'neo-aqua',
        partially_refunded: 'neo-aqua',
        refund_failed: 'neo-pink',
        refunded: 'neo-pink',
        cancelled: 'neo-pink',
    }[status] ?? 'neo-dark');

    return {
        filters,
        orders,
        pagination,
        displayOrderStatus,
        statusLabel,
        paymentStatusLabel,
        statusVariant,
        paymentVariant,
        canViewOrder: useCan('order.staff.show'),
    };
}

function createStaffOrder(props) {
    const {
        orderItems,
        packageProducts,
        itemName,
        itemType,
        itemImage,
        selectedVariantDetails,
        paymentStatusLabel,
        resourceCollection,
        displayOrderStatus,
    } = useOrderData();

    const showRefundModal = ref(false);
    const showCashCancelModal = ref(false);
    const showDeliverModal = ref(false);
    const showShippedModal = ref(false);
    const showPayModal = ref(false);
    const showReturnModal = ref(false);
    const isCancelling = ref(false);
    const isRetryingReturn = ref(false);

    const currentOrder = computed(() => props.order?.data ?? props.order ?? {});
    const items = computed(() => orderItems(currentOrder.value));

    const canUpdateOrder = computed(() => useCan('order.staff.update'));
    const canDeleteOrder = computed(() => useCan('order.staff.delete'));
    const canManageReturns = computed(() => useCan('order.staff.return'));

    function localDateValue() {
        const now = new Date();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');

        return `${now.getFullYear()}-${month}-${day}`;
    }

    const storedDeliveryDate = currentOrder.value?.delivered_at?.raw;

    const form = useForm({
        shipping_carrier: currentOrder.value?.shipping_carrier ?? null,
        tracking_number: currentOrder.value?.tracking_number ?? null,
        tracking_url: currentOrder.value?.tracking_url ?? null,
        delivered_at: storedDeliveryDate ? String(storedDeliveryDate).slice(0, 10) : localDateValue(),
    });

    const returnForm = useForm({
        package_received: false,
        criteria: {
            unused: false,
            clean: false,
            unmodified: false,
            packaging_complete: false,
        },
        inspection_notes: '',
        refund_amount: '',
    });

    const returnRecords = computed(() => resourceCollection(currentOrder.value?.returns));
    const latestReturn = computed(() => returnRecords.value[0] ?? null);
    const shippingCarrierLabel = computed(() => carrierLabel(form.shipping_carrier));
    const maxRefundAmount = computed(() => Number(currentOrder.value?.total_amount ?? 0).toFixed(2));
    const returnMeetsCriteria = computed(() => Object.values(returnForm.criteria).every(Boolean));
    const requiresPartialRefund = computed(() => !returnMeetsCriteria.value);
    const refundAmountInCents = computed(() => Math.round(Number(returnForm.refund_amount) * 100));
    const maxRefundAmountInCents = computed(() => Math.round(Number(maxRefundAmount.value) * 100));
    const partialRefundAmountError = computed(() => {
        if (returnForm.errors.refund_amount) {
            return returnForm.errors.refund_amount;
        }

        if (!requiresPartialRefund.value || returnForm.refund_amount === '') {
            return '';
        }

        if (!Number.isFinite(refundAmountInCents.value) || refundAmountInCents.value <= 0) {
            return 'Ingresa un monto mayor a cero.';
        }

        if (refundAmountInCents.value >= maxRefundAmountInCents.value) {
            return 'El reembolso parcial debe ser menor al total pagado.';
        }

        return '';
    });
    const partialInspectionError = computed(() =>
        returnForm.errors.inspection_notes
        || (requiresPartialRefund.value && !returnForm.inspection_notes.trim()
            ? 'Explica qué criterio no se cumplió.'
            : '')
    );
    const canSubmitReturn = computed(() =>
        returnForm.package_received
        && (!requiresPartialRefund.value
            || (Boolean(returnForm.inspection_notes.trim()) && !partialRefundAmountError.value))
    );

    const paymentLabel = computed(() => {
        if (currentOrder.value?.payment_method === 1) return 'Efectivo en evento';
        if (currentOrder.value?.payment_method === 3) return 'POS Pop-Up';
        return 'Tarjeta (Stripe)';
    });

    const paymentBadgeVariant = computed(() =>
        ({
            paid: 'neo-neon',
            partially_refunded: 'neo-aqua',
            refund_failed: 'neo-pink',
            refund_pending: 'neo-aqua',
            refunded: 'neo-pink',
            cancelled: 'neo-pink',
        }[currentOrder.value?.payment_status] ?? 'neo-dark')
    );

    const deliveryBadgeVariant = computed(() => {
        const status = displayOrderStatus(currentOrder.value);

        if (['completed', 'delivered'].includes(status)) {
            return 'neo-neon';
        } else if (['cancelled', 'returned', 'return_failed'].includes(status)) {
            return 'neo-pink';
        } else if (['partially_returned', 'return_pending'].includes(status)) {
            return 'neo-aqua';
        } else if (status === 'shipped') {
            return 'neo-blue';
        } else if (status === 'preparing') {
            return 'neo-aqua';
        } else {
            return 'neo-dark';
        }
    });

    const deliveryStatusText = computed(() => {
        const status = displayOrderStatus(currentOrder.value);

        return {
            pending: 'Pendiente',
            preparing: 'En preparación',
            reserved: 'Apartada',
            shipped: 'Enviado',
            completed: 'Completada',
            delivered: 'Entregada (POS)',
            cancelled: 'Cancelada',
            returned: 'Devuelta',
            partially_returned: 'Devolución parcial',
            return_pending: 'Devolución en proceso',
            return_failed: 'Devolución pendiente de revisión',
        }[status] ?? 'Pendiente';
    });

    const canConfirmPayment = computed(() =>
        currentOrder.value?.payment_method === 1
        && currentOrder.value?.payment_status === 'pending'
        && currentOrder.value?.order_status === 'pending'
        && canUpdateOrder.value
    );

    const canConfirmDelivery = computed(() =>
        currentOrder.value?.payment_status === 'paid'
        && currentOrder.value?.order_status === 'shipped'
        && canUpdateOrder.value
        && Boolean(form.shipping_carrier)
        && Boolean(form.tracking_number)
    );

    const canMarkAsShipped = computed(() =>
        currentOrder.value?.payment_status === 'paid'
        && currentOrder.value?.order_status === 'preparing'
        && canUpdateOrder.value
    );

    const canEditShipping = computed(() => canMarkAsShipped.value);
    const hasShippingDetails = computed(() =>
        Boolean(currentOrder.value?.shipping_carrier || currentOrder.value?.tracking_number)
    );

    const canRefundOrder = computed(() => {
        const isStripe = currentOrder.value?.payment_method === 2 || currentOrder.value?.payment_method === 'stripe';

        return canDeleteOrder.value
            && isStripe
            && currentOrder.value?.payment_status === 'paid'
            && ['pending', 'preparing'].includes(currentOrder.value?.order_status);
    });

    const canCancelCashOrder = computed(() =>
        canDeleteOrder.value
        && currentOrder.value?.payment_method === 1
        && currentOrder.value?.payment_status === 'pending'
        && ['pending', 'reserved'].includes(currentOrder.value?.order_status)
    );

    const canProcessReturn = computed(() => {
        const isStripe = currentOrder.value?.payment_method === 2 || currentOrder.value?.payment_method === 'stripe';
        const hasActiveReturn = latestReturn.value
            && ['processing', 'pending', 'succeeded'].includes(latestReturn.value.refund_status);

        return canManageReturns.value
            && isStripe
            && currentOrder.value?.payment_status === 'paid'
            && ['shipped', 'completed'].includes(currentOrder.value?.order_status)
            && !hasActiveReturn;
    });

    const canRetryReturn = computed(() =>
        canManageReturns.value && latestReturn.value?.refund_status === 'processing'
    );

    const showAdminContactNotice = computed(() =>
        !canDeleteOrder.value && !canManageReturns.value
    );

    function packageProductImage(packageProduct) {
        const photos = packageProduct?.photos?.data ?? packageProduct?.photos ?? [];
        return Array.isArray(photos) && photos[0]?.url ? photos[0].url : '/placeholder.png';
    }

    function markPayment() {
        form.patch(route('order.staff.payment', currentOrder.value.order_number), {
            preserveScroll: true,
            onSuccess: () => {
                showPayModal.value = false;
            },
        });
    }

    function markShipped() {
        form.patch(route('order.staff.shipped', currentOrder.value.order_number), {
            preserveScroll: true,
            onSuccess: () => {
                showShippedModal.value = false;
            },
        });
    }

    function markDelivery() {
        form.patch(route('order.staff.delivery', currentOrder.value.order_number), {
            preserveScroll: true,
            onSuccess: () => {
                showDeliverModal.value = false;
            },
        });
    }

    function handleRefund() {
        isCancelling.value = true;
        router.post(
            route('admin.orders.refund', currentOrder.value.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    showRefundModal.value = false;
                },
                onFinish: () => {
                    isCancelling.value = false;
                },
            }
        );
    }

    function cancelCashOrder() {
        isCancelling.value = true;
        router.post(
            route('admin.orders.cancel-cash', currentOrder.value.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    showCashCancelModal.value = false;
                },
                onFinish: () => {
                    isCancelling.value = false;
                },
            }
        );
    }

    function processReturn() {
        returnForm.post(route('order.staff.return', currentOrder.value.order_number), {
            preserveScroll: true,
            onSuccess: () => {
                showReturnModal.value = false;
                returnForm.reset();
            },
        });
    }

    function selectFullRefund() {
        Object.keys(returnForm.criteria).forEach((criterion) => {
            returnForm.criteria[criterion] = true;
        });
        returnForm.refund_amount = '';
        returnForm.inspection_notes = '';
        returnForm.clearErrors();
    }

    function retryReturn() {
        isRetryingReturn.value = true;
        router.post(
            route('order.staff.return.retry', currentOrder.value.order_number),
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    isRetryingReturn.value = false;
                },
            },
        );
    }

    return {
        // State & Form
        form,
        currentOrder,
        items,
        showRefundModal,
        showCashCancelModal,
        showDeliverModal,
        showShippedModal,
        showPayModal,
        showReturnModal,
        isCancelling,
        isRetryingReturn,
        carrierOptions,
        shippingCarrierLabel,
        returnForm,
        returnRecords,
        latestReturn,
        maxRefundAmount,
        returnMeetsCriteria,
        requiresPartialRefund,
        partialRefundAmountError,
        partialInspectionError,
        canSubmitReturn,

        // Labels & Badges
        paymentLabel,
        paymentBadgeVariant,
        deliveryBadgeVariant,
        deliveryStatusText,
        paymentStatusLabel,

        // Item Helpers
        itemName,
        itemType,
        itemImage,
        packageProducts,
        packageProductImage,
        selectedVariantDetails,

        // Permissions & Visibility
        canConfirmPayment,
        canConfirmDelivery,
        canMarkAsShipped,
        canEditShipping,
        hasShippingDetails,
        canRefundOrder,
        canCancelCashOrder,
        canProcessReturn,
        canRetryReturn,
        showAdminContactNotice,

        // Actions
        markPayment,
        markDelivery,
        markShipped,
        handleRefund,
        cancelCashOrder,
        processReturn,
        selectFullRefund,
        retryReturn,
    };
}
