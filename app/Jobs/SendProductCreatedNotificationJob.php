<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendProductCreatedNotificationJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $productId
    ) {}

    public function handle(): void
    {
        $product = Product::find($this->productId);

        if ($product === null) {
            return;
        }

        Log::info('Fashion Store: створено новий товар', [
            'product_id' => $product->id,
            'name' => $product->name,
            'user_id' => $product->user_id,
        ]);
    }
}
