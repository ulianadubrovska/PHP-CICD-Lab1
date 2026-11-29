<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Payment::query()
            ->with('order.user')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getPayment(int $id): Payment
    {
        return Payment::findOrFail($id);
    }

    public function getOrders(): Collection
    {
        return Order::query()
            ->with('user')
            ->orderByDesc('id')
            ->get();
    }

    public function createPayment(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $data['paid_at'] = $data['status'] === 'paid'
                ? now()
                : null;

            return Payment::create($data);
        });
    }

    public function updatePayment(Payment $payment, array $data): Payment
    {
        return DB::transaction(function () use ($payment, $data): Payment {
            $data['paid_at'] = $data['status'] === 'paid'
                ? ($payment->paid_at ?? now())
                : null;

            $payment->update($data);

            return $payment->refresh();
        });
    }

    public function deletePayment(Payment $payment): bool
    {
        return DB::transaction(function () use ($payment): bool {
            return (bool) $payment->delete();
        });
    }
}
