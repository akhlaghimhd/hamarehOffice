<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { ref, computed } from 'vue'
import { ShieldCheck, Plus, Pencil, Trash2, Save, X, UsersRound, KeyRound, LockKeyhole } from 'lucide-vue-next'

type Permission = { id: string; name: string; slug: string; module: string; description: string | null }
type Role = { id: string; name: string; slug: string; description: string | null; is_system: boolean; users_count: number; permissions: Permission[] }
const props = defineProps<{ roles: Role[]; permissions: Permission[]; canCreate: boolean; canEdit: boolean; canDelete: boolean; canManagePermissions: boolean; canEditSystemRoles: boolean }>()
const editingId = ref<string | null>(null)
const showForm = ref(false)
const roleForm = useForm({ name: '', slug: '', description: '', permission_ids: [] as string[] })
const groupedPermissions = computed(() => props.permissions.reduce<Record<string, Permission[]>>((groups, permission) => {
  (groups[permission.module] ??= []).push(permission)
  return groups
}, {}))
const moduleNames: Record<string, string> = {
  users: 'کاربران', roles: 'نقش‌ها', permissions: 'مجوزها', tasks: 'تسک‌ها',
  agencies: 'نمایندگی‌ها', units: 'واحدها', dashboard: 'داشبورد', profile: 'پروفایل',
}
const openCreate = () => {
  editingId.value = null
  roleForm.reset()
  roleForm.clearErrors()
  showForm.value = true
}
const openEdit = (role: Role) => {
  editingId.value = role.id
  roleForm.clearErrors()
  roleForm.name = role.name
  roleForm.slug = role.slug
  roleForm.description = role.description ?? ''
  roleForm.permission_ids = role.permissions.map(permission => permission.id)
  showForm.value = true
}
const submit = () => {
  if (editingId.value) roleForm.put(`/roles/${editingId.value}`, { preserveScroll: true, onSuccess: () => { showForm.value = false } })
  else roleForm.post('/roles', { preserveScroll: true, onSuccess: () => { showForm.value = false } })
}
const removeRole = (role: Role) => {
  if (role.is_system) return
  if (window.confirm(`نقش «${role.name}» حذف شود؟ کاربران منتسب دیگر این نقش را نخواهند داشت.`)) router.delete(`/roles/${role.id}`, { preserveScroll: true })
}
</script>

