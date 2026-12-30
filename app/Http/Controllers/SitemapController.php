<?php

namespace App\Http\Controllers;

use App\Models\Bussiness\Package;
use App\Models\Bussiness\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = Cache::remember('public_sitemap', 60 * 60 * 12, function (): array {
            $staticUrls = collect([
                route('lobby'),
                route('collection.index'),
                route('legal.privacy'),
                route('legal.terms'),
                route('legal.refunds'),
                route('legal.shipping'),
            ])->map(fn (string $url): array => ['loc' => $url])->all();

            $productUrls = Product::query()
                ->where('is_active', true)
                ->get(['slug', 'updated_at'])
                ->map(fn (Product $product): array => [
                    'loc' => route('product.show', $product->slug),
                    'lastmod' => $product->updated_at?->toAtomString(),
                ])
                ->all();

            $packageUrls = Package::query()
                ->where('is_active', true)
                ->get(['slug', 'updated_at'])
                ->map(fn (Package $package): array => [
                    'loc' => route('package.show', $package->slug),
                    'lastmod' => $package->updated_at?->toAtomString(),
                ])
                ->all();

            return array_merge($staticUrls, $productUrls, $packageUrls);
        });

        return response()->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
