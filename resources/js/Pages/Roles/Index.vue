<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, nextTick, ref, watch } from 'vue'
import { ShieldCheck, Plus, Pencil, Trash2, Save, X, KeyRound, GitBranch, Search, ChevronDown, ChevronLeft, LockKeyhole } from 'lucide-vue-next'

type Permission = { id: string; name: string; slug: string; module: string; description: string | null }
type Agency = { id: string; name: string; code: string }
type Role = { id: string; name: string; slug: string; description: string | null; is_system: boolean; scope: string; scope_key: string; agency_id: string | null; parent_id: string | null; parent: { id: string; name: string } | null; users_count: number; direct_permission_ids: string[]; denied_permission_ids: string[]; effective_permission_ids: string[]; permissions: Permission[]; denied_permissions: Permission[] }
type TreeRow = { role: Role; depth: number; hasChildren: boolean }

const props = defineProps<{ roles: Role[]; permissions: Permission[]; agencies: Agency[]; canCreate: boolean; canEdit: boolean; canDelete: boolean; canManagePermissions: boolean; canEditSystemRoles: boolean; isSystemAdmin: boolean; actorAgencyId: string | null }>()
const moduleNames: Record<string, string> = { access: 'کاربران و دسترسی‌ها', agencies: 'نمایندگی‌ها و ساختار سازمانی', tasks: 'تسک‌ها و گردش‌کار', products: 'کاتالوگ محصولات', sales: 'فروش و سفارشات', marketing: 'بازاریابی و ارتباط با مشتری', operations: 'تولید، خرید، انبار و کیفیت', finance: 'مالی', documents: 'مدیریت اسناد', system: 'امکانات عمومی سامانه' }

const permissionGroup = (permission: Permission): string => {
  const prefix = permission.slug.split('.')[0]
  if (['users', 'roles', 'permissions', 'audit', 'login_history', 'units', 'hierarchy'].includes(prefix)) return 'access'
  if (prefix === 'agencies') return 'agencies'
  if (prefix === 'tasks') return 'tasks'
  if (prefix === 'products') return 'products'
  if (['customers', 'quotations', 'orders', 'invoices'].includes(prefix)) return 'sales'
  if (['opportunities', 'activities', 'marketing'].includes(prefix)) return 'marketing'
  if (['inventory', 'warehouses', 'production', 'procurement', 'quality'].includes(prefix)) return 'operations'
  if (prefix === 'finance') return 'finance'
  if (prefix === 'documents') return 'documents'
  if (['dashboard', 'profile', 'notifications'].includes(prefix)) return 'system'
  return permission.module
}

const initialRole = props.roles.find(role => role.scope === 'company') ?? props.roles[0] ?? null
const selectedRoleId = ref<string | null>(initialRole?.id ?? null)
const roleSearch = ref('')
const permissionSearch = ref('')
const expandedRoles = ref<Set<string>>(new Set(props.roles.map(role => role.id)))
const expandedModules = ref<Set<string>>(new Set(props.permissions.map(permissionGroup)))
const editingId = ref<string | null>(null)
const showRoleDialog = ref(false)
const initialScope = props.actorAgencyId ? 'agency' : 'company'
const roleForm = useForm({ name: '', slug: '', description: '', scope: initialRole?.scope ?? initialScope, agency_id: initialRole?.agency_id ?? (props.actorAgencyId ?? ''), parent_id: initialRole?.parent_id ?? '', clone_from_id: '', permission_ids: [...(initialRole?.direct_permission_ids ?? [])], denied_permission_ids: [...(initialRole?.denied_permission_ids ?? [])] })

