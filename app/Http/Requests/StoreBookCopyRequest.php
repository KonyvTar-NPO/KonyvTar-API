<?php

namespace App\Http\Requests;

use App\Enums\BookCondition;
use App\Enums\BookStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookCopyRequest extends FormRequest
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
            'inventory_code' => ['required', 'string', 'max:50', Rule::unique('book_copies', 'inventory_code')],
            'isbn' => ['required', 'string', 'max:20', 'exists:books,isbn'],
            'library_id' => ['required', 'integer', 'exists:libraries,id'],
            'book_condition' => ['nullable', Rule::enum(BookCondition::class)],
            'book_status' => ['nullable', Rule::enum(BookStatus::class)],
        ];
    }
}
