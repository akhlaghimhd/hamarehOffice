<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { ArrowRight, Eye, EyeOff, Save, UserRound, ShieldCheck } from 'lucide-vue-next'
import { ref } from 'vue'

type UserData = {
  id: string; name: string; last_name: string | null; email: string; employee_code: string | null
  phone: string | null; user_type: string; status: string; manager_id: string | null
}
const props = defineProps<{ mode: 'create' | 'edit'; user: UserData | null; managers: { id: string; name: string }[]; canActivate: boolean; canManageType: boolean; canResetPassword: boolean }>()
const isEdit = props.mode === 'edit'
const showPassword = ref(false)
const form = useForm({
  name: props.user?.name ?? '',
  last_name: props.user?.last_name ?? '',
  email: props.user?.email ?? '',
  employee_code: props.user?.employee_code ?? '',
  phone: props.user?.phone ?? '',
  user_type: props.user?.user_type ?? 'employee',
  status: props.user?.status ?? 'active',
  manager_id: props.user?.manager_id ?? '',
  password: '',
  password_confirmation: '',
})
const submit = () => isEdit
  ? form.put(`/users/${props.user!.id}`, { preserveScroll: true })
  : form.post('/users', { preserveScroll: true })
const types = [
  { value: 'admin', label: 'مدیر ارشد' },
  { value: 'agency_admin', label: 'مدیر نمایندگی' },
  { value: 'unit_manager', label: 'مدیر واحد' },
  { value: 'employee', label: 'کارمند' },
]
</script>

<template>
  <Head :title="isEdit ? 'ویرایش کاربر' : 'ایجاد کاربر'" />
  <AppLayout>
    <div class="mb-5 flex items-center justify-between gap-3">
      <div>
        <Link href="/users" class="mb-2 inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-violet-700"><ArrowRight class="size-3.5" /> بازگشت به فهرست کاربران</Link>
        <h1 class="text-2xl font-extrabold text-slate-950">{{ isEdit ? 'ویرایش کاربر' : 'ایجاد کاربر جدید' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ isEdit ? 'اطلاعات و وضعیت حساب را به‌روزرسانی کنید.' : 'اطلاعات پایه عضو جدید را وارد کنید.' }}</p>
      </div>
      <div class="hidden size-12 items-center justify-center rounded-2xl bg-violet-50 text-violet-700 sm:flex"><UserRound class="size-6" /></div>
    </div>

    <form class="app-surface overflow-hidden" @submit.prevent="submit">
      <div class="flex items-center gap-2 border-b border-slate-100 px-4 py-3.5 sm:px-5">
        <ShieldCheck class="size-4 text-violet-600" /><h2 class="text-sm font-bold text-slate-800">اطلاعات حساب</h2>
      </div>
      <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
        <div><label for="name" class="mb-1.5 block text-xs font-semibold text-slate-600">نام <span class="text-rose-500">*</span></label><input id="name" v-model="form.name" class="app-field w-full" autocomplete="given-name" /><p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p></div>
        <div><label for="last_name" class="mb-1.5 block text-xs font-semibold text-slate-600">نام خانوادگی</label><input id="last_name" v-model="form.last_name" class="app-field w-full" autocomplete="family-name" /><p v-if="form.errors.last_name" class="mt-1 text-xs text-rose-600">{{ form.errors.last_name }}</p></div>
        <div><label for="email" class="mb-1.5 block text-xs font-semibold text-slate-600">ایمیل <span class="text-rose-500">*</span></label><input id="email" v-model="form.email" type="email" dir="ltr" class="app-field w-full text-left" autocomplete="email" /><p v-if="form.errors.email" class="mt-1 text-xs text-rose-600">{{ form.errors.email }}</p></div>
        <div><label for="employee_code" class="mb-1.5 block text-xs font-semibold text-slate-600">کد پرسنلی</label><input id="employee_code" v-model="form.employee_code" class="app-field w-full" /><p v-if="form.errors.employee_code" class="mt-1 text-xs text-rose-600">{{ form.errors.employee_code }}</p></div>
        <div><label for="phone" class="mb-1.5 block text-xs font-semibold text-slate-600">شماره موبایل</label><input id="phone" v-model="form.phone" type="tel" dir="ltr" class="app-field w-full text-left" autocomplete="tel" /><p v-if="form.errors.phone" class="mt-1 text-xs text-rose-600">{{ form.errors.phone }}</p></div>
        <div><label for="user_type" class="mb-1.5 block text-xs font-semibold text-slate-600">نوع حساب</label><select v-if="canManageType" id="user_type" v-model="form.user_type" class="app-field w-full"><option v-for="type in types" :key="type.value" :value="type.value">{{ type.label }}</option></select><div v-else class="app-field flex w-full items-center">{{ types.find(type => type.value === form.user_type)?.label ?? form.user_type }}</div><p v-if="form.errors.user_type" class="mt-1 text-xs text-rose-600">{{ form.errors.user_type }}</p></div>
        <div><label for="manager_id" class="mb-1.5 block text-xs font-semibold text-slate-600">مدیر مستقیم</label><select id="manager_id" v-model="form.manager_id" class="app-field w-full"><option value="">بدون مدیر مستقیم</option><option v-for="manager in managers" :key="manager.id" :value="manager.id">{{ manager.name }}</option></select><p v-if="form.errors.manager_id" class="mt-1 text-xs text-rose-600">{{ form.errors.manager_id }}</p></div>
        <div><label for="status" class="mb-1.5 block text-xs font-semibold text-slate-600">وضعیت حساب</label><select id="status" v-model="form.status" class="app-field w-full" :disabled="!canActivate"><option value="active">فعال</option><option value="inactive">غیرفعال</option></select><p v-if="!canActivate" class="mt-1 text-[11px] text-slate-400">برای تغییر وضعیت، مجوز فعال/غیرفعال‌سازی لازم است.</p><p v-if="form.errors.status" class="mt-1 text-xs text-rose-600">{{ form.errors.status }}</p></div>
        <div v-if="!isEdit || canResetPassword" class="sm:col-span-2"><div class="mb-1.5 flex items-center justify-between"><label for="password" class="text-xs font-semibold text-slate-600">رمز عبور {{ isEdit ? '(برای تغییر، وارد کنید)' : '*' }}</label><button type="button" class="inline-flex items-center gap-1 text-xs text-violet-700" @click="showPassword = !showPassword"><component :is="showPassword ? EyeOff : Eye" class="size-3.5" /> {{ showPassword ? 'پنهان' : 'نمایش' }}</button></div><input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" dir="ltr" class="app-field w-full text-left" autocomplete="new-password" :required="!isEdit" /><p class="mt-1 text-[11px] text-slate-400">حداقل ۸ کاراکتر؛ در صورت واردکردن رمز، تأیید آن الزامی است.</p><p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p></div>
        <div v-if="!isEdit || canResetPassword" class="sm:col-span-2"><label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-600">تکرار رمز عبور</label><input id="password_confirmation" v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" dir="ltr" class="app-field w-full text-left" autocomplete="new-password" :required="!!form.password" /><p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-rose-600">{{ form.errors.password_confirmation }}</p></div>
      </div>
      <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 sm:flex-row sm:justify-end sm:px-5">
        <Link href="/users" class="app-button-secondary justify-center">انصراف</Link>
        <button type="submit" class="app-button-primary justify-center" :disabled="form.processing"><Save class="size-4" /> {{ form.processing ? 'در حال ذخیره…' : (isEdit ? 'ذخیره تغییرات' : 'ایجاد کاربر') }}</button>
      </div>
    </form>
  </AppLayout>
</template>
