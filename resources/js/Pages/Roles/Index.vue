<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, ref, watch } from 'vue'
import { Plus, Search, Pencil, Trash2, ShieldCheck, Users, KeyRound, GitBranch, Building2, Network, Copy } from 'lucide-vue-next'

type Role = {
  id: string; name: string; slug: string; description: string | null; is_system: boolean
  scope: string; scope_key: string; agency_id: string | null; parent_id: string | null
  parent: { id: string; name: string } | null; users_count: number
  direct_permission_ids: string[]; denied_permission_ids: string[]; effective_permission_ids: string[]
}
type Agency = { id: string; name: string; code: string }
type RoleGroup = { key: string; title: string; subtitle: string; roles: Role[]; kind: string }
const props = defineProps<{
  roles: Role[]; agencies: Agency[]; canCreate: boolean; canEdit: boolean; canDelete: boolean
  canManagePermissions: boolean; canEditSystemRoles: boolean; isSystemAdmin: boolean
  actorAgencyId: string | null; savedRoleId?: string | null
}>()
const search = ref('')
const category = ref<'all' | 'company' | 'agency' | 'template'>('all')
const categoryTabs = [
  { key: 'all', label: 'همه نقش‌ها', icon: ShieldCheck },
  { key: 'company', label: 'شرکت', icon: Building2 },
  { key: 'agency', label: 'نمایندگی‌ها', icon: Network },
  { key: 'template', label: 'قالب نمایندگی', icon: Copy },
] as const
const selectCategory = (value: typeof category.value) => { category.value = value }
const page = ref(1)
const perPage = ref(10)
const sortBy = ref<'name_asc' | 'name_desc' | 'users_desc' | 'permissions_desc'>('name_asc')
const sortOptions = [
  { value: 'name_asc', label: 'نام نقش (الف تا ی)' },
  { value: 'name_desc', label: 'نام نقش (ی تا الف)' },
  { value: 'users_desc', label: 'بیشترین کاربران' },
  { value: 'permissions_desc', label: 'بیشترین مجوزها' },
] as const
watch([search, category, perPage, sortBy], () => { page.value = 1 })
const categoryRoles = computed(() => props.roles.filter(role => {
  if (category.value === 'company') return role.scope === 'company'
  if (category.value === 'agency') return role.scope === 'agency'
  if (category.value === 'template') return role.scope === 'agency_template'
  return true
}))
const filteredRoles = computed(() => {
  const q = search.value.trim().toLocaleLowerCase()
  const matches = categoryRoles.value.filter(role => !q || [
    role.name, role.slug, role.parent?.name ?? '', scopeLabel(role),
  ].some(value => value.toLocaleLowerCase().includes(q)))
  return matches.sort((a, b) => {
    if (sortBy.value === 'name_desc') return b.name.localeCompare(a.name, 'fa')
    if (sortBy.value === 'users_desc') return b.users_count - a.users_count || a.name.localeCompare(b.name, 'fa')
    if (sortBy.value === 'permissions_desc') return b.effective_permission_ids.length - a.effective_permission_ids.length || a.name.localeCompare(b.name, 'fa')
    return a.name.localeCompare(b.name, 'fa')
  })
})
const totalPages = computed(() => Math.max(1, Math.ceil(filteredRoles.value.length / perPage.value)))
const paginatedRoles = computed(() => {
  const start = (page.value - 1) * perPage.value
  return filteredRoles.value.slice(start, start + perPage.value)
})
const rangeStart = computed(() => filteredRoles.value.length ? (page.value - 1) * perPage.value + 1 : 0)
const rangeEnd = computed(() => Math.min(page.value * perPage.value, filteredRoles.value.length))
const goToPage = (nextPage: number) => { page.value = Math.min(Math.max(1, nextPage), totalPages.value) }
const categoryCount = (kind: string) => kind === 'all' ? props.roles.length : props.roles.filter(role => role.scope === (kind === 'template' ? 'agency_template' : kind)).length
const scopeLabel = (role: Role) => {
  if (role.scope === 'company') return 'شرکت'
  if (role.scope === 'agency_template') return 'قالب نمایندگی'
  return props.agencies.find(a => a.id === role.agency_id)?.name ?? 'نمایندگی نامشخص'
}
const roleGroups = computed<RoleGroup[]>(() => {
  const roles = paginatedRoles.value
  const groups: RoleGroup[] = []
  const company = roles.filter(role => role.scope === 'company')
  if (company.length) groups.push({ key: 'company', title: 'نقش‌های شرکت', subtitle: 'نقش‌های مربوط به شرکت اصلی', roles: company, kind: 'company' })

  const agencyRoles = roles.filter(role => role.scope === 'agency')
  const agencyIds = [...new Set(agencyRoles.map(role => role.agency_id ?? 'unknown'))]
  for (const agencyId of agencyIds) {
    const agency = props.agencies.find(item => item.id === agencyId)
    const groupRoles = agencyRoles.filter(role => (role.agency_id ?? 'unknown') === agencyId)
    groups.push({
      key: 'agency-' + agencyId,
      title: agency ? 'نقش‌های نمایندگی ' + agency.name : 'نقش‌های نمایندگی',
      subtitle: agency ? 'کد نمایندگی: ' + agency.code : 'نمایندگی ثبت‌شده در نقش پیدا نشد',
      roles: groupRoles,
      kind: 'agency',
    })
  }

  const templates = roles.filter(role => role.scope === 'agency_template')
  if (templates.length) groups.push({ key: 'templates', title: 'قالب‌های نمایندگی', subtitle: 'الگوهای قابل کپی؛ قابل انتساب مستقیم به کاربر نیستند', roles: templates, kind: 'template' })
  return groups
})
const removeRole = (role: Role) => {
  if (role.is_system || role.scope === 'agency_template') return
  if (window.confirm('نقش «' + role.name + '» حذف شود؟')) router.delete('/roles/' + role.id, { preserveScroll: true })
}
</script>

