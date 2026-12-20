<?php

namespace Tests\Feature\Order;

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
            'total_amount' => 28000.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_id' => 101,
            'quantity' => 1,
            'size' => '43',
            'price' => 28000.00,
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
        $retrieveResponse->assertJsonPath('data.total', 28000.00);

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
                    'product_id' => 101,
                    'product_name' => 'Air Jordan 1 High OG',
                    'quantity' => 1,
                    'size' => '43',
                    'color' => 'Chicago',
                    'price' => 28000.00,
                ],
            ],
        ];
    }
}
