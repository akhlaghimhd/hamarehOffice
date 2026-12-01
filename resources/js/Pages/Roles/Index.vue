<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, nextTick, ref, watch } from 'vue'
import { ShieldCheck, Plus, Pencil, Trash2, Save, X, UsersRound, KeyRound, Copy, GitBranch, Building2, LockKeyhole, Search, ChevronDown, ChevronLeft, Check, CircleDot, FolderTree } from 'lucide-vue-next'

type Permission = { id: string; name: string; slug: string; module: string; description: string | null; admin_description?: string | null }
type Agency = { id: string; name: string; code: string }
type Role = { id: string; name: string; slug: string; description: string | null; is_system: boolean; scope: string; scope_key: string; agency_id: string | null; parent_id: string | null; parent: { id: string; name: string } | null; users_count: number; direct_permission_ids: string[]; denied_permission_ids: string[]; effective_permission_ids: string[]; permissions: Permission[]; denied_permissions: Permission[] }
type TreeRow = { role: Role; depth: number; hasChildren: boolean }

const props = defineProps<{ roles: Role[]; permissions: Permission[]; agencies: Agency[]; canCreate: boolean; canEdit: boolean; canDelete: boolean; canManagePermissions: boolean; canEditSystemRoles: boolean; isSystemAdmin: boolean; actorAgencyId: string | null }>()
const moduleNames: Record<string, string> = { users: 'کاربران', roles: 'نقش‌ها', permissions: 'مجوزها', tasks: 'تسک‌ها', agencies: 'نمایندگی‌ها', units: 'واحدها', hierarchy: 'سلسله‌مراتب', dashboard: 'داشبورد', profile: 'پروفایل', audit: 'ممیزی', login_history: 'تاریخچه ورود', products: 'محصولات', customers: 'مشتریان', quotations: 'پیش‌فاکتورها', orders: 'سفارشات', invoices: 'فاکتورها', inventory: 'موجودی', warehouses: 'انبارها', finance: 'مالی', marketing: 'بازاریابی', opportunities: 'فرصت‌ها', activities: 'فعالیت‌ها', documents: 'اسناد', notifications: 'اعلان‌ها' }

const selectedRoleId = ref<string | null>(null)
const roleSearch = ref('')
const permissionSearch = ref('')
const scopeFilter = ref('all')
const expandedRoles = ref<Set<string>>(new Set(props.roles.map(role => role.id)))
const expandedModules = ref<Set<string>>(new Set(props.permissions.map(permission => permission.module)))
const editingId = ref<string | null>(null)
const showEditor = ref(false)
const initialScope = props.actorAgencyId ? 'agency' : 'company'
const roleForm = useForm({ name: '', slug: '', description: '', scope: initialScope, agency_id: props.actorAgencyId ?? '', parent_id: '', clone_from_id: '', permission_ids: [] as string[], denied_permission_ids: [] as string[] })

