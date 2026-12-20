<?php

namespace App\Modules\Order\Services\Contracts;

use App\Modules\Order\DTOs\StoreOrderDTO;
use App\Modules\Order\Models\Order;

interface OrderServiceInterface
{
    public function placeGuestOrder(StoreOrderDTO $dto): Order;

    public function getByToken(string $token): ?Order;
}
