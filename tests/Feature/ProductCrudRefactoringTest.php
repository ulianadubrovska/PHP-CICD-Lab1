<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCrudRefactoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_creates_product_and_dispatches_job(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/v1/products', [
            'name' => 'Тестова футболка API',
            'sku' => 'LAB9-API-001',
            'category_id' => $category->id,
            'description' => 'Перевірка сервісного шару',
            'price' => 1250.50,
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Тестова футболка API');

        $product = Product::where('sku', 'LAB9-API-001')->firstOrFail();

        $this->assertSame($user->id, $product->user_id);

        Queue::assertPushed(
            SendProductCreatedNotificationJob::class,
            fn ($job) => $job->productId === $product->id
        );
    }

    public function test_web_and_api_use_the_same_business_logic(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $category = Category::factory()->create();

        $data = [
            'name' => 'Товар Fashion Store',
            'category_id' => $category->id,
            'description' => 'Перевірка принципу DRY',
            'price' => 850,
            'stock_quantity' => 15,
            'is_active' => true,
        ];

        $this->actingAs($user)
            ->post('/shop/catalog', array_merge($data, [
                'sku' => 'LAB9-WEB-001',
            ]))
            ->assertRedirect(route('shop.catalog.index'));

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/products', array_merge($data, [
            'sku' => 'LAB9-API-002',
        ]))->assertCreated();

        $webProduct = Product::where('sku', 'LAB9-WEB-001')->firstOrFail();
        $apiProduct = Product::where('sku', 'LAB9-API-002')->firstOrFail();

        $this->assertSame($webProduct->name, $apiProduct->name);
        $this->assertSame($webProduct->price, $apiProduct->price);
        $this->assertSame($webProduct->stock_quantity, $apiProduct->stock_quantity);
        $this->assertSame($webProduct->user_id, $apiProduct->user_id);
        $this->assertSame($user->id, $webProduct->user_id);

        Queue::assertPushed(SendProductCreatedNotificationJob::class, 2);
    }
}
