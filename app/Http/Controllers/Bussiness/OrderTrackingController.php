<?php

namespace App\Http\Controllers\Bussiness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bussiness\ProcessOrderReturnRequest;
use App\Http\Requests\Bussiness\TrackOrderRequest;
use App\Http\Resources\Bussiness\OrderResource;
use App\Http\Services\CheckoutService;
use App\Http\Services\OrderReturnService;
use App\Http\Services\TrackOrderService;
use App\Mail\OrderDeliveredMail;
use App\Mail\OrderShippedMail;
use App\Models\Bussiness\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;

class OrderTrackingController extends Controller
{
    protected string $source;

    protected string $routeName;

    protected string $routeNameStaff;

    protected TrackOrderService $trackOrderService;

    public function __construct(TrackOrderService $trackOrderService)
    {
        $this->trackOrderService = $trackOrderService;
        $this->source = 'Bussiness/Order/Pages/';
        $this->routeName = 'order.';
        $this->routeNameStaff = 'order.staff.';

        $this->middleware("permission:{$this->routeNameStaff}index")->only('indexStaff');
        $this->middleware("permission:{$this->routeNameStaff}show")->only('show');
        $this->middleware("permission:{$this->routeNameStaff}update")->only(['markPayment', 'markDelivery', 'markShipped']);
        $this->middleware("permission:{$this->routeNameStaff}delete")->only(['refund', 'cancelCash']);
        $this->middleware("permission:{$this->routeNameStaff}return")->only(['processReturn', 'retryReturn']);
    }

    public function index(Request $request)
    {
        if (Auth::check()) {
            return $this->trackOrderService->getOrdersAuth(
                Auth::user()->id,
                $this->routeName,
                $this->source,
                [
                    'search' => $request->string('search')->trim()->value(),
                    'per_page' => 3,
                    'page' => $request->integer('page', 1),
                ],
            );
        }

        return Inertia::render("{$this->source}Index", [
            'title' => 'Rastreo de pedido',
            'route' => $this->routeName,
            'orders' => null,
            'order' => null,
            'isAuthenticated' => false,
            'filters' => ['search' => '', 'per_page' => 8, 'page' => 1],
        ]);
    }

    public function search(TrackOrderRequest $request)
    {
        $validated = $request->validated();
        $order = Auth::check()
            ? $this->trackOrderService->getOrderAuth(Auth::id(), $validated['order_number'])
            : $this->trackOrderService->getOrdersGuest($validated['order_number'], $validated['email']);

        if (! $order) {
            return back()->with('error', 'No se encontró ningún pedido.');
        }

        return Inertia::render("{$this->source}Index", [
            'title' => 'Rastreo de pedido',
            'route' => $this->routeName,
            'orders' => Auth::check() ? OrderResource::collection([$order]) : null,
            'order' => Auth::check() ? null : OrderResource::make($order),
            'isAuthenticated' => Auth::check(),
        ]);
    }

    public function showCustomer(string $orderNumber)
    {
        $order = $this->trackOrderService->getOrderByNumber($orderNumber);

        abort_if(! $order, 404);

        return Inertia::render("{$this->source}Index", [
            'title' => 'Detalle de tu pedido',
            'route' => $this->routeName,
            'orders' => null,
            'order' => OrderResource::make($order),
            'isAuthenticated' => Auth::check(),
        ]);
    }

    public function indexStaff(Request $request)
    {
        $filters = [
            'search' => $request->string('search')->trim()->value(),
            'per_page' => 8,
            'page' => $request->integer('page', 1),
        ];
        $orders = $this->trackOrderService->getAllOrders($filters);

        return Inertia::render("{$this->source}StaffIndex", [
            'title' => 'Rastreo de pedidos',
            'route' => $this->routeNameStaff,
            'orders' => OrderResource::collection($orders),
            'filters' => $filters,
        ]);
    }

    public function show(string $orderNumber)
    {
        $order = $this->trackOrderService->getOrderByNumber($orderNumber, includeInspectionDetails: true);

        abort_if(! $order, 404);

        return Inertia::render("{$this->source}StaffShow", [
            'title' => 'Detalle del pedido',
            'route' => $this->routeNameStaff,
            'order' => OrderResource::make($order),
        ]);
    }

