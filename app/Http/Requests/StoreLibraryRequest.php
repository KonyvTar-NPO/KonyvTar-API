<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLibraryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'admin_user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'qr_code_token' => ['nullable', 'string', 'max:255', 'unique:libraries,qr_code_token'],
        ];
    }
}
