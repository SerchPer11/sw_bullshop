<?php

namespace App\Http\Controllers\Bussiness;

use App\Http\Controllers\Controller;
use App\Http\Services\CheckoutService;
use App\Http\Services\OrderReturnService;
use App\Mail\OrderCancelledMail;
use App\Models\Bussiness\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class WebhookController extends Controller
{
    public function handle(
        Request $request,
        CheckoutService $checkoutService,
        OrderReturnService $orderReturnService,
    ) {
        $endpoint_secret = config('services.stripe.webhook_secret');
        $payload = $request->getContent();
        $sig_header = $request->header('Stripe-Signature');
        $event = null;

        try {
            $event = Webhook::constructEvent($payload, $sig_header, $endpoint_secret);
        } catch (\UnexpectedValueException $e) {
            return response('Invalid payload', 400);
        } catch (SignatureVerificationException $e) {
            return response('Invalid signature', 400);
        }

        if (
            in_array($event->type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
            && ($event->type !== 'checkout.session.completed' || $event->data->object->payment_status === 'paid')
        ) {
            $session = $event->data->object;
            $orderId = $session->metadata->order_id ?? null;

            if ($orderId) {
                $order = DB::transaction(function () use ($orderId): ?Order {
                    $order = Order::query()->lockForUpdate()->find($orderId);

                    if (
                        ! $order
                        || (int) $order->payment_method !== 2
                        || $order->payment_status !== 'pending'
                        || $order->order_status !== 'pending'
                    ) {
                        return null;
                    }

                    $order->update([
                        'payment_status' => 'paid',
                        'order_status' => 'preparing',
                    ]);

                    return $order;
                });

                if ($order) {
                    $checkoutService->queueOrderConfirmation($order);
                }
            }
        } elseif (in_array($event->type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
            $session = $event->data->object;
            $orderId = $session->metadata->order_id ?? null;

            if ($orderId) {
                $order = DB::transaction(function () use ($orderId, $checkoutService): ?Order {
                    $order = Order::with('items')
                        ->lockForUpdate()
                        ->find($orderId);

                    if (
                        ! $order
                        || (int) $order->payment_method !== 2
                        || $order->payment_status !== 'pending'
                        || $order->order_status !== 'pending'
                    ) {
                        return null;
                    }

                    $checkoutService->restoreOrderStock($order);
                    $order->update([
                        'order_status' => 'cancelled',
                        'payment_status' => 'cancelled',
                    ]);

                    return $order;
                });

                if ($order) {
                    Mail::to($order->customer_email)->send(new OrderCancelledMail($order));
                }
            }
        } elseif ($event->type === 'refund.updated') {
            $refund = $event->data->object;

            if (! empty($refund->id)) {
                $orderReturnService->syncStripeRefund(
                    $refund->id,
                    $refund->status ?? null,
                    $refund->metadata->order_return_id ?? null,
                );

                if (empty($refund->metadata->order_return_id) && ! empty($refund->metadata->order_id)) {
                    $checkoutService->syncCancelledOrderRefund(
                        $refund->metadata->order_id,
                        $refund->status ?? null,
                    );
                }
            }
        }

        return response('Webhook Handled', 200);
    }
}
