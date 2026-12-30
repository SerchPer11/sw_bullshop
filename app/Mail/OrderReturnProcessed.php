<?php

namespace App\Mail;

use App\Models\Bussiness\OrderReturn;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class OrderReturnProcessed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public OrderReturn $orderReturn) {}

    public function envelope(): Envelope
    {
        $status = $this->orderReturn->refund_status === 'succeeded'
            ? 'procesado'
            : 'en proceso';

        return new Envelope(
            subject: "Reembolso {$status} para tu pedido {$this->orderReturn->order->order_number}",
        );
    }

    public function content(): Content
    {
        $order = $this->orderReturn->order;
        $customerUrl = URL::temporarySignedRoute(
            'order.customer.show',
            now()->addDays(30),
            ['orderNumber' => $order->order_number],
        );
        $isCompleteRefund = bccomp(
            (string) $this->orderReturn->refund_amount,
            (string) $order->total_amount,
            2,
        ) >= 0;
        $orderNumber = e($order->order_number);
        $status = $this->orderReturn->refund_status === 'succeeded'
            ? 'El reembolso fue procesado por Stripe.'
            : 'La solicitud se envió a Stripe y está pendiente de confirmación.';
        $amount = number_format((float) $this->orderReturn->refund_amount, 2);

        return new Content(
            view: 'emails.welcome',
            with: [
                'body' => "
                    <h2><strong>Devolución recibida</strong></h2>
                    <p>Recibimos e inspeccionamos el paquete de tu pedido <strong>{$orderNumber}</strong>.</p>
                    <p>{$status}</p>
                    <p><strong>Monto del reembolso:</strong> \${$amount} MXN
                    ".($isCompleteRefund ? '(reembolso completo)' : '(reembolso parcial)').'</p>
                ',
                'buttonData' => [
                    'url' => $customerUrl,
                    'text' => 'Ver estado de mi pedido',
                ],
                'footer' => '<p>Los tiempos para reflejarse en tu cuenta dependen de tu banco.</p><p>Magno Chabelo &amp; El equipo BullShop</p>',
            ],
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