<template>
  <Head title="مدیریت نقش‌ها و مجوزها" />
  <AppLayout>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="min-w-0">
        <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-500"><span class="flex size-7 items-center justify-center rounded-lg bg-violet-100 text-violet-800"><ShieldCheck class="size-4" /></span>مدیریت دسترسی‌ها</div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">نقش‌ها و مجوزها</h1>
        <p class="mt-1.5 text-sm text-slate-500">سطح دسترسی را با نقش‌ها تعریف کنید و به هر کاربر چند نقش بدهید.</p>
      </div>
      <button v-if="canCreate" class="app-button-primary" @click="openCreate"><Plus class="size-4" /> تعریف نقش</button>
    </div>

    <section v-if="showForm" class="app-surface mb-5 overflow-hidden">
      <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 sm:px-5"><h2 class="text-sm font-bold text-slate-800">{{ editingId ? 'ویرایش نقش' : 'نقش جدید' }}</h2><button class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="بستن فرم" @click="showForm = false"><X class="size-4" /></button></div>
      <form novalidate @submit.prevent="submit">
        <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
          <div><label for="role-name" class="mb-1.5 block text-xs font-semibold text-slate-600">نام نقش *</label><input id="role-name" v-model="roleForm.name" class="app-field w-full" placeholder="مثلاً مدیر فروش" /><p v-if="roleForm.errors.name" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.name }}</p></div>
          <div><label for="role-slug" class="mb-1.5 block text-xs font-semibold text-slate-600">شناسه انگلیسی *</label><input id="role-slug" v-model="roleForm.slug" dir="ltr" class="app-field w-full text-left" placeholder="sales.manager" /><p v-if="roleForm.errors.slug" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.slug }}</p></div>
          <div class="sm:col-span-2"><label for="role-description" class="mb-1.5 block text-xs font-semibold text-slate-600">توضیحات</label><textarea id="role-description" v-model="roleForm.description" rows="2" class="app-field h-auto min-h-20 w-full py-3" placeholder="شرح مسئولیت این نقش…" /><p v-if="roleForm.errors.description" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.description }}</p></div>
        </div>
        <div class="border-t border-slate-100 px-4 py-4 sm:px-5">
          <div class="mb-3 flex items-center gap-2"><KeyRound class="size-4 text-violet-600" /><h3 class="text-xs font-bold text-slate-700">مجوزهای این نقش</h3></div>
          <p v-if="!canManagePermissions" class="rounded-xl bg-slate-50 p-3 text-xs leading-6 text-slate-500">برای تغییر مجوزهای نقش، مجوز permissions.manage لازم است؛ مجوزهای موجود دست‌نخورده باقی می‌مانند.</p>
          <div v-else class="space-y-3">
            <section v-for="(modulePermissions, module) in groupedPermissions" :key="module" class="rounded-xl border border-slate-100 p-3">
              <h4 class="mb-2 text-xs font-bold text-slate-700">{{ moduleNames[module] || module }}</h4>
              <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <label v-for="permission in modulePermissions" :key="permission.id" class="flex items-start gap-2 text-xs text-slate-600"><input v-model="roleForm.permission_ids" type="checkbox" :value="permission.id" class="mt-0.5 size-3.5 accent-violet-700" /><span><span class="block">{{ permission.name }}</span><span class="mt-0.5 block text-[10px] text-slate-400" dir="ltr">{{ permission.slug }}</span></span></label>
              </div>
            </section>
          </div>
          <p v-if="roleForm.errors.permission_ids" class="mt-2 text-xs text-rose-600">{{ roleForm.errors.permission_ids }}</p>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 sm:flex-row sm:justify-end sm:px-5"><button type="button" class="app-button-secondary justify-center" @click="showForm = false">انصراف</button><button type="submit" class="app-button-primary justify-center" :disabled="roleForm.processing"><Save class="size-4" /> {{ roleForm.processing ? 'در حال ذخیره…' : 'ذخیره نقش' }}</button></div>
      </form>
    </section>

    <div class="mb-3 flex items-center justify-between gap-3"><h2 class="text-sm font-bold text-slate-800">نقش‌های تعریف‌شده</h2><span class="text-xs text-slate-500">{{ roles.length.toLocaleString('fa-IR') }} نقش</span></div>
    <div v-if="roles.length" class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3">
      <article v-for="role in roles" :key="role.id" class="app-surface min-w-0 p-4 transition hover:-translate-y-0.5 hover:shadow-md">
        <div class="flex items-start gap-3"><div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><ShieldCheck class="size-5" /></div><div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-1.5"><h3 class="text-sm font-extrabold text-slate-900">{{ role.name }}</h3><span v-if="role.is_system" class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">سیستمی</span></div><p class="mt-1 break-all text-[10px] text-slate-400" dir="ltr">{{ role.slug }}</p></div></div>
        <p v-if="role.description" class="mt-3 line-clamp-2 text-xs leading-5 text-slate-500">{{ role.description }}</p>
        <div class="mt-3 flex flex-wrap gap-1.5"><span v-for="permission in role.permissions.slice(0, 3)" :key="permission.id" class="rounded-md bg-slate-100 px-2 py-1 text-[10px] text-slate-600">{{ permission.name }}</span><span v-if="role.permissions.length > 3" class="rounded-md bg-violet-50 px-2 py-1 text-[10px] text-violet-700">+{{ role.permissions.length - 3 }} مجوز</span><span v-if="!role.permissions.length" class="text-[10px] text-slate-400">هنوز مجوزی ندارد</span></div>
        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3"><span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500"><UsersRound class="size-3.5" />{{ role.users_count.toLocaleString('fa-IR') }} کاربر</span><div class="flex gap-1.5"><button v-if="canEdit && (!role.is_system || canEditSystemRoles)" type="button" class="app-button-secondary h-8 px-2.5 text-xs" @click="openEdit(role)"><Pencil class="size-3.5" /> ویرایش</button><button v-if="canDelete && !role.is_system" type="button" class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600" aria-label="حذف نقش" @click="removeRole(role)"><Trash2 class="size-3.5" /></button></div></div>
      </article>
    </div>
    <div v-else class="app-surface flex flex-col items-center px-5 py-10 text-center"><LockKeyhole class="size-8 text-violet-500" /><h3 class="mt-3 text-sm font-bold text-slate-800">هنوز نقشی تعریف نشده</h3><p class="mt-1 text-xs text-slate-500">برای شروع، یک نقش سازمانی ایجاد کنید.</p><button v-if="canCreate" class="app-button-primary mt-4" @click="openCreate"><Plus class="size-4" /> تعریف اولین نقش</button></div>
  </AppLayout>
</template>
