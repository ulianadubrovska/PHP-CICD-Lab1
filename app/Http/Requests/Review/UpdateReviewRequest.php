<?php

declare(strict_types=1);

namespace App\Http\Requests\Review;

use App\Models\Review;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $review = Review::findOrFail($this->route('id'));

        return [
            'user_id' => ['required', 'exists:users,id'],
            'product_id' => [
                'required',
                'exists:products,id',
                Rule::unique('reviews', 'product_id')
                    ->where('user_id', $this->input('user_id'))
                    ->ignore($review),
            ],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
