<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { ArrowRight, Eye, EyeOff, Save, UserRound, ShieldCheck, KeyRound, BadgeCheck } from 'lucide-vue-next'
import { computed, ref } from 'vue'

type UserData = { id: string; name: string; last_name: string | null; email: string; employee_code: string | null; phone: string | null; status: string }
type RoleOption = { id: string; name: string; slug: string }
type PermissionOption = { id: string; name: string; slug: string; module: string; description: string | null }
const props = defineProps<{
  mode: 'create' | 'edit'; user: UserData | null; roles: RoleOption[]; selectedRoleIds?: string[]
  employeeCodeNumber: string; employeeCodeToken: string | null; permissions: PermissionOption[]; selectedPermissionIds?: string[]
  canManageRoles: boolean; canManageDirectPermissions: boolean; canEditUser: boolean; canActivate: boolean; canResetPassword: boolean
}>()
const isEdit = props.mode === 'edit'
const showPassword = ref(false)
const currentEmployeeCode = props.user?.employee_code ?? ''
const codeParts = currentEmployeeCode.includes('-') ? currentEmployeeCode.split('-', 2) : ['HY', '']
const permissionModuleNames: Record<string, string> = { users: 'کاربران', roles: 'نقش‌ها', permissions: 'مجوزها', tasks: 'تسک‌ها', agencies: 'نمایندگی‌ها', units: 'واحدها', dashboard: 'داشبورد', profile: 'پروفایل' }
const groupedPermissions = computed(() => props.permissions.reduce<Record<string, PermissionOption[]>>((groups, permission) => { (groups[permission.module] ??= []).push(permission); return groups }, {}))
const form = useForm({
  name: props.user?.name ?? '',
  last_name: props.user?.last_name ?? '',
  email: props.user?.email ?? '',
  phone: props.user?.phone ?? '',
  employee_code_prefix: codeParts[0] || 'HY',
  employee_code_token: props.employeeCodeToken ?? '',
  permission_ids: props.selectedPermissionIds ?? [],
  status: props.user?.status ?? 'active',
  role_ids: props.selectedRoleIds ?? [],
  password: '',
  password_confirmation: '',
})
const submit = () => isEdit
  ? form.put(`/users/${props.user!.id}`, { preserveScroll: true })
  : form.post('/users', { preserveScroll: true })
</script>

