<?php

namespace Modules\Inventory\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Modules\Catalog\Models\Product;
use Modules\Inventory\Services\StockLevels;
use Tests\TestCase;

class StockLevelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_receiving_stock_adds_to_the_quantity(): void
    {
        Product::create(['sku' => 'A', 'name' => 'Anchor', 'price_cents' => 900]);
        $stock = app(StockLevels::class);

        $stock->receive('A', 2);
        $stock->receive('A', 3);

        $this->assertSame(5, $stock->quantityFor('A'));
    }

    public function test_unknown_products_cannot_be_stocked(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(StockLevels::class)->receive('missing', 1);
    }
}
