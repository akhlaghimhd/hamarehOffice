<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import TeamIllustration from '@/Components/Illustrations/TeamIllustration.vue'
import UserAvatar from '@/Components/UserAvatar.vue'
import { UsersRound, Search, SlidersHorizontal, RotateCcw, ChevronLeft, ShieldCheck, Plus, Pencil, Trash2, ArrowUpDown, ArrowUp, ArrowDown, FileSpreadsheet, FileText } from 'lucide-vue-next'

type UserRow = {
  id: string; public_id: string; avatar_path: string | null; name: string; last_name: string | null; employee_code: string | null
  email: string; phone: string | null; user_type: string; status: string
  created_at: string | null
  roles: { id: string; name: string; slug: string }[]
}
type PageLink = { url: string | null; label: string; active: boolean }
type SortKey = 'name' | 'email' | 'employee_code' | 'user_type' | 'status' | 'created_at'

const props = defineProps<{
  users: { data: UserRow[]; current_page: number; last_page: number; total: number; links: PageLink[] }
  filters: { search: string; status: string; scope: string; per_page: number; sort: SortKey; direction: 'asc' | 'desc' }
  canCreate: boolean; canEdit: boolean; canDelete: boolean; canManageRoles: boolean; canFilterScope: boolean
}>()

const search = ref(props.filters.search ?? '')
const status = ref(props.filters.status ?? '')
const scope = ref(props.filters.scope ?? '')
const perPage = ref(props.filters.per_page ?? 10)
let searchTimer: ReturnType<typeof setTimeout> | undefined
let suppressFilterWatch = false

const visitFiltered = (immediate = false) => {
  if (searchTimer) clearTimeout(searchTimer)
  const execute = () => {
    router.get('/users', {
      search: search.value.trim() || undefined,
      status: status.value || undefined,
      scope: scope.value || undefined,
      per_page: perPage.value,
      sort: props.filters.sort,
      direction: props.filters.direction,
      page: 1,
    }, { preserveState: true, preserveScroll: true, replace: true })
  }
  if (immediate) execute()
  else searchTimer = setTimeout(execute, 350)
}
watch([search, status, scope, perPage], ([nextSearch, nextStatus, nextScope, nextPerPage], [oldSearch, oldStatus, oldScope, oldPerPage]) => {
  if (suppressFilterWatch) { suppressFilterWatch = false; return }
  const otherFilterChanged = nextStatus !== oldStatus || nextScope !== oldScope || nextPerPage !== oldPerPage
  visitFiltered(otherFilterChanged || nextSearch === oldSearch)
})
watch(() => [props.filters.search, props.filters.status, props.filters.scope, props.filters.per_page] as const, ([nextSearch, nextStatus, nextScope, nextPerPage]) => {
  if (nextSearch === search.value && nextStatus === status.value && nextScope === scope.value && nextPerPage === perPage.value) return
  suppressFilterWatch = true
  search.value = nextSearch ?? ''
  status.value = nextStatus ?? ''
  scope.value = nextScope ?? ''
  perPage.value = nextPerPage ?? 10
})
onBeforeUnmount(() => { if (searchTimer) clearTimeout(searchTimer) })

