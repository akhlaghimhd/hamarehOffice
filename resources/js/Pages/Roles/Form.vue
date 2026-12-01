<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, ref, watch } from 'vue'
import { ArrowRight, Save, Search, ChevronDown, ShieldCheck, KeyRound, LockKeyhole } from 'lucide-vue-next'

type Permission = { id: string; name: string; slug: string; module: string; description: string | null; admin_description?: string | null }
type Agency = { id: string; name: string; code: string }
type Role = {
  id: string; name: string; slug: string; description: string | null; is_system: boolean
  scope: string; scope_key: string; agency_id: string | null; parent_id: string | null
  parent: { id: string; name: string } | null; users_count: number
  direct_permission_ids: string[]; denied_permission_ids: string[]; effective_permission_ids: string[]
  permission_scopes: Record<string, string>; effective_permission_scopes: Record<string, string>
}
const props = defineProps<{
  role: Role | null; roles: Role[]; permissions: Permission[]; agencies: Agency[]; restrictedPermissionIds: string[]
  canEdit: boolean; canManagePermissions: boolean; canEditSystemRoles: boolean
  isSystemAdmin: boolean; canChooseAgencyScope: boolean; actorAgencyId: string | null
}>()
const isCreate = !props.role
const canEditDetails = isCreate || (props.canEdit && (!props.role?.is_system || props.canEditSystemRoles))
const initialScope = props.role?.scope ?? (props.actorAgencyId ? 'agency' : 'company')
const form = useForm({
  name: props.role?.name ?? '',
  slug: props.role?.slug ?? '',
  description: props.role?.description ?? '',
  scope: initialScope,
  agency_id: props.role?.agency_id ?? props.actorAgencyId ?? '',
  parent_id: props.role?.parent_id ?? '',
  permission_ids: [...(props.role?.direct_permission_ids ?? [])],
  permission_scopes: { ...(props.role?.permission_scopes ?? {}) },
  denied_permission_ids: [...(props.role?.denied_permission_ids ?? [])],
})
const slugTouched = ref(Boolean(props.role?.slug))
const permissionSearch = ref('')
const expandedModules = ref<Set<string>>(new Set())
const parentSearch = ref(props.role?.parent?.name ?? '')
const parentOpen = ref(false)
const permissionSaving = ref(false)
const permissionError = ref('')
const permissionSuccess = ref('')
const moduleLabels: Record<string, string> = {
  users: 'کاربران', roles: 'نقش‌ها', permissions: 'مجوزها', audit: 'گزارش رویدادها',
  login_history: 'تاریخچه ورود', agencies: 'نمایندگی‌ها', units: 'واحدهای سازمانی',
  hierarchy: 'ساختار سازمانی', tasks: 'تسک‌ها', products: 'محصولات', customers: 'مشتریان',
  quotations: 'پیش‌فاکتورها', orders: 'سفارشات', invoices: 'فاکتورها', inventory: 'موجودی',
  warehouses: 'انبارها', production: 'تولید', procurement: 'خرید', quality: 'کنترل کیفیت',
  finance: 'مالی', opportunities: 'فرصت‌های فروش', activities: 'فعالیت‌ها',
  marketing: 'بازاریابی', documents: 'اسناد', dashboard: 'داشبورد',
  profile: 'پروفایل', notifications: 'اعلان‌ها',
}
const moduleOrder = Object.keys(moduleLabels)
const restrictedAgencyPermissionSlugs = new Set([
  'permissions.manage',
  'users.view_all',
  'users.manage_permissions',
  'agencies.view',
  'agencies.create',
  'agencies.edit',
  'agencies.delete',
  'audit.view',
  'login_history.view',
  'hierarchy.manage',
])
const isAgencyScope = computed(() => form.scope === 'agency')
const isRestrictedForAgency = (permission: Permission) => isAgencyScope.value && restrictedAgencyPermissionSlugs.has(permission.slug)
const scopeKey = computed(() => form.scope === 'agency' ? 'agency:' + form.agency_id : 'company')
const restrictedPermissionIds = computed(() => props.restrictedPermissionIds)
const eligibleParents = computed(() => props.roles.filter(role =>
  role.scope_key === scopeKey.value
  && role.id !== props.role?.id
  && (!isAgencyScope.value || !role.effective_permission_ids.some(id => restrictedPermissionIds.value.includes(id)))
))
const parentRole = computed(() => eligibleParents.value.find(role => role.id === form.parent_id) ?? null)
const filteredParents = computed(() => {
  const q = parentSearch.value.trim().toLocaleLowerCase()
  return eligibleParents.value.filter(role => !q || [role.name, role.slug].some(value => value.toLocaleLowerCase().includes(q))).slice(0, 30)
})
const effectiveIds = computed(() => {
  const inherited = parentRole.value?.effective_permission_ids ?? []
  return [...new Set([...inherited, ...form.permission_ids])].filter(id => !form.denied_permission_ids.includes(id))
})
const isInherited = (id: string) => parentRole.value?.effective_permission_ids.includes(id) ?? false
const isChecked = (id: string) => effectiveIds.value.includes(id)
const scopeLabels: Record<string, string> = {
  self: 'خود کاربر', unit: 'واحد کاری', agency: 'نمایندگی', company: 'شرکت', system: 'کل سامانه',
}
const availablePermissionScopes = computed(() => form.scope === 'agency'
  ? ['self', 'unit', 'agency']
  : ['self', 'unit', 'company'])
