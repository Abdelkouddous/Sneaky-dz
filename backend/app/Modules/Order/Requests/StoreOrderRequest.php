<?php

namespace App\Modules\Order\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Modules\Order\DTOs\StoreOrderDTO;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'shipping_address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:20'],
            'payment_method' => ['sometimes', 'nullable', 'string', Rule::in(['cod', 'edahabia_demo', 'cash_on_delivery'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.product_name' => ['sometimes', 'nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.size' => ['required', 'string', 'max:50'],
            'items.*.color' => ['sometimes', 'nullable', 'string', 'max:50'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function toDTO(): StoreOrderDTO
    {
        $validated = $this->validated();

        return new StoreOrderDTO(
            customerFirstName: (string) ($validated['first_name'] ?? ''),
            customerLastName: (string) ($validated['last_name'] ?? ''),
            customerEmail: (string) ($validated['email'] ?? ''),
            customerPhone: (string) ($validated['phone'] ?? ''),
            shippingAddress: (string) ($validated['shipping_address'] ?? ''),
            shippingCity: (string) ($validated['city'] ?? ''),
            shippingZip: (string) ($validated['postal_code'] ?? ''),
            paymentMethod: (string) ($validated['payment_method'] ?? 'cod'),
            items: (array) ($validated['items'] ?? []),
        );
    }
}
