<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Category::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function getCategory(int $id): Category
    {
        return Category::findOrFail($id);
    }

    public function createCategory(array $data): Category
    {
        return DB::transaction(function () use ($data): Category {
            return Category::create($data);
        });
    }

    public function updateCategory(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data): Category {
            $category->update($data);

            return $category->refresh();
        });
    }

    public function deleteCategory(Category $category): bool
    {
        return DB::transaction(function () use ($category): bool {
            if ($category->products()->exists()) {
                return false;
            }

            return (bool) $category->delete();
        });
    }
}
