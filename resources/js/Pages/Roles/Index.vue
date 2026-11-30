<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, nextTick, ref, watch } from 'vue'
import { ShieldCheck, Plus, Pencil, Trash2, Save, X, UsersRound, KeyRound, Copy, GitBranch, Building2, LockKeyhole } from 'lucide-vue-next'

type Permission = { id: string; name: string; slug: string; module: string; description: string | null; admin_description?: string | null }
type Agency = { id: string; name: string; code: string }
type Role = { id: string; name: string; slug: string; description: string | null; is_system: boolean; scope: string; scope_key: string; agency_id: string | null; parent_id: string | null; parent: { id: string; name: string } | null; users_count: number; direct_permission_ids: string[]; denied_permission_ids: string[]; effective_permission_ids: string[]; permissions: Permission[]; denied_permissions: Permission[] }
const props = defineProps<{ roles: Role[]; permissions: Permission[]; agencies: Agency[]; canCreate: boolean; canEdit: boolean; canDelete: boolean; canManagePermissions: boolean; canEditSystemRoles: boolean; isSystemAdmin: boolean; actorAgencyId: string | null }>()
const editingId = ref<string | null>(null)
const showForm = ref(false)
const initialScope = props.actorAgencyId ? 'agency' : 'company'
const roleForm = useForm({ name: '', slug: '', description: '', scope: initialScope, agency_id: props.actorAgencyId ?? '', parent_id: '', clone_from_id: '', permission_ids: [] as string[], denied_permission_ids: [] as string[] })
const moduleNames: Record<string, string> = { users: 'کاربران', roles: 'نقش‌ها', permissions: 'مجوزها', tasks: 'تسک‌ها', agencies: 'نمایندگی‌ها', units: 'واحدها', hierarchy: 'سلسله‌مراتب', dashboard: 'داشبورد', profile: 'پروفایل', audit: 'ممیزی', login_history: 'تاریخچه ورود', products: 'محصولات', customers: 'مشتریان', quotations: 'پیش‌فاکتورها', orders: 'سفارشات', invoices: 'فاکتورها', inventory: 'موجودی', warehouses: 'انبارها', finance: 'مالی', marketing: 'بازاریابی', opportunities: 'فرصت‌ها', activities: 'فعالیت‌ها', documents: 'اسناد', notifications: 'اعلان‌ها' }
const groupedPermissions = computed(() => props.permissions.reduce<Record<string, Permission[]>>((groups, permission) => { (groups[permission.module] ??= []).push(permission); return groups }, {}))
const scopeLabel = (role: Role) => role.scope === 'company' ? 'شرکت اصلی' : role.scope === 'agency_template' ? 'قالب نمایندگی' : (props.agencies.find(a => a.id === role.agency_id)?.name || 'نمایندگی')
const scopeKeyForForm = computed(() => roleForm.scope === 'agency' ? 'agency:' + roleForm.agency_id : roleForm.scope === 'agency_template' ? 'agency-template' : 'company')
const eligibleParents = computed(() => props.roles.filter(r => r.scope_key === scopeKeyForForm.value && r.id !== editingId.value))
const eligibleSources = computed(() => props.roles.filter(r => (roleForm.scope === 'agency' ? (r.scope_key === scopeKeyForForm.value || r.scope === 'agency_template') : r.scope_key === scopeKeyForForm.value) && r.id !== editingId.value))
const parentRole = computed(() => props.roles.find(r => r.id === roleForm.parent_id) ?? null)
const effectivePermissionIds = computed(() => {
  const parentIds = parentRole.value?.effective_permission_ids ?? []
  return [...new Set([...parentIds, ...roleForm.permission_ids])].filter(id => !roleForm.denied_permission_ids.includes(id))
})
const isPermissionChecked = (id: string) => effectivePermissionIds.value.includes(id)
const togglePermission = (id: string, checked: boolean) => {
  const inherited = parentRole.value?.effective_permission_ids.includes(id) ?? false
  roleForm.permission_ids = roleForm.permission_ids.filter(x => x !== id)
  roleForm.denied_permission_ids = roleForm.denied_permission_ids.filter(x => x !== id)
  if (inherited) {
    if (!checked) roleForm.denied_permission_ids.push(id)
  } else if (checked) roleForm.permission_ids.push(id)
}
const resetForm = () => { roleForm.reset(); roleForm.clearErrors(); roleForm.scope = initialScope; roleForm.agency_id = props.actorAgencyId ?? ''; roleForm.permission_ids = []; roleForm.denied_permission_ids = [] }
const openCreate = () => { editingId.value = null; resetForm(); showForm.value = true }
const openEdit = (role: Role) => {
  editingId.value = role.id; roleForm.clearErrors()
  roleForm.name = role.name; roleForm.slug = role.slug; roleForm.description = role.description ?? ''
  roleForm.scope = role.scope; roleForm.agency_id = role.agency_id ?? ''; roleForm.parent_id = role.parent_id ?? ''
  roleForm.clone_from_id = ''; roleForm.permission_ids = [...role.direct_permission_ids]; roleForm.denied_permission_ids = [...role.denied_permission_ids]
  showForm.value = true
}
watch(() => roleForm.clone_from_id, id => {
  if (!id) return
  const source = props.roles.find(r => r.id === id)
  if (!source) return
  roleForm.permission_ids = [...source.effective_permission_ids]
  roleForm.denied_permission_ids = []
  roleForm.description = source.description ?? ''
})
watch(() => roleForm.parent_id, () => {
  const inherited = parentRole.value?.effective_permission_ids ?? []
  roleForm.denied_permission_ids = roleForm.denied_permission_ids.filter(id => inherited.includes(id))
})
watch(() => roleForm.scope, scope => {
  if (scope !== 'agency') roleForm.agency_id = ''
  else if (!roleForm.agency_id && props.actorAgencyId) roleForm.agency_id = props.actorAgencyId
  roleForm.parent_id = ''
  roleForm.clone_from_id = ''
})
watch(() => roleForm.agency_id, () => { if (roleForm.scope === 'agency') { roleForm.parent_id = ''; roleForm.clone_from_id = '' } })
const submit = () => {
  if (editingId.value) roleForm.put('/roles/' + editingId.value, { preserveScroll: true, onSuccess: () => { showForm.value = false } })
  else roleForm.post('/roles', { preserveScroll: true, onSuccess: () => { showForm.value = false } })
}
const openClone = (role: Role) => { openCreate(); roleForm.scope = role.scope === 'agency_template' ? 'agency' : role.scope; roleForm.agency_id = role.agency_id ?? (props.actorAgencyId ?? ''); nextTick(() => { roleForm.clone_from_id = role.id }) }
const removeRole = (role: Role) => {
  if (role.is_system || role.scope === 'agency_template') return
  if (window.confirm('نقش «' + role.name + '» حذف شود؟')) router.delete('/roles/' + role.id, { preserveScroll: true })
}
</script>
<template>
  <Head title="مدیریت نقش‌ها" />
  <AppLayout>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div class="min-w-0"><div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-500"><span class="flex size-7 items-center justify-center rounded-lg bg-violet-100 text-violet-800"><ShieldCheck class="size-4" /></span>مدیریت دسترسی‌ها</div><h1 class="text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">نقش‌ها و ارث‌بری</h1><p class="mt-1.5 text-sm text-slate-500">نقش والد بسازید، مجوزها را ارث بدهید یا در زیرنقش استثنا کنید.</p></div><button v-if="canCreate" class="app-button-primary" @click="openCreate"><Plus class="size-4" /> تعریف نقش</button></div>
    <section v-if="showForm" class="app-surface mb-5 overflow-hidden">
      <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5 sm:px-5"><h2 class="text-sm font-bold text-slate-800">{{ editingId ? 'ویرایش نقش' : 'ایجاد نقش' }}</h2><button class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100" aria-label="بستن فرم" @click="showForm = false"><X class="size-4" /></button></div>
      <form novalidate @submit.prevent="submit">
        <div class="grid gap-4 p-4 sm:grid-cols-2 sm:p-5">
          <div><label for="role-name" class="mb-1.5 block text-xs font-semibold text-slate-600">نام نقش *</label><input id="role-name" v-model="roleForm.name" class="app-field w-full" placeholder="مثلاً مدیر فروش" /><p v-if="roleForm.errors.name" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.name }}</p></div>
          <div><label for="role-slug" class="mb-1.5 block text-xs font-semibold text-slate-600">شناسه انگلیسی *</label><input id="role-slug" v-model="roleForm.slug" dir="ltr" class="app-field w-full text-left" placeholder="sales.manager" /><p v-if="roleForm.errors.slug" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.slug }}</p></div>
          <div v-if="isSystemAdmin && !editingId"><label class="mb-1.5 block text-xs font-semibold text-slate-600">محدوده نقش</label><select v-model="roleForm.scope" class="app-field w-full"><option value="company">شرکت اصلی</option><option value="agency">نمایندگی مشخص</option><option value="agency_template">قالب نقش نمایندگی</option></select></div>
          <div v-if="roleForm.scope === 'agency' && isSystemAdmin"><label class="mb-1.5 block text-xs font-semibold text-slate-600">نمایندگی *</label><select v-model="roleForm.agency_id" class="app-field w-full"><option value="">انتخاب نمایندگی</option><option v-for="agency in agencies" :key="agency.id" :value="agency.id">{{ agency.name }} ({{ agency.code }})</option></select><p v-if="roleForm.errors.agency_id" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.agency_id }}</p></div>
          <div v-if="roleForm.scope === 'agency' && !isSystemAdmin" class="flex items-end text-xs text-slate-500"><Building2 class="ml-2 size-4 text-violet-600" /> نقش فقط در نمایندگی خودتان ساخته می‌شود.</div>
          <div><label class="mb-1.5 block text-xs font-semibold text-slate-600">نقش والد (اختیاری)</label><select v-model="roleForm.parent_id" class="app-field w-full"><option value="">بدون والد</option><option v-for="role in eligibleParents" :key="role.id" :value="role.id">{{ role.name }}</option></select><p v-if="roleForm.errors.parent_id" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.parent_id }}</p></div>
          <div v-if="!editingId"><label class="mb-1.5 block text-xs font-semibold text-slate-600">کپی مجوزهای نقش</label><select v-model="roleForm.clone_from_id" class="app-field w-full"><option value="">بدون کپی</option><option v-for="role in eligibleSources" :key="role.id" :value="role.id">{{ role.name }} — {{ scopeLabel(role) }}</option></select><p v-if="roleForm.errors.clone_from_id" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.clone_from_id }}</p></div>
          <div class="sm:col-span-2"><label for="role-description" class="mb-1.5 block text-xs font-semibold text-slate-600">توضیحات</label><textarea id="role-description" v-model="roleForm.description" rows="2" class="app-field h-auto min-h-20 w-full py-3" placeholder="شرح مسئولیت این نقش…" /><p v-if="roleForm.errors.description" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.description }}</p></div>
        </div>
        <div class="border-t border-slate-100 px-4 py-4 sm:px-5"><div class="mb-3 flex items-center gap-2"><KeyRound class="size-4 text-violet-600" /><h3 class="text-xs font-bold text-slate-700">مجوزهای مؤثر این نقش</h3><span class="mr-auto text-[10px] text-slate-400">{{ effectivePermissionIds.length.toLocaleString('fa-IR') }} مجوز فعال</span></div>
          <p v-if="parentRole" class="mb-3 rounded-lg bg-violet-50 px-3 py-2 text-xs leading-5 text-violet-700">مجوزهای «{{ parentRole.name }}» به ارث می‌رسند. برای برداشتن یک مجوز ارثی، تیک آن را بردارید؛ به‌صورت استثنا ثبت می‌شود و سایر مجوزها حفظ می‌شوند.</p>
          <p v-if="!canManagePermissions" class="rounded-xl bg-slate-50 p-3 text-xs leading-6 text-slate-500">برای تغییر مجوزهای نقش، مجوز permissions.manage لازم است.</p>
          <div v-else class="space-y-3"><section v-for="(modulePermissions, module) in groupedPermissions" :key="module" class="rounded-xl border border-slate-100 p-3"><h4 class="mb-2 text-xs font-bold text-slate-700">{{ moduleNames[module] || module }}</h4><div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3"><label v-for="permission in modulePermissions" :key="permission.id" class="flex cursor-pointer items-start gap-2 rounded-lg p-1 text-xs text-slate-600 hover:bg-slate-50"><input :checked="isPermissionChecked(permission.id)" type="checkbox" class="mt-0.5 size-3.5 accent-violet-700" @change="togglePermission(permission.id, ($event.target as HTMLInputElement).checked)" /><span class="min-w-0"><span class="block">{{ permission.name }}<span v-if="parentRole?.effective_permission_ids.includes(permission.id)" class="mr-1 text-[9px] text-violet-600">ارثی</span></span><span class="mt-0.5 block break-all text-[10px] text-slate-400" dir="ltr">{{ permission.slug }}</span><span v-if="permission.description" class="mt-1 block text-[10px] leading-4 text-slate-400">{{ permission.description }}</span></span></label></div></section></div>
          <p v-if="roleForm.errors.permission_ids || roleForm.errors.denied_permission_ids" class="mt-2 text-xs text-rose-600">{{ roleForm.errors.permission_ids || roleForm.errors.denied_permission_ids }}</p>
        </div>
        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-4 py-3 sm:flex-row sm:justify-end sm:px-5"><button type="button" class="app-button-secondary justify-center" @click="showForm = false">انصراف</button><button type="submit" class="app-button-primary justify-center" :disabled="roleForm.processing"><Save class="size-4" /> {{ roleForm.processing ? 'در حال ذخیره…' : 'ذخیره نقش' }}</button></div>
      </form>
    </section>
    <div class="mb-3 flex items-center justify-between gap-3"><h2 class="text-sm font-bold text-slate-800">نقش‌ها و قالب‌های موجود</h2><span class="text-xs text-slate-500">{{ roles.length.toLocaleString('fa-IR') }} مورد</span></div>
    <div v-if="roles.length" class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3"><article v-for="role in roles" :key="role.id" class="app-surface min-w-0 p-4 transition hover:-translate-y-0.5 hover:shadow-md"><div class="flex items-start gap-3"><div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><ShieldCheck class="size-5" /></div><div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-1.5"><h3 class="text-sm font-extrabold text-slate-900">{{ role.name }}</h3><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] text-slate-500">{{ scopeLabel(role) }}</span><span v-if="role.is_system" class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">{{ role.scope === 'agency_template' ? 'قالب سیستمی' : 'سیستمی' }}</span></div><p class="mt-1 break-all text-[10px] text-slate-400" dir="ltr">{{ role.slug }}</p></div></div><p v-if="role.parent" class="mt-3 flex items-center gap-1.5 text-xs text-slate-500"><GitBranch class="size-3.5 text-violet-500" /> والد: {{ role.parent.name }}</p><p v-if="role.description" class="mt-2 line-clamp-2 text-xs leading-5 text-slate-500">{{ role.description }}</p><div class="mt-3 flex flex-wrap gap-1.5"><span v-for="permission in role.permissions.slice(0, 3)" :key="permission.id" class="rounded-md bg-slate-100 px-2 py-1 text-[10px] text-slate-600">{{ permission.name }}</span><span v-if="role.effective_permission_ids.length > 3" class="rounded-md bg-violet-50 px-2 py-1 text-[10px] text-violet-700">+{{ role.effective_permission_ids.length - 3 }} مجوز مؤثر</span><span v-if="role.denied_permission_ids.length" class="rounded-md bg-rose-50 px-2 py-1 text-[10px] text-rose-700">{{ role.denied_permission_ids.length }} استثنا</span></div><div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3"><span class="inline-flex items-center gap-1.5 text-[11px] text-slate-500"><UsersRound class="size-3.5" />{{ role.users_count.toLocaleString('fa-IR') }} کاربر</span><div class="flex gap-1.5"><button v-if="canCreate" type="button" class="app-button-secondary h-8 px-2.5 text-xs" @click="openClone(role)"><Copy class="size-3.5" /> کپی</button><button v-if="canEdit && role.scope !== 'agency_template' && (!role.is_system || canEditSystemRoles)" type="button" class="app-button-secondary h-8 px-2.5 text-xs" @click="openEdit(role)"><Pencil class="size-3.5" /> ویرایش</button><button v-if="canDelete && !role.is_system && role.scope !== 'agency_template'" type="button" class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600" aria-label="حذف نقش" @click="removeRole(role)"><Trash2 class="size-3.5" /></button></div></div></article></div>
    <div v-else class="app-surface flex flex-col items-center px-5 py-10 text-center"><LockKeyhole class="size-8 text-violet-500" /><h3 class="mt-3 text-sm font-bold text-slate-800">هنوز نقشی تعریف نشده</h3><p class="mt-1 text-xs text-slate-500">برای شروع، یک نقش سازمانی ایجاد کنید.</p><button v-if="canCreate" class="app-button-primary mt-4" @click="openCreate"><Plus class="size-4" /> تعریف اولین نقش</button></div>
  </AppLayout>
</template>
