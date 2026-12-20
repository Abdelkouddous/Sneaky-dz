<?php

namespace App\Modules\Order\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Order\Requests\StoreOrderRequest;
use App\Modules\Order\Resources\OrderResource;
use App\Modules\Order\Services\Contracts\OrderServiceInterface;

class OrderController extends Controller
{
    public function __construct(
        protected OrderServiceInterface $orderService
    ) {}

    public function store(StoreOrderRequest $request): OrderResource
    {
        $order = $this->orderService->placeGuestOrder($request->toDTO());

        return new OrderResource($order);
    }

    public function show(string $token): OrderResource
    {
        $order = $this->orderService->getByToken($token);

        if (!$order) {
            abort(404, 'Order not found');
        }

        return new OrderResource($order);
    }
}
