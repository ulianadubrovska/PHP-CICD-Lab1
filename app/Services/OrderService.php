<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Order::query()
            ->with(['user', 'products'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getOrder(int $id): Order
    {
        return Order::query()
            ->with(['products', 'payment', 'delivery'])
            ->findOrFail($id);
    }

    public function getUsers(): Collection
    {
        return User::query()
            ->orderBy('name')
            ->get();
    }

    public function getAvailableProducts(?Order $order = null): Collection
    {
        return Product::query()
            ->where(function ($query) use ($order) {
                $query->where('is_active', true);

                if ($order !== null) {
                    $query->orWhereHas('orders', function ($orderQuery) use ($order) {
                        $orderQuery->where('orders.id', $order->id);
                    });
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function prepareOrderData(array $validated): array
    {
        $pivotData = [];
        $totalCents = 0;

        foreach ($validated['products'] as $productId) {
            $product = Product::findOrFail($productId);

            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    'products' => 'Один із вибраних товарів неактивний.',
                ]);
            }

            $quantity = $validated['quantities'][$productId] ?? null;

            if (
                filter_var(
                    $quantity,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                ) === false
            ) {
                throw ValidationException::withMessages([
                    'quantities' => 'Вкажіть коректну кількість для кожного вибраного товару.',
                ]);
            }

            $quantity = (int) $quantity;

            if ($quantity > $product->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantities' => "Недостатній залишок товару: {$product->name}.",
                ]);
            }

            $priceCents = (int) round((float) $product->price * 100);

            $totalCents += $priceCents * $quantity;

            $pivotData[$product->id] = [
                'quantity' => $quantity,
                'unit_price' => $product->price,
            ];
        }

        return [
            'user_id' => $validated['user_id'],
            'pivot_data' => $pivotData,
            'total_amount' => $totalCents / 100,
        ];
    }

    public function createOrder(array $validated): Order
    {
        return DB::transaction(function () use ($validated): Order {
            $data = $this->prepareOrderData($validated);

            $order = Order::create([
                'user_id' => $data['user_id'],
                'ordered_at' => now(),
                'status' => 'pending',
                'total_amount' => $data['total_amount'],
            ]);

            $order->products()->sync($data['pivot_data']);

            return $order->load('products');
        });
    }

    public function updateOrder(Order $order, array $validated): bool
    {
        return DB::transaction(function () use ($order, $validated): bool {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (
                $order->status !== 'pending'
                || $order->payment()->where('status', 'paid')->exists()
                || $order->delivery()
                    ->whereIn('status', ['shipped', 'delivered'])
                    ->exists()
            ) {
                return false;
            }

            $data = $this->prepareOrderData($validated);

            $order->update([
                'user_id' => $data['user_id'],
                'total_amount' => $data['total_amount'],
            ]);

            $order->products()->sync($data['pivot_data']);

            return true;
        });
    }

    public function deleteOrder(Order $order): bool
    {
        return DB::transaction(function () use ($order): bool {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (
                $order->payment()->exists()
                || $order->delivery()->exists()
                || $order->status !== 'pending'
            ) {
                return false;
            }

            return (bool) $order->delete();
        });
    }
}
