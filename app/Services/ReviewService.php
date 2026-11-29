<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Review::query()
            ->with(['user', 'product'])
            ->latest()
            ->paginate($perPage);
    }

    public function getReview(int $id): Review
    {
        return Review::findOrFail($id);
    }

    public function getUsers(): Collection
    {
        return User::query()
            ->orderBy('name')
            ->get();
    }

    public function getProducts(): Collection
    {
        return Product::query()
            ->orderBy('name')
            ->get();
    }

    public function createReview(array $data): Review
    {
        return DB::transaction(function () use ($data): Review {
            return Review::create($data);
        });
    }

    public function updateReview(Review $review, array $data): Review
    {
        return DB::transaction(function () use ($review, $data): Review {
            $review->update($data);

            return $review->refresh();
        });
    }

    public function deleteReview(Review $review): bool
    {
        return DB::transaction(function () use ($review): bool {
            return (bool) $review->delete();
        });
    }
}
