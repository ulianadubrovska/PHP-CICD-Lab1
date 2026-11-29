<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_creates_review(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $review = (new ReviewService)->createReview([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Дуже гарний товар',
        ]);

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 5,
        ]);
    }

    public function test_service_updates_review(): void
    {
        $review = Review::factory()->create([
            'rating' => 3,
        ]);

        $updated = (new ReviewService)->updateReview($review, [
            'rating' => 5,
            'comment' => 'Оновлений коментар',
        ]);

        $this->assertSame(5, $updated->rating);

        $this->assertDatabaseHas('reviews', [
            'id' => $review->id,
            'rating' => 5,
            'comment' => 'Оновлений коментар',
        ]);
    }

    public function test_service_gets_review(): void
    {
        $review = Review::factory()->create();

        $result = (new ReviewService)->getReview($review->id);

        $this->assertSame($review->id, $result->id);
    }

    public function test_service_deletes_review(): void
    {
        $review = Review::factory()->create();

        $result = (new ReviewService)->deleteReview($review);

        $this->assertTrue($result);

        $this->assertDatabaseMissing('reviews', [
            'id' => $review->id,
        ]);
    }
}