    public function markPayment(string $orderNumber)
    {
        $order = DB::transaction(function () use ($orderNumber): Order {
            $order = Order::query()
                ->lockForUpdate()
                ->where('order_number', $orderNumber)
                ->firstOrFail();

            abort_if(
                (int) $order->payment_method !== 1
                    || $order->payment_status !== 'pending'
                    || $order->order_status !== 'pending',
                422,
                'El pago no puede actualizarse.',
            );

            $order->update([
                'payment_status' => 'paid',
                'order_status' => $order->order_status === 'pending' ? 'reserved' : $order->order_status,
            ]);

            return $order;
        });

        return back()->with('success', "Pago confirmado para {$order->order_number}.");
    }

    public function markDelivery(string $orderNumber, Request $request)
    {
        $validated = $request->validate([
            'delivered_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);

        $order = DB::transaction(function () use ($orderNumber, $validated): Order {
            $order = Order::query()
                ->lockForUpdate()
                ->where('order_number', $orderNumber)
                ->firstOrFail();

            abort_if($order->payment_status !== 'paid', 422, 'No puedes confirmar la entrega antes del pago.');
            abort_unless($order->order_status === 'shipped', 422, 'Solo puedes confirmar la entrega de un pedido enviado.');

            $deliveredAt = Carbon::parse($validated['delivered_at'] ?? today()->toDateString())->startOfDay();
            abort_if(
                $order->shipped_at && $deliveredAt->lt($order->shipped_at->startOfDay()),
                422,
                'La fecha de entrega no puede ser anterior a la fecha de envío.',
            );

            $order->update([
                'order_status' => 'completed',
                'delivered_at' => $deliveredAt,
            ]);

            return $order;
        });

        Mail::to($order->customer_email)->send(new OrderDeliveredMail($order));

        return back()->with('success', "Entrega confirmada para {$order->order_number}.");
    }

    public function markShipped(string $orderNumber, Request $request)
    {

        $validated = $request->validate([
            'shipping_carrier' => 'required|string|max:255',
            'tracking_number' => 'required|string|max:255',
            'tracking_url' => 'nullable|url|max:2048',
        ]);

        $order = DB::transaction(function () use ($orderNumber, $validated): Order {
            $order = Order::query()
                ->lockForUpdate()
                ->where('order_number', $orderNumber)
                ->firstOrFail();

            abort_if($order->payment_status !== 'paid', 422, 'No puedes marcar como enviado antes del pago.');
            abort_unless($order->order_status === 'preparing', 422, 'Solo puedes enviar un pedido en preparación.');

            $order->update([
                'order_status' => 'shipped',
                'shipping_carrier' => $validated['shipping_carrier'] ?? null,
                'tracking_number' => $validated['tracking_number'] ?? null,
                'tracking_url' => $validated['tracking_url'] ?? null,
                'shipped_at' => now(),
            ]);

            return $order;
        });

        Mail::to($order->customer_email)->send(new OrderShippedMail($order));

        return back()->with('success', "Pedido {$order->order_number} marcado como enviado.");
    }

    public function refund(Order $order, CheckoutService $checkoutService): RedirectResponse
    {
        abort_unless((int) $order->payment_method === 2, 422, 'Solo se pueden reembolsar órdenes pagadas con Stripe.');

        $checkoutService->cancelOrder($order);

        return back()->with('success', 'Pedido cancelado correctamente');
    }

    public function processReturn(
        string $orderNumber,
        ProcessOrderReturnRequest $request,
        OrderReturnService $orderReturnService,
    ): RedirectResponse {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $inspector = $request->user();

        abort_unless($inspector instanceof User, 403);

        $return = $orderReturnService->process($order, $inspector, $request->validated());

        return back()->with(
            'success',
            $return->refund_status === 'succeeded'
                ? 'La devolución fue inspeccionada y el reembolso se procesó.'
                : 'La devolución fue registrada y el reembolso está en proceso con Stripe.',
        );
    }

    public function retryReturn(string $orderNumber, OrderReturnService $orderReturnService): RedirectResponse
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $return = $orderReturnService->retryProcessing($order);

        return back()->with(
            'success',
            $return->refund_status === 'succeeded'
                ? 'Se confirmó el reembolso de Stripe.'
                : 'El reembolso continúa en proceso con Stripe.',
        );
    }

    public function cancelCash(Order $order, CheckoutService $checkoutService): RedirectResponse
    {
        abort_unless((int) $order->payment_method === 1, 422, 'Esta acción solo aplica a pedidos en efectivo.');

        $checkoutService->cancelOrder($order);

        return back()->with('success', 'Pedido cancelado correctamente');
    }
}
