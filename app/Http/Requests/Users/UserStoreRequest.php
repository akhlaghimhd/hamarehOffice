<?php

namespace App\Http\Requests\Users;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserStoreRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'employee_code_prefix' => ['required', 'string', 'min:2', 'max:8', 'regex:/^[A-Za-z0-9]+$/'],
            'employee_code_token' => ['required', 'string', 'max:5000'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'role_ids' => ['sometimes', 'array'],
            'permission_ids' => ['sometimes', 'array'],
            'role_ids.*' => ['uuid', 'distinct', 'exists:roles,id'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $actor = $this->user();
            $mustAssignRole = $actor && $actor->user_type !== 'admin' && $actor->agency_id === null && $actor->hasPermission('users.manage_roles');
            if ($mustAssignRole && count((array) $this->input('role_ids', [])) < 1) {
                $validator->errors()->add('role_ids', 'برای کاربری که در محدوده نقش‌ها مدیریت می‌شود، حداقل یک نقش انتخاب کنید.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'name.required' => 'وارد کردن نام الزامی است.',
            'employee_code_prefix.required' => 'پیشوند کد پرسنلی را وارد کنید.',
            'employee_code_prefix.regex' => 'پیشوند کد فقط می‌تواند شامل حروف انگلیسی و عدد باشد.',
            'employee_code_token.required' => 'کد پرسنلی معتبر نیست؛ صفحه را تازه‌سازی کنید.',
            'name.max' => 'نام نباید بیشتر از ۱۰۰ نویسه باشد.',
            'last_name.max' => 'نام خانوادگی نباید بیشتر از ۱۰۰ نویسه باشد.',
            'email.required' => 'وارد کردن ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً در سامانه ثبت شده است.',
            'phone.max' => 'شماره موبایل بیش از حد طولانی است.',
            'status.in' => 'وضعیت انتخاب‌شده معتبر نیست.',
            'role_ids.array' => 'نقش‌های انتخاب‌شده معتبر نیستند.',
            'permission_ids.array' => 'مجوزهای انتخاب‌شده معتبر نیستند.',
            'permission_ids.*.exists' => 'یکی از مجوزهای انتخاب‌شده در سامانه وجود ندارد.',
            'role_ids.min' => 'برای این کاربر حداقل یک نقش انتخاب کنید.',
            'role_ids.*.exists' => 'یکی از نقش‌های انتخاب‌شده در سامانه وجود ندارد.',
            'password.required' => 'وارد کردن رمز عبور الزامی است.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.confirmed' => 'رمز عبور و تکرار آن یکسان نیستند.',
        ];
    }
}
