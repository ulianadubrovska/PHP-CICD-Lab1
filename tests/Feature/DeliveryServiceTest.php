<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Order;
use App\Services\DeliveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryServiceTest extends TestCase
{
    use RefreshDatabase;

    private function deliveryData(int $orderId, string $status): array
    {
        return [
            'order_id' => $orderId,
            'delivery_method' => 'nova_poshta',
            'recipient_name' => 'Тестовий покупець',
            'recipient_phone' => '+380000000000',
            'city' => 'Івано-Франківськ',
            'address' => 'Відділення №1',
            'postal_code' => '76000',
            'status' => $status,
        ];
    }

    public function test_service_creates_pending_delivery(): void
    {
        $order = Order::factory()->create();

        $delivery = (new DeliveryService)->createDelivery(
            $this->deliveryData($order->id, 'pending')
        );

        $this->assertSame('pending', $delivery->status);
        $this->assertNull($delivery->delivered_at);
        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'order_id' => $order->id,
        ]);
    }

    public function test_service_sets_delivered_at(): void
    {
        $delivery = Delivery::factory()->create([
            'status' => 'pending',
            'delivered_at' => null,
        ]);

        $updated = (new DeliveryService)->updateDelivery(
            $delivery,
            $this->deliveryData($delivery->order_id, 'delivered')
        );

        $this->assertSame('delivered', $updated->status);
        $this->assertNotNull($updated->delivered_at);
    }

    public function test_service_preserves_delivered_at(): void
    {
        $delivery = Delivery::factory()->create([
            'status' => 'delivered',
            'delivered_at' => now()->subDay(),
        ]);

        $originalDate = $delivery->delivered_at->toDateTimeString();

        $updated = (new DeliveryService)->updateDelivery(
            $delivery,
            $this->deliveryData($delivery->order_id, 'delivered')
        );

        $this->assertSame(
            $originalDate,
            $updated->delivered_at->toDateTimeString()
        );
    }

    public function test_service_clears_delivered_at(): void
    {
        $delivery = Delivery::factory()->create([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        $updated = (new DeliveryService)->updateDelivery(
            $delivery,
            $this->deliveryData($delivery->order_id, 'shipped')
        );

        $this->assertSame('shipped', $updated->status);
        $this->assertNull($updated->delivered_at);
    }

    public function test_service_deletes_delivery(): void
    {
        $delivery = Delivery::factory()->create();

        $result = (new DeliveryService)->deleteDelivery($delivery);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('deliveries', [
            'id' => $delivery->id,
        ]);
    }
}
