<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBorrowingRequest extends FormRequest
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
            'inventory_code' => ['required', 'string', 'max:50', 'exists:book_copies,inventory_code'],
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'borrowed_at' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notify_by_email' => ['nullable', 'boolean'],
        ];
    }
}
