<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Delivery;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class DeliveryService
{
    public function getPaginatedList(int $perPage = 10): LengthAwarePaginator
    {
        return Delivery::query()
            ->with('order.user')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getDelivery(int $id): Delivery
    {
        return Delivery::findOrFail($id);
    }

    public function getOrders(): Collection
    {
        return Order::query()
            ->with('user')
            ->orderByDesc('id')
            ->get();
    }

    public function createDelivery(array $data): Delivery
    {
        return DB::transaction(function () use ($data): Delivery {
            $data['delivered_at'] = $data['status'] === 'delivered'
                ? now()
                : null;

            return Delivery::create($data);
        });
    }

    public function updateDelivery(Delivery $delivery, array $data): Delivery
    {
        return DB::transaction(function () use ($delivery, $data): Delivery {
            $data['delivered_at'] = $data['status'] === 'delivered'
                ? ($delivery->delivered_at ?? now())
                : null;

            $delivery->update($data);

            return $delivery->refresh();
        });
    }

    public function deleteDelivery(Delivery $delivery): bool
    {
        return DB::transaction(function () use ($delivery): bool {
            return (bool) $delivery->delete();
        });
    }
}