const clearFilters = () => {
  suppressFilterWatch = true
  search.value = ''
  status.value = ''
  scope.value = ''
  perPage.value = 10
  if (searchTimer) clearTimeout(searchTimer)
  router.get('/users', { per_page: 10, sort: 'name', direction: 'asc', page: 1 }, { preserveState: true, preserveScroll: true, replace: true })
  nextTick(() => { suppressFilterWatch = false })
}
const sortBy = (key: SortKey) => {
  const direction = props.filters.sort === key && props.filters.direction === 'asc' ? 'desc' : 'asc'
  router.get('/users', {
    search: search.value.trim() || undefined, status: status.value || undefined, scope: scope.value || undefined,
    per_page: perPage.value, sort: key, direction, page: 1,
  }, { preserveState: true, preserveScroll: true, replace: true })
}
const exportQuery = computed(() => {
  const params = new URLSearchParams()
  if (search.value.trim()) params.set('search', search.value.trim())
  if (status.value) params.set('status', status.value)
  if (scope.value) params.set('scope', scope.value)
  params.set('sort', props.filters.sort)
  params.set('direction', props.filters.direction)
  const query = params.toString()
  return query ? '?' + query : ''
})
const sortIcon = (key: SortKey) => props.filters.sort !== key ? ArrowUpDown : props.filters.direction === 'asc' ? ArrowUp : ArrowDown
const removeUser = (user: UserRow) => {
  if (!window.confirm(`کاربر «${fullName(user)}» حذف نرم شود؟`)) return
  router.delete(`/users/${user.public_id}`, { preserveScroll: true })
}
const fullName = (user: UserRow) => [user.name, user.last_name].filter(Boolean).join(' ')
const initial = (user: UserRow) => fullName(user).trim().charAt(0) || 'هـ'
const pageLabel = (label: string) => {
  const clean = label.replace(/<[^>]*>/g, '').replace(/&laquo;|&raquo;/g, '').trim()
  if (/previous/i.test(clean)) return 'قبلی'
  if (/next/i.test(clean)) return 'بعدی'
  return clean.replace(/[0-9]/g, digit => '۰۱۲۳۴۵۶۷۸۹'[Number(digit)])
}
</script>

