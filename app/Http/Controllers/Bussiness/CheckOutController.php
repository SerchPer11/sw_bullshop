<?php

namespace App\Http\Controllers\Bussiness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Bussiness\StoreCheckoutRequest;
use App\Http\Resources\Bussiness\OrderResource;
use App\Http\Services\CheckoutService;
use App\Models\Bussiness\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use App\Http\Resources\User\CustomerAddressResource;
use App\Models\Users\CustomerAddress;



class CheckOutController extends Controller
{
    protected string $source;

    protected string $route;

    protected CheckoutService $checkoutService;

    public function __construct()
    {
        $this->source = 'Bussiness/Checkout/';
        $this->route = 'checkout.';
        $this->checkoutService = new CheckoutService;
    }

    public function index()
    {
        $addresses = null;
        if(Auth::check()) {
            $addresses = CustomerAddress::where('user_id', Auth::id())->get();
            $addresses = CustomerAddressResource::collection($addresses);
        }
        return Inertia::render("{$this->source}Pages/Index", [
            'title' => 'Checkout',
            'route' => $this->route,
            'addresses' => $addresses,
        ]);
    }

    public function store(StoreCheckoutRequest $request)
    {

        return $this->checkoutService->processCheckout($request->validated());
    }

    public function success(string $order_id)
    {
        $order = Order::findOrFail($order_id);

        return Inertia::render("{$this->source}Components/SuccessView", [
            'title' => 'Compra Exitosa',
            'order' => OrderResource::make($order),
            'orderTrackingUrl' => $this->orderTrackingUrl($order),
        ]);
    }

    public function stripeSuccess(Request $request)
    {
        $sessionId = $request->input('session_id');

        $order = Order::where('stripe_payment_id', $sessionId)->firstOrFail();

        return Inertia::render("{$this->source}Components/SuccessView", [
            'title' => 'Pago Exitoso',
            'order' => OrderResource::make($order),
            'orderTrackingUrl' => $this->orderTrackingUrl($order),
        ]);
    }

    private function orderTrackingUrl(Order $order): string
    {
        return URL::temporarySignedRoute(
            'order.customer.show',
            now()->addDays(30),
            ['orderNumber' => $order->order_number],
        );
    }

    public function stripeCancel(string $order_id)
    {
        DB::transaction(function () use ($order_id) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($order_id);

            // Stripe puede volver a solicitar la URL de cancelación. No liberes
            // existencias ni cambies una orden que ya fue procesada.
            if (
                $order->payment_method !== 2 ||
                ! $order->stripe_payment_id ||
                $order->order_status !== 'pending' ||
                $order->payment_status !== 'pending'
            ) {
                return;
            }

            $this->checkoutService->restoreOrderStock($order);

            $order->update([
                'order_status' => 'cancelled',
                'payment_status' => 'cancelled',
            ]);
        });

        return redirect()->route('checkout.index')
            ->with('error', 'El pago fue cancelado. Por favor, intenta de nuevo.');
    }

    // get addess with cp
    public function getAddress(String $cp)
    {

        if (! preg_match('/^\d{5}$/', $cp)) {
            return response()->json(['error' => 'Código postal inválido'. $cp], 422);
        }

        $data = Cache::rememberForever("sepomex_cp_{$cp}", function () use ($cp) {
            $response = Http::timeout(4)->get("https://api.copomex.com/query/info_cp/{$cp}", [
                'type' => 'simplified',
                'token' => config('services.copomex.token'), // o 'pruebas' en local
            ]);

            if (! $response->successful() || $response->json('error')) {
                return null;
            }

            return $response->json('response');
        });

        if (! $data) {
            Cache::forget("sepomex_cp_{$cp}");
            return response()->json(['found' => false], 404);
        }

        return response()->json([
            'found' => true, 
            'state' => $data['estado'],
            'city' => $data['municipio'],
            'colonies' => $data['asentamiento'],
        ]);
    }
}
