<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_creates_order_with_correct_total(): void
    {
        $user = User::factory()->create();

        $first = Product::factory()->create([
            'price' => 500,
            'stock_quantity' => 100,
            'is_active' => true,
        ]);

        $second = Product::factory()->create([
            'price' => 300,
            'stock_quantity' => 100,
            'is_active' => true,
        ]);

        $service = new OrderService;

        $order = $service->createOrder([
            'user_id' => $user->id,
            'products' => [$first->id, $second->id],
            'quantities' => [
                $first->id => 2,
                $second->id => 3,
            ],
        ]);

        $this->assertSame('pending', $order->status);
        $this->assertEquals(1900, (float) $order->total_amount);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $first->id,
            'quantity' => 2,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $second->id,
            'quantity' => 3,
        ]);
    }

    public function test_service_rejects_insufficient_stock(): void
    {
        $user = User::factory()->create();

        $product = Product::factory()->create([
            'stock_quantity' => 2,
            'is_active' => true,
        ]);

        $service = new OrderService;

        try {
            $service->createOrder([
                'user_id' => $user->id,
                'products' => [$product->id],
                'quantities' => [
                    $product->id => 5,
                ],
            ]);

            $this->fail('Очікувалася помилка недостатнього залишку.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'quantities',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_service_rejects_inactive_product(): void
    {
        $user = User::factory()->create();

        $product = Product::factory()->create([
            'stock_quantity' => 20,
            'is_active' => false,
        ]);

        $service = new OrderService;

        try {
            $service->createOrder([
                'user_id' => $user->id,
                'products' => [$product->id],
                'quantities' => [
                    $product->id => 1,
                ],
            ]);

            $this->fail('Очікувалася помилка неактивного товару.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'products',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_service_cannot_update_paid_order(): void
    {
        $order = Order::factory()->create([
            'status' => 'pending',
        ]);

        Payment::factory()->create([
            'order_id' => $order->id,
            'status' => 'paid',
        ]);

        $product = Product::factory()->create([
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        $service = new OrderService;

        $result = $service->updateOrder($order, [
            'user_id' => $order->user_id,
            'products' => [$product->id],
            'quantities' => [
                $product->id => 2,
            ],
        ]);

        $this->assertFalse($result);

        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_service_cannot_delete_order_with_payment(): void
    {
        $order = Order::factory()->create([
            'status' => 'pending',
        ]);

        Payment::factory()->create([
            'order_id' => $order->id,
        ]);

        $service = new OrderService;

        $result = $service->deleteOrder($order);

        $this->assertFalse($result);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
        ]);
    }

    public function test_service_deletes_pending_order_without_relations(): void
    {
        $order = Order::factory()->create([
            'status' => 'pending',
        ]);

        $service = new OrderService;

        $result = $service->deleteOrder($order);

        $this->assertTrue($result);

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }
}
