<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ShopProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    public function index(): View
    {
        $products = $this->productService->getPaginatedList();

        return view('catalog.index', compact('products'));
    }

    public function show(int $id): View
    {
        $product = $this->productService->getProduct($id);

        return view('catalog.show', compact('product'));
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        $categories = Category::orderBy('name')->get();

        return view('catalog.create', compact('categories'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        Gate::authorize('create', Product::class);

        $this->productService->createProduct(
            $request->validated(),
            $request->user()
        );

        return redirect()
            ->route('shop.catalog.index')
            ->with('success', 'Товар успішно додано!');
    }

    public function edit(int $id): View
    {
        $product = Product::findOrFail($id);

        Gate::authorize('update', $product);

        $categories = Category::orderBy('name')->get();

        return view('catalog.edit', compact('product', 'categories'));
    }

    public function update(
        UpdateProductRequest $request,
        int $id
    ): RedirectResponse {
        $product = Product::findOrFail($id);

        Gate::authorize('update', $product);

        $this->productService->updateProduct(
            $product,
            $request->validated()
        );

        return redirect()
            ->route('shop.catalog.index')
            ->with('success', 'Товар успішно оновлено!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $product = Product::findOrFail($id);

        Gate::authorize('delete', $product);

        if (! $this->productService->deleteProduct($product)) {
            return redirect()
                ->route('shop.catalog.index')
                ->with('error', 'Не можна видалити товар, який є в замовленнях.');
        }

        return redirect()
            ->route('shop.catalog.index')
            ->with('success', 'Товар успішно видалено!');
    }
}
