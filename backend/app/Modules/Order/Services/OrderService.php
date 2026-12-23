<?php

namespace App\Modules\Order\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Modules\Order\DTOs\StoreOrderDTO;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\Order\Services\Contracts\OrderServiceInterface;
use App\Modules\Product\Contracts\ProductCatalogInterface;

class OrderService implements OrderServiceInterface
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository,
        protected ProductCatalogInterface $catalog,
    ) {}

    public function placeGuestOrder(StoreOrderDTO $dto): Order
    {
        // Names and prices come from the catalog, never from the client.
        $products = $this->catalog->pricesFor(array_column($dto->items, 'product_id'));

        $itemsData = [];
        $subtotal = 0;

        foreach ($dto->items as $index => $item) {
            $product = $products[(int) $item['product_id']] ?? null;

            if ($product === null) {
                throw ValidationException::withMessages([
                    "items.{$index}.product_id" => 'This product is no longer available.',
                ]);
            }

            $quantity = (int) $item['quantity'];
            $subtotal += $product->price * $quantity;

            $itemsData[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'price' => $product->price,
                'quantity' => $quantity,
                'size' => isset($item['size']) ? (string) $item['size'] : null,
                'color' => isset($item['color']) ? (string) $item['color'] : null,
            ];
        }

        $orderData = [
            'order_number' => 'ORD-' . strtoupper(Str::random(10)),
            'order_token' => (string) Str::uuid(),
            'customer_first_name' => $dto->customerFirstName,
            'customer_last_name' => $dto->customerLastName,
            'customer_email' => $dto->customerEmail,
            'customer_phone' => $dto->customerPhone,
            'shipping_address' => $dto->shippingAddress,
            'shipping_city' => $dto->shippingCity,
            'shipping_zip' => $dto->shippingZip,
            'payment_method' => $dto->paymentMethod,
            ...OrderPricing::totals($subtotal),
            'status' => OrderStatus::PENDING,
        ];

        return $this->orderRepository->create($orderData, $itemsData);
    }

    public function getByToken(string $token): ?Order
    {
        return $this->orderRepository->findByToken($token);
    }
}
