<?php

namespace App\Observers;

use App\Models\Bussiness\Package;
use Illuminate\Support\Facades\Cache;

class PackageObserver
{
    public function saved(Package $package): void
    {
        $this->forgetPackageCaches();
    }

    public function deleted(Package $package): void
    {
        $this->forgetPackageCaches();
    }

    public function restored(Package $package): void
    {
        $this->forgetPackageCaches();
    }

    private function forgetPackageCaches(): void
    {
        Cache::forget('top_packages');
        Cache::forget('public_sitemap');
    }
}
