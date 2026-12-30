<script setup>
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps({
    returns: {
        type: [Array, Object],
        default: () => [],
    },
    showInspectionDetails: {
        type: Boolean,
        default: false,
    },
});

const records = computed(() => {
    if (Array.isArray(props.returns)) {
        return props.returns;
    }

    return Array.isArray(props.returns?.data) ? props.returns.data : [];
});

const criteriaLabels = {
    unused: 'Sin uso',
    clean: 'Limpio',
    unmodified: 'Sin modificaciones',
    packaging_complete: 'Empaque completo',
};

function statusLabel(status) {
    return {
        processing: 'Confirmando con Stripe',
        pending: 'Reembolso solicitado',
        succeeded: 'Reembolso procesado',
        failed: 'Reembolso no procesado',
    }[status] ?? status;
}

function statusVariant(status) {
    return {
        processing: 'neo-aqua',
        pending: 'neo-aqua',
        succeeded: 'neo-neon',
        failed: 'neo-pink',
    }[status] ?? 'neo-dark';
}
</script>

<template>
    <div v-if="records.length" class="flex flex-col gap-4">
        <article
            v-for="orderReturn in records"
            :key="orderReturn.id"
            class="flex flex-col gap-3 border-2 border-bull-blue/20 p-4"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Badge :variant="statusVariant(orderReturn.refund_status)" shape="pill">
                    {{ statusLabel(orderReturn.refund_status) }}
                </Badge>
                <span class="text-sm font-bold text-bull-blue/70">
                    Recibido: {{ orderReturn.received_at?.human ?? 'Fecha no disponible' }}
                </span>
            </div>

            <p class="font-black text-bull-blue">
                Reembolso: ${{ Number(orderReturn.refund_amount).toFixed(2) }} MXN
            </p>

            <template v-if="props.showInspectionDetails">
                <p v-if="orderReturn.inspected_by" class="text-sm font-bold text-bull-blue/70">
                    Inspeccionó: {{ orderReturn.inspected_by }}
                </p>

                <ul class="grid gap-1 text-sm text-bull-blue/80 sm:grid-cols-2">
                    <li
                        v-for="(label, criterion) in criteriaLabels"
                        :key="criterion"
                        class="flex items-center gap-2"
                    >
                        <span :class="orderReturn.criteria?.[criterion] ? 'text-green-700' : 'text-bull-pink'">
                            {{ orderReturn.criteria?.[criterion] ? 'Cumple' : 'No cumple' }}
                        </span>
                        <span>{{ label }}</span>
                    </li>
                </ul>

                <p v-if="orderReturn.inspection_notes" class="text-sm text-bull-blue/80">
                    <span class="font-bold">Notas de inspección:</span> {{ orderReturn.inspection_notes }}
                </p>
            </template>
        </article>
    </div>
</template>
