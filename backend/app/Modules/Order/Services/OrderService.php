<?php

namespace App\Modules\Order\Services;

use Illuminate\Support\Str;
use App\Modules\Order\DTOs\StoreOrderDTO;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Repositories\Contracts\OrderRepositoryInterface;
use App\Modules\Order\Services\Contracts\OrderServiceInterface;

class OrderService implements OrderServiceInterface
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository
    ) {}

    public function placeGuestOrder(StoreOrderDTO $dto): Order
    {
        $itemsData = [];
        $totalAmount = 0.0;

        foreach ($dto->items as $item) {
            $price = round((float) ($item['price'] ?? 0.0), 2);
            $quantity = max(1, (int) ($item['quantity'] ?? 1));
            $totalAmount = round($totalAmount + ($price * $quantity), 2);

            $itemsData[] = [
                'product_id' => (int) $item['product_id'],
                'product_name' => (string) ($item['product_name'] ?? ('Product #' . $item['product_id'])),
                'price' => $price,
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
            'total_amount' => $totalAmount,
            'status' => OrderStatus::PENDING,
        ];

        return $this->orderRepository->create($orderData, $itemsData);
    }

    public function getByToken(string $token): ?Order
    {
        return $this->orderRepository->findByToken($token);
    }
}