const defaultPermissionScope = () => form.scope === 'agency' ? 'agency' : 'company'
const permissionScopeLabel = (scope?: string) => scope ? (scopeLabels[scope] ?? scope) : 'نامشخص'
const togglePermission = (id: string, checked: boolean) => {
  const inherited = isInherited(id)
  if (!checked) {
    form.permission_ids = form.permission_ids.filter(value => value !== id)
    delete form.permission_scopes[id]
    form.denied_permission_ids = form.denied_permission_ids.filter(value => value !== id)
    if (inherited) form.denied_permission_ids.push(id)
    return
  }

  form.denied_permission_ids = form.denied_permission_ids.filter(value => value !== id)
  if (!inherited) {
    if (!form.permission_ids.includes(id)) form.permission_ids.push(id)
    form.permission_scopes[id] ??= defaultPermissionScope()
  }
}
const groupedPermissions = computed(() => {
  const q = permissionSearch.value.trim().toLocaleLowerCase()
  const groups: Record<string, Permission[]> = {}
  for (const permission of props.permissions) {
    if (isRestrictedForAgency(permission)) continue
    if (q && ![permission.name, permission.slug, permission.description ?? ''].some(value => value.toLocaleLowerCase().includes(q))) continue
    ;(groups[permission.module] ??= []).push(permission)
  }
  return Object.entries(groups).sort(([a], [b]) => {
    const ai = moduleOrder.indexOf(a), bi = moduleOrder.indexOf(b)
    if (ai < 0 && bi < 0) return a.localeCompare(b, 'fa')
    if (ai < 0) return 1
    if (bi < 0) return -1
    return ai - bi
  })
})
const expanded = (module: string) => permissionSearch.value.trim().length > 0 || expandedModules.value.has(module)
const toggleExpanded = (module: string) => {
  const next = new Set(expandedModules.value)
  next.has(module) ? next.delete(module) : next.add(module)
  expandedModules.value = next
}
const groupState = (items: Permission[]) => {
  const active = items.filter(item => isChecked(item.id)).length
  return { active, all: active === items.length && items.length > 0 }
}
const toggleGroup = (items: Permission[], checked: boolean) => items.forEach(item => togglePermission(item.id, checked))
const onPermissionChange = (id: string, event: Event) => togglePermission(id, (event.target as HTMLInputElement).checked)
const onGroupChange = (items: Permission[], event: Event) => toggleGroup(items, (event.target as HTMLInputElement).checked)
const autoSlug = (value: string) => {
  const map: Record<string, string> = {
    'ا':'a','آ':'a','أ':'a','إ':'e','ب':'b','پ':'p','ت':'t','ث':'s','ج':'j','چ':'ch',
    'ح':'h','خ':'kh','د':'d','ذ':'z','ر':'r','ز':'z','ژ':'zh','س':'s','ش':'sh','ص':'s',
    'ض':'z','ط':'t','ظ':'z','ع':'a','غ':'gh','ف':'f','ق':'q','ک':'k','ك':'k','گ':'g',
    'ل':'l','م':'m','ن':'n','و':'v','ه':'h','ۀ':'h','ی':'y','ي':'y','ئ':'y'
  }
  return value.toLocaleLowerCase().split('').map(char => map[char] ?? char)
    .join('').replace(/[^a-z0-9]+/g, '.').replace(/^\.+|\.+$/g, '').slice(0, 120)
}
watch(() => form.name, name => {
  if (isCreate && !slugTouched.value) form.slug = autoSlug(name)
})
watch(() => form.scope, scope => {
  if (scope !== 'agency') form.agency_id = ''
  const allowedScopes = availablePermissionScopes.value
  for (const id of form.permission_ids) if (!allowedScopes.includes(form.permission_scopes[id])) form.permission_scopes[id] = defaultPermissionScope()
  else if (!form.agency_id && props.actorAgencyId) form.agency_id = props.actorAgencyId
  form.parent_id = ''
  parentSearch.value = ''
})
watch(() => form.agency_id, () => {
  if (form.scope === 'agency') { form.parent_id = ''; parentSearch.value = '' }
})
watch(() => form.parent_id, () => {
  const inherited = parentRole.value?.effective_permission_ids ?? []
  form.denied_permission_ids = form.denied_permission_ids.filter(id => inherited.includes(id))
})
const chooseParent = (role: Role | null) => {
  form.parent_id = role?.id ?? ''
  parentSearch.value = role?.name ?? ''
  parentOpen.value = false
}
const submit = () => {
  form.clearErrors()
  permissionError.value = ''
  if (!form.slug.trim()) form.slug = autoSlug(form.name)
  if (props.role && !canEditDetails && props.canManagePermissions) {
    permissionSaving.value = true
    router.put('/roles/' + props.role.id + '/permissions', {
      permission_ids: form.permission_ids,
      permission_scopes: form.permission_scopes,
      denied_permission_ids: form.denied_permission_ids,
    }, {
      onSuccess: () => { permissionSuccess.value = 'مجوزها ذخیره شدند.' },
      onError: errors => { permissionError.value = Object.values(errors).join(' ') || 'ذخیره مجوزها انجام نشد.' },
      onFinish: () => { permissionSaving.value = false },
    })
    return
  }
  const options = { preserveScroll: true }
  if (props.role) form.put('/roles/' + props.role.id, options)
  else form.post('/roles', options)
}
const scopeLabel = (role: Role) => role.scope === 'company' ? 'شرکت' : (props.agencies.find(a => a.id === role.agency_id)?.name || 'نمایندگی')
</script>

