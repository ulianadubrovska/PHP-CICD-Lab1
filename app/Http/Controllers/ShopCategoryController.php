<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Services\CategoryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopCategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService
    ) {}

    public function index(): View
    {
        $categories = $this->categoryService->getPaginatedList();

        return view('categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('categories.form', [
            'category' => null,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $this->categoryService->createCategory(
            $request->validated()
        );

        return redirect()
            ->route('shop.categories.index')
            ->with('success', 'Категорію успішно створено!');
    }

    public function edit(int $id): View
    {
        return view('categories.form', [
            'category' => $this->categoryService->getCategory($id),
        ]);
    }

    public function update(
        UpdateCategoryRequest $request,
        int $id
    ): RedirectResponse {
        $category = $this->categoryService->getCategory($id);

        $this->categoryService->updateCategory(
            $category,
            $request->validated()
        );

        return redirect()
            ->route('shop.categories.index')
            ->with('success', 'Категорію успішно оновлено!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $category = $this->categoryService->getCategory($id);

        if (! $this->categoryService->deleteCategory($category)) {
            return redirect()
                ->route('shop.categories.index')
                ->with(
                    'error',
                    'Спочатку потрібно перемістити або видалити товари цієї категорії.'
                );
        }

        return redirect()
            ->route('shop.categories.index')
            ->with('success', 'Категорію успішно видалено!');
    }
}
