<?php

namespace App\Http\Controllers\Bussiness;

use App\Http\Controllers\Controller;
use App\Http\Resources\Bussiness\PackageResource;
use App\Http\Resources\Bussiness\ProductResource;
use App\Models\Bussiness\Package;
use App\Models\Bussiness\Product;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PackageController extends Controller
{
    protected string $source;

    protected string $route;

    protected Package $model;

    public function __construct()
    {
        $this->source = 'Bussiness/Packages/Pages/';
        $this->route = 'package.';
        $this->model = new Package;
    }

    public function index()
    {
        //
    }

    public function show(string $slug)
    {
        try {
            $package = $this->model
                ->with(['products', 'photos', 'products.variants', 'products.photos'])
                ->where('is_active', true)
                ->where('slug', $slug)
                ->firstOrFail();

            $recommendedProducts = Product::with('variants', 'photos')
                ->where('is_active', true)
                ->whereDoesntHave('packages', function ($query) use ($package) {
                    $query->where('packages.id', $package->id);
                })
                ->inRandomOrder()
                ->take(3)
                ->get();

            if ($package->is_featured) {
                $title = 'Drop Destacado';
            } else {
                $title = 'Drop';
            }

            $packagePhotoUrl = $package->photos->first()?->url;
            $packageImage = $packagePhotoUrl
                ? (Str::startsWith($packagePhotoUrl, ['http://', 'https://']) ? $packagePhotoUrl : url($packagePhotoUrl))
                : asset('Images/Logo/logo_pink.webp');
            $packageStock = $package->products->map(function ($product) {
                return floor($product->variants->sum('stock') / ($product->pivot->quantity ?? 1));
            })->min() ?? 0;
            $packageUrl = route('package.show', $package->slug);
            $packageDescription = Str::limit(
                $package->description ?: 'Descubre este paquete para bulldogs y sus humanos en BullShop.',
                160
            );

            return Inertia::render("{$this->source}Show", [
                'title' => $title,
                'route' => $this->route,
                'packageData' => new PackageResource($package),
                'recommendedProducts' => ProductResource::collection($recommendedProducts),
            ])->withViewData([
                'meta' => [
                    'title' => "{$package->name} | BullShop",
                    'description' => $packageDescription,
                    'image' => $packageImage,
                    'url' => $packageUrl,
                    'type' => 'product',
                    'structured_data' => [
                        '@context' => 'https://schema.org',
                        '@type' => 'Product',
                        'name' => $package->name,
                        'description' => $packageDescription,
                        'image' => [$packageImage],
                        'offers' => [
                            '@type' => 'Offer',
                            'priceCurrency' => 'MXN',
                            'price' => number_format((float) $package->price, 2, '.', ''),
                            'availability' => $packageStock > 0
                                ? 'https://schema.org/InStock'
                                : 'https://schema.org/OutOfStock',
                            'url' => $packageUrl,
                        ],
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            return Inertia::render('Error', [
                'status' => 404,
            ]);
        }
    }
}
