<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Cart\StoreCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopCartController extends Controller
{
    public function __construct(
        private readonly CartService $cartService
    ) {}

    public function index(): View
    {
        $carts = $this->cartService->getPaginatedList();

        return view('carts.index', compact('carts'));
    }

    public function show(int $id): View
    {
        $cart = $this->cartService->getCart($id);

        $products = $this->cartService->getAvailableProducts();

        $total = $this->cartService->calculateTotal($cart);

        return view('carts.show', compact(
            'cart',
            'total',
            'products'
        ));
    }

    public function storeItem(
        StoreCartItemRequest $request,
        int $id
    ): RedirectResponse {
        $cart = $this->cartService->getCart($id);

        $this->cartService->addItem(
            $cart,
            $request->validated()
        );

        return redirect()
            ->route('shop.carts.show', $cart->id)
            ->with('success', 'Товар додано до кошика!');
    }

    public function updateItem(
        UpdateCartItemRequest $request,
        int $id,
        int $itemId
    ): RedirectResponse {
        $cart = $this->cartService->getCart($id);

        $this->cartService->updateItem(
            $cart,
            $itemId,
            (int) $request->validated('quantity')
        );

        return redirect()
            ->route('shop.carts.show', $cart->id)
            ->with('success', 'Кількість товару оновлено!');
    }

    public function destroyItem(
        int $id,
        int $itemId
    ): RedirectResponse {
        $cart = $this->cartService->getCart($id);

        $this->cartService->deleteItem($cart, $itemId);

        return redirect()
            ->route('shop.carts.show', $cart->id)
            ->with('success', 'Товар видалено з кошика!');
    }
}
