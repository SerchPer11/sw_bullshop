<?php

namespace App\Http\Services;

use App\Http\Resources\Bussiness\OrderResource;
use App\Models\Bussiness\Order;
use Inertia\Inertia;

class TrackOrderService
{
    private function orderRelations(
        bool $includeReturns = true,
        bool $includeInspectionDetails = false,
    ): array {
        $relations = [
            'coupon',
            'items.product.variants',
            'items.product.photos',
            'items.package.photos',
            'items.package.products.variants',
            'items.package.products.photos',
        ];

        if ($includeReturns) {
            $relations[] = $includeInspectionDetails ? 'returns.inspectedBy' : 'returns';
        }

        return $relations;
    }

    public function getOrdersAuth(string $userId, string $routeName, string $source, array $filters = [])
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $orders = Order::query()
            ->with($this->orderRelations())
            ->where('user_id', $userId)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('order_number', 'like', "%{$search}%")
                        ->orWhere('order_status', 'like', "%{$search}%")
                        ->orWhere('payment_status', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate((int) ($filters['per_page'] ?? 8))
            ->withQueryString();

        return Inertia::render("{$source}Index", [
            'title' => 'Rastreo de pedido',
            'route' => $routeName,
            'orders' => OrderResource::collection($orders),
            'order' => null,
            'isAuthenticated' => true,
            'filters' => $filters,
        ]);
    }

    public function getOrderAuth(string $userId, string $orderNumber): ?Order
    {
        return Order::with($this->orderRelations())
            ->where('user_id', $userId)
            ->where('order_number', $orderNumber)
            ->first();
    }

    public function getAllOrders(array $filters = [])
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return Order::query()
            ->with($this->orderRelations(includeReturns: false))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query
                        ->where('order_number', 'like', "%{$search}%")
                        ->orWhere('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_email', 'like', "%{$search}%")
                        ->orWhere('payment_status', 'like', "%{$search}%")
                        ->orWhere('order_status', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate((int) ($filters['per_page'] ?? 8))
            ->withQueryString();
    }

    public function getOrderByNumber(string $orderNumber, bool $includeInspectionDetails = false): ?Order
    {
        return Order::with($this->orderRelations(includeInspectionDetails: $includeInspectionDetails))
            ->where('order_number', $orderNumber)
            ->first();
    }

    public function getOrdersGuest(string $orderNumber, string $email): ?Order
    {
        $order = Order::with($this->orderRelations())
            ->where('order_number', $orderNumber)
            ->where('customer_email', $email)
            ->first();

        return $order;
    }
}
