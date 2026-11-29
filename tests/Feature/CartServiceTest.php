<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_adds_product_to_cart(): void
    {
        $cart = Cart::factory()->create();

        $product = Product::factory()->create([
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        $service = new CartService;

        $service->addItem($cart, [
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);
    }

    public function test_service_increases_existing_product_quantity(): void
    {
        $cart = Cart::factory()->create();

        $product = Product::factory()->create([
            'stock_quantity' => 20,
            'is_active' => true,
        ]);

        $service = new CartService;

        $service->addItem($cart, [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $service->addItem($cart, [
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseHas('cart_items', [
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_service_calculates_cart_total(): void
    {
        $cart = Cart::factory()->create();

        $first = Product::factory()->create([
            'price' => 500,
        ]);

        $second = Product::factory()->create([
            'price' => 300,
        ]);

        $cart->cartItems()->create([
            'product_id' => $first->id,
            'quantity' => 2,
        ]);

        $cart->cartItems()->create([
            'product_id' => $second->id,
            'quantity' => 3,
        ]);

        $service = new CartService;

        $total = $service->calculateTotal($cart);

        $this->assertEquals(1900, $total);
    }

    public function test_service_rejects_insufficient_stock(): void
    {
        $cart = Cart::factory()->create();

        $product = Product::factory()->create([
            'stock_quantity' => 2,
            'is_active' => true,
        ]);

        $service = new CartService;

        try {
            $service->addItem($cart, [
                'product_id' => $product->id,
                'quantity' => 5,
            ]);

            $this->fail('Очікувалася помилка недостатнього залишку.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'quantity',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_service_rejects_inactive_product(): void
    {
        $cart = Cart::factory()->create();

        $product = Product::factory()->create([
            'stock_quantity' => 20,
            'is_active' => false,
        ]);

        $service = new CartService;

        try {
            $service->addItem($cart, [
                'product_id' => $product->id,
                'quantity' => 1,
            ]);

            $this->fail('Очікувалася помилка неактивного товару.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'product_id',
                $exception->errors()
            );
        }

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_service_updates_product_quantity(): void
    {
        $cart = Cart::factory()->create();

        $product = Product::factory()->create([
            'stock_quantity' => 20,
        ]);

        $item = $cart->cartItems()->create([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $service = new CartService;

        $service->updateItem($cart, $item->id, 5);

        $this->assertDatabaseHas('cart_items', [
            'id' => $item->id,
            'quantity' => 5,
        ]);
    }

    public function test_service_deletes_cart_item(): void
    {
        $cart = Cart::factory()->create();

        $product = Product::factory()->create();

        $item = $cart->cartItems()->create([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $service = new CartService;

        $service->deleteItem($cart, $item->id);

        $this->assertDatabaseMissing('cart_items', [
            'id' => $item->id,
        ]);
    }
}
