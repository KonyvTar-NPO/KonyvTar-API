<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookRequest extends FormRequest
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
            'isbn' => ['required', 'string', 'max:20', Rule::unique('books', 'isbn')],
            'title' => ['required', 'string', 'max:500'],
            'author_id' => ['nullable', 'uuid', 'exists:authors,id'],
            'author_ids' => ['nullable', 'array'],
            'author_ids.*' => ['uuid', 'exists:authors,id'],
            'publisher_id' => ['nullable', 'uuid', 'exists:publishers,id'],
            'publication_year' => ['nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'genre_id' => ['nullable', 'uuid', 'exists:genres,id'],
        ];
    }
}
