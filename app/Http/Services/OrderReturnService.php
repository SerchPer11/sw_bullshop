<?php

namespace App\Http\Services;

use App\Mail\OrderReturnProcessed;
use App\Models\Bussiness\Order;
use App\Models\Bussiness\OrderReturn;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\ApiErrorException;

class OrderReturnService
{
    public function __construct(private CheckoutService $checkoutService) {}

    /**
     * @param array{
     *     criteria: array{unused: bool, clean: bool, unmodified: bool, packaging_complete: bool},
     *     inspection_notes?: ?string,
     *     refund_amount?: ?string
     * } $data
     */
    public function process(Order $order, User $inspector, array $data): OrderReturn
    {
        $return = DB::transaction(function () use ($order, $inspector, $data): OrderReturn {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            $this->ensureReturnIsAllowed($lockedOrder);

            $latestReturn = OrderReturn::query()
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->latest()
                ->orderByDesc('id')
                ->first();

            abort_if(
                $latestReturn && in_array($latestReturn->refund_status, ['processing', 'pending', 'succeeded'], true),
                422,
                'Esta orden ya tiene una devolución en proceso o reembolsada.',
            );

            $criteria = collect($data['criteria'])
                ->map(fn ($value): bool => filter_var($value, FILTER_VALIDATE_BOOLEAN))
                ->all();
            $meetsAllCriteria = collect($criteria)->every(fn (bool $value): bool => $value);
            $refundAmount = $meetsAllCriteria
                ? (string) $lockedOrder->total_amount
                : number_format((float) $data['refund_amount'], 2, '.', '');

            if (bccomp($refundAmount, '0.00', 2) <= 0
                || bccomp($refundAmount, (string) $lockedOrder->total_amount, 2) > 0
                || (! $meetsAllCriteria && bccomp($refundAmount, (string) $lockedOrder->total_amount, 2) >= 0)) {
                throw ValidationException::withMessages([
                    'refund_amount' => 'El monto debe ser mayor a cero y no exceder el total pagado. Si la devolución no cumple los criterios, debe ser parcial.',
                ]);
            }

            return $lockedOrder->returns()->create([
                'inspected_by' => $inspector->id,
                'received_at' => now(),
                'criteria' => $criteria,
                'inspection_notes' => $data['inspection_notes'] ?? null,
                'refund_amount' => $refundAmount,
                'refund_status' => 'processing',
                'stripe_idempotency_key' => (string) Str::uuid(),
            ]);
        });

        return $this->submitRefund($return);
    }

    public function retryProcessing(Order $order): OrderReturn
    {
        $return = OrderReturn::query()
            ->where('order_id', $order->id)
            ->where('refund_status', 'processing')
            ->latest()
            ->orderByDesc('id')
            ->firstOrFail();

        return $this->submitRefund($return);
    }

    public function syncStripeRefund(
        string $stripeRefundId,
        ?string $stripeStatus,
        ?string $orderReturnId = null,
    ): void {
        $return = OrderReturn::query()
            ->where('stripe_refund_id', $stripeRefundId)
            ->when($orderReturnId, fn ($query) => $query->orWhereKey($orderReturnId))
            ->first();

        if (! $return) {
            return;
        }

        $this->saveRefundResult($return, [
            'id' => $stripeRefundId,
            'status' => $stripeStatus,
        ]);
    }

    private function ensureReturnIsAllowed(Order $order): void
    {
        abort_if(
            (int) $order->payment_method !== 2
                || $order->payment_status !== 'paid'
                || ! in_array($order->order_status, ['shipped', 'completed'], true),
            422,
            'Solo se pueden devolver órdenes pagadas con Stripe que ya fueron enviadas.',
        );
    }

