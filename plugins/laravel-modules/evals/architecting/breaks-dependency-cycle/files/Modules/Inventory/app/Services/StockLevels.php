<?php

namespace Modules\Inventory\Services;

use InvalidArgumentException;
use Modules\Catalog\Models\Product;
use Modules\Inventory\Models\StockItem;

class StockLevels
{
    public function quantityFor(string $sku): int
    {
        return (int) StockItem::query()->where('sku', $sku)->value('quantity');
    }

    /**
     * Receive stock for a product. Only products of the catalog can be stocked.
     */
    public function receive(string $sku, int $quantity): void
    {
        if (! Product::query()->where('sku', $sku)->exists()) {
            throw new InvalidArgumentException("Unknown product {$sku}.");
        }

        $item = StockItem::query()->firstOrCreate(['sku' => $sku], ['quantity' => 0]);
        $item->increment('quantity', $quantity);
    }
}