<template>
  <Head :title="isCreate ? 'ایجاد نقش' : 'ویرایش نقش'" />
  <AppLayout>
    <div dir="rtl" class="mx-auto max-w-5xl space-y-5">
      <Link href="/roles" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-violet-700"><ArrowRight class="size-4" /> بازگشت به فهرست نقش‌ها</Link>
      <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <div class="mb-1 flex items-center gap-2 text-sm font-medium text-violet-700"><ShieldCheck class="size-4" /> مدیریت دسترسی‌ها</div>
          <h1 class="text-2xl font-extrabold text-slate-950">{{ isCreate ? 'ایجاد نقش جدید' : 'ویرایش نقش' }}</h1>
          <p class="mt-1 text-sm text-slate-500">{{ isCreate ? 'اطلاعات نقش و دسترسی‌های موردنیاز آن را مشخص کنید.' : 'تغییرات نقش و مجوزهای آن را یک‌جا ذخیره کنید.' }}</p>
        </div>
        <span v-if="role?.is_system" class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600">نقش سیستمی</span>
      </header>

      <form class="space-y-5" @submit.prevent="submit">
        <section class="app-surface relative z-20 space-y-4 overflow-visible p-5">
          <div class="flex items-center gap-2 border-b border-slate-100 pb-3"><h2 class="font-bold text-slate-900">اطلاعات نقش</h2></div>
          <div class="grid gap-4 md:grid-cols-2">
            <div>
              <label for="role-name" class="mb-1.5 block text-sm font-semibold text-slate-700">نام نقش <span class="text-rose-500">*</span></label>
              <input id="role-name" v-model="form.name" class="app-field w-full" :disabled="!canEditDetails" placeholder="مثلاً کارشناس بازاریابی" />
              <p v-if="form.errors.name" class="mt-1 text-xs text-rose-600">{{ form.errors.name }}</p>
            </div>
            <div>
              <label for="role-slug" class="mb-1.5 block text-sm font-semibold text-slate-700">شناسه فنی <span class="text-rose-500">*</span></label>
              <input id="role-slug" v-model="form.slug" dir="ltr" class="app-field w-full text-left" :disabled="!canEditDetails" placeholder="marketing.specialist" @input="slugTouched = true" />
              <p v-if="form.errors.slug" class="mt-1 text-xs text-rose-600">{{ form.errors.slug }}</p>
              <p class="mt-1 text-[11px] text-slate-400">برای تشخیص و استفاده فنی؛ حروف انگلیسی کوچک و نقطه.</p>
            </div>

            <div>
              <label for="role-scope" class="mb-1.5 block text-sm font-semibold text-slate-700">محدوده نقش</label>
              <select v-if="isCreate && (isSystemAdmin || canChooseAgencyScope)" id="role-scope" v-model="form.scope" class="app-field w-full">
                <option value="company">شرکت</option>
                <option value="agency">نمایندگی مشخص</option>
              </select>
              <div v-else class="app-field flex w-full items-center bg-slate-50 text-slate-700">
                {{ form.scope === 'company' ? 'شرکت' : 'نمایندگی مشخص' }}
              </div>
              <p class="mt-1 text-[11px] leading-5 text-slate-500">
                {{ form.scope === 'company' ? 'برای کاربران شرکت اصلی.' : 'فقط برای کاربران همان نمایندگی.' }}
              </p>
            </div>

            <div class="relative z-30">
              <label class="mb-1.5 block text-sm font-semibold text-slate-700">نقش والد (اختیاری)</label>
              <button type="button" class="app-field flex w-full items-center justify-between gap-3 text-right" :disabled="!canEditDetails" @click="parentOpen = !parentOpen">
                <span class="truncate">{{ parentRole?.name ?? 'بدون والد' }}<span v-if="parentRole" class="mr-2 text-xs text-slate-400">· {{ scopeLabel(parentRole) }}</span></span><ChevronDown class="size-4 shrink-0 text-slate-400" />
              </button>
              <div v-if="parentOpen" class="absolute right-0 top-full z-[100] mt-1 w-full rounded-xl border border-slate-200 bg-white p-2 shadow-2xl">
                <div class="relative"><Search class="absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" /><input v-model="parentSearch" class="app-field w-full pr-9" placeholder="جست‌وجوی نقش والد…" /></div>
                <div class="mt-1 max-h-56 overflow-y-auto">
                  <button type="button" class="w-full rounded-lg px-3 py-2 text-right text-sm hover:bg-slate-50" @click="chooseParent(null)">بدون والد</button>
                  <button v-for="candidate in filteredParents" :key="candidate.id" type="button" class="w-full rounded-lg px-3 py-2 text-right hover:bg-violet-50" @click="chooseParent(candidate)">
                    <span class="block text-sm font-medium text-slate-800">{{ candidate.name }}</span><span class="mt-0.5 block text-xs text-slate-500">{{ scopeLabel(candidate) }}</span>
                  </button>
                  <p v-if="!filteredParents.length" class="px-3 py-4 text-center text-xs text-slate-500">نقش والد سازگار پیدا نشد.</p>
                </div>
              </div>
              <p v-if="form.errors.parent_id" class="mt-1 text-xs text-rose-600">{{ form.errors.parent_id }}</p>
              <p v-if="parentRole" class="mt-1.5 text-xs text-violet-700">مجوزهای این نقش از «{{ parentRole.name }}» نیز به ارث می‌رسند.</p>
            </div>

            <div v-if="form.scope === 'agency' && canChooseAgencyScope">
              <label for="role-agency" class="mb-1.5 block text-sm font-semibold text-slate-700">نمایندگی</label>
              <select id="role-agency" v-model="form.agency_id" class="app-field w-full"><option value="">انتخاب نمایندگی</option><option v-for="agency in agencies" :key="agency.id" :value="agency.id">{{ agency.name }} ({{ agency.code }})</option></select>
              <p v-if="form.errors.agency_id" class="mt-1 text-xs text-rose-600">{{ form.errors.agency_id }}</p>
            </div>
            <div v-if="isAgencyScope" class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs leading-5 text-amber-800">
              مجوزهای سراسری و حساس سامانه برای نقش نمایندگی قابل انتخاب نیستند؛ این محدودیت در سرور نیز اعمال می‌شود.
            </div>

            <div class="md:col-span-2">
              <label for="role-description" class="mb-1.5 block text-sm font-semibold text-slate-700">توضیح (اختیاری)</label>
              <textarea id="role-description" v-model="form.description" rows="2" class="app-field h-auto w-full py-3" :disabled="!canEditDetails" placeholder="مسئولیت‌های این نقش را کوتاه توضیح دهید." />
              <p v-if="form.errors.description" class="mt-1 text-xs text-rose-600">{{ form.errors.description }}</p>
            </div>
          </div>
        </section>

        <section v-if="canManagePermissions" class="app-surface relative z-0 overflow-hidden">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5">
            <div><h2 class="flex items-center gap-2 font-bold text-slate-900"><KeyRound class="size-4 text-violet-600" /> مجوزهای نقش</h2><p class="mt-1 text-xs text-slate-500">مجوز مستقیم و ارث‌رسیده در شمارش مجوزهای فعال لحاظ می‌شوند.</p></div>
            <span class="rounded-full bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700">{{ effectiveIds.length.toLocaleString('fa-IR') }} مجوز فعال</span>
          </div>
          <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
            <div class="relative min-w-[220px] flex-1"><Search class="absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" /><input v-model="permissionSearch" class="app-field w-full pr-9" placeholder="جست‌وجوی مجوز…" /></div>
            <button type="button" class="app-button-secondary h-9 text-xs" @click="expandedModules = new Set(groupedPermissions.map(([module]) => module))">باز کردن گروه‌ها</button>
            <button type="button" class="app-button-secondary h-9 text-xs" @click="expandedModules = new Set(); permissionSearch = ''">بستن گروه‌ها</button>
          </div>
          <div class="space-y-2 p-4">
            <section v-for="[module, items] in groupedPermissions" :key="module" class="overflow-hidden rounded-xl border border-slate-200">
              <button type="button" class="flex w-full items-center justify-between gap-3 bg-slate-50 px-4 py-3 text-right hover:bg-slate-100" @click="toggleExpanded(module)">
                <span class="flex min-w-0 items-center gap-3">
                  <ChevronDown class="size-4 shrink-0 text-slate-400 transition-transform" :class="{ '-rotate-90': !expanded(module) }" />
                  <span class="truncate text-sm font-semibold text-slate-800">{{ moduleLabels[module] ?? module }}</span>
                  <span class="rounded-full bg-white px-2 py-0.5 text-[10px] text-slate-500">{{ groupState(items).active.toLocaleString('fa-IR') }} / {{ items.length.toLocaleString('fa-IR') }}</span>
                </span>
                <span class="shrink-0" @click.stop>
                  <label class="inline-flex items-center gap-2 text-xs text-slate-600"><input type="checkbox" class="size-4 rounded border-slate-300 text-violet-600 focus:ring-violet-500" :checked="groupState(items).all" :disabled="!canManagePermissions" @change="onGroupChange(items, $event)" /> همه</label>
                </span>
              </button>
              <div v-if="expanded(module)" class="divide-y divide-slate-100">
                <label v-for="permission in items" :key="permission.id" class="flex cursor-pointer items-start gap-3 px-4 py-3 hover:bg-slate-50">
                  <input type="checkbox" class="mt-0.5 size-4 shrink-0 rounded border-slate-300 text-violet-600 focus:ring-violet-500" :checked="isChecked(permission.id)" @change="onPermissionChange(permission.id, $event)" />
                  <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-2 text-sm font-medium text-slate-800">{{ permission.name }}<span v-if="isInherited(permission.id)" class="rounded bg-blue-50 px-1.5 py-0.5 text-[10px] font-medium text-blue-700">ارث‌رسیده</span><span v-else-if="form.permission_ids.includes(permission.id)" class="rounded bg-violet-50 px-1.5 py-0.5 text-[10px] font-medium text-violet-700">مستقیم</span></span>
                    <span class="mt-0.5 block text-xs text-slate-400" dir="ltr">{{ permission.slug }}</span>
                    <span v-if="permission.description" class="mt-1 block text-xs leading-5 text-slate-500">{{ permission.description }}</span>
                    <span v-if="form.permission_ids.includes(permission.id)" class="mt-2 flex items-center gap-2" @click.stop>
                      <span class="text-[11px] text-slate-500">محدوده این مجوز:</span>
                      <select v-model="form.permission_scopes[permission.id]" class="app-field h-8 max-w-[150px] py-1 text-xs" :disabled="!canManagePermissions">
                        <option v-for="scope in availablePermissionScopes" :key="scope" :value="scope">{{ permissionScopeLabel(scope) }}</option>
                      </select>
                    </span>
                    <span v-else-if="isInherited(permission.id)" class="mt-1 block text-[11px] text-blue-700">محدوده ارثی: {{ permissionScopeLabel(parentRole?.effective_permission_scopes?.[permission.id]) }}</span>
                  </span>
                </label>
              </div>
            </section>
            <p v-if="!groupedPermissions.length" class="py-8 text-center text-sm text-slate-500">مجوزی مطابق جست‌وجو پیدا نشد.</p>
          </div>
        </section>
        <section v-else-if="props.role" class="app-surface flex items-start gap-3 p-4 text-sm text-slate-600"><LockKeyhole class="mt-0.5 size-4 shrink-0 text-slate-400" /> برای تغییر مجوزهای این نقش، دسترسی مدیریت مجوزها لازم است.</section>

        <div v-if="Object.values(form.errors).length" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-6 text-rose-700">
          <p v-for="(error, key) in form.errors" :key="key">{{ error }}</p>
        </div>
        <div v-if="permissionError" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ permissionError }}</div>
        <div v-if="permissionSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ permissionSuccess }}</div>
        <footer class="flex flex-wrap items-center justify-between gap-3">
          <p class="text-xs text-slate-500">اطلاعات نقش و مجوزهای قابل‌ویرایش با یک بار ذخیره ثبت می‌شوند.</p>
          <div class="flex items-center gap-2">
            <Link href="/roles" class="app-button-secondary">انصراف</Link>
            <button type="submit" class="app-button-primary" :disabled="form.processing || permissionSaving">
              <Save class="size-4" /> {{ form.processing || permissionSaving ? 'در حال ذخیره…' : 'ذخیره نقش' }}
            </button>
          </div>
        </footer>
      </form>
    </div>
  </AppLayout>
</template>
