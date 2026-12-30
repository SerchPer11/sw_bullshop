<script setup>
import { AlertCircle, CheckCheck, RotateCcw, Undo2 } from 'lucide-vue-next';
import NeoCard from '@/components/Common/NeoCard.vue';
import FormTitles from '@/components/Common/FormTitles.vue';
import NeoConfirmModal from '@/components/Common/NeoConfirmModal.vue';
import NeoInput from '@/components/Common/NeoInput.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import OrderReturnHistory from './OrderReturnHistory.vue';
import { useStaffOrder } from '../Composables/useStaffOrder';

const {
    currentOrder,
    returnForm,
    returnRecords,
    showReturnModal,
    isRetryingReturn,
    maxRefundAmount,
    returnMeetsCriteria,
    requiresPartialRefund,
    partialRefundAmountError,
    partialInspectionError,
    canSubmitReturn,
    canProcessReturn,
    canRetryReturn,
    processReturn,
    selectFullRefund,
    retryReturn,
} = useStaffOrder();

const criteria = [
    { key: 'unused', label: 'El producto no tiene señales de uso.' },
    { key: 'clean', label: 'El producto está limpio.' },
    { key: 'unmodified', label: 'El producto no fue modificado.' },
    { key: 'packaging_complete', label: 'El empaque y accesorios están completos.' },
];
</script>

<template>
    <NeoCard
        v-if="returnRecords.length || canProcessReturn || canRetryReturn"
        bg="white"
        padding="p-6"
        class="flex flex-col gap-5"
    >
        <FormTitles
            title="Devoluciones"
            subtitle="Recepción e inspección manual del paquete devuelto."
            :icon="Undo2"
        />

        <p class="flex items-start gap-2 text-sm font-medium text-bull-blue/80">
            <AlertCircle class="mt-0.5 h-4 w-4 shrink-0 text-bull-pink" />
            Coordina el envío de devolución fuera del sistema. Registra la inspección solo cuando el paquete esté
            físicamente recibido.
        </p>

        <OrderReturnHistory :returns="returnRecords" :show-inspection-details="true" />

        <NeoConfirmModal
            v-if="canProcessReturn"
            v-model:open="showReturnModal"
            title="Registrar recepción e inspección"
            description="Confirma que el paquete fue recibido. Si algún criterio no se cumple, el reembolso será parcial."
            :confirm-text="returnMeetsCriteria
                ? `Confirmar reembolso completo $${maxRefundAmount}`
                : 'Confirmar reembolso parcial'"
            cancel-text="Volver"
            variant="info"
            :loading="returnForm.processing"
            :disabled="!canSubmitReturn || returnForm.processing"
            @confirm="processReturn"
        >
            <template #trigger>
                <Button variant="neo-aqua" size="xl">
                    <Undo2 class="h-5 w-5" />
                    Registrar devolución recibida
                </Button>
            </template>

            <div class="flex flex-col gap-5">
                <div class="flex items-start gap-3 border-2 border-bull-blue/20 p-3">
                    <Checkbox
                        id="package_received"
                        v-model="returnForm.package_received"
                        :disabled="returnForm.processing"
                        class="my-auto"
                    />
                    <Label for="package_received" class="cursor-pointer text-sm font-bold text-bull-blue">
                        Confirmo que recibimos físicamente el paquete y que corresponde a esta orden.
                    </Label>
                </div>

                <fieldset class="flex flex-col gap-3">
                    <legend class="text-sm font-black uppercase text-bull-blue mb-2">
                        Criterios de inspección
                    </legend>
                    <Button
                        type="button"
                        variant="neo-neon"
                        size="sm"
                        class="w-fit"
                        :disabled="!returnForm.package_received || returnForm.processing"
                        @click="selectFullRefund"
                    >
                        <CheckCheck class="h-4 w-4" />
                        Todo cumple · reembolso completo ${{ maxRefundAmount }} MXN
                    </Button>
                    <label
                        v-for="criterion in criteria"
                        :key="criterion.key"
                        class="flex items-start gap-3 text-sm font-medium text-bull-blue"
                    >
                        <Checkbox
                            v-model="returnForm.criteria[criterion.key]"
                            :disabled="returnForm.processing"
                        />
                        {{ criterion.label }}
                    </label>
                </fieldset>

                <p class="text-sm font-bold text-bull-blue/70">
                    {{ returnMeetsCriteria
                        ? `Si se cumplen todos los criterios, se reembolsarán $${maxRefundAmount} MXN.`
                        : 'Si un criterio no se cumple, captura el monto parcial y explica el motivo.' }}
                </p>

                <template v-if="requiresPartialRefund">
                    <NeoInput
                        id="return_refund_amount"
                        v-model="returnForm.refund_amount"
                        label="Monto a reembolsar (MXN)"
                        type="number"
                        placeholder="0.00"
                        :required="true"
                        :input-attrs="{ min: '0.01', max: maxRefundAmount, step: '0.01' }"
                        :error="partialRefundAmountError"
                    />
                    <NeoInput
                        id="return_inspection_notes"
                        v-model="returnForm.inspection_notes"
                        label="Motivo del reembolso parcial"
                        type="textarea"
                        placeholder="Describe qué condición no se cumplió."
                        :required="true"
                        :error="partialInspectionError"
                    />
                </template>

                <p v-if="!returnForm.package_received" class="text-xs font-bold text-bull-pink">
                    Debes confirmar la recepción física antes de registrar la inspección.
                </p>
                <p v-if="returnForm.errors.refund || returnForm.errors.package_received" class="text-sm font-bold text-bull-pink">
                    {{ returnForm.errors.refund ?? returnForm.errors.package_received }}
                </p>
            </div>
        </NeoConfirmModal>

        <Button
            v-if="canRetryReturn"
            variant="neo-aqua"
            size="xl"
            :loading="isRetryingReturn"
            :disabled="isRetryingReturn"
            @click="retryReturn"
        >
            <RotateCcw class="h-5 w-5" />
            Reintentar confirmación con Stripe
        </Button>
    </NeoCard>
</template>