    private function submitRefund(OrderReturn $return): OrderReturn
    {
        $return->loadMissing('order');

        try {
            $stripeRefund = $this->checkoutService->refundStripeOrder(
                $return->order,
                (int) bcmul((string) $return->refund_amount, '100', 0),
                $return->stripe_idempotency_key,
                [
                    'order_id' => (string) $return->order_id,
                    'order_return_id' => $return->id,
                ],
            );
        } catch (ApiConnectionException $exception) {
            Log::warning('Stripe return refund connection failed; the same request can be retried safely.', [
                'order_id' => $return->order_id,
                'order_return_id' => $return->id,
                'exception' => $exception,
            ]);

            throw ValidationException::withMessages([
                'refund' => 'No se pudo confirmar la respuesta de Stripe. Reintenta la misma operación para consultar su resultado.',
            ]);
        } catch (ApiErrorException $exception) {
            $return->update([
                'refund_status' => 'failed',
                'processed_at' => now(),
            ]);

            Log::error('Stripe rejected the order return refund.', [
                'order_id' => $return->order_id,
                'order_return_id' => $return->id,
                'exception' => $exception,
            ]);

            throw ValidationException::withMessages([
                'refund' => 'Stripe no pudo procesar el reembolso. Revisa la orden antes de intentarlo nuevamente.',
            ]);
        }

        $return = $this->saveRefundResult($return, $stripeRefund);

        if ($return->refund_status === 'failed') {
            throw ValidationException::withMessages([
                'refund' => 'Stripe rechazó el reembolso. Puedes corregir el problema y registrar un nuevo intento.',
            ]);
        }

        Mail::to($return->order->customer_email)->send(
            (new OrderReturnProcessed($return->load('order')))->afterCommit(),
        );

        return $return;
    }

    /**
     * @param  array{id: string, status: ?string}  $stripeRefund
     */
    private function saveRefundResult(OrderReturn $return, array $stripeRefund): OrderReturn
    {
        return DB::transaction(function () use ($return, $stripeRefund): OrderReturn {
            $lockedReturn = OrderReturn::query()->lockForUpdate()->findOrFail($return->id);

            if ($lockedReturn->refund_status === 'succeeded') {
                return $lockedReturn->load('order');
            }

            $refundStatus = match ($stripeRefund['status'] ?? null) {
                'succeeded' => 'succeeded',
                'failed', 'canceled' => 'failed',
                default => 'pending',
            };

            $lockedReturn->update([
                'stripe_refund_id' => $stripeRefund['id'] ?? $lockedReturn->stripe_refund_id,
                'refund_status' => $refundStatus,
                'processed_at' => in_array($refundStatus, ['succeeded', 'failed'], true) ? now() : null,
            ]);

            $order = Order::query()->lockForUpdate()->findOrFail($lockedReturn->order_id);
            $isLatestReturn = ! OrderReturn::query()
                ->where('order_id', $order->id)
                ->where(function ($query) use ($lockedReturn): void {
                    $query->where('created_at', '>', $lockedReturn->created_at)
                        ->orWhere(function ($query) use ($lockedReturn): void {
                            $query->where('created_at', $lockedReturn->created_at)
                                ->where('id', '>', $lockedReturn->id);
                        });
                })
                ->exists();

            if ($isLatestReturn) {
                if ($refundStatus === 'succeeded') {
                    $paymentStatus = bccomp((string) $lockedReturn->refund_amount, (string) $order->total_amount, 2) >= 0
                        ? 'refunded'
                        : 'partially_refunded';

                    $order->update(['payment_status' => $paymentStatus]);

                    if (collect($lockedReturn->criteria)->every(fn ($value): bool => (bool) $value)) {
                        $this->checkoutService->restoreOrderInventory($order);
                    }
                } elseif ($refundStatus === 'pending') {
                    $order->update(['payment_status' => 'refund_pending']);
                } elseif ($order->payment_status === 'refund_pending') {
                    $order->update(['payment_status' => 'paid']);
                }
            }

            return $lockedReturn->fresh(['order', 'inspectedBy']);
        });
    }
}