const selectedRole = computed(() => props.roles.find(role => role.id === selectedRoleId.value) ?? null)
const scopeLabel = (role: Role) => role.scope === 'company' ? 'شرکت' : role.scope === 'agency_template' ? 'قالب نمایندگی' : (props.agencies.find(a => a.id === role.agency_id)?.name || 'نمایندگی')
const scopeKeyForForm = computed(() => roleForm.scope === 'agency' ? 'agency:' + roleForm.agency_id : roleForm.scope === 'agency_template' ? 'agency-template' : 'company')
const eligibleParents = computed(() => props.roles.filter(r => r.scope_key === scopeKeyForForm.value && r.id !== editingId.value))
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
const restoreSelectedRolePermissions = () => {
  const role = selectedRole.value
  roleForm.permission_ids = [...(role?.direct_permission_ids ?? [])]
  roleForm.denied_permission_ids = [...(role?.denied_permission_ids ?? [])]
  roleForm.parent_id = role?.parent_id ?? ''
  roleForm.scope = role?.scope ?? initialScope
  roleForm.agency_id = role?.agency_id ?? (props.actorAgencyId ?? '')
}
const openCreate = () => {
  editingId.value = null
  roleForm.transform(data => data)
  resetForm()
  restoreSelectedRolePermissions()
  showRoleDialog.value = true
  nextTick(() => document.getElementById('role-name')?.focus())
}
const openEdit = (role: Role) => {
  selectedRoleId.value = role.id
  roleForm.transform(data => data)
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
  showRoleDialog.value = true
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
  if (roleForm.scope === 'agency') { roleForm.parent_id = ''; roleForm.clone_from_id = '' }
})
const submitRole = () => {
  const options = { preserveScroll: true, onSuccess: () => closeDialog() }
  if (editingId.value) roleForm.put('/roles/' + editingId.value, options)
  else {
    roleForm.transform(data => ({ ...data, permission_ids: [], denied_permission_ids: [] }))
    roleForm.post('/roles', options)
  }
}
const closeDialog = () => {
  showRoleDialog.value = false
  editingId.value = null
  roleForm.transform(data => data)
  restoreSelectedRolePermissions()
}
const removeRole = (role: Role) => {
  if (role.is_system || role.scope === 'agency_template') return
  if (window.confirm('نقش «' + role.name + '» حذف شود؟')) router.delete('/roles/' + role.id, { preserveScroll: true })
}
const filteredRoles = computed(() => {
  const q = roleSearch.value.trim().toLocaleLowerCase()
  const scopeRoles = props.roles.filter(role => !q || role.name.toLocaleLowerCase().includes(q) || role.slug.toLocaleLowerCase().includes(q))
  const included = new Set(scopeRoles.map(role => role.id))
  for (const role of scopeRoles) {
    let parentId = role.parent_id
    const seen = new Set<string>()
    while (parentId && !seen.has(parentId)) {
      seen.add(parentId)
      const parent = props.roles.find(item => item.id === parentId)
      if (!parent) break
      included.add(parent.id)
      parentId = parent.parent_id
    }
  }
  return props.roles.filter(role => included.has(role.id))
})
const treeRows = computed<TreeRow[]>(() => {
  const ids = new Set(filteredRoles.value.map(role => role.id))
  const children = new Map<string, Role[]>()
  for (const role of filteredRoles.value) {
    if (!role.parent_id || !ids.has(role.parent_id)) continue
    const list = children.get(role.parent_id) ?? []
    list.push(role)
    children.set(role.parent_id, list)
  }
  for (const list of children.values()) list.sort((a, b) => a.name.localeCompare(b.name, 'fa'))
  const roots = filteredRoles.value.filter(role => !role.parent_id || !ids.has(role.parent_id)).sort((a, b) => a.name.localeCompare(b.name, 'fa'))
  const rows: TreeRow[] = []
  const visited = new Set<string>()
  const walk = (role: Role, depth: number) => {
    if (visited.has(role.id)) return
    visited.add(role.id)
    rows.push({ role, depth, hasChildren: props.roles.some(item => item.parent_id === role.id) })
    if (expandedRoles.value.has(role.id)) (children.get(role.id) ?? []).forEach(child => walk(child, depth + 1))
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
    ;(groups[permissionGroup(permission)] ??= []).push(permission)
  }
  return Object.entries(groups).sort(([a], [b]) => (moduleNames[a] ?? a).localeCompare(moduleNames[b] ?? b, 'fa'))
})
const toggleModuleExpanded = (module: string) => {
  const next = new Set(expandedModules.value)
  next.has(module) ? next.delete(module) : next.add(module)
  expandedModules.value = next
}
const moduleState = (items: Permission[]) => {
  const checked = items.filter(item => isPermissionChecked(item.id)).length
  return { checked, all: checked === items.length && items.length > 0 }
}
const toggleModule = (items: Permission[], checked: boolean) => items.forEach(item => togglePermission(item.id, checked))
const savePermissions = () => {
  if (!selectedRole.value || !canManagePermissions) return
  const role = selectedRole.value
  router.put('/roles/' + role.id, {
    name: role.name,
    slug: role.slug,
    description: role.description ?? '',
    scope: role.scope,
    agency_id: role.agency_id ?? '',
    parent_id: roleForm.parent_id,
    permission_ids: roleForm.permission_ids,
    denied_permission_ids: roleForm.denied_permission_ids,
  }, { preserveScroll: true })
}
const permissionCount = computed(() => effectivePermissionIds.value.length)
</script>

