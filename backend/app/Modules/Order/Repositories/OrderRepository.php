<?php

namespace App\Modules\Order\Repositories;

use Illuminate\Support\Facades\DB;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Repositories\Contracts\OrderRepositoryInterface;

class OrderRepository implements OrderRepositoryInterface
{
    /**
     * @param array<string, mixed> $orderData
     * @param array<int, array<string, mixed>> $items
     */
    public function create(array $orderData, array $items): Order
    {
        return DB::transaction(function () use ($orderData, $items) {
            /** @var Order $order */
            $order = Order::create($orderData);

            if (!empty($items)) {
                $order->items()->createMany($items);
            }

            return $order->load('items');
        });
    }

    public function findByToken(string $token): ?Order
    {
        return Order::with('items')->where('order_token', $token)->first();
    }
}
