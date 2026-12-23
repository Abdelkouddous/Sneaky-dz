<?php

namespace App\Modules\Order\Resources;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'order_token' => $this->order_token,
            'status' => $this->status instanceof \BackedEnum ? $this->status->value : (string) $this->status,
            'payment_method' => $this->payment_method,
            // Amounts are whole centimes, like product prices.
            'subtotal' => (int) $this->subtotal,
            'shipping_fee' => (int) $this->shipping_fee,
            'tax' => (int) $this->tax_amount,
            'total' => (int) $this->total_amount,
            'customer' => [
                'first_name' => $this->customer_first_name,
                'last_name' => $this->customer_last_name,
                'email' => $this->customer_email,
                'phone' => $this->customer_phone,
                'shipping_address' => $this->shipping_address,
                'city' => $this->shipping_city,
                'postal_code' => $this->shipping_zip,
            ],
            'items' => $this->transformItems(),
            'created_at' => $this->created_at?->toIso8601String() ?? (string) $this->created_at,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function transformItems(): array
    {
        if (!$this->relationLoaded('items') && !isset($this->items)) {
            return [];
        }

        $items = [];
        foreach ($this->items as $item) {
            $isArr = is_array($item);
            $items[] = [
                'product_id' => $isArr ? (int) $item['product_id'] : (int) $item->product_id,
                'product_name' => $isArr ? (string) $item['product_name'] : (string) $item->product_name,
                'price' => (int) ($isArr ? $item['price'] : $item->price),
                'quantity' => (int) ($isArr ? $item['quantity'] : $item->quantity),
                'size' => $isArr ? ($item['size'] ?? null) : $item->size,
                'color' => $isArr ? ($item['color'] ?? null) : $item->color,
            ];
        }

        return $items;
    }

    /**
     * Customize the outgoing response for the resource.
     */
    public function withResponse(Request $request, JsonResponse $response): void
    {
        if ($request->isMethod('POST') || ($this->resource && isset($this->resource->wasRecentlyCreated) && $this->resource->wasRecentlyCreated)) {
            $response->setStatusCode(201);
        }
    }
}
