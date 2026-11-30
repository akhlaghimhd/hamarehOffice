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
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'role_ids' => [Rule::requiredIf(fn () => $this->user()->user_type !== 'admin' && $this->user()->agency_id === null && $this->user()->hasPermission('users.manage_roles')), 'sometimes', 'array', 'min:1'],
            'role_ids.*' => ['uuid', 'distinct', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'وارد کردن نام الزامی است.',
            'name.max' => 'نام نباید بیشتر از ۱۰۰ نویسه باشد.',
            'last_name.max' => 'نام خانوادگی نباید بیشتر از ۱۰۰ نویسه باشد.',
            'email.required' => 'وارد کردن ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً در سامانه ثبت شده است.',
            'phone.max' => 'شماره موبایل بیش از حد طولانی است.',
            'status.in' => 'وضعیت انتخاب‌شده معتبر نیست.',
            'role_ids.array' => 'نقش‌های انتخاب‌شده معتبر نیستند.',
            'role_ids.min' => 'برای این کاربر حداقل یک نقش انتخاب کنید.',
            'role_ids.*.exists' => 'یکی از نقش‌های انتخاب‌شده در سامانه وجود ندارد.',
            'password.required' => 'وارد کردن رمز عبور الزامی است.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'رمز عبور و تکرار آن یکسان نیستند.',
        ];
    }
}
