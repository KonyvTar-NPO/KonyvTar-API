<?php

namespace App\Http\Requests;

use App\Enums\BookCondition;
use App\Enums\BookStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookCopyRequest extends FormRequest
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
            'inventory_code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('book_copies', 'inventory_code')->ignore($this->route('copy')),
            ],
            'isbn' => ['sometimes', 'required', 'string', 'max:20', 'exists:books,isbn'],
            'library_id' => ['sometimes', 'required', 'integer', 'exists:libraries,id'],
            'book_condition' => ['sometimes', 'required', Rule::enum(BookCondition::class)],
            'book_status' => ['sometimes', 'required', Rule::enum(BookStatus::class)],
        ];
    }
}
