<?php

namespace App\Http\Requests;

use App\Enums\BookCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReturnBorrowingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'returned_at' => ['nullable', 'date', 'before_or_equal:today'],
            'book_condition' => ['nullable', Rule::enum(BookCondition::class)],
        ];
    }
}
