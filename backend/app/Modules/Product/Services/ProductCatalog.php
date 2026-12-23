<?php

namespace App\Modules\Product\Services;

use App\Modules\Product\Contracts\ProductCatalogInterface;
use App\Modules\Product\DTOs\ProductPriceDTO;
use App\Modules\Product\Models\Product;

class ProductCatalog implements ProductCatalogInterface
{
    public function pricesFor(array $productIds): array
    {
        return Product::query()
            ->whereIn('id', array_unique($productIds))
            ->get(['id', 'name', 'price'])
            ->mapWithKeys(fn (Product $product) => [
                $product->id => new ProductPriceDTO($product->id, $product->name, $product->price),
            ])
            ->all();
    }
}