<template>
  <Head title="مدیریت کاربران" />
  <AppLayout>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="min-w-0">
        <div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-500">
          <span class="flex size-7 items-center justify-center rounded-lg bg-violet-100 text-violet-800"><ShieldCheck class="size-4" /></span>
          مدیریت اعضا و دسترسی‌ها <ChevronLeft class="size-3.5 text-slate-300" /><span class="text-slate-400">کاربران</span>
        </div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl">کاربران</h1>
        <p class="mt-1.5 text-sm text-slate-500">اعضای سازمان و وضعیت حساب‌ها را مدیریت کنید.</p>
      </div>
      <div class="flex items-center justify-between gap-3 sm:justify-end">
        <div class="flex items-center gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2">
          <UsersRound class="size-4 text-violet-600" />
          <span class="text-xs text-slate-500">کل کاربران</span>
          <strong class="text-sm tabular-nums text-slate-900">{{ users.total.toLocaleString('fa-IR') }}</strong>
        </div>
        <div class="flex flex-wrap gap-2"><Link :href="`/users/export/excel${exportQuery}`" class="app-button-secondary h-10 px-3 text-xs"><FileSpreadsheet class="size-4 text-emerald-600" /> اکسل</Link><Link :href="`/users/export/pdf${exportQuery}`" class="app-button-secondary h-10 px-3 text-xs"><FileText class="size-4 text-rose-600" /> PDF</Link><Link v-if="canCreate" href="/users/create" class="app-button-primary h-10 whitespace-nowrap px-3 text-xs"><Plus class="size-4" /> ایجاد کاربر</Link></div>
      </div>
    </div>

    <!-- Search/filter controls and results are one connected surface -->
    <section class="app-surface overflow-hidden">
      <div class="border-b border-slate-100 px-4 py-3.5 sm:px-5">
        <div class="mb-3 flex items-center gap-2">
          <div class="flex size-8 items-center justify-center rounded-lg bg-violet-50 text-violet-700"><SlidersHorizontal class="size-4" /></div>
          <div>
            <h2 class="text-sm font-bold text-slate-800">جست‌وجو و فیلتر</h2>
            <p class="text-[11px] text-slate-400">نتایج به‌صورت خودکار به‌روزرسانی می‌شوند</p>
          </div>
          <span class="mr-auto inline-flex items-center gap-1.5 text-[11px] text-slate-400"><span class="size-1.5 rounded-full bg-emerald-500" /> {{ users.total.toLocaleString('fa-IR') }} کاربر</span>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_160px_170px_140px_auto] sm:items-end">
          <div class="min-w-0">
            <label for="user-search" class="mb-1.5 block text-xs font-semibold text-slate-600">جست‌وجوی کاربر</label>
            <div class="relative">
              <Search class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
              <input id="user-search" v-model="search" type="search" placeholder="نام، ایمیل یا کد پرسنلی" class="app-field w-full pr-10" />
            </div>
          </div>
          <div>
            <label for="user-status" class="mb-1.5 block text-xs font-semibold text-slate-600">وضعیت حساب</label>
            <div class="relative">
              <select id="user-status" v-model="status" class="app-field w-full appearance-none pl-9 pr-3">
                <option value="">همه وضعیت‌ها</option><option value="active">فعال</option><option value="inactive">غیرفعال</option>
              </select>
              <ChevronLeft class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 -rotate-90 text-slate-400" />
            </div>
          </div>
          <div v-if="canFilterScope">
            <label for="user-scope" class="mb-1.5 block text-xs font-semibold text-slate-600">محدوده کاربران</label>
            <select id="user-scope" v-model="scope" class="app-field w-full">
              <option value="">همه محدوده‌ها</option><option value="company">شرکت</option><option value="agency">نمایندگی‌ها</option>
            </select>
          </div>
          <div>
            <label for="user-per-page" class="mb-1.5 block text-xs font-semibold text-slate-600">تعداد در صفحه</label>
            <div class="relative">
              <select id="user-per-page" v-model.number="perPage" class="app-field w-full appearance-none pl-9 pr-3">
                <option :value="10">۱۰ مورد</option><option :value="25">۲۵ مورد</option><option :value="50">۵۰ مورد</option>
              </select>
              <ChevronLeft class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 -rotate-90 text-slate-400" />
            </div>
          </div>
          <button type="button" class="app-button-secondary h-11 whitespace-nowrap px-3" @click="clearFilters"><RotateCcw class="size-4" /> پاک‌کردن فیلتر</button>
        </div>
      </div>

      <div class="flex flex-col justify-between gap-2 border-b border-slate-100 bg-slate-50/60 px-4 py-3 sm:flex-row sm:items-center sm:px-5">
        <div>
          <h2 class="text-sm font-bold text-slate-800">فهرست اعضا</h2>
          <p class="mt-0.5 text-[11px] text-slate-400">برای مرتب‌سازی، عنوان ستون را انتخاب کنید.</p>
        </div>
        <span class="text-[11px] font-medium text-slate-500">{{ users.data.length.toLocaleString('fa-IR') }} نتیجه در این صفحه</span>
      </div>

      <div class="hidden xl:block">
        <table class="w-full min-w-[880px] table-fixed text-right text-sm">
          <thead class="bg-white text-[11px] font-bold text-slate-500">
            <tr>
              <th class="px-5 py-3"><button class="inline-flex items-center gap-1.5" @click="sortBy('name')">کاربر <component :is="sortIcon('name')" class="size-3.5" /></button></th>
              <th class="px-4 py-3"><button class="inline-flex items-center gap-1.5" @click="sortBy('employee_code')">کد پرسنلی <component :is="sortIcon('employee_code')" class="size-3.5" /></button></th>
              <th class="px-4 py-3">نقش‌های کاربر</th>
              <th class="px-4 py-3"><button class="inline-flex items-center gap-1.5" @click="sortBy('status')">وضعیت <component :is="sortIcon('status')" class="size-3.5" /></button></th>
              <th class="px-5 py-3 text-left">عملیات</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="user in users.data" :key="user.id" class="users-row-motion group transition-colors hover:bg-violet-50/35">
              <td class="px-5 py-3.5"><div class="flex items-center gap-3"><UserAvatar :avatar-path="user.avatar_path" :name="fullName(user)" size="sm" /><div class="min-w-0"><p class="font-bold text-slate-800">{{ fullName(user) }}</p><p class="mt-0.5 truncate text-xs text-slate-400" dir="ltr">{{ user.email }}</p></div></div></td>
              <td class="px-4 py-3.5 text-xs text-slate-600">{{ user.employee_code || '—' }}</td>
              <td class="px-4 py-3.5"><div v-if="user.roles?.length" class="flex flex-wrap gap-1"><span v-for="role in user.roles.slice(0, 2)" :key="role.id" class="rounded-md bg-violet-50 px-2 py-1 text-[10px] font-semibold text-violet-700">{{ role.name }}</span><span v-if="user.roles.length > 2" class="rounded-md bg-slate-100 px-2 py-1 text-[10px] text-slate-500">+{{ user.roles.length - 2 }}</span></div><span v-else class="text-xs text-slate-400">بدون نقش</span></td>
              <td class="px-4 py-3.5"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold" :class="user.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"><span class="size-1.5 rounded-full" :class="user.status === 'active' ? 'bg-emerald-500' : 'bg-slate-400'" />{{ user.status === 'active' ? 'فعال' : 'غیرفعال' }}</span></td>
              <td class="px-5 py-3.5"><div class="flex justify-end gap-1.5"><Link v-if="canEdit" :href="`/users/${user.public_id}/edit`" class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-700" :aria-label="`ویرایش ${fullName(user)}`" title="ویرایش"><Pencil class="size-3.5" /></Link><button v-if="canDelete" type="button" class="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600" :aria-label="`حذف ${fullName(user)}`" title="حذف نرم" @click="removeUser(user)"><Trash2 class="size-3.5" /></button></div></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="space-y-2.5 p-3 xl:hidden">
        <article v-for="user in users.data" :key="user.id" class="users-row-motion rounded-xl border border-slate-100 bg-white p-3">
          <div class="flex items-start gap-3"><UserAvatar :avatar-path="user.avatar_path" :name="fullName(user)" /><div class="min-w-0 flex-1"><div class="flex items-start justify-between gap-2"><div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{ fullName(user) }}</p><p class="mt-0.5 break-all text-[11px] text-slate-400" dir="ltr">{{ user.email }}</p></div><span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-bold" :class="user.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">{{ user.status === 'active' ? 'فعال' : 'غیرفعال' }}</span></div>
          <div class="mt-2 grid grid-cols-2 gap-2 border-t border-slate-100 pt-2"><div><p class="text-[10px] text-slate-400">کد پرسنلی</p><p class="mt-0.5 text-xs text-slate-700" dir="ltr">{{ user.employee_code || '—' }}</p></div><div><p class="text-[10px] text-slate-400">نقش‌ها</p><p class="mt-0.5 truncate text-xs text-slate-700">{{ user.roles?.length ? user.roles.map(role => role.name).join('، ') : 'بدون نقش' }}</p></div></div>
          <div class="mt-2 flex justify-end gap-2"><Link v-if="canEdit" :href="`/users/${user.id}/edit`" class="app-button-secondary h-8 px-2.5 text-xs"><Pencil class="size-3.5" /> ویرایش</Link><button v-if="canDelete" type="button" class="app-button-secondary h-8 px-2.5 text-xs text-rose-600" @click="removeUser(user)"><Trash2 class="size-3.5" /> حذف</button></div>
          </div></div>
        </article>
      </div>

      <div v-if="users.data.length === 0" class="px-5 py-10 text-center">
        <TeamIllustration class="mx-auto" /><p class="mt-3 font-bold text-slate-700">کاربری پیدا نشد</p><p class="mt-1.5 text-xs text-slate-400">عبارت جست‌وجو یا فیلتر وضعیت را تغییر دهید.</p>
      </div>

      <div class="flex flex-col justify-between gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:px-5">
        <p class="text-[11px] text-slate-500">صفحه {{ users.current_page.toLocaleString('fa-IR') }} از {{ users.last_page.toLocaleString('fa-IR') }}</p>
        <nav class="flex flex-wrap items-center gap-1" aria-label="صفحه‌بندی کاربران">
          <template v-for="link in users.links" :key="link.label"><span v-if="!link.url" class="cursor-not-allowed rounded-lg px-3 py-2 text-xs text-slate-300">{{ pageLabel(link.label) }}</span><Link v-else :href="link.url" preserve-scroll class="rounded-lg px-3 py-2 text-xs font-semibold transition" :class="link.active ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'">{{ pageLabel(link.label) }}</Link></template>
        </nav>
      </div>
    </section>
  </AppLayout>
</template>
