<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Services\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ShopPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function index(): View
    {
        $payments = $this->paymentService->getPaginatedList();

        return view('payments.index', compact('payments'));
    }

    public function create(): View
    {
        return view('payments.form', [
            'payment' => null,
            'orders' => $this->paymentService->getOrders(),
        ]);
    }

    public function store(StorePaymentRequest $request): RedirectResponse
    {
        $this->paymentService->createPayment(
            $request->validated()
        );

        return redirect()
            ->route('shop.payments.index')
            ->with('success', 'Запис про оплату створено!');
    }

    public function edit(int $id): View
    {
        return view('payments.form', [
            'payment' => $this->paymentService->getPayment($id),
            'orders' => $this->paymentService->getOrders(),
        ]);
    }

    public function update(
        UpdatePaymentRequest $request,
        int $id
    ): RedirectResponse {
        $payment = $this->paymentService->getPayment($id);

        $this->paymentService->updatePayment(
            $payment,
            $request->validated()
        );

        return redirect()
            ->route('shop.payments.index')
            ->with('success', 'Запис про оплату оновлено!');
    }

    public function destroy(int $id): RedirectResponse
    {
        $payment = $this->paymentService->getPayment($id);

        $this->paymentService->deletePayment($payment);

        return redirect()
            ->route('shop.payments.index')
            ->with('success', 'Запис про оплату видалено!');
    }
}
