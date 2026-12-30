import { useForm, usePage } from '@inertiajs/vue3';
import { computed, inject, provide, ref, watch } from 'vue';
import { error422 } from '@/lib/alerts';
import { useSending } from '@/Hooks/useLoading';
import { useCoupon } from '@/Hooks/useCoupon';
import { useCartStore } from '@/./Stores/useCartStore';
import { useCheckoutinfoStore } from '@/./Stores/useCheckoutinfo';
import { useBreakpoints, breakpointsTailwind } from '@vueuse/core'

const checkoutKey = Symbol('checkout');

export const provideCheckout = (props = {}) => {
    const checkout = createCheckout(props);
    provide(checkoutKey, checkout);
    return checkout;
};

export const useCheckout = () => {
    const checkout = inject(checkoutKey);

    if (!checkout) {
        throw new Error('Checkout context is not available.');
    }

    return checkout;
};

const createCheckout = (props = {}) => {
    const cartStore = useCartStore();
    const checkoutInfoStore = useCheckoutinfoStore();
    const page = usePage();
    const { isSending, setSending } = useSending();
    const user = computed(() => page?.props?.auth?.user);
    const shippingConfig = computed(() => page.props.store.shipping);
    const colonies = ref([]);
    const manualColony = ref(false);
    const addresses = props?.addresses?.data ?? [];
    const address = Array.isArray(addresses) ? (addresses[0] ?? {}) : {};
    const hasSavedAddress = computed(() => addresses.length > 0);
    const isEditingUserData = ref(false);
    const isEditingAddressData = ref(false);
    const breakpoints = useBreakpoints(breakpointsTailwind)

    // Formulario
    const form = useForm({
        email: user?.value?.email ?? checkoutInfoStore.email,
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone,
        create_account: checkoutInfoStore.create_account,
        save_address: checkoutInfoStore.save_address,
        password: null,
        password_confirmation: null,
        payment_method: checkoutInfoStore.payment_method,
        coupon_code_id: checkoutInfoStore.coupon_code_id,
        shipping: {
            name: user?.value?.name ?? checkoutInfoStore.shipping.name,
            lastname: user?.value?.lastname ?? checkoutInfoStore.shipping.lastname,
            street: address?.street ?? checkoutInfoStore.shipping.street,
            outdoor_number: address?.outdoor_number ?? checkoutInfoStore.shipping.outdoor_number,
            indoor_number: address?.indoor_number ?? checkoutInfoStore.shipping.indoor_number,
            colony: address?.colony ?? checkoutInfoStore.shipping.colony,
            state: address?.state ?? checkoutInfoStore.shipping.state,
            city: address?.city ?? checkoutInfoStore.shipping.city,
            postal_code: address?.postal_code ?? checkoutInfoStore.shipping.postal_code,
            references: address?.references ?? checkoutInfoStore.shipping.references,

            phone: checkoutInfoStore.shipping.phone
        },
        cart_items: cartStore.items.map(item => ({
            uniqueKey: item.uniqueKey,
            type: item.type,
            name: item.name,
            backend_payload: item.backend_payload,
            quantity: item.quantity
        })),
        terms_accepted: false
    });

    const isMobile = computed(() => {
        switch (true) {
            case breakpoints.xl.value:
                return false;
            case breakpoints.lg.value:
                return false;
            case breakpoints.md.value:
                return true;
            case breakpoints.sm.value:
                return true;
            default:
                return true;
        }
    })

    const paymentOptions = [
        { id: 2, label: 'Tarjeta de Crédito / Débito (Stripe)' }
    ];

    // Lógica de Cupón (Reutilizada mediante useCoupon)
    const {
        isLoading,
        couponCode,
        appliedCoupon,
        couponError,
        isApplyingCoupon,
        applyCoupon,
        removeCoupon,
        calculateCouponDiscount,
        getDiscountAmount,
    } = useCoupon({
        initialCode: '',
        initialAppliedCoupon: checkoutInfoStore.applied_coupon,
        getCartTotal: () => cartStore.totalAmount,
        getEmail: () => form.email,
        onApplySuccess: (coupon) => {
            form.coupon_code_id = coupon.id;
            couponCode.value = '';
        },
        onRemove: () => {
            form.coupon_code_id = null;
        },
    });

    const isSubmitDisabled = computed(() => (
        isLoading.value ||
        isApplyingCoupon.value ||
        isSending.value ||
        form.processing ||
        cartStore.items.length === 0 ||
        !form.terms_accepted ||
        isEditingUserData.value ||
        isEditingAddressData.value
    ));

    const persistCheckoutInfo = () => {
        checkoutInfoStore.$patch({
            email: form.email,
            create_account: form.create_account,
            save_address: form.save_address,
            payment_method: form.payment_method,
            coupon_code_id: form.coupon_code_id,
            applied_coupon: appliedCoupon.value,
            shipping: { ...form.shipping },
        });
    };

    watch(form, persistCheckoutInfo, { deep: true });
    watch(appliedCoupon, persistCheckoutInfo, { deep: true });
    persistCheckoutInfo();

    // Cálculos Finales
    const subtotal = computed(() => {
        return cartStore.items.reduce((total, item) => {
            const priceToUse = item.compared_price ?? item.price;
            return total + (priceToUse * item.quantity);
        }, 0).toFixed(2);
    });

    const shippingCost = computed(() => {
        const freeShippingThreshold = shippingConfig.value.free_threshold;

        if (
            freeShippingThreshold !== null &&
            freeShippingThreshold !== undefined &&
            Number(subtotal.value) >= Number(freeShippingThreshold)
        ) {
            return 0;
        }

        return Number(shippingConfig.value.flat_rate);
    });

    const getDiscounts = computed(() => {
        return cartStore.items.reduce((totalDiscount, item) => {
            if (item.compared_price && item.compared_price > item.price) {
                const discountPerItem = item.compared_price - item.price;
                return totalDiscount + (discountPerItem * item.quantity);
            }
            return totalDiscount;
        }, 0).toFixed(2);
    });

    const finalTotal = computed(() => {
        const total = cartStore.totalAmount - calculateCouponDiscount(cartStore.totalAmount);
        if (shippingCost.value !== 0) {
            return (Math.max(0, total + shippingCost.value)).toFixed(2);
        }
        return (Math.max(0, total)).toFixed(2); // Evita totales negativos
    });

    const removeUnavailableCartItem = (errors) => {
        if (errors.affected_item_key && errors.available_quantity !== undefined) {
            const item = cartStore.items.find(i => i.uniqueKey === errors.affected_item_key);
            if (item) {
                item.quantity = errors.available_quantity;
                if (item.quantity === 0) cartStore.removeItem(item.uniqueKey);
            }
        }

        if (cartStore.items.length === 0) {
            setTimeout(() => {
                window.location.href = route('collection.index');
            }, 2500);
        }
    };

    let postalCodeRequest = 0;
    watch(() => form.shipping.postal_code, async (postalCode) => {
        const requestNumber = ++postalCodeRequest;

        if (!postalCode || postalCode.length !== 5) {
            colonies.value = [];
            setSending(false);
            return;
        }

        form.clearErrors('shipping.postal_code');
        setSending(true);
        manualColony.value = false;

        try {
            const response = await axios.get(route('postal-code.lookup', { cp: postalCode }));

            if (requestNumber !== postalCodeRequest) {
                return;
            }

            const data = response.data;
            if (data.found) {
                form.shipping.state = data.state;
                form.shipping.city = data.city;
                colonies.value = data.colonies;
                form.shipping.colony = data.colonies.length === 1 ? data.colonies[0] : '';
            } else {
                form.shipping.state = null;
                form.shipping.city = null;
                form.shipping.colony = null;
                colonies.value = [];
            }
        } catch {
            if (requestNumber !== postalCodeRequest) {
                return;
            }

            form.errors['shipping.postal_code'] = 'No pudimos validar el Código Postal';
            manualColony.value = true;
        } finally {
            if (requestNumber === postalCodeRequest) {
                setSending(false);
            }
        }
    });

    const editUserData = () => {
        isEditingUserData.value = true;
    };

    const confirmUserData = () => {
        isEditingUserData.value = false;
    };

    const editAddressData = () => {
        isEditingAddressData.value = true;
    };

    const confirmAddressData = () => {
        isEditingAddressData.value = false;
    };

    const submitCheckout = () => {
        if (isSubmitDisabled.value) {
            return;
        }

        if (!form.create_account) {
            form.password = null;
            form.password_confirmation = null;
        }

        if (user.value && hasSavedAddress.value) {
            form.save_address = false;
        }
        setSending(true);

        form.post(route('checkout.store'), {
            preserveScroll: true,
            onSuccess: (page) => {
                const stripeUrl = page.props.flash?.stripe_url ?? null;

                if (stripeUrl) {
                    window.location.assign(stripeUrl);
                }
            },
            onError: (errors) => {

                // Si Laravel nos devuelve un error de stock formateado
                if (errors.stock_error) {
                    // Muestra un mensaje gigante
                    error422("Error de Stock", errors.stock_error);

                    // Si Laravel nos dice cuánto queda exactamente, actualizamos Pinia
                    removeUnavailableCartItem(errors);
                } else if (errors.order_limit) {
                    error422("Límite de compra alcanzado", errors.order_limit);
                    removeUnavailableCartItem(errors);
                    form.errors = errors;
                } else if (errors.coupon_error) {
                    error422("Cupón no disponible", errors.coupon_error);
                    removeCoupon();
                    form.errors = errors;
                } else {
                    // Errores de validación estándar (email, vacíos, etc)
                    // Se asignan al NeoInput automáticamente a través de form.error
                    form.errors = errors;
                }
            },
            onFinish: () => {
                setSending(false);
            }
        });
    };

    return {
        isSending,
        isLoading,
        form,
        user,
        cartStore,
        paymentOptions,
        couponCode,
        appliedCoupon,
        couponError,
        isApplyingCoupon,
        applyCoupon,
        removeCoupon,
        getDiscountAmount,
        shippingCost,
        subtotal,
        getDiscounts,
        finalTotal,
        submitCheckout,
        colonies,
        manualColony,
        editUserData,
        confirmUserData,
        isEditingUserData,
        editAddressData,
        confirmAddressData,
        isEditingAddressData,
        hasSavedAddress,
        isMobile,
        isSubmitDisabled
    };
};