<?php

namespace App\Observers;

use App\Models\Bussiness\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    public function saved(Product $product): void
    {
        $this->forgetCatalogCaches();
    }

    public function deleted(Product $product): void
    {
        $this->forgetCatalogCaches();
    }

    public function restored(Product $product): void
    {
        $this->forgetCatalogCaches();
    }

    private function forgetCatalogCaches(): void
    {
        Cache::forget('top_products');
        Cache::forget('top_packages');
        Cache::forget('public_sitemap');
    }
}
