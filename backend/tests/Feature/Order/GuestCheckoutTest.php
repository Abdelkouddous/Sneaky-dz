<?php

namespace Tests\Feature\Order;

use App\Modules\Product\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestCheckoutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 1. Verifies 201 Created response, order_number, order_token, and persistence in database.
     */
    public function test_guest_can_place_order_successfully(): void
    {
        $payload = $this->validOrderPayload();

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'order_number',
                'order_token',
                'status',
                'total',
                'customer' => [
                    'first_name',
                    'last_name',
                    'email',
                    'phone',
                    'shipping_address',
                    'city',
                    'postal_code',
                ],
                'items' => [
                    '*' => [
                        'product_id',
                        'product_name',
                        'price',
                        'quantity',
                        'size',
                        'color',
                    ],
                ],
                'created_at',
            ],
        ]);

        $orderNumber = $response->json('data.order_number');
        $orderToken = $response->json('data.order_token');

        $this->assertNotEmpty($orderNumber);
        $this->assertNotEmpty($orderToken);
        $this->assertStringStartsWith('ORD-', $orderNumber);
        $this->assertTrue(Str::isUuid($orderToken));

        // Verify persistence in database
        $this->assertDatabaseHas('orders', [
            'order_number' => $orderNumber,
            'order_token' => $orderToken,
            'customer_email' => $payload['email'],
            'customer_first_name' => $payload['first_name'],
            'customer_last_name' => $payload['last_name'],
            'shipping_city' => $payload['city'],
            'subtotal' => 2800000,
            'shipping_fee' => 0,
            'tax_amount' => 532000,
            'total_amount' => 3332000,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => $payload['items'][0]['product_id'],
            'product_name' => 'Air Jordan 1 High OG',
            'quantity' => 1,
            'size' => '43',
            'price' => 2800000,
        ]);
    }

    /**
     * 2. Verifies validation error (422) when email, first_name, or items are missing.
     */
    public function test_guest_order_requires_mandatory_fields(): void
    {
        // Sub-case A: Missing email
        $payloadWithoutEmail = $this->validOrderPayload();
        unset($payloadWithoutEmail['email']);
        $this->postJson('/api/v1/orders', $payloadWithoutEmail)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        // Sub-case B: Missing first_name
        $payloadWithoutFirstName = $this->validOrderPayload();
        unset($payloadWithoutFirstName['first_name']);
        $this->postJson('/api/v1/orders', $payloadWithoutFirstName)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['first_name']);

        // Sub-case C: Missing items
        $payloadWithoutItems = $this->validOrderPayload();
        unset($payloadWithoutItems['items']);
        $this->postJson('/api/v1/orders', $payloadWithoutItems)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items']);

        // Sub-case D: Missing all mandatory fields simultaneously
        $this->postJson('/api/v1/orders', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'first_name', 'items']);
    }

    /**
     * 3. Simulates 5 rapid requests from the same IP (all 201), and asserts the 6th returns 429 Too Many Requests with Retry-After header.
     */
    public function test_rate_limiter_blocks_after_5_requests_per_minute(): void
    {
        $ip = '197.112.45.10';
        $serverVariables = ['REMOTE_ADDR' => $ip];

        // Simulate 5 rapid requests from the same IP (all 201)
        for ($i = 1; $i <= 5; $i++) {
            $payload = $this->validOrderPayload();
            $payload['email'] = "guest{$i}@sneakydz.com";

            $response = $this->withServerVariables($serverVariables)
                ->postJson('/api/v1/orders', $payload);

            $response->assertStatus(201);
        }

        // Assert 6th request from the same IP returns 429 Too Many Requests with Retry-After header
        $blockedResponse = $this->withServerVariables($serverVariables)
            ->postJson('/api/v1/orders', $this->validOrderPayload());

        $blockedResponse->assertStatus(429);
        $blockedResponse->assertHeader('Retry-After');
        $this->assertNotEmpty($blockedResponse->headers->get('Retry-After'));
    }

    /**
     * 4. Verifies GET /api/v1/orders/{token} returns 200 with order details, and 404 for non-existent token.
     */
    public function test_guest_can_retrieve_order_by_token(): void
    {
        // 1. Create order
        $createResponse = $this->postJson('/api/v1/orders', $this->validOrderPayload());
        $createResponse->assertStatus(201);

        $orderToken = $createResponse->json('data.order_token');
        $orderNumber = $createResponse->json('data.order_number');

        // 2. Retrieve order by valid token returns 200 with order details
        $retrieveResponse = $this->getJson("/api/v1/orders/{$orderToken}");
        $retrieveResponse->assertStatus(200);
        $retrieveResponse->assertJsonPath('data.order_token', $orderToken);
        $retrieveResponse->assertJsonPath('data.order_number', $orderNumber);
        $retrieveResponse->assertJsonPath('data.customer.email', 'amine@sneakydz.com');
        $retrieveResponse->assertJsonPath('data.customer.first_name', 'Amine');
        $retrieveResponse->assertJsonPath('data.total', 3332000);

        // 3. Retrieve non-existent token returns 404 Not Found
        $nonExistentToken = (string) Str::uuid();
        $notFoundResponse = $this->getJson("/api/v1/orders/{$nonExistentToken}");
        $notFoundResponse->assertStatus(404);
    }

    /**
     * 5. Asserts phpversion() satisfies >= 8.3.36 or >= 8.4.27 to verify CVE-2026-109618 and CVE-2026-109619 mitigation.
     */
    public function test_php_runtime_satisfies_cve_mitigation(): void
    {
        $rawVersion = phpversion();
        $semver = preg_replace('/^([0-9]+\.[0-9]+\.[0-9]+).*$/', '$1', $rawVersion);

        // CVE-2026-109618 and CVE-2026-109619 mitigation constraints:
        // PHP >= 8.3.36 (for 8.3.x branch) OR PHP >= 8.4.27 (for 8.4.x branch)
        $satisfies83 = version_compare($semver, '8.3.36', '>=') && version_compare($semver, '8.4.0', '<');
        $satisfies84 = version_compare($semver, '8.4.27', '>=');

        $satisfiesCveMitigation = $satisfies83 || $satisfies84;

        $this->assertTrue(
            $satisfiesCveMitigation,
            sprintf(
                'Current PHP runtime version %s does not satisfy security mitigation requirement (>= 8.3.36 or >= 8.4.27) for CVE-2026-109618 and CVE-2026-109619.',
                $rawVersion
            )
        );
    }

    /**
     * 6. Verifies guest can place an order with payment_method => 'edahabia_demo'.
     */
    public function test_guest_can_place_order_with_edahabia_demo_payment_method(): void
    {
        $payload = $this->validOrderPayload();
        $payload['payment_method'] = 'edahabia_demo';

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('data.payment_method', 'edahabia_demo');

        $this->assertDatabaseHas('orders', [
            'order_number' => $response->json('data.order_number'),
            'payment_method' => 'edahabia_demo',
        ]);
    }

    /**
     * 7. A price or name sent by the client is ignored: the catalog decides.
     */
    public function test_client_price_and_name_are_ignored(): void
    {
        $payload = $this->validOrderPayload();
        $payload['items'][0]['price'] = 1;
        $payload['items'][0]['product_name'] = 'Free sneakers';

        $response = $this->postJson('/api/v1/orders', $payload);

        $response->assertStatus(201);
        $response->assertJsonPath('data.items.0.price', 2800000);
        $response->assertJsonPath('data.items.0.product_name', 'Air Jordan 1 High OG');
        $response->assertJsonPath('data.total', 3332000);
    }

    /**
     * 8. The total is items + delivery + 19% TVA; delivery is free only above 25,000 DA.
     */
    public function test_total_includes_delivery_and_tva(): void
    {
        foreach ([[1250000, 2, 100000, 475000, 3075000], [2500001, 1, 0, 475000, 2975001]] as [$price, $quantity, $shipping, $tax, $total]) {
            $payload = $this->validOrderPayload();
            $payload['items'][0]['product_id'] = $this->product($price)->id;
            $payload['items'][0]['quantity'] = $quantity;

            $response = $this->postJson('/api/v1/orders', $payload);

            $response->assertStatus(201);
            $response->assertJsonPath('data.subtotal', $price * $quantity);
            $response->assertJsonPath('data.shipping_fee', $shipping);
            $response->assertJsonPath('data.tax', $tax);
            $response->assertJsonPath('data.total', $total);
        }
    }

    /**
     * 9. An unknown product rejects the whole order and stores nothing.
     */
    public function test_unknown_product_is_rejected(): void
    {
        $payload = $this->validOrderPayload();
        $payload['items'][] = ['product_id' => 999999, 'quantity' => 1, 'size' => '42'];

        $this->postJson('/api/v1/orders', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['items.1.product_id']);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    /**
     * 10. Orders above 1,000,000 DA fit in the database.
     */
    public function test_large_order_is_stored(): void
    {
        $payload = $this->validOrderPayload();
        $payload['items'][0]['quantity'] = 99;

        $this->postJson('/api/v1/orders', $payload)
            ->assertStatus(201)
            ->assertJsonPath('data.total', 329868000);
    }

    protected function product(int $price = 2800000): Product
    {
        return Product::create([
            'name' => 'Air Jordan 1 High OG',
            'brand' => 'Jordan',
            'price' => $price,
            'category' => 'basketball',
            'gender' => 'men',
            'image' => 'assets/test.jpg',
            'colors' => ['#FF0000'],
            'sizes' => [43],
            'stock' => ['43' => 12],
            'description' => 'Test product',
        ]);
    }

    /**
     * Default valid order payload for testing.
     *
     * @return array<string, mixed>
     */
    protected function validOrderPayload(): array
    {
        return [
            'first_name' => 'Amine',
            'last_name' => 'Dahmani',
            'email' => 'amine@sneakydz.com',
            'phone' => '+213555123456',
            'shipping_address' => '12 Rue Didouche Mourad',
            'city' => 'Algiers',
            'postal_code' => '16000',
            'payment_method' => 'cod',
            'items' => [
                [
                    'product_id' => $this->product()->id,
                    'quantity' => 1,
                    'size' => '43',
                    'color' => 'Chicago',
                ],
            ],
        ];
    }
}
