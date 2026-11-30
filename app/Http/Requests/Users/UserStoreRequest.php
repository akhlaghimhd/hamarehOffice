<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserStoreRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'employee_code' => ['nullable', 'string', 'max:100', 'unique:users,employee_code'],
            'phone' => ['nullable', 'string', 'max:30'],
            'user_type' => ['required', Rule::in(['admin', 'agency_admin', 'unit_manager', 'employee'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'manager_id' => ['nullable', 'uuid', 'exists:users,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}