<?php

namespace App\Mail;

use App\Models\Bussiness\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class OrderShippedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [
                new Address('bullshop.mex@gmail.com', 'BullShop'),
            ],
            subject: "¡Tu pedido {$this->order->order_number} ha sido enviado!",
        );
    }

    public function content(): Content
    {
        $customerUrl = URL::temporarySignedRoute(
            'order.customer.show',
            now()->addDays(30),
            ['orderNumber' => $this->order->order_number],
        );

        $carrier = [
            1 => 'DHL',
            2 => 'FedEx',
            3 => 'UPS',
            4 => 'Estafeta',
            5 => 'Redpack',
            6 => 'Paquetexpress',
            7 => 'Correos de México',
            8 => 'J&T',
            9 => 'Otro',
        ][$this->order->shipping_carrier] ?? $this->order->shipping_carrier;

        $customerName = e($this->order->customer_name);
        $orderNumber = e($this->order->order_number);

        return new Content(
            view: 'emails.welcome',
            with: [
                'body' => "
                    <h2><strong>¡Pedido enviado, {$customerName}!</strong></h2>
                    <p>¡Tu pedido <strong>{$orderNumber}</strong> ha sido Enviado!.</p>
                    <hr style=\"border:0;border-top:1px solid #e2e8f0;margin:20px 0;\">
                    <p>
                        <strong>Orden:</strong> {$orderNumber}<br>
                        <strong>Estado del pedido:</strong> Enviado
                        <strong>Transportista:</strong> {$carrier}<br>
                        <strong>Número de seguimiento:</strong> {$this->order->tracking_number}<br>
                        <strong>URL de seguimiento:</strong> <a href=\"{$this->order->tracking_url}\" target=\"_blank\">{$this->order->tracking_url}</a><br>
                    </p>
                ",
                'buttonData' => [
                    'url' => $customerUrl,
                    'text' => 'Ver mi pedido',
                ],
                'footer' => '<p>Si tienes alguna pregunta, no dudes en contactarnos.</p><p>Magno Chabelo &amp; El equipo BullShop</p>',
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
