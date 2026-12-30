function unwrapResource(resource) {
    return resource?.data ?? resource ?? null;
}

function resourceCollection(resource) {
    const value = unwrapResource(resource);

    return Array.isArray(value) ? value : [];
}

function displayOrderStatus(order) {
    if (order?.order_status === 'cancelled') {
        return 'cancelled';
    }

    return {
        refunded: 'returned',
        partially_refunded: 'partially_returned',
        refund_pending: 'return_pending',
        refund_failed: 'return_failed',
    }[order?.payment_status] ?? order?.order_status;
}

export function useOrderData() {
    function orderItems(order) {
        return resourceCollection(order?.items);
    }

    function product(item) {
        return unwrapResource(item?.products);
    }

    function packageData(item) {
        return unwrapResource(item?.packages);
    }

    function packageProducts(item) {
        return resourceCollection(packageData(item)?.products);
    }

    function productVariants(item) {
        return resourceCollection(product(item)?.variants);
    }

    function itemName(item) {
        return product(item)?.name ?? packageData(item)?.name ?? 'Artículo no disponible';
    }

    function itemType(item) {
        return product(item) ? 'Producto' : packageData(item) ? 'Paquete' : 'Artículo';
    }

    function itemImage(item) {
        return resourceCollection(product(item)?.photos)[0]?.url
            ?? resourceCollection(packageData(item)?.photos)[0]?.url
            ?? '/placeholder.png';
    }

    function selectedVariant(item, productId = null) {
        const selections = item?.selected_package_variants ?? {};
        const variantId = productId === null
            ? item?.attributes_selected?.variant_id
            : selections[productId] ?? selections[String(productId)];
        const variants = productId === null
            ? productVariants(item)
            : packageProducts(item)
                .find(({ id }) => String(id) === String(productId))
                ?.variants;

        return resourceCollection(variants).find(({ id }) => String(id) === String(variantId));
    }

    function formatVariantAttributes(attributes) {
        if (typeof attributes === 'string') {
            try {
                attributes = JSON.parse(attributes);
            } catch {
                return [];
            }
        }

        if (!attributes || typeof attributes !== 'object') {
            return [];
        }

        return Object.entries(attributes).map(([key, value]) => {
            const label = key.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
            const formattedValue = Array.isArray(value) ? value.join(', ') : String(value);

            return `${label}: ${formattedValue}`;
        });
    }

    function selectedVariantDetails(item, productId = null) {
        const variant = selectedVariant(item, productId);
        const fallbackName = productId === null
            ? item?.attributes_selected?.variant_name
            : null;
        const attributes = formatVariantAttributes(variant?.attributes);

        return {
            name: variant?.name ?? fallbackName ?? 'Variante no disponible',
            attributes,
        };
    }

    function paymentStatusLabel(status) {
        return {
            pending: 'Pendiente',
            paid: 'Pagado',
            refund_pending: 'Reembolso en proceso',
            partially_refunded: 'Reembolso parcial',
            refund_failed: 'Reembolso pendiente de revisión',
            refunded: 'Reembolsado',
            cancelled: 'Cancelado',
        }[status] ?? status;
    }

    return {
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
    };
}
