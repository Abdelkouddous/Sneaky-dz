<?php

namespace App\Modules\Product\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'brand' => $this->brand,
            'price' => (int) $this->price,
            'oldPrice' => $this->old_price !== null ? (int) $this->old_price : null,
            'category' => $this->category,
            'gender' => $this->gender,
            'image' => $this->image,
            'rating' => (float) $this->rating,
            'reviews' => (int) $this->reviews,
            'isNew' => (bool) $this->is_new,
            'isSale' => (bool) $this->is_sale,
            'colors' => $this->colors ?? [],
            'sizes' => $this->sizes ?? [],
            // An object, because Laravel renumbers arrays with numeric keys and the sizes would be lost.
            'stock' => (object) ($this->stock ?? []),
            'description' => $this->description,
        ];
    }
}
