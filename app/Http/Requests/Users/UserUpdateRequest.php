<?php

namespace App\Http\Requests\Users;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserUpdateRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $user = $this->route('user');
        $userId = $user instanceof User ? $user->id : $user;

        return [
            'name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'employee_code' => ['nullable', 'string', 'max:100', Rule::unique('users', 'employee_code')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'user_type' => ['required', Rule::in(['admin', 'agency_admin', 'unit_manager', 'employee'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'manager_id' => ['nullable', 'uuid', 'exists:users,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}