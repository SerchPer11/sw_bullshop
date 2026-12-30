<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;
use Illuminate\Support\Facades\Storage;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Str;
use Spatie\Permission\Middleware\PermissionMiddleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'brandAssets' => [
            'logo' => Storage::url('Page/logo_neon.webp'),
            'hero' => Storage::url('Page/img_hero1.webp'),
        ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
            ],
            'auth' => [
                'user' => $request->user(),
                'roles' => $request->user()  ? $request->user()->getRolesArray() : [],
                'can'   => $request->user()  ? $request->user()->getPermissionArray() : [],
            ],
            'ziggy' => fn () => $this->filteredZiggy($request),
            'store' => [
                'online_sales_enabled' => config('app.online_sales_enabled'),
                'shipping' => config('app.shipping'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function filteredZiggy(Request $request): array
    {
        $grantedPermissions = $request->user()?->getAllPermissions()->pluck('name')->all() ?? [];

        $restrictedRoutes = collect(app('router')->getRoutes()->getRoutesByName())
            ->filter(function (RoutingRoute $route) use ($grantedPermissions): bool {
                $isInternalRoute = in_array(Str::before($route->uri(), '/'), ['admin', 'staff', 'event'], true);
                $permissionGroups = collect($route->gatherMiddleware())
                    ->filter(fn (string $middleware): bool => str_starts_with($middleware, 'permission:')
                        || str_starts_with($middleware, PermissionMiddleware::class.':'))
                    ->map(fn (string $middleware): array => explode('|', Str::after($middleware, ':')))
                    ->values();

                if ($isInternalRoute && $permissionGroups->isEmpty()) {
                    return true;
                }

                if ($permissionGroups->isEmpty()) {
                    return false;
                }

                return $permissionGroups->contains(
                    fn (array $requiredPermissions): bool => array_intersect($requiredPermissions, $grantedPermissions) === [],
                );
            })
            ->keys()
            ->all();

        return [
            ...(new Ziggy)->filter($restrictedRoutes, false)->toArray(),
            'location' => $request->url(),
        ];
    }
}
