<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Cart::query()
            ->with('user')
            ->withCount('cartItems')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getCart(int $id): Cart
    {
        return Cart::query()
            ->with(['user', 'cartItems.product'])
            ->findOrFail($id);
    }

    public function getAvailableProducts(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->orderBy('name')
            ->get();
    }

    public function calculateTotal(Cart $cart): float
    {
        $cart->load('cartItems.product');

        $totalCents = 0;

        foreach ($cart->cartItems as $item) {
            $priceCents = (int) round(
                (float) $item->product->price * 100
            );

            $totalCents += $priceCents * $item->quantity;
        }

        return $totalCents / 100;
    }

    public function addItem(Cart $cart, array $data): void
    {
        DB::transaction(function () use ($cart, $data): void {
            // Серіалізуємо зміни одного кошика.
            Cart::query()
                ->lockForUpdate()
                ->findOrFail($cart->id);

            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($data['product_id']);

            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'Цей товар неактивний.',
                ]);
            }

            $item = $cart->cartItems()
                ->where('product_id', $product->id)
                ->first();

            $newQuantity = ($item?->quantity ?? 0)
                + (int) $data['quantity'];

            if ($newQuantity > $product->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Недостатньо товару на складі.',
                ]);
            }

            if ($item !== null) {
                $item->update([
                    'quantity' => $newQuantity,
                ]);
            } else {
                $cart->cartItems()->create([
                    'product_id' => $product->id,
                    'quantity' => $newQuantity,
                ]);
            }
        });
    }

    public function updateItem(
        Cart $cart,
        int $itemId,
        int $quantity
    ): void {
        DB::transaction(function () use (
            $cart,
            $itemId,
            $quantity
        ): void {
            Cart::query()
                ->lockForUpdate()
                ->findOrFail($cart->id);

            $item = $cart->cartItems()
                ->with('product')
                ->findOrFail($itemId);

            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($item->product_id);

            if ($quantity > $product->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => 'Недостатньо товару на складі.',
                ]);
            }

            $item->update([
                'quantity' => $quantity,
            ]);
        });
    }

    public function deleteItem(Cart $cart, int $itemId): void
    {
        DB::transaction(function () use ($cart, $itemId): void {
            Cart::query()
                ->lockForUpdate()
                ->findOrFail($cart->id);

            $item = $cart->cartItems()
                ->findOrFail($itemId);

            $item->delete();
        });
    }
}
