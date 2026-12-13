<?php

namespace Modules\Catalog\Services;

use Modules\Catalog\Models\Product;
use Modules\Inventory\Services\StockLevels;

class ProductListing
{
    public function __construct(private StockLevels $stock) {}

    /**
     * The active products that can be sold now, as arrays for the storefront.
     *
     * @return list<array{sku: string, name: string, price_cents: int}>
     */
    public function available(): array
    {
        return Product::query()
            ->where('active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (Product $product) => $this->stock->quantityFor($product->sku) > 0)
            ->map(fn (Product $product) => [
                'sku' => $product->sku,
                'name' => $product->name,
                'price_cents' => $product->price_cents,
            ])
            ->values()
            ->all();
    }
}
