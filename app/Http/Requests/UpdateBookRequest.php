<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookRequest extends FormRequest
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
            'isbn' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('books', 'isbn')->ignore($this->route('book')),
            ],
            'title' => ['sometimes', 'required', 'string', 'max:500'],
            'author_id' => ['sometimes', 'nullable', 'uuid', 'exists:authors,id'],
            'author_ids' => ['sometimes', 'nullable', 'array'],
            'author_ids.*' => ['uuid', 'exists:authors,id'],
            'publisher_id' => ['sometimes', 'nullable', 'uuid', 'exists:publishers,id'],
            'publication_year' => ['sometimes', 'nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)],
            'genre_id' => ['sometimes', 'nullable', 'uuid', 'exists:genres,id'],
        ];
    }
}
