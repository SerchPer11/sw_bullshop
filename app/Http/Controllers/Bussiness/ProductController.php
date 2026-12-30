<?php

namespace App\Http\Controllers\Bussiness;

use App\Http\Controllers\Controller;
use App\Http\Resources\Bussiness\PackageResource;
use App\Http\Resources\Bussiness\ProductResource;
use App\Models\Bussiness\Package;
use App\Models\Bussiness\Product;
use Illuminate\Support\Facades\Log as Console;
use Illuminate\Support\Str;
use Inertia\Inertia;

class ProductController extends Controller
{
    protected string $source;

    protected string $route;

    protected Product $model;

    public function __construct()
    {
        $this->source = 'Bussiness/Products/Pages/';
        $this->route = 'product.';
        $this->model = new Product;
    }

    public function index()
    {
        //
    }

    public function show(string $slug)
    {
        try {
            $product = $this->model
                ->with('variants', 'photos')
                ->where('is_active', true)
                ->where('slug', $slug)
                ->firstOrFail();

            $recommendedPackages = Package::with(['products', 'photos', 'products.variants', 'products.photos'])
                ->where('is_active', true)
                ->whereHas('products', function ($query) use ($product) {
                    $query->where('products.id', $product->id);
                })
                ->inRandomOrder()
                ->take(3)
                ->get();

            $shortfall = 3 - $recommendedPackages->count();

            if ($shortfall > 0) {
                $extraPackages = Package::with(['products', 'photos', 'products.variants', 'products.photos'])
                    ->where('is_active', true)
                    ->whereNotIn('id', $recommendedPackages->pluck('id')) // Evitamos duplicados
                    ->inRandomOrder()
                    ->take($shortfall)
                    ->get();

                $recommendedPackages = $recommendedPackages->merge($extraPackages);
            }

            if ($product->is_featured) {
                $title = 'Producto Destacado';
            } else {
                $title = 'Producto';
            }

            $productPhotoUrl = $product->photos->first()?->url;
            $productImage = $productPhotoUrl
                ? (Str::startsWith($productPhotoUrl, ['http://', 'https://']) ? $productPhotoUrl : url($productPhotoUrl))
                : asset('Images/Logo/logo_pink.webp');
            $cheapestVariant = $product->variants->sortBy('price')->first();
            $productStock = $product->variants->sum('stock');
            $productUrl = route('product.show', $product->slug);
            $productDescription = Str::limit(
                $product->description ?: 'Descubre este producto para bulldogs y sus humanos en BullShop.',
                160
            );

            return Inertia::render("{$this->source}Show", [
                'title' => $title,
                'route' => $this->route,
                'productData' => new ProductResource($product),
                'recommendedPackages' => PackageResource::collection($recommendedPackages),
            ])->withViewData([
                'meta' => [
                    'title' => "{$product->name} | BullShop",
                    'description' => $productDescription,
                    'image' => $productImage,
                    'url' => $productUrl,
                    'type' => 'product',
                    'structured_data' => [
                        '@context' => 'https://schema.org',
                        '@type' => 'Product',
                        'name' => $product->name,
                        'description' => $productDescription,
                        'image' => [$productImage],
                        'offers' => [
                            '@type' => 'Offer',
                            'priceCurrency' => 'MXN',
                            'price' => number_format((float) ($cheapestVariant?->price ?? 0), 2, '.', ''),
                            'availability' => $productStock > 0
                                ? 'https://schema.org/InStock'
                                : 'https://schema.org/OutOfStock',
                            'url' => $productUrl,
                        ],
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            Console::error('Error al mostrar el producto: '.$e->getMessage());
        }
    }
}