const scopeLabel = (role: Role) => role.scope === 'company' ? 'شرکت' : role.scope === 'agency_template' ? 'قالب نمایندگی' : (props.agencies.find(a => a.id === role.agency_id)?.name || 'نمایندگی')
const scopeKeyForForm = computed(() => roleForm.scope === 'agency' ? 'agency:' + roleForm.agency_id : roleForm.scope === 'agency_template' ? 'agency-template' : 'company')
const eligibleParents = computed(() => props.roles.filter(r => r.scope_key === scopeKeyForForm.value && r.id !== editingId.value))
const eligibleSources = computed(() => props.roles.filter(r => (roleForm.scope === 'agency' ? (r.scope_key === scopeKeyForForm.value || r.scope === 'agency_template') : r.scope_key === scopeKeyForForm.value) && r.id !== editingId.value))
const parentRole = computed(() => props.roles.find(r => r.id === roleForm.parent_id) ?? null)
const effectivePermissionIds = computed(() => {
  const parentIds = parentRole.value?.effective_permission_ids ?? []
  return [...new Set([...parentIds, ...roleForm.permission_ids])].filter(id => !roleForm.denied_permission_ids.includes(id))
})
const isPermissionChecked = (id: string) => effectivePermissionIds.value.includes(id)
const isPermissionInherited = (id: string) => parentRole.value?.effective_permission_ids.includes(id) ?? false
const isPermissionDenied = (id: string) => roleForm.denied_permission_ids.includes(id)
const togglePermission = (id: string, checked: boolean) => {
  const inherited = isPermissionInherited(id)
  roleForm.permission_ids = roleForm.permission_ids.filter(x => x !== id)
  roleForm.denied_permission_ids = roleForm.denied_permission_ids.filter(x => x !== id)
  if (inherited) {
    if (!checked) roleForm.denied_permission_ids.push(id)
  } else if (checked) roleForm.permission_ids.push(id)
}
const resetForm = () => {
  roleForm.reset()
  roleForm.clearErrors()
  roleForm.scope = initialScope
  roleForm.agency_id = props.actorAgencyId ?? ''
  roleForm.permission_ids = []
  roleForm.denied_permission_ids = []
}
const openCreate = () => {
  editingId.value = null
  selectedRoleId.value = null
  resetForm()
  showEditor.value = true
  nextTick(() => document.getElementById('role-name')?.focus())
}
const openEdit = (role: Role) => {
  selectedRoleId.value = role.id
  editingId.value = role.id
  roleForm.clearErrors()
  roleForm.name = role.name
  roleForm.slug = role.slug
  roleForm.description = role.description ?? ''
  roleForm.scope = role.scope
  roleForm.agency_id = role.agency_id ?? ''
  roleForm.parent_id = role.parent_id ?? ''
  roleForm.clone_from_id = ''
  roleForm.permission_ids = [...role.direct_permission_ids]
  roleForm.denied_permission_ids = [...role.denied_permission_ids]
  showEditor.value = true
}
const selectRole = (role: Role) => {
  selectedRoleId.value = role.id
  openEdit(role)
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
watch(() => roleForm.agency_id, () => {
  if (roleForm.scope === 'agency') {
    roleForm.parent_id = ''
    roleForm.clone_from_id = ''
  }
})
const submit = () => {
  if (editingId.value) roleForm.put('/roles/' + editingId.value, { preserveScroll: true, onSuccess: () => { showEditor.value = false } })
  else roleForm.post('/roles', { preserveScroll: true, onSuccess: () => { showEditor.value = false } })
}
const openClone = (role: Role) => {
  openCreate()
  roleForm.scope = role.scope === 'agency_template' ? 'agency' : role.scope
  roleForm.agency_id = role.agency_id ?? (props.actorAgencyId ?? '')
  nextTick(() => { roleForm.clone_from_id = role.id })
}
const removeRole = (role: Role) => {
  if (role.is_system || role.scope === 'agency_template') return
  if (window.confirm('نقش «' + role.name + '» حذف شود؟')) router.delete('/roles/' + role.id, { preserveScroll: true })
}
const filteredRoles = computed(() => {
  const q = roleSearch.value.trim().toLocaleLowerCase()
  const inScope = props.roles.filter(role => scopeFilter.value === 'all' || role.scope === scopeFilter.value)
  const matches = inScope.filter(role => !q || role.name.toLocaleLowerCase().includes(q) || role.slug.toLocaleLowerCase().includes(q))
  const included = new Set(matches.map(role => role.id))
  // Keep the full parent path visible when searching for a nested role.
  for (const role of matches) {
    let parentId = role.parent_id
    const seen = new Set<string>()
    while (parentId && !seen.has(parentId)) {
      seen.add(parentId)
      const parent = props.roles.find(item => item.id === parentId)
      if (!parent || (scopeFilter.value !== 'all' && parent.scope !== scopeFilter.value)) break
      included.add(parent.id)
      parentId = parent.parent_id
    }
  }
  return inScope.filter(role => included.has(role.id))
})
const treeRows = computed<TreeRow[]>(() => {
  const visibleIds = new Set(filteredRoles.value.map(role => role.id))
  const children = new Map<string, Role[]>()
  for (const role of filteredRoles.value) {
    if (!role.parent_id || !visibleIds.has(role.parent_id)) continue
    const list = children.get(role.parent_id) ?? []
    list.push(role)
    children.set(role.parent_id, list)
  }
  for (const list of children.values()) list.sort((a, b) => a.name.localeCompare(b.name, 'fa'))
  const roots = filteredRoles.value.filter(role => !role.parent_id || !visibleIds.has(role.parent_id)).sort((a, b) => a.name.localeCompare(b.name, 'fa'))
  const rows: TreeRow[] = []
  const visited = new Set<string>()
  const walk = (role: Role, depth: number) => {
    if (visited.has(role.id)) return
    visited.add(role.id)
    const roleChildren = children.get(role.id) ?? []
    rows.push({ role, depth, hasChildren: props.roles.some(item => item.parent_id === role.id) })
    if (expandedRoles.value.has(role.id)) roleChildren.forEach(child => walk(child, depth + 1))
  }
  roots.forEach(role => walk(role, 0))
  filteredRoles.value.forEach(role => { if (!visited.has(role.id)) walk(role, 0) })
  return rows
})
const toggleRoleExpanded = (id: string) => {
  const next = new Set(expandedRoles.value)
  next.has(id) ? next.delete(id) : next.add(id)
  expandedRoles.value = next
}
const groupedPermissions = computed(() => {
  const q = permissionSearch.value.trim().toLocaleLowerCase()
  const groups: Record<string, Permission[]> = {}
  for (const permission of props.permissions) {
    if (q && ![permission.name, permission.slug, permission.description ?? ''].some(value => value.toLocaleLowerCase().includes(q))) continue
    ;(groups[permission.module] ??= []).push(permission)
  }
  return Object.entries(groups).sort(([a], [b]) => (moduleNames[a] ?? a).localeCompare(moduleNames[b] ?? b, 'fa'))
})
const toggleModuleExpanded = (module: string) => {
  const next = new Set(expandedModules.value)
  next.has(module) ? next.delete(module) : next.add(module)
  expandedModules.value = next
}
const modulePermissionIds = (permissions: Permission[]) => permissions.map(permission => permission.id)
const moduleState = (permissions: Permission[]) => {
  const ids = modulePermissionIds(permissions)
  const checked = ids.filter(isPermissionChecked).length
  return { checked, total: ids.length, all: checked === ids.length && ids.length > 0, some: checked > 0 }
}
const toggleModule = (permissions: Permission[], checked: boolean) => permissions.forEach(permission => togglePermission(permission.id, checked))
const permissionSummary = computed(() => {
  const all = props.permissions.length
  const active = effectivePermissionIds.value.length
  return { active, all, direct: roleForm.permission_ids.length, denied: roleForm.denied_permission_ids.length }
})
const selectedRole = computed(() => props.roles.find(role => role.id === selectedRoleId.value) ?? null)
const closeEditor = () => { showEditor.value = false; editingId.value = null }
</script>

<template>
  <Head title="مدیریت نقش‌ها" />
  <AppLayout>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div class="min-w-0">
        <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-500">
          <span class="flex size-7 items-center justify-center rounded-lg bg-violet-100 text-violet-800"><ShieldCheck class="size-4" /></span>
          مدیریت دسترسی‌ها
        </div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">نقش‌ها و ارث‌بری</h1>
        <p class="mt-1.5 text-sm text-slate-500">ساختار والد و فرزند را ببینید و دسترسی‌ها را در یک محیط یکپارچه مدیریت کنید.</p>
      </div>
      <button v-if="canCreate" class="app-button-primary shrink-0" @click="openCreate"><Plus class="size-4" /> نقش جدید</button>
    </div>

    <div class="grid min-w-0 gap-4 xl:grid-cols-[minmax(0,1.05fr)_minmax(300px,0.75fr)]">
      <!-- Permission workspace: RTL makes this the right column -->
      <section class="app-surface min-w-0 overflow-hidden">
        <div class="border-b border-slate-100 bg-gradient-to-l from-violet-50/80 to-white px-4 py-4 sm:px-5">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-2 text-xs font-bold text-violet-700"><FolderTree class="size-4" /> محیط دسترسی نقش</div>
              <h2 class="mt-1 text-lg font-extrabold text-slate-900">{{ showEditor ? (editingId ? 'ویرایش نقش' : 'ساخت نقش جدید') : 'انتخاب نقش برای مدیریت' }}</h2>
              <p class="mt-1 text-xs leading-5 text-slate-500">{{ selectedRole ? selectedRole.name + ' · ' + scopeLabel(selectedRole) : 'از درخت نقش‌ها یک مورد را انتخاب کنید یا نقش تازه بسازید.' }}</p>
            </div>
            <div v-if="showEditor" class="flex items-center gap-1.5">
              <button type="button" class="app-button-secondary h-8 px-2.5 text-xs" @click="closeEditor"><X class="size-3.5" /> بستن</button>
            </div>
          </div>
        </div>

        <div v-if="!showEditor" class="flex min-h-[480px] flex-col items-center justify-center px-6 py-12 text-center">
          <div class="flex size-14 items-center justify-center rounded-2xl bg-violet-50 text-violet-700"><KeyRound class="size-7" /></div>
          <h3 class="mt-4 text-base font-bold text-slate-800">نقش را انتخاب کنید</h3>
          <p class="mt-2 max-w-sm text-sm leading-6 text-slate-500">با انتخاب نقش در ستون کناری، تنظیمات و درخت مجوزهای آن اینجا نمایش داده می‌شود. مجوزهای والد به فرزندان ارث می‌رسند.</p>
          <button v-if="canCreate" class="app-button-primary mt-5" @click="openCreate"><Plus class="size-4" /> ایجاد نقش</button>
        </div>

        <form v-else novalidate @submit.prevent="submit">
          <div class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 sm:p-5">
            <div>
              <label for="role-name" class="mb-1.5 block text-xs font-semibold text-slate-600">نام نقش <span class="text-rose-500">*</span></label>
              <input id="role-name" v-model="roleForm.name" class="app-field w-full" placeholder="مثلاً مدیر فروش" />
              <p v-if="roleForm.errors.name" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.name }}</p>
            </div>
            <div>
              <label for="role-slug" class="mb-1.5 block text-xs font-semibold text-slate-600">شناسه انگلیسی <span class="text-rose-500">*</span></label>
              <input id="role-slug" v-model="roleForm.slug" dir="ltr" class="app-field w-full text-left" placeholder="sales.manager" />
              <p v-if="roleForm.errors.slug" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.slug }}</p>
            </div>
            <div v-if="isSystemAdmin && !editingId">
              <label class="mb-1.5 block text-xs font-semibold text-slate-600">محدوده نقش</label>
              <select v-model="roleForm.scope" class="app-field w-full"><option value="company">شرکت اصلی</option><option value="agency">نمایندگی مشخص</option><option value="agency_template">قالب نمایندگی</option></select>
            </div>
            <div v-if="roleForm.scope === 'agency' && isSystemAdmin">
              <label class="mb-1.5 block text-xs font-semibold text-slate-600">نمایندگی</label>
              <select v-model="roleForm.agency_id" class="app-field w-full"><option value="">انتخاب نمایندگی</option><option v-for="agency in agencies" :key="agency.id" :value="agency.id">{{ agency.name }} ({{ agency.code }})</option></select>
              <p v-if="roleForm.errors.agency_id" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.agency_id }}</p>
            </div>
            <div>
              <label class="mb-1.5 block text-xs font-semibold text-slate-600">نقش والد</label>
              <select v-model="roleForm.parent_id" class="app-field w-full"><option value="">بدون والد (ریشه)</option><option v-for="role in eligibleParents" :key="role.id" :value="role.id">{{ role.name }} · {{ scopeLabel(role) }}</option></select>
              <p v-if="roleForm.errors.parent_id" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.parent_id }}</p>
            </div>
            <div v-if="!editingId">
              <label class="mb-1.5 block text-xs font-semibold text-slate-600">کپی مجوزهای نقش</label>
              <select v-model="roleForm.clone_from_id" class="app-field w-full"><option value="">بدون کپی</option><option v-for="role in eligibleSources" :key="role.id" :value="role.id">{{ role.name }} — {{ scopeLabel(role) }}</option></select>
              <p v-if="roleForm.errors.clone_from_id" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.clone_from_id }}</p>
            </div>
            <div class="sm:col-span-2">
              <label for="role-description" class="mb-1.5 block text-xs font-semibold text-slate-600">توضیحات نقش</label>
              <textarea id="role-description" v-model="roleForm.description" rows="2" class="app-field h-auto min-h-16 w-full py-3" placeholder="شرح مسئولیت این نقش…" />
              <p v-if="roleForm.errors.description" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.description }}</p>
            </div>
          </div>

          <div class="border-b border-slate-100 px-4 py-3 sm:px-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex items-center gap-2"><KeyRound class="size-4 text-violet-600" /><h3 class="text-sm font-bold text-slate-800">درخت مجوزها</h3></div>
              <div class="flex flex-wrap items-center gap-2 text-[10px]">
                <span class="rounded-full bg-violet-50 px-2 py-1 text-violet-700">{{ permissionSummary.active.toLocaleString('fa-IR') }} مؤثر</span>
                <span class="rounded-full bg-slate-100 px-2 py-1 text-slate-600">{{ permissionSummary.direct.toLocaleString('fa-IR') }} مستقیم</span>
                <span v-if="permissionSummary.denied" class="rounded-full bg-rose-50 px-2 py-1 text-rose-700">{{ permissionSummary.denied.toLocaleString('fa-IR') }} استثنا</span>
              </div>
            </div>
            <div class="relative mt-3">
              <Search class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
              <input v-model="permissionSearch" class="app-field w-full pr-9" placeholder="جست‌وجوی مجوز یا ماژول…" />
            </div>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-[10px] text-slate-500">
              <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-violet-500" /> ارثی از والد</span>
              <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-sky-500" /> مستقیم به نقش</span>
              <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-rose-500" /> استثنا از ارث</span>
            </div>
          </div>

          <div v-if="parentRole" class="mx-4 mt-3 rounded-xl border border-violet-100 bg-violet-50/70 px-3 py-2.5 text-xs leading-5 text-violet-800 sm:mx-5">
            <div class="flex items-start gap-2"><GitBranch class="mt-0.5 size-4 shrink-0" /><p>این نقش از «{{ parentRole.name }}» ارث می‌برد. تغییر مجوز والد پس از ذخیره، به‌طور خودکار در دسترسی مؤثر فرزندان منتشر می‌شود؛ استثناهای ثبت‌شده در فرزند حفظ می‌شوند.</p></div>
          </div>
          <div v-if="!canManagePermissions" class="m-4 rounded-xl bg-slate-50 p-3 text-xs leading-6 text-slate-500 sm:m-5">برای تغییر مجوزهای نقش، دسترسی permissions.manage لازم است. اطلاعات نقش در حالت فقط‌خواندنی نمایش داده می‌شود.</div>
          <div v-else class="max-h-[min(62vh,680px)] space-y-2 overflow-y-auto p-4 sm:p-5">
            <section v-for="[module, modulePermissions] in groupedPermissions" :key="module" class="overflow-hidden rounded-xl border border-slate-200">
              <div class="flex items-center gap-2 bg-slate-50/80 px-3 py-2.5">
                <button type="button" class="flex min-w-0 flex-1 items-center gap-2 text-right" @click="toggleModuleExpanded(module)">
                  <ChevronDown class="size-4 shrink-0 text-slate-400 transition" :class="{ '-rotate-90': !expandedModules.has(module) }" />
                  <span class="truncate text-xs font-bold text-slate-800">{{ moduleNames[module] || module }}</span>
                  <span class="rounded-full bg-white px-1.5 py-0.5 text-[10px] text-slate-500">{{ moduleState(modulePermissions).checked.toLocaleString('fa-IR') }}/{{ modulePermissions.length.toLocaleString('fa-IR') }}</span>
                </button>
                <button type="button" class="rounded-md px-2 py-1 text-[10px] font-semibold text-violet-700 hover:bg-violet-100" @click="toggleModule(modulePermissions, !moduleState(modulePermissions).all)">{{ moduleState(modulePermissions).all ? 'برداشتن همه' : 'انتخاب همه' }}</button>
              </div>
              <div v-if="expandedModules.has(module)" class="divide-y divide-slate-100">
                <label v-for="permission in modulePermissions" :key="permission.id" class="flex cursor-pointer items-start gap-3 px-3 py-3 transition hover:bg-violet-50/40">
                  <input :checked="isPermissionChecked(permission.id)" type="checkbox" class="mt-0.5 size-4 shrink-0 accent-violet-700" @change="togglePermission(permission.id, ($event.target as HTMLInputElement).checked)" />
                  <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center gap-1.5 text-xs font-semibold text-slate-700">{{ permission.name }}
                      <span v-if="isPermissionDenied(permission.id)" class="rounded-full bg-rose-50 px-1.5 py-0.5 text-[9px] text-rose-700">استثنا</span>
                      <span v-else-if="isPermissionInherited(permission.id)" class="rounded-full bg-violet-50 px-1.5 py-0.5 text-[9px] text-violet-700">ارثی</span>
                      <span v-else-if="roleForm.permission_ids.includes(permission.id)" class="rounded-full bg-sky-50 px-1.5 py-0.5 text-[9px] text-sky-700">مستقیم</span>
                    </span>
                    <span class="mt-1 block break-all text-[10px] text-slate-400" dir="ltr">{{ permission.slug }}</span>
                    <span v-if="permission.description" class="mt-1 block text-[10px] leading-4 text-slate-500">{{ permission.description }}</span>
                  </span>
                </label>
              </div>
            </section>
            <div v-if="!groupedPermissions.length" class="rounded-xl border border-dashed border-slate-200 px-4 py-8 text-center text-xs text-slate-500">مجوزی مطابق جست‌وجو پیدا نشد.</div>
          </div>

          <p v-if="roleForm.errors.permission_ids || roleForm.errors.denied_permission_ids" class="px-4 pb-3 text-xs text-rose-600 sm:px-5">{{ roleForm.errors.permission_ids || roleForm.errors.denied_permission_ids }}</p>
          <div class="sticky bottom-0 flex flex-col-reverse gap-2 border-t border-slate-100 bg-white/95 px-4 py-3 backdrop-blur sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <p class="text-[10px] leading-4 text-slate-500">تغییرات تا زمان ذخیره فقط در این فرم اعمال می‌شوند.</p>
            <div class="flex gap-2">
              <button type="button" class="app-button-secondary justify-center" @click="closeEditor">انصراف</button>
              <button type="submit" class="app-button-primary justify-center" :disabled="roleForm.processing || (!canEdit && !!editingId) || (!canCreate && !editingId)"><Save class="size-4" /> {{ roleForm.processing ? 'در حال ذخیره…' : 'ذخیره نقش' }}</button>
            </div>
          </div>
        </form>
      </section>

      <!-- Role tree: RTL places this column on the right -->
      <aside class="app-surface min-w-0 overflow-hidden">
        <div class="border-b border-slate-100 px-4 py-4 sm:px-5">
          <div class="flex items-center justify-between gap-2">
            <div><div class="flex items-center gap-2 text-xs font-bold text-slate-500"><GitBranch class="size-4 text-violet-600" /> ساختار نقش‌ها</div><h2 class="mt-1 text-lg font-extrabold text-slate-900">درخت نقش‌ها</h2></div>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">{{ filteredRoles.length.toLocaleString('fa-IR') }}</span>
          </div>
          <div class="relative mt-3">
            <Search class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input v-model="roleSearch" class="app-field w-full pr-9" placeholder="جست‌وجوی نقش…" />
          </div>
          <div class="mt-2 flex gap-2">
            <select v-model="scopeFilter" class="app-field min-w-0 flex-1 text-xs"><option value="all">همه محدوده‌ها</option><option value="company">شرکت</option><option value="agency">نمایندگی</option><option value="agency_template">قالب نمایندگی</option></select>
            <button type="button" class="app-button-secondary h-10 px-2.5" title="باز کردن همه نقش‌ها" @click="expandedRoles = new Set(props.roles.map(role => role.id))"><ChevronDown class="size-4" /></button>
            <button type="button" class="app-button-secondary h-10 px-2.5" title="بستن همه نقش‌ها" @click="expandedRoles = new Set()"><ChevronLeft class="size-4" /></button>
          </div>
        </div>
        <div class="max-h-[min(72vh,820px)] overflow-y-auto p-2.5 sm:p-3">
          <div v-if="treeRows.length" class="space-y-1">
            <div v-for="{ role, depth, hasChildren } in treeRows" :key="role.id" class="group flex min-w-0 items-center gap-1.5 rounded-xl border transition" :class="selectedRoleId === role.id ? 'border-violet-200 bg-violet-50 shadow-sm' : 'border-transparent hover:border-slate-200 hover:bg-slate-50'">
              <button type="button" class="flex size-7 shrink-0 items-center justify-center rounded-md text-slate-400 hover:bg-white hover:text-violet-700" :style="{ marginRight: (depth * 14) + 'px' }" :disabled="!hasChildren" :aria-label="hasChildren ? (expandedRoles.has(role.id) ? 'بستن زیرنقش‌ها' : 'بازکردن زیرنقش‌ها') : 'بدون زیرنقش'" @click="toggleRoleExpanded(role.id)">
                <ChevronDown v-if="hasChildren" class="size-3.5 transition" :class="{ '-rotate-90': !expandedRoles.has(role.id) }" />
                <span v-else class="size-1.5 rounded-full bg-slate-300" />
              </button>
              <button type="button" class="flex min-w-0 flex-1 items-center gap-2 py-2 text-right" @click="selectRole(role)">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg" :class="selectedRoleId === role.id ? 'bg-violet-100 text-violet-700' : 'bg-slate-100 text-slate-500'"><ShieldCheck class="size-4" /></span>
                <span class="min-w-0 flex-1">
                  <span class="flex flex-wrap items-center gap-1"><span class="truncate text-xs font-bold text-slate-800">{{ role.name }}</span><span v-if="role.is_system" class="rounded bg-amber-50 px-1 py-0.5 text-[9px] text-amber-700">سیستمی</span></span>
                  <span class="mt-0.5 block truncate text-[10px] text-slate-500">{{ role.effective_permission_ids.length.toLocaleString('fa-IR') }} مجوز مؤثر · {{ role.users_count.toLocaleString('fa-IR') }} کاربر</span>
                </span>
              </button>
              <div class="flex shrink-0 items-center gap-0.5 pl-1">
                <button v-if="canCreate" type="button" class="flex size-7 items-center justify-center rounded-md text-slate-400 hover:bg-white hover:text-violet-700" title="کپی نقش" @click="openClone(role)"><Copy class="size-3.5" /></button>
                <button v-if="canEdit && role.scope !== 'agency_template' && (!role.is_system || canEditSystemRoles)" type="button" class="flex size-7 items-center justify-center rounded-md text-slate-400 hover:bg-white hover:text-violet-700" title="ویرایش نقش" @click="openEdit(role)"><Pencil class="size-3.5" /></button>
                <button v-if="canDelete && !role.is_system && role.scope !== 'agency_template' && !hasChildren" type="button" class="flex size-7 items-center justify-center rounded-md text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="حذف نقش" @click="removeRole(role)"><Trash2 class="size-3.5" /></button>
              </div>
            </div>
          </div>
          <div v-else class="px-4 py-10 text-center"><LockKeyhole class="mx-auto size-7 text-slate-300" /><p class="mt-2 text-xs text-slate-500">نقشی با این جست‌وجو پیدا نشد.</p></div>
        </div>
        <div class="border-t border-slate-100 bg-slate-50/70 px-4 py-3">
          <div class="flex items-start gap-2 text-[10px] leading-5 text-slate-500"><CircleDot class="mt-1 size-3.5 shrink-0 text-violet-500" /><p>تو‌رفتگی نشان‌دهنده والد و فرزند است. مجوزهای والد در فرزندان به‌صورت زنده محاسبه می‌شوند؛ استثناهای هر فرزند مستقل می‌مانند.</p></div>
        </div>
      </aside>
    </div>
  </AppLayout>
</template>