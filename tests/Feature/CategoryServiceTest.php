<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_creates_category(): void
    {
        $service = new CategoryService;

        $category = $service->createCategory([
            'name' => 'Взуття',
            'slug' => 'shoes',
            'description' => 'Категорія взуття',
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Взуття',
            'slug' => 'shoes',
        ]);
    }

    public function test_service_updates_category(): void
    {
        $service = new CategoryService;

        $category = Category::factory()->create();

        $service->updateCategory($category, [
            'name' => 'Оновлений одяг',
            'slug' => 'updated-clothes',
        ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Оновлений одяг',
            'slug' => 'updated-clothes',
        ]);
    }

    public function test_service_deletes_empty_category(): void
    {
        $service = new CategoryService;

        $category = Category::factory()->create();

        $result = $service->deleteCategory($category);

        $this->assertTrue($result);

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_service_cannot_delete_category_with_products(): void
    {
        $service = new CategoryService;

        $category = Category::factory()->create();

        Product::factory()->create([
            'category_id' => $category->id,
        ]);

        $result = $service->deleteCategory($category);

        $this->assertFalse($result);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
        ]);
    }
}
