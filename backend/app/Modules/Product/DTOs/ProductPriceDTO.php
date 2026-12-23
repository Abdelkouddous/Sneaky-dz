<?php

namespace App\Modules\Product\DTOs;

/**
 * What other modules may know about a product when they price it.
 */
readonly class ProductPriceDTO
{
    public function __construct(
        public int $id,
        public string $name,
        /** Unit price in centimes (1 DA = 100). */
        public int $price,
    ) {}
}
