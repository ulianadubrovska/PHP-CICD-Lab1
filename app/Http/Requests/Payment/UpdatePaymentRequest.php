<?php

declare(strict_types=1);

namespace App\Http\Requests\Payment;

use App\Models\Payment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $payment = Payment::findOrFail($this->route('id'));

        return [
            'order_id' => [
                'required',
                'integer',
                'exists:orders,id',
                Rule::unique('payments', 'order_id')
                    ->ignore($payment),
            ],
            'payment_method' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => [
                'required',
                Rule::in(['pending', 'paid', 'failed']),
            ],
        ];
    }
}
