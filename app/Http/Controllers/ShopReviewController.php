<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Review\UpdateReviewRequest;
use App\Services\ReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService
    ) {}

    public function index(): View
    {
        $reviews = $this->reviewService->getPaginatedList();

        return view('reviews.index', compact('reviews'));
    }

    public function create(): View
    {
        return view('reviews.form', [
            'review' => null,
            'users' => $this->reviewService->getUsers(),
            'products' => $this->reviewService->getProducts(),
        ]);
    }

    public function store(StoreReviewRequest $request): RedirectResponse
    {
        $this->reviewService->createReview(
            $request->validated()
        );

        return redirect()
            ->route('shop.reviews.index')
            ->with('success', 'Відгук успішно додано!');
    }

    public function edit(int $id): View
    {
        return view('reviews.form', [
            'review' => $this->reviewService->getReview($id),
            'users' => $this->reviewService->getUsers(),
            'products' => $this->reviewService->getProducts(),
        ]);
    }

    public function update(
        UpdateReviewRequest $request,
        int $id
    ): RedirectResponse {
        $review = $this->reviewService->getReview($id);

        $this->reviewService->updateReview(
            $review,
            $request->validated()
        );

        return redirect()
            ->route('shop.reviews.index')
            ->with('success', 'Відгук успішно оновлено!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $review = $this->reviewService->getReview($id);

        $this->reviewService->deleteReview($review);

        return redirect()
            ->route('shop.reviews.index')
            ->with('success', 'Відгук успішно видалено!');
    }
}
