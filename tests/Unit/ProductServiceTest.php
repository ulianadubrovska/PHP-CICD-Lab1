<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\ProductService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ProductServiceTest extends TestCase
{
    private ProductService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new ProductService;
    }

    public function test_calculates_discounted_price_correctly(): void
    {
        $result = $this->service->calculateDiscountedPrice(1000, 15);

        $this->assertSame(850.0, $result);
    }

    public function test_zero_discount_keeps_original_price(): void
    {
        $this->assertSame(
            500.0,
            $this->service->calculateDiscountedPrice(500, 0)
        );
    }

    public function test_full_discount_returns_zero(): void
    {
        $this->assertSame(
            0.0,
            $this->service->calculateDiscountedPrice(500, 100)
        );
    }

    public function test_discount_above_hundred_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateDiscountedPrice(500, 120);
    }

    public function test_negative_discount_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateDiscountedPrice(500, -10);
    }

    public function test_negative_price_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->calculateDiscountedPrice(-100, 15);
    }
}
