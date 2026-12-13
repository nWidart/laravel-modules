<?php

namespace Modules\Catalog\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\ProductListing;
use Modules\Inventory\Models\StockItem;
use Tests\TestCase;

class ProductListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_active_products_in_stock_by_name(): void
    {
        Product::create(['sku' => 'B', 'name' => 'Bolt', 'price_cents' => 50]);
        Product::create(['sku' => 'A', 'name' => 'Anchor', 'price_cents' => 900]);
        Product::create(['sku' => 'C', 'name' => 'Clamp', 'price_cents' => 300]);
        Product::create(['sku' => 'D', 'name' => 'Drill', 'price_cents' => 9000, 'active' => false]);
        StockItem::create(['sku' => 'A', 'quantity' => 3]);
        StockItem::create(['sku' => 'B', 'quantity' => 1]);
        StockItem::create(['sku' => 'C', 'quantity' => 0]);
        StockItem::create(['sku' => 'D', 'quantity' => 8]);

        $this->assertSame(
            [
                ['sku' => 'A', 'name' => 'Anchor', 'price_cents' => 900],
                ['sku' => 'B', 'name' => 'Bolt', 'price_cents' => 50],
            ],
            app(ProductListing::class)->available(),
        );
    }
}
