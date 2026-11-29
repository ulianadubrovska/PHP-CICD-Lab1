<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ProductApiController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection(
            $this->productService->getPaginatedList()
        );
    }

    public function show(Product $product): ProductResource
    {
        $product->load(['category', 'reviews.user'])
            ->loadCount('reviews');

        return new ProductResource($product);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);

        $product = $this->productService->createProduct(
            $request->validated(),
            $request->user()
        );

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpdateProductRequest $request,
        Product $product
    ): ProductResource {
        Gate::authorize('update', $product);

        return new ProductResource(
            $this->productService->updateProduct(
                $product,
                $request->validated()
            )
        );
    }

    public function destroy(Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);

        if (! $this->productService->deleteProduct($product)) {
            return response()->json([
                'message' => 'Не можна видалити товар, який є в замовленнях.',
            ], 409);
        }

        return response()->json([
            'message' => 'Товар успішно видалено.',
        ]);
    }
}
