<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\SendProductCreatedNotificationJob;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Product::query()
            ->with('category')
            ->withCount('reviews')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getProduct(int $id): Product
    {
        return Product::query()
            ->with(['category', 'reviews.user'])
            ->withCount('reviews')
            ->findOrFail($id);
    }

    public function createProduct(array $data, User $author): Product
    {
        $product = DB::transaction(function () use ($data, $author): Product {
            $product = $author->products()->create($data);

            return $product->load('category');
        });

        SendProductCreatedNotificationJob::dispatch($product->id)
            ->afterCommit();

        return $product;
    }

    public function updateProduct(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data): Product {
            $product->update($data);

            return $product->refresh()->load('category');
        });
    }

    public function deleteProduct(Product $product): bool
    {
        return DB::transaction(function () use ($product): bool {
            if ($product->orderItems()->exists()) {
                return false;
            }

            return (bool) $product->delete();
        });
    }

    public function calculateDiscountedPrice(
        float $price,
        float $discountPercent
    ): float {
        if ($price < 0) {
            throw new InvalidArgumentException(
                'Ціна не може бути від’ємною.'
            );
        }

        if ($discountPercent < 0 || $discountPercent > 100) {
            throw new InvalidArgumentException(
                'Відсоток знижки має бути від 0 до 100.'
            );
        }

        return round($price * (1 - $discountPercent / 100), 2);
    }
}
