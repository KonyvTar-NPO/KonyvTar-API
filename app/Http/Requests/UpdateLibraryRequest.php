<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLibraryRequest extends FormRequest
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
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'admin_user_id' => ['sometimes', 'nullable', 'uuid', 'exists:users,id'],
            'qr_code_token' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('libraries', 'qr_code_token')->ignore($this->route('library')),
            ],
        ];
    }
}
