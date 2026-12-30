<?php

namespace Tests\Feature;

use App\Models\Bussiness\Package;
use App\Models\Bussiness\Product;
use App\Models\Bussiness\ProductVariant;
use App\Models\Catalogs\ProductCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    public function test_homepage_renders_organization_metadata_in_the_initial_html(): void
    {
        $response = $this->get('/');

        $response
            ->assertSee('property="og:title"', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);
    }

    public function test_collection_page_renders_canonical_and_description_metadata(): void
    {
        $response = $this->get(route('collection.index'));

        $response
            ->assertSee('Colección de productos para Bulldogs | BullShop')
            ->assertSee('<link rel="canonical" href="'.route('collection.index').'">', false)
            ->assertSee('Equipamiento táctico y streetwear diseñado', false);
    }

    public function test_product_page_renders_product_offer_metadata(): void
    {
        $category = ProductCategory::create([
            'name' => 'Accesorios',
            'slug' => 'accesorios',
        ]);
        $product = Product::create([
            'product_category_id' => $category->id,
            'name' => 'Sudadera Bulldog',
            'slug' => 'sudadera-bulldog',
            'description' => 'Sudadera cómoda para bulldogs.',
        ]);
        ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SUD-BULL-M',
            'name' => 'Mediana',
            'price' => '649.00',
            'stock' => 3,
        ]);

        $response = $this->get(route('product.show', $product->slug));
        $jsonLd = Str::before(
            Str::after($response->getContent(), '<script type="application/ld+json">'),
            '</script>'
        );
        $structuredData = json_decode($jsonLd, true);

        $response
            ->assertSee('property="og:type" content="product"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"price":"649.00"', false);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), $jsonLd);
        $this->assertSame('https://schema.org/InStock', $structuredData['offers']['availability']);
    }

    public function test_package_page_renders_product_offer_metadata(): void
    {
        $package = Package::create([
            'name' => 'Kit Bulldog',
            'slug' => 'kit-bulldog',
            'description' => 'Un paquete especial para bulldogs.',
            'price' => '1299.00',
        ]);

        $response = $this->get(route('package.show', $package->slug));
        $jsonLd = Str::before(
            Str::after($response->getContent(), '<script type="application/ld+json">'),
            '</script>'
        );
        $structuredData = json_decode($jsonLd, true);

        $response
            ->assertSee('property="og:type" content="product"', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"price":"1299.00"', false);
        $this->assertSame(JSON_ERROR_NONE, json_last_error(), $jsonLd);
        $this->assertSame('https://schema.org/OutOfStock', $structuredData['offers']['availability']);
    }

    public function test_sitemap_lists_public_pages_and_only_active_catalog_items(): void
    {
        $category = ProductCategory::create([
            'name' => 'Accesorios',
            'slug' => 'accesorios',
        ]);
        $activeProduct = Product::create([
            'product_category_id' => $category->id,
            'name' => 'Sudadera Bulldog',
            'slug' => 'sudadera-bulldog',
        ]);
        $inactiveProduct = Product::create([
            'product_category_id' => $category->id,
            'name' => 'Producto oculto',
            'slug' => 'producto-oculto',
            'is_active' => false,
        ]);
        $activePackage = Package::create([
            'name' => 'Kit Bulldog',
            'slug' => 'kit-bulldog',
            'price' => '1299.00',
        ]);
        $inactivePackage = Package::create([
            'name' => 'Paquete oculto',
            'slug' => 'paquete-oculto',
            'price' => '999.00',
            'is_active' => false,
        ]);

        $response = $this->get(route('sitemap'));

        $response
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('lobby'), false)
            ->assertSee(route('collection.index'), false)
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.refunds'), false)
            ->assertSee(route('legal.shipping'), false)
            ->assertSee(route('product.show', $activeProduct->slug), false)
            ->assertSee($activeProduct->updated_at->toAtomString(), false)
            ->assertSee(route('package.show', $activePackage->slug), false)
            ->assertSee($activePackage->updated_at->toAtomString(), false)
            ->assertDontSee(route('product.show', $inactiveProduct->slug), false)
            ->assertDontSee(route('package.show', $inactivePackage->slug), false);
    }

    public function test_product_changes_invalidate_catalog_and_sitemap_caches(): void
    {
        $category = ProductCategory::create([
            'name' => 'Accesorios',
            'slug' => 'accesorios',
        ]);
        Cache::put('top_products', ['stale'], 3600);
        Cache::put('top_packages', ['stale'], 3600);
        Cache::put('public_sitemap', ['stale'], 3600);

        $product = Product::create([
            'product_category_id' => $category->id,
            'name' => 'Sudadera Bulldog',
            'slug' => 'sudadera-bulldog',
        ]);

        $this->assertFalse(Cache::has('top_products'));
        $this->assertFalse(Cache::has('top_packages'));
        $this->assertFalse(Cache::has('public_sitemap'));

        Cache::put('top_products', ['stale'], 3600);
        Cache::put('top_packages', ['stale'], 3600);
        Cache::put('public_sitemap', ['stale'], 3600);

        $product->update(['description' => 'Actualizado']);

        $this->assertFalse(Cache::has('top_products'));
        $this->assertFalse(Cache::has('top_packages'));
        $this->assertFalse(Cache::has('public_sitemap'));

        Cache::put('top_products', ['stale'], 3600);
        Cache::put('top_packages', ['stale'], 3600);
        Cache::put('public_sitemap', ['stale'], 3600);

        $product->delete();

        $this->assertFalse(Cache::has('top_products'));
        $this->assertFalse(Cache::has('top_packages'));
        $this->assertFalse(Cache::has('public_sitemap'));
    }

    public function test_package_changes_invalidate_package_and_sitemap_caches(): void
    {
        Cache::put('top_packages', ['stale'], 3600);
        Cache::put('public_sitemap', ['stale'], 3600);

        $package = Package::create([
            'name' => 'Kit Bulldog',
            'slug' => 'kit-bulldog',
            'price' => '1299.00',
        ]);

        $this->assertFalse(Cache::has('top_packages'));
        $this->assertFalse(Cache::has('public_sitemap'));

        Cache::put('top_packages', ['stale'], 3600);
        Cache::put('public_sitemap', ['stale'], 3600);

        $package->update(['description' => 'Actualizado']);

        $this->assertFalse(Cache::has('top_packages'));
        $this->assertFalse(Cache::has('public_sitemap'));

        Cache::put('top_packages', ['stale'], 3600);
        Cache::put('public_sitemap', ['stale'], 3600);

        $package->delete();

        $this->assertFalse(Cache::has('top_packages'));
        $this->assertFalse(Cache::has('public_sitemap'));
    }

    public function test_variant_stock_changes_invalidate_product_and_package_caches(): void
    {
        $category = ProductCategory::create([
            'name' => 'Accesorios',
            'slug' => 'accesorios',
        ]);
        $product = Product::create([
            'product_category_id' => $category->id,
            'name' => 'Sudadera Bulldog',
            'slug' => 'sudadera-bulldog',
        ]);
        Cache::put('top_products', ['stale'], 3600);
        Cache::put('top_packages', ['stale'], 3600);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'SUD-BULL-M',
            'name' => 'Mediana',
            'price' => '649.00',
            'stock' => 3,
        ]);

        $this->assertFalse(Cache::has('top_products'));
        $this->assertFalse(Cache::has('top_packages'));

        Cache::put('top_products', ['stale'], 3600);
        Cache::put('top_packages', ['stale'], 3600);

        $variant->decrement('stock');

        $this->assertFalse(Cache::has('top_products'));
        $this->assertFalse(Cache::has('top_packages'));
    }
}
