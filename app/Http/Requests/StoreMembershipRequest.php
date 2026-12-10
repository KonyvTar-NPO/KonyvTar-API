<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMembershipRequest extends FormRequest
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
            'library_id' => ['required', 'integer', 'exists:libraries,id'],
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
        ];
    }
}
