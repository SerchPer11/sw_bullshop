<?php

namespace App\Observers;

use App\Models\Bussiness\ProductVariant;
use Illuminate\Support\Facades\Cache;

class ProductVariantObserver
{
    public function created(ProductVariant $productVariant): void
    {
        $this->forgetInventoryCaches();
    }

    public function updated(ProductVariant $productVariant): void
    {
        $this->forgetInventoryCaches();
    }

    public function deleted(ProductVariant $productVariant): void
    {
        $this->forgetInventoryCaches();
    }

    public function restored(ProductVariant $productVariant): void
    {
        $this->forgetInventoryCaches();
    }

    private function forgetInventoryCaches(): void
    {
        Cache::forget('top_products');
        Cache::forget('top_packages');
    }
}
