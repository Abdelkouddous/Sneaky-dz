<?php

namespace App\Modules\Order\Repositories\Contracts;

use App\Modules\Order\Models\Order;

interface OrderRepositoryInterface
{
    public function create(array $orderData, array $items): Order;

    public function findByToken(string $token): ?Order;
}
