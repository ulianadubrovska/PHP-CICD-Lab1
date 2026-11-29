<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Delivery\StoreDeliveryRequest;
use App\Http\Requests\Delivery\UpdateDeliveryRequest;
use App\Services\DeliveryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopDeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryService $deliveryService
    ) {}

    public function index(): View
    {
        $deliveries = $this->deliveryService->getPaginatedList();

        return view('deliveries.index', compact('deliveries'));
    }

    public function create(): View
    {
        return view('deliveries.form', [
            'delivery' => null,
            'orders' => $this->deliveryService->getOrders(),
        ]);
    }

    public function store(StoreDeliveryRequest $request): RedirectResponse
    {
        $this->deliveryService->createDelivery(
            $request->validated()
        );

        return redirect()
            ->route('shop.deliveries.index')
            ->with('success', 'Доставку успішно створено!');
    }

    public function edit(int $id): View
    {
        return view('deliveries.form', [
            'delivery' => $this->deliveryService->getDelivery($id),
            'orders' => $this->deliveryService->getOrders(),
        ]);
    }

    public function update(
        UpdateDeliveryRequest $request,
        int $id
    ): RedirectResponse {
        $delivery = $this->deliveryService->getDelivery($id);

        $this->deliveryService->updateDelivery(
            $delivery,
            $request->validated()
        );

        return redirect()
            ->route('shop.deliveries.index')
            ->with('success', 'Доставку успішно оновлено!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $delivery = $this->deliveryService->getDelivery($id);

        $this->deliveryService->deleteDelivery($delivery);

        return redirect()
            ->route('shop.deliveries.index')
            ->with('success', 'Доставку успішно видалено!');
    }
}
