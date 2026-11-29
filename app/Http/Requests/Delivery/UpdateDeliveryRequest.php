<?php

declare(strict_types=1);

namespace App\Http\Requests\Delivery;

use App\Models\Delivery;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $delivery = Delivery::findOrFail($this->route('id'));

        return [
            'order_id' => [
                'required',
                'integer',
                'exists:orders,id',
                Rule::unique('deliveries', 'order_id')
                    ->ignore($delivery),
            ],
            'delivery_method' => ['required', 'string', 'max:100'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'status' => [
                'required',
                Rule::in(['pending', 'shipped', 'delivered']),
            ],
        ];
    }
}
