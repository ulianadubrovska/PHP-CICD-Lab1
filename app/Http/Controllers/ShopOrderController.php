<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopOrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    public function index(): View
    {
        $orders = $this->orderService->getPaginatedList();

        return view('orders.index', compact('orders'));
    }

    public function create(): View
    {
        return view('orders.create', [
            'order' => null,
            'users' => $this->orderService->getUsers(),
            'products' => $this->orderService->getAvailableProducts(),
        ]);
    }

    public function edit(int $id): View
    {
        $order = $this->orderService->getOrder($id);

        return view('orders.create', [
            'order' => $order,
            'users' => $this->orderService->getUsers(),
            'products' => $this->orderService->getAvailableProducts($order),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $this->orderService->createOrder($request->validated());

        return redirect()
            ->route('shop.orders.index')
            ->with('success', 'Замовлення успішно створено!');
    }

    public function update(
        UpdateOrderRequest $request,
        int $id
    ): RedirectResponse {
        $order = $this->orderService->getOrder($id);

        if (! $this->orderService->updateOrder(
            $order,
            $request->validated()
        )) {
            return redirect()
                ->route('shop.orders.index')
                ->with('error', 'Це замовлення вже не можна редагувати.');
        }

        return redirect()
            ->route('shop.orders.index')
            ->with('success', 'Замовлення успішно оновлено!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $order = $this->orderService->getOrder($id);

        if (! $this->orderService->deleteOrder($order)) {
            return redirect()
                ->route('shop.orders.index')
                ->with(
                    'error',
                    'Не можна видалити замовлення з оплатою, доставкою або завершеним статусом.'
                );
        }

        return redirect()
            ->route('shop.orders.index')
            ->with('success', 'Замовлення успішно видалено!');
    }
}
