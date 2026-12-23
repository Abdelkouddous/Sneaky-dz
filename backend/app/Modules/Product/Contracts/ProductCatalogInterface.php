<?php

namespace App\Modules\Product\Contracts;

use App\Modules\Product\DTOs\ProductPriceDTO;

/**
 * Public entry point to the catalog for other modules.
 */
interface ProductCatalogInterface
{
    /**
     * @param array<int, int> $productIds
     * @return array<int, ProductPriceDTO> Keyed by product id; unknown ids are left out.
     */
    public function pricesFor(array $productIds): array;
}
