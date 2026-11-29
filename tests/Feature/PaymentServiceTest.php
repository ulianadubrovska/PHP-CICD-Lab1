<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    private function paymentData(int $orderId, string $status): array
    {
        return [
            'order_id' => $orderId,
            'payment_method' => 'card',
            'amount' => 500,
            'status' => $status,
        ];
    }

    public function test_service_creates_pending_payment(): void
    {
        $order = Order::factory()->create();

        $payment = (new PaymentService)->createPayment(
            $this->paymentData($order->id, 'pending')
        );

        $this->assertSame('pending', $payment->status);
        $this->assertNull($payment->paid_at);
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'order_id' => $order->id,
        ]);
    }

    public function test_service_sets_paid_at_when_payment_is_paid(): void
    {
        $order = Order::factory()->create();

        $payment = (new PaymentService)->createPayment(
            $this->paymentData($order->id, 'paid')
        );

        $this->assertSame('paid', $payment->status);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_service_preserves_paid_at_on_repeated_update(): void
    {
        $payment = Payment::factory()->create([
            'status' => 'paid',
            'paid_at' => now()->subDay(),
        ]);

        $originalDate = $payment->paid_at->toDateTimeString();

        $updated = (new PaymentService)->updatePayment(
            $payment,
            $this->paymentData($payment->order_id, 'paid')
        );

        $this->assertSame(
            $originalDate,
            $updated->paid_at->toDateTimeString()
        );
    }

    public function test_service_clears_paid_at_when_status_changes(): void
    {
        $payment = Payment::factory()->create([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        $updated = (new PaymentService)->updatePayment(
            $payment,
            $this->paymentData($payment->order_id, 'failed')
        );

        $this->assertSame('failed', $updated->status);
        $this->assertNull($updated->paid_at);
    }

    public function test_service_deletes_payment(): void
    {
        $payment = Payment::factory()->create();

        $result = (new PaymentService)->deletePayment($payment);

        $this->assertTrue($result);
        $this->assertDatabaseMissing('payments', [
            'id' => $payment->id,
        ]);
    }
}
