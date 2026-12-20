<?php

namespace App\Modules\Order\DTOs;

readonly class StoreOrderDTO
{
    /**
     * @param array<int, array{
     *     product_id: int,
     *     product_name?: string,
     *     price: float,
     *     quantity: int,
     *     size?: string|null,
     *     color?: string|null
     * }> $items
     */
    public function __construct(
        public string $customerFirstName,
        public string $customerLastName,
        public string $customerEmail,
        public string $customerPhone,
        public string $shippingAddress,
        public string $shippingCity,
        public string $shippingZip,
        public string $paymentMethod = 'cod',
        public array $items = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            customerFirstName: (string) ($data['customer_first_name'] ?? $data['customerFirstName'] ?? $data['first_name'] ?? ''),
            customerLastName: (string) ($data['customer_last_name'] ?? $data['customerLastName'] ?? $data['last_name'] ?? ''),
            customerEmail: (string) ($data['customer_email'] ?? $data['customerEmail'] ?? $data['email'] ?? ''),
            customerPhone: (string) ($data['customer_phone'] ?? $data['customerPhone'] ?? $data['phone'] ?? ''),
            shippingAddress: (string) ($data['shipping_address'] ?? $data['shippingAddress'] ?? ''),
            shippingCity: (string) ($data['shipping_city'] ?? $data['shippingCity'] ?? $data['city'] ?? ''),
            shippingZip: (string) ($data['shipping_zip'] ?? $data['shippingZip'] ?? $data['postal_code'] ?? ''),
            paymentMethod: (string) ($data['payment_method'] ?? $data['paymentMethod'] ?? 'cod'),
            items: (array) ($data['items'] ?? []),
        );
    }

    public function toArray(): array
    {
        return [
            'customer_first_name' => $this->customerFirstName,
            'customer_last_name' => $this->customerLastName,
            'customer_email' => $this->customerEmail,
            'customer_phone' => $this->customerPhone,
            'shipping_address' => $this->shippingAddress,
            'shipping_city' => $this->shippingCity,
            'shipping_zip' => $this->shippingZip,
            'payment_method' => $this->paymentMethod,
            'items' => $this->items,
        ];
    }
}
