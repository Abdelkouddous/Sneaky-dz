<?php

namespace Tests\Feature\Product;

use App\Modules\Product\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_is_keyed_by_size(): void
    {
        $this->seed(ProductSeeder::class);
        $id = Product::where('name', 'Air Max Pulse Roam')->value('id');
        $stock = ['40' => 5, '41' => 0, '42' => 12, '43' => 8, '44' => 2, '45' => 0];

        $this->getJson("/api/v1/products/{$id}")->assertJsonPath('data.stock', $stock);
        $this->getJson('/api/v1/products')->assertJsonPath('data.0.stock', $stock);
    }

    public function test_can_list_all_products(): void
    {
        $this->seed(ProductSeeder::class);

        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200);
        $response->assertJsonCount(6, 'data');
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'brand',
                    'price',
                    'oldPrice',
                    'category',
                    'gender',
                    'image',
                    'rating',
                    'reviews',
                    'isNew',
                    'isSale',
                    'colors',
                    'sizes',
                    'stock',
                    'description',
                ],
            ],
        ]);
        $response->assertJsonPath('data.0.name', 'Air Max Pulse Roam');
    }

    public function test_can_show_single_product(): void
    {
        $this->seed(ProductSeeder::class);

        $product = Product::firstOrFail();

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $product->id);
        $response->assertJsonPath('data.name', $product->name);
        $response->assertJsonPath('data.brand', $product->brand);
        $response->assertJsonPath('data.price', $product->price);
    }

    public function test_show_returns_404_for_non_existent_product(): void
    {
        $response = $this->getJson('/api/v1/products/999999');

        $response->assertStatus(404);
    }
}
