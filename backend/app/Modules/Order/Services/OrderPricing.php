<?php

namespace App\Modules\Order\Services;

/**
 * Order totals in centimes. The cart and checkout pages show the same rules as an
 * estimate; the figures calculated here are the ones that are stored and charged.
 */
final class OrderPricing
{
    /** Delivery is free above this subtotal (25,000 DA). */
    public const FREE_SHIPPING_ABOVE = 2_500_000;

    /** Flat delivery fee (1,000 DA). */
    public const SHIPPING_FEE = 100_000;

    /** Algerian TVA. */
    public const TVA_PERCENT = 19;

    /**
     * @return array{subtotal: int, shipping_fee: int, tax_amount: int, total_amount: int}
     */
    public static function totals(int $subtotal): array
    {
        $shipping = $subtotal > self::FREE_SHIPPING_ABOVE ? 0 : self::SHIPPING_FEE;
        $tax = intdiv($subtotal * self::TVA_PERCENT + 50, 100);

        return [
            'subtotal' => $subtotal,
            'shipping_fee' => $shipping,
            'tax_amount' => $tax,
            'total_amount' => $subtotal + $shipping + $tax,
        ];
    }
}
