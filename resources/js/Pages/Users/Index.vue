<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

type UserRow = {
  id: string; name: string; last_name: string | null; employee_code: string | null
  email: string; phone: string | null; user_type: string; status: string
  created_at: string | null
  manager: { id: string; name: string; last_name: string | null } | null
}
type PageLink = { url: string | null; label: string; active: boolean }

const props = defineProps<{
  users: { data: UserRow[]; current_page: number; last_page: number; total: number; links: PageLink[] }
  filters: { search: string; status: string; per_page: number }
  canCreate: boolean
}>()

const filtersForm = useForm({
  search: props.filters.search ?? '',
  status: props.filters.status ?? '',
  per_page: props.filters.per_page ?? 15,
})
const applyFilters = () => router.get('/users', {
  search: filtersForm.search.trim() || undefined,
  status: filtersForm.status || undefined,
  per_page: filtersForm.per_page,
}, { preserveState: true, preserveScroll: true, replace: true })
const clearFilters = () => {
  filtersForm.search = ''
  filtersForm.status = ''
  filtersForm.per_page = 15
  applyFilters()
}
const userTypeLabels: Record<string, string> = {
  admin: 'مدیر ارشد', agency_admin: 'مدیر نمایندگی',
  unit_manager: 'مدیر واحد', employee: 'کارمند',
}
</script>

<template>
  <Head title="مدیریت کاربران" />
  <AppLayout>
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div>
        <p class="mb-2 text-sm text-slate-500">مدیریت دسترسی و اعضای سازمان</p>
        <h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">کاربران</h1>
        <p class="mt-2 text-sm text-slate-500">فهرست کاربران در محدوده دسترسی حساب شما</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500">
        {{ users.total.toLocaleString('fa-IR') }} کاربر
      </div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
      <form class="grid gap-3 md:grid-cols-[minmax(0,1fr)_180px_130px_auto]" @submit.prevent="applyFilters">
        <div>
          <label for="user-search" class="mb-1.5 block text-xs font-semibold text-slate-600">جست‌وجو</label>
          <input id="user-search" v-model="filtersForm.search" type="search" placeholder="نام، ایمیل یا کد پرسنلی"
            class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm outline-none transition focus:border-purple-500 focus:bg-white focus:ring-4 focus:ring-purple-500/10" />
        </div>
        <div>
          <label for="user-status" class="mb-1.5 block text-xs font-semibold text-slate-600">وضعیت</label>
          <select id="user-status" v-model="filtersForm.status"
            class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm outline-none focus:border-purple-500 focus:bg-white focus:ring-4 focus:ring-purple-500/10">
            <option value="">همه وضعیت‌ها</option><option value="active">فعال</option><option value="inactive">غیرفعال</option>
          </select>
        </div>
        <div>
          <label for="user-per-page" class="mb-1.5 block text-xs font-semibold text-slate-600">تعداد در صفحه</label>
          <select id="user-per-page" v-model.number="filtersForm.per_page"
            class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 text-sm outline-none focus:border-purple-500 focus:bg-white focus:ring-4 focus:ring-purple-500/10">
            <option :value="15">۱۵</option><option :value="25">۲۵</option><option :value="50">۵۰</option><option :value="100">۱۰۰</option>
          </select>
        </div>
        <div class="flex items-end gap-2">
          <button type="submit" class="h-11 rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:opacity-90">اعمال</button>
          <button type="button" class="h-11 rounded-xl border border-slate-200 px-3 text-sm font-medium text-slate-600 transition hover:bg-slate-50" @click="clearFilters">پاک‌کردن</button>
        </div>
      </form>
    </section>

    <section class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="overflow-x-auto">
        <table class="w-full min-w-[780px] text-right text-sm">
          <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
            <tr><th class="px-5 py-4">کاربر</th><th class="px-5 py-4">کد پرسنلی</th><th class="px-5 py-4">نوع حساب</th><th class="px-5 py-4">مدیر مستقیم</th><th class="px-5 py-4">وضعیت</th></tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="user in users.data" :key="user.id" class="transition hover:bg-slate-50/70">
              <td class="px-5 py-4"><p class="font-semibold text-slate-800">{{ user.name }} {{ user.last_name || '' }}</p><p class="mt-1 text-xs text-slate-500" dir="ltr">{{ user.email }}</p></td>
              <td class="px-5 py-4 text-slate-600">{{ user.employee_code || '—' }}</td>
              <td class="px-5 py-4 text-slate-600">{{ userTypeLabels[user.user_type] || user.user_type }}</td>
              <td class="px-5 py-4 text-slate-600">{{ user.manager ? (user.manager.name + ' ' + (user.manager.last_name || '')) : '—' }}</td>
              <td class="px-5 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold" :class="user.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">{{ user.status === 'active' ? 'فعال' : 'غیرفعال' }}</span></td>
            </tr>
            <tr v-if="users.data.length === 0"><td colspan="5" class="px-5 py-14 text-center"><p class="font-semibold text-slate-700">کاربری پیدا نشد</p><p class="mt-2 text-xs text-slate-400">عبارت جست‌وجو یا فیلتر وضعیت را تغییر دهید.</p></td></tr>
          </tbody>
        </table>
      </div>
      <div class="flex flex-col justify-between gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
        <p class="text-xs text-slate-500">صفحه {{ users.current_page.toLocaleString('fa-IR') }} از {{ users.last_page.toLocaleString('fa-IR') }}</p>
        <nav class="flex flex-wrap items-center gap-1" aria-label="صفحه‌بندی کاربران">
          <template v-for="link in users.links" :key="link.label">
            <span v-if="!link.url" class="cursor-not-allowed rounded-lg px-3 py-2 text-xs text-slate-300" v-html="link.label" />
            <Link v-else :href="link.url" preserve-scroll class="rounded-lg px-3 py-2 text-xs transition"
              :class="link.active ? 'bg-primary text-primary-foreground' : 'text-slate-600 hover:bg-slate-100'" v-html="link.label" />
          </template>
        </nav>
      </div>
    </section>
  </AppLayout>
</template>
