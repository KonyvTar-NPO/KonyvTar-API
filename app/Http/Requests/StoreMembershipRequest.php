<?php

namespace App\Http\Requests;

use App\Enums\MembershipStatus;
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
            'library_id' => ['required', 'uuid', 'exists:libraries,id'],
            'user_id' => ['nullable', 'uuid', 'exists:users,id'],
            'status' => ['nullable', Rule::enum(MembershipStatus::class)],
        ];
    }
}