<template>
  <Head :title="isEdit ? 'ویرایش کاربر' : 'ایجاد کاربر'" />
  <AppLayout>
    <div class="mb-5 flex items-center justify-between gap-3">
      <div>
        <Link href="/users" class="mb-2 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-violet-700"><ArrowRight class="size-3.5" /> بازگشت به فهرست کاربران</Link>
        <h1 class="text-2xl font-extrabold text-slate-950">{{ isEdit ? 'ویرایش کاربر' : 'ایجاد کاربر جدید' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ isEdit && !canEditUser ? 'فقط دسترسی‌های این کاربر را مدیریت می‌کنید.' : (isEdit ? 'اطلاعات و نقش‌های حساب را به‌روزرسانی کنید.' : 'اطلاعات پایه عضو جدید را وارد کنید.') }}</p>
      </div>
      <div class="hidden size-11 items-center justify-center rounded-xl bg-violet-50 text-violet-700 sm:flex"><UserRound class="size-5" /></div>
    </div>

    <form class="app-surface overflow-hidden" novalidate @submit.prevent="submit">
      <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5 sm:px-5">
        <ShieldCheck class="size-4 text-violet-600" /><h2 class="text-sm font-bold text-slate-800">اطلاعات حساب</h2>
      </div>
      <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
        <div><label for="name" class="mb-1.5 block text-xs font-semibold text-slate-600">نام <span class="text-rose-500">*</span></label><input id="name" v-model="form.name" class="app-field w-full" :disabled="!canEditUser" autocomplete="given-name" /><p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p></div>
        <div><label for="last_name" class="mb-1.5 block text-xs font-semibold text-slate-600">نام خانوادگی</label><input id="last_name" v-model="form.last_name" class="app-field w-full" :disabled="!canEditUser" autocomplete="family-name" /><p v-if="form.errors.last_name" class="mt-1 text-xs text-rose-600">{{ form.errors.last_name }}</p></div>
        <div><label for="email" class="mb-1.5 block text-xs font-semibold text-slate-600">ایمیل <span class="text-rose-500">*</span></label><input id="email" v-model="form.email" type="email" dir="ltr" class="app-field w-full text-left" :disabled="!canEditUser" autocomplete="email" /><p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p></div>
        <div><label for="employee_code_prefix" class="mb-1.5 block text-xs font-semibold text-slate-600">کد پرسنلی</label><div class="flex items-center gap-2" dir="ltr"><input id="employee_code_prefix" v-model="form.employee_code_prefix" maxlength="8" class="app-field w-24 shrink-0 text-left uppercase" :disabled="!canEditUser" autocomplete="off" /><span class="text-sm font-bold text-slate-400">-</span><div class="relative min-w-0 flex-1"><input :value="employeeCodeNumber" readonly class="app-field w-full bg-slate-100/80 pr-10 text-left text-slate-500" dir="ltr" /><BadgeCheck class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-violet-500" /></div></div><p v-if="form.errors.employee_code_prefix" class="mt-1 text-xs text-rose-600">{{ form.errors.employee_code_prefix }}</p><input v-if="form.employee_code_token" v-model="form.employee_code_token" type="hidden" /></div>
        <div><label for="phone" class="mb-1.5 block text-xs font-semibold text-slate-600">شماره موبایل</label><input id="phone" v-model="form.phone" type="tel" dir="ltr" class="app-field w-full text-left" :disabled="!canEditUser" autocomplete="tel" /><p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p></div>
        <div><label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">وضعیت حساب</label><select id="status" v-model="form.status" class="app-field w-full" :disabled="!canEditUser || !canActivate"><option value="active">فعال</option><option value="inactive">غیرفعال</option></select><p v-if="!canActivate" class="mt-1 text-[11px] text-slate-400">برای تغییر وضعیت، مجوز فعال/غیرفعال‌سازی لازم است.</p><p v-if="form.errors.status" class="mt-1 text-xs text-rose-600">{{ form.errors.status }}</p></div>
      </div>

      <div class="border-t border-slate-100">
        <div class="flex items-center gap-2 px-4 py-3.5 sm:px-5"><KeyRound class="size-4 text-violet-600" /><h2 class="text-sm font-bold text-slate-800">نقش‌های کاربر</h2><span class="mr-auto rounded-full bg-violet-50 px-2 py-1 text-[10px] font-semibold text-violet-700">چند انتخابی</span></div>
        <div class="px-4 pb-4 sm:px-5 sm:pb-5">
          <div v-if="canManageRoles">
            <p class="mb-3 text-xs leading-6 text-slate-500">دسترسی و مسئولیت‌های کاربر را با یک یا چند نقش تعیین کنید؛ انتخاب مدیر مستقیم یا نوع حساب ثابت در این فرم وجود ندارد.</p>
            <div v-if="roles.length" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
              <label v-for="role in roles" :key="role.id" class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-slate-200 p-3 transition hover:border-violet-300 hover:bg-violet-50/40" :class="form.role_ids.includes(role.id) ? 'border-violet-300 bg-violet-50/60' : ''">
                <input v-model="form.role_ids" type="checkbox" :value="role.id" class="mt-0.5 size-4 accent-violet-700" />
                <span class="min-w-0"><span class="block text-xs font-bold text-slate-800">{{ role.name }}</span><span class="mt-1 block truncate text-[10px] text-slate-400" dir="ltr">{{ role.slug }}</span></span>
              </label>
            </div>
            <div v-else class="rounded-xl border border-dashed border-slate-200 px-4 py-5 text-center text-xs text-slate-500">هنوز نقشی در بخش مدیریت نقش‌ها تعریف نشده است.</div>
            <p v-if="form.errors.role_ids || form.errors['role_ids.0']" class="mt-2 text-xs text-rose-600">{{ form.errors.role_ids || form.errors['role_ids.0'] }}</p>
          </div>
          <div v-else class="rounded-xl bg-slate-50 px-3 py-3 text-xs leading-6 text-slate-500">برای تعیین یا تغییر نقش‌های کاربر، مجوز «مدیریت نقش‌های کاربران» لازم است. نقش‌های فعلی کاربر حفظ می‌شوند.</div>
        </div>
      </div>

      <div v-if="canManageDirectPermissions" class="border-t border-slate-100">
        <details class="group">
          <summary class="flex cursor-pointer list-none items-center gap-2 px-4 py-3.5 sm:px-5">
            <ShieldCheck class="size-4 text-violet-600" /><h2 class="text-sm font-bold text-slate-800">مجوزهای مستقیم</h2><span class="mr-auto rounded-full bg-slate-100 px-2 py-1 text-[10px] text-slate-500">{{ form.permission_ids.length.toLocaleString('fa-IR') }} مجوز</span>
          </summary>
          <div class="space-y-3 px-4 pb-4 sm:px-5 sm:pb-5">
            <section v-for="(modulePermissions, module) in groupedPermissions" :key="module" class="rounded-xl border border-slate-100 p-3">
              <h3 class="mb-2 text-xs font-bold text-slate-700">{{ permissionModuleNames[module] || module }}</h3>
              <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <label v-for="permission in modulePermissions" :key="permission.id" class="flex items-start gap-2 text-xs text-slate-600"><input v-model="form.permission_ids" type="checkbox" :value="permission.id" class="mt-0.5 size-3.5 accent-violet-700" /><span class="min-w-0"><span class="block">{{ permission.name }}</span><span class="mt-0.5 block truncate text-[10px] text-slate-400" dir="ltr">{{ permission.slug }}</span></span></label>
              </div>
            </section>
            <p v-if="form.errors.permission_ids || form.errors['permission_ids.0']" class="text-xs text-rose-600">{{ form.errors.permission_ids || form.errors['permission_ids.0'] }}</p>
          </div>
        </details>
      </div>

      <div v-if="canEditUser && (!isEdit || canResetPassword)" class="border-t border-slate-100">
        <div class="flex items-center gap-2 px-4 py-3.5 sm:px-5"><KeyRound class="size-4 text-violet-600" /><h2 class="text-sm font-bold text-slate-800">رمز عبور</h2></div>
        <div class="grid gap-4 px-4 pb-5 sm:grid-cols-2 sm:px-5">
          <div><div class="mb-1.5 flex items-center justify-between"><label for="password" class="text-xs font-semibold text-slate-600">رمز عبور {{ isEdit ? '(اختیاری برای تغییر)' : '*' }}</label><button type="button" class="inline-flex items-center gap-1 text-xs text-violet-700" @click="showPassword = !showPassword"><component :is="showPassword ? EyeOff : Eye" class="size-3.5" /> {{ showPassword ? 'پنهان' : 'نمایش' }}</button></div><input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" dir="ltr" class="app-field w-full text-left" autocomplete="new-password" /><p class="mt-1 text-[11px] text-slate-400">حداقل ۸ کاراکتر</p><p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p></div>
          <div><label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-600">تکرار رمز عبور</label><input id="password_confirmation" v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" dir="ltr" class="app-field w-full text-left" autocomplete="new-password" /><p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-rose-600">{{ form.errors.password_confirmation }}</p></div>
        </div>
      </div>
      <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 sm:flex-row sm:justify-end sm:px-5">
        <Link href="/users" class="app-button-secondary justify-center">انصراف</Link>
        <button type="submit" class="app-button-primary justify-center" :disabled="form.processing"><Save class="size-4" /> {{ form.processing ? 'در حال ذخیره…' : (isEdit && !canEditUser ? 'ذخیره دسترسی‌ها' : (isEdit ? 'ذخیره تغییرات' : 'ایجاد کاربر')) }}</button>
      </div>
    </form>
  </AppLayout>
</template>