<template>
  <Head title="نقش‌ها و دسترسی‌ها" />
  <AppLayout>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="mb-1 flex items-center gap-2 text-xs font-semibold text-slate-500"><ShieldCheck class="size-4 text-violet-600" /> مدیریت دسترسی‌ها</div>
        <h1 class="text-2xl font-extrabold text-slate-950">نقش‌ها و دسترسی‌ها</h1>
        <p class="mt-1 text-sm text-slate-500">نقش را انتخاب کنید و مجوزهای آن را روشن یا خاموش کنید.</p>
      </div>
      <button v-if="canCreate" class="app-button-primary" @click="openCreate"><Plus class="size-4" /> نقش جدید</button>
    </div>

    <div dir="rtl" class="grid min-w-0 gap-4 xl:grid-cols-[minmax(240px,0.72fr)_minmax(0,1.28fr)]">
      <!-- Role tree: first grid track stays on the right in RTL -->
      <aside class="app-surface min-w-0 overflow-hidden">
        <div class="border-b border-slate-100 p-4">
          <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><GitBranch class="size-4 text-violet-600" /> درخت نقش‌ها</h2>
          <div class="relative mt-3">
            <Search class="absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input v-model="roleSearch" class="app-field w-full pr-9" placeholder="جست‌وجوی نقش…" />
          </div>
          <div class="mt-2 flex gap-2">
            <button type="button" class="app-button-secondary h-8 px-2 text-xs" @click="expandedRoles = new Set(props.roles.map(role => role.id))">باز کردن همه</button>
            <button type="button" class="app-button-secondary h-8 px-2 text-xs" @click="expandedRoles = new Set()">بستن همه</button>
          </div>
        </div>
        <div class="max-h-[70vh] overflow-y-auto bg-slate-50/60 p-3">
          <div v-if="treeRows.length" class="space-y-1.5">
            <div v-for="{ role, depth, hasChildren } in treeRows" :key="role.id"
              class="group relative flex min-w-0 items-center gap-1.5 rounded-xl border px-2 py-1.5 transition-colors"
              :class="selectedRoleId === role.id ? 'border-violet-200 bg-white shadow-sm ring-1 ring-violet-100' : 'border-transparent bg-white/70 hover:border-slate-200 hover:bg-white'">
              <span v-if="depth > 0" class="pointer-events-none absolute bottom-1/2 right-3 h-[calc(100%+0.5rem)] w-px bg-slate-200" :style="{ right: (12 + (depth - 1) * 16) + 'px' }"></span>
              <span v-if="depth > 0" class="pointer-events-none absolute right-3 top-1/2 h-px w-3 bg-slate-200" :style="{ right: (12 + (depth - 1) * 16) + 'px' }"></span>
              <div class="flex shrink-0 items-center" :style="{ paddingRight: (depth * 16) + 'px' }">
                <button type="button" class="flex size-7 items-center justify-center rounded-lg transition-colors"
                  :class="hasChildren ? 'text-slate-500 hover:bg-violet-50 hover:text-violet-700' : 'text-slate-300'"
                  :disabled="!hasChildren" :aria-label="hasChildren ? (expandedRoles.has(role.id) ? 'بستن زیرنقش‌ها' : 'باز کردن زیرنقش‌ها') : 'نقش بدون زیرنقش'"
                  @click="toggleRoleExpanded(role.id)">
                  <ChevronDown v-if="hasChildren" class="size-4 transition-transform" :class="{ '-rotate-90': !expandedRoles.has(role.id) }" />
                  <span v-else class="size-1.5 rounded-full bg-current" />
                </button>
              </div>
              <button type="button" class="min-w-0 flex-1 rounded-lg py-1.5 text-right" @click="selectedRoleId = role.id; roleForm.permission_ids = [...role.direct_permission_ids]; roleForm.denied_permission_ids = [...role.denied_permission_ids]; roleForm.parent_id = role.parent_id ?? ''; roleForm.scope = role.scope; roleForm.agency_id = role.agency_id ?? ''">
                <span class="flex min-w-0 items-center gap-1.5">
                  <span class="truncate text-xs font-semibold" :class="selectedRoleId === role.id ? 'text-violet-900' : 'text-slate-800'">{{ role.name }}</span>
                  <span v-if="role.is_system" class="shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 text-[9px] font-medium text-slate-500">سیستمی</span>
                </span>
                <span class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[10px] text-slate-500">
                  <span>{{ scopeLabel(role) }}</span>
                  <span class="text-slate-300">•</span>
                  <span>{{ role.effective_permission_ids.length.toLocaleString('fa-IR') }} مجوز</span>
                  <span class="text-slate-300">•</span>
                  <span>{{ role.users_count.toLocaleString('fa-IR') }} کاربر</span>
                </span>
              </button>
              <div class="flex shrink-0 items-center gap-0.5 opacity-70 transition-opacity group-hover:opacity-100">
                <button v-if="canEdit && (!role.is_system || canEditSystemRoles) && role.scope !== 'agency_template'" type="button" class="flex size-7 items-center justify-center rounded-lg text-slate-400 hover:bg-violet-50 hover:text-violet-700" title="ویرایش نقش" @click="openEdit(role)"><Pencil class="size-3.5" /></button>
                <button v-if="canDelete && !role.is_system && role.scope !== 'agency_template' && !hasChildren" type="button" class="flex size-7 items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="حذف نقش" @click="removeRole(role)"><Trash2 class="size-3.5" /></button>
              </div>
            </div>
          </div>
          <div v-else class="rounded-xl border border-dashed border-slate-200 bg-white px-4 py-8 text-center text-xs text-slate-500">نقشی پیدا نشد.</div>
        </div>
      </aside>

      <section class="app-surface min-w-0 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-4">
          <div>
            <h2 class="flex items-center gap-2 text-base font-bold text-slate-900"><KeyRound class="size-4 text-violet-600" /> مجوزهای نقش</h2>
            <p class="mt-1 text-xs text-slate-500">{{ selectedRole ? 'نقش «' + selectedRole.name + '» · ' + permissionCount.toLocaleString('fa-IR') + ' مجوز فعال' : 'برای دیدن دسترسی‌ها، یک نقش از درخت انتخاب کنید.' }}</p>
          </div>
          <span v-if="selectedRole" class="rounded-full bg-violet-50 px-3 py-1 text-xs font-semibold text-violet-700">{{ scopeLabel(selectedRole) }}</span>
        </div>
        <div v-if="!selectedRole" class="flex min-h-[420px] flex-col items-center justify-center px-6 text-center">
          <LockKeyhole class="size-10 text-slate-300" />
          <p class="mt-3 text-sm font-semibold text-slate-700">هنوز نقشی انتخاب نشده</p>
          <p class="mt-1 text-xs text-slate-500">از فهرست سمت راست روی یک نقش بزنید.</p>
        </div>
        <div v-else>
          <div v-if="selectedRole.parent" class="mx-4 mt-3 rounded-lg bg-violet-50 px-3 py-2 text-xs text-violet-800">این نقش از «{{ selectedRole.parent.name }}» مجوز به ارث می‌برد.</div>
          <div class="flex items-center justify-between gap-3 px-4 pt-3">
            <div class="relative min-w-0 flex-1">
              <Search class="absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
              <input v-model="permissionSearch" class="app-field w-full pr-9" placeholder="جست‌وجوی مجوز…" />
            </div>
            <span class="whitespace-nowrap text-xs text-slate-500">{{ permissionCount.toLocaleString('fa-IR') }} فعال</span>
          </div>
          <div v-if="!canManagePermissions" class="m-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">دسترسی لازم برای تغییر مجوزها را ندارید.</div>
          <div v-else class="max-h-[65vh] overflow-y-auto p-4">
            <div class="space-y-2">
              <section v-for="[module, items] in groupedPermissions" :key="module" class="overflow-hidden rounded-lg border border-slate-200">
                <div class="flex items-center gap-2 bg-slate-50 px-3 py-2">
                  <button type="button" class="flex min-w-0 flex-1 items-center gap-2 text-right" @click="toggleModuleExpanded(module)">
                    <ChevronDown class="size-4 text-slate-400" :class="{ '-rotate-90': !expandedModules.has(module) }" />
                    <span class="truncate text-xs font-bold text-slate-800">{{ moduleNames[module] || module }}</span>
                    <span class="text-[10px] text-slate-500">{{ moduleState(items).checked }}/{{ items.length }}</span>
                  </button>
                  <button type="button" class="text-[10px] font-semibold text-violet-700" @click="toggleModule(items, !moduleState(items).all)">{{ moduleState(items).all ? 'لغو انتخاب' : 'انتخاب همه' }}</button>
                </div>
                <div v-if="expandedModules.has(module)" class="divide-y divide-slate-100">
                  <label v-for="permission in items" :key="permission.id" class="flex cursor-pointer items-start gap-3 px-3 py-2.5 hover:bg-violet-50/40">
                    <input :checked="isPermissionChecked(permission.id)" type="checkbox" class="mt-0.5 size-4 accent-violet-700" @change="togglePermission(permission.id, ($event.target as HTMLInputElement).checked)" />
                    <span class="min-w-0 flex-1">
                      <span class="flex flex-wrap items-center gap-1.5 text-xs font-medium text-slate-700">{{ permission.name }} <span v-if="isPermissionDenied(permission.id)" class="rounded bg-rose-50 px-1.5 py-0.5 text-[9px] text-rose-700">مستثنا</span><span v-else-if="isPermissionInherited(permission.id)" class="rounded bg-violet-50 px-1.5 py-0.5 text-[9px] text-violet-700">ارثی</span><span v-else-if="roleForm.permission_ids.includes(permission.id)" class="rounded bg-sky-50 px-1.5 py-0.5 text-[9px] text-sky-700">مستقیم</span></span>
                      <span class="mt-0.5 block break-all text-[10px] text-slate-400" dir="ltr">{{ permission.slug }}</span>
                    </span>
                  </label>
                </div>
              </section>
              <div v-if="!groupedPermissions.length" class="rounded-xl border border-dashed border-slate-200 px-4 py-10 text-center"><KeyRound class="mx-auto size-7 text-slate-300" /><p class="mt-2 text-sm font-semibold text-slate-700">مجوزی برای نمایش وجود ندارد</p><p class="mt-1 text-xs leading-5 text-slate-500">اگر این بخش خالی است، ابتدا مجوزها را از «استخر مجوزها» در سامانه ثبت یا بررسی کنید.</p></div>
            </div>
          </div>
          <div v-if="canManagePermissions" class="flex items-center justify-between border-t border-slate-100 bg-white px-4 py-3">
            <p class="text-[10px] text-slate-500">برای ثبت تغییرات، ذخیره را بزنید.</p>
            <button type="button" class="app-button-primary" @click="savePermissions"><Save class="size-4" /> ذخیره مجوزها</button>
          </div>
        </div>
      </section>
    </div>

    <!-- Simple role details popup -->
    <div v-if="showRoleDialog" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/25 p-3 backdrop-blur-[2px] sm:p-4" @click.self="closeDialog">
      <form class="app-surface flex max-h-[calc(100vh-1.5rem)] w-full max-w-lg flex-col overflow-hidden shadow-2xl sm:max-h-[calc(100vh-2rem)]" @submit.prevent="submitRole">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
          <div><h2 class="text-lg font-bold text-slate-900">{{ editingId ? 'ویرایش نقش' : 'ایجاد نقش جدید' }}</h2><p class="mt-1 text-xs text-slate-500">نام و جایگاه نقش را مشخص کنید.</p></div>
          <button type="button" class="flex size-8 items-center justify-center rounded-lg hover:bg-slate-100" @click="closeDialog"><X class="size-4" /></button>
        </div>
        <div class="space-y-3 overflow-y-auto p-4 sm:p-5">
          <div><label for="role-name" class="mb-1 block text-xs font-semibold text-slate-600">نام نقش <span class="text-rose-500">*</span></label><input id="role-name" v-model="roleForm.name" class="app-field w-full" placeholder="مثلاً مدیر فروش" /><p v-if="roleForm.errors.name" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.name }}</p></div>
          <div><label for="role-slug" class="mb-1 block text-xs font-semibold text-slate-600">شناسه فنی <span class="text-rose-500">*</span></label><input id="role-slug" v-model="roleForm.slug" dir="ltr" class="app-field w-full text-left" placeholder="sales.manager" /><p v-if="roleForm.errors.slug" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.slug }}</p></div>
          <div v-if="isSystemAdmin && !editingId"><label class="mb-1 block text-xs font-semibold text-slate-600">محدوده</label><select v-model="roleForm.scope" class="app-field w-full"><option value="company">شرکت</option><option value="agency">نمایندگی</option><option value="agency_template">قالب نمایندگی</option></select></div>
          <div v-if="roleForm.scope === 'agency' && isSystemAdmin"><label class="mb-1 block text-xs font-semibold text-slate-600">نمایندگی</label><select v-model="roleForm.agency_id" class="app-field w-full"><option value="">انتخاب نمایندگی</option><option v-for="agency in agencies" :key="agency.id" :value="agency.id">{{ agency.name }} ({{ agency.code }})</option></select><p v-if="roleForm.errors.agency_id" class="mt-1 text-xs text-rose-600">{{ roleForm.errors.agency_id }}</p></div>
          <div><label class="mb-1 block text-xs font-semibold text-slate-600">نقش والد (اختیاری)</label><select v-model="roleForm.parent_id" class="app-field w-full"><option value="">بدون والد</option><option v-for="role in eligibleParents" :key="role.id" :value="role.id">{{ role.name }} — {{ scopeLabel(role) }}</option></select></div>
          <div v-if="!editingId"><label class="mb-1 block text-xs font-semibold text-slate-600">کپی دسترسی از نقش (اختیاری)</label><select v-model="roleForm.clone_from_id" class="app-field w-full"><option value="">بدون کپی</option><option v-for="role in props.roles.filter(r => r.id !== editingId)" :key="role.id" :value="role.id">{{ role.name }}</option></select></div>
          <div><label for="role-description" class="mb-1 block text-xs font-semibold text-slate-600">توضیح کوتاه (اختیاری)</label><textarea id="role-description" v-model="roleForm.description" rows="2" class="app-field h-auto w-full py-2.5" placeholder="مسئولیت این نقش…" /></div>
        </div>
        <div class="flex shrink-0 justify-end gap-2 border-t border-slate-100 px-5 py-3"><button type="button" class="app-button-secondary" @click="closeDialog">انصراف</button><button type="submit" class="app-button-primary" :disabled="roleForm.processing"><Save class="size-4" /> {{ roleForm.processing ? 'در حال ذخیره…' : 'ذخیره نقش' }}</button></div>
      </form>
    </div>
  </AppLayout>
</template>