<template>
  <Head title="مدیریت نقش‌ها" />
  <AppLayout>
    <div dir="rtl" class="space-y-5">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div class="mb-1 flex items-center gap-2 text-sm font-medium text-violet-700"><ShieldCheck class="size-4" /> مدیریت دسترسی‌ها</div>
          <h1 class="text-2xl font-extrabold text-slate-950">نقش‌ها</h1>
          <p class="mt-1 text-sm text-slate-500">نقش‌های شرکت، نمایندگی‌ها و قالب‌های آماده را جداگانه مدیریت کنید.</p>
        </div>
        <Link v-if="canCreate" href="/roles/create" class="app-button-primary"><Plus class="size-4" /> ایجاد نقش</Link>
      </header>

      <section class="app-surface overflow-hidden">
        <div class="space-y-4 border-b border-slate-100 p-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="text-base font-bold text-slate-900">فهرست نقش‌ها</h2>
              <p class="mt-1 text-xs text-slate-500">{{ filteredRoles.length.toLocaleString('fa-IR') }} نقش در این فهرست</p>
            </div>
            <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto">
              <div class="relative min-w-[220px] flex-1 sm:flex-none">
                <Search class="absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
                <input v-model="search" class="app-field w-full pr-9" placeholder="جست‌وجوی نام، شناسه یا والد…" />
              </div>
              <select v-model="sortBy" class="app-field min-w-[180px]" aria-label="مرتب‌سازی نقش‌ها">
                <option v-for="option in sortOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
              </select>
            </div>
          </div>

          <div class="flex flex-wrap gap-2" role="tablist" aria-label="دسته‌بندی نقش‌ها">
            <button v-for="tab in categoryTabs" :key="tab.key" type="button" role="tab" :aria-selected="category === tab.key"
              class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition-colors"
              :class="category === tab.key ? 'border-violet-200 bg-violet-50 text-violet-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
              @click="selectCategory(tab.key)">
              <component :is="tab.icon" class="size-3.5" /> {{ tab.label }}
              <span class="rounded-md px-1.5 py-0.5 text-[10px]" :class="category === tab.key ? 'bg-white/80' : 'bg-slate-100'">{{ categoryCount(tab.key).toLocaleString('fa-IR') }}</span>
            </button>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[700px] text-right">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
              <tr>
                <th class="px-4 py-3">نام نقش</th>
                <th class="px-4 py-3">محدوده</th>
                <th class="px-4 py-3">نقش والد</th>
                <th class="px-4 py-3">کاربران</th>
                <th class="px-4 py-3">مجوزهای مؤثر</th>
                <th class="px-4 py-3 text-left">عملیات</th>
              </tr>
            </thead>
            <tbody v-for="group in roleGroups" :key="group.key" class="divide-y divide-slate-100">
              <tr class="bg-slate-50/90">
                <td colspan="6" class="border-y border-slate-100 px-4 py-3">
                  <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-2">
                      <Building2 v-if="group.kind === 'company'" class="size-4 shrink-0 text-violet-600" />
                      <Network v-else-if="group.kind === 'agency'" class="size-4 shrink-0 text-violet-600" />
                      <Copy v-else class="size-4 shrink-0 text-violet-600" />
                      <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-800">{{ group.title }}</p>
                        <p class="mt-0.5 truncate text-[11px] text-slate-500">{{ group.subtitle }}</p>
                      </div>
                    </div>
                    <span class="shrink-0 rounded-full bg-white px-2.5 py-1 text-[10px] font-semibold text-slate-500">{{ group.roles.length.toLocaleString('fa-IR') }} نقش</span>
                  </div>
                </td>
              </tr>
              <tr v-for="role in group.roles" :key="role.id"
                class="transition-colors hover:bg-slate-50"
                :class="savedRoleId === role.id ? 'bg-violet-50/70' : ''">
                <td class="px-4 py-3.5">
                  <div class="flex items-center gap-2">
                    <span class="font-semibold text-sm text-slate-800">{{ role.name }}</span>
                    <span v-if="role.is_system" class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">سیستمی</span>
                  </div>
                  <div class="mt-1 text-xs text-slate-400" dir="ltr">{{ role.slug }}</div>
                </td>
                <td class="px-4 py-3.5 text-sm text-slate-600">{{ scopeLabel(role) }}</td>
                <td class="px-4 py-3.5 text-sm text-slate-600">{{ role.parent?.name ?? 'بدون والد' }}</td>
                <td class="px-4 py-3.5"><span class="inline-flex items-center gap-1 text-sm text-slate-600"><Users class="size-3.5 text-slate-400" />{{ role.users_count.toLocaleString('fa-IR') }}</span></td>
                <td class="px-4 py-3.5"><span class="inline-flex items-center gap-1 text-sm text-slate-600"><KeyRound class="size-3.5 text-slate-400" />{{ role.effective_permission_ids.length.toLocaleString('fa-IR') }}</span></td>
                <td class="px-4 py-3.5">
                  <div class="flex items-center justify-end gap-1.5">
                    <Link v-if="(canEdit && (!role.is_system || canEditSystemRoles)) || canManagePermissions" :href="'/roles/' + role.id + '/edit'" class="app-button-secondary h-8 px-3 text-xs"><Pencil class="size-3.5" /> {{ canEdit ? 'ویرایش' : 'مجوزها' }}</Link>
                    <button v-if="canDelete && !role.is_system && role.scope !== 'agency_template'" type="button" class="flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="حذف نقش" @click="removeRole(role)"><Trash2 class="size-4" /></button>
                  </div>
                </td>
              </tr>
            </tbody>
            <tbody v-if="!roleGroups.length">
              <tr>
                <td colspan="6" class="px-4 py-14 text-center">
                  <GitBranch class="mx-auto size-8 text-slate-300" />
                  <p class="mt-3 text-sm font-semibold text-slate-700">نقشی پیدا نشد</p>
                  <p class="mt-1 text-xs text-slate-500">{{ search ? 'عبارت جست‌وجو را تغییر دهید.' : 'در این دسته هنوز نقشی وجود ندارد.' }}</p>
                  <Link v-if="!search && canCreate" href="/roles/create" class="app-button-primary mt-4"><Plus class="size-4" /> ایجاد نقش</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/60 px-4 py-3">
          <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
            <label class="flex items-center gap-2">
              <span>نمایش</span>
              <select v-model.number="perPage" class="app-field h-9 min-w-[76px] py-1">
                <option :value="10">۱۰</option>
                <option :value="25">۲۵</option>
                <option :value="50">۵۰</option>
              </select>
              <span>نقش در هر صفحه</span>
            </label>
            <span class="text-slate-400">{{ rangeStart.toLocaleString('fa-IR') }} تا {{ rangeEnd.toLocaleString('fa-IR') }} از {{ filteredRoles.length.toLocaleString('fa-IR') }}</span>
          </div>
          <div class="flex items-center gap-1">
            <button type="button" class="app-button-secondary h-9 px-3 text-xs" :disabled="page <= 1" @click="goToPage(page - 1)">قبلی</button>
            <span class="min-w-[88px] text-center text-xs text-slate-600">صفحه {{ page.toLocaleString('fa-IR') }} از {{ totalPages.toLocaleString('fa-IR') }}</span>
            <button type="button" class="app-button-secondary h-9 px-3 text-xs" :disabled="page >= totalPages" @click="goToPage(page + 1)">بعدی</button>
          </div>
        </div>
      </section>
    </div>
  </AppLayout>
</template>
