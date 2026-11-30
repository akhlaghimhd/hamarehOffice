<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { UsersRound, Search, SlidersHorizontal, RotateCcw, ChevronLeft, ChevronRight, UserRound, ShieldCheck, Building2, CircleCheck, CircleX, Sparkles } from 'lucide-vue-next'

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
    <div class="mb-6 flex flex-col gap-5 xl:mb-8 xl:flex-row xl:items-end xl:justify-between">
      <div class="min-w-0">
        <div class="mb-3 flex items-center gap-2 text-xs font-semibold text-slate-500">
          <span class="flex size-7 items-center justify-center rounded-lg bg-amber-100 text-amber-800"><ShieldCheck class="size-4" /></span>
          مدیریت دسترسی و اعضای سازمان
          <ChevronLeft class="size-3.5 text-slate-300" />
          <span class="text-slate-400">کاربران</span>
        </div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">کاربران</h1>
        <p class="mt-2 max-w-xl text-sm leading-7 text-slate-500">اعضای سازمان، سطح دسترسی و وضعیت حساب‌ها را در یک نگاه مدیریت کنید.</p>
      </div>
      <div class="flex items-center gap-3">
        <div class="flex items-center gap-3 rounded-2xl border border-white/80 bg-white/80 px-4 py-3 shadow-sm">
          <div class="flex size-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><UsersRound class="size-5" /></div>
          <div>
            <p class="text-[11px] font-medium text-slate-400">کاربران در محدوده شما</p>
            <p class="mt-0.5 text-xl font-extrabold tabular-nums text-slate-900">{{ users.total.toLocaleString('fa-IR') }}</p>
          </div>
        </div>
      </div>
    </div>

    <section class="brand-hero relative isolate mb-6 overflow-hidden rounded-[26px] px-5 py-6 text-white shadow-[0_22px_55px_-30px_rgba(15,23,42,.65)] sm:px-8 sm:py-8">
      <div class="hero-orbit hero-orbit-one" />
      <div class="hero-orbit hero-orbit-two" />
      <div class="hero-orbit hero-orbit-three" />
      <div class="hero-glass-tile hero-tile-main hidden sm:block"><div class="absolute inset-3 rounded-[18px] border border-white/20 bg-white/5" /></div>
      <div class="hero-glass-tile hero-tile-small hidden sm:block" />
      <div class="hero-glass-tile hero-tile-low hidden sm:block" />
      <div class="hero-orb hidden sm:block" />
      <div class="relative z-10 max-w-xl">
        <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-medium text-amber-100 backdrop-blur">
          <Sparkles class="size-3.5" /> فضای کاری هماره‌یار
        </div>
        <h2 class="text-xl font-bold leading-9 sm:text-2xl">تیم شما، یکپارچه و همیشه در جریان</h2>
        <p class="mt-2 max-w-lg text-xs leading-6 text-slate-300 sm:text-sm sm:leading-7">فهرست اعضا و وضعیت حساب‌ها را بررسی کنید؛ جست‌وجو و فیلترها به شما کمک می‌کنند سریع‌تر به فرد موردنظر برسید.</p>
        <div class="mt-5 flex flex-wrap items-center gap-3 text-xs">
          <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-2 text-slate-100"><CircleCheck class="size-4 text-emerald-300" /> {{ users.total.toLocaleString('fa-IR') }} حساب در فهرست</span>
          <span class="text-slate-400">نمایش داده‌ها مطابق محدوده دسترسی شما</span>
        </div>
      </div>
    </section>

    <section class="app-surface p-4 sm:p-5">
      <div class="mb-4 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
          <div class="flex size-9 items-center justify-center rounded-xl bg-slate-100 text-slate-700"><SlidersHorizontal class="size-4" /></div>
          <div>
            <h2 class="text-sm font-bold text-slate-800">جست‌وجو و فیلتر</h2>
            <p class="mt-0.5 text-[11px] text-slate-400">نتایج را بر اساس مشخصات کاربر محدود کنید</p>
          </div>
        </div>
      </div>
      <form class="grid gap-3 lg:grid-cols-[minmax(0,1fr)_190px_150px_auto]" @submit.prevent="applyFilters">
        <div class="relative">
          <label for="user-search" class="mb-1.5 block text-xs font-semibold text-slate-600">جست‌وجوی کاربر</label>
          <Search class="absolute right-3 top-[38px] size-4 text-slate-400" />
          <input id="user-search" v-model="filtersForm.search" type="search" placeholder="نام، ایمیل یا کد پرسنلی"
            class="app-field pr-10" />
        </div>
        <div>
          <label for="user-status" class="mb-1.5 block text-xs font-semibold text-slate-600">وضعیت حساب</label>
          <select id="user-status" v-model="filtersForm.status" class="app-field">
            <option value="">همه وضعیت‌ها</option><option value="active">فعال</option><option value="inactive">غیرفعال</option>
          </select>
        </div>
        <div>
          <label for="user-per-page" class="mb-1.5 block text-xs font-semibold text-slate-600">تعداد در صفحه</label>
          <select id="user-per-page" v-model.number="filtersForm.per_page" class="app-field">
            <option :value="15">۱۵ مورد</option><option :value="25">۲۵ مورد</option><option :value="50">۵۰ مورد</option><option :value="100">۱۰۰ مورد</option>
          </select>
        </div>
        <div class="flex items-end gap-2">
          <button type="submit" class="app-button-primary flex-1 lg:flex-none"><Search class="size-4" /> اعمال</button>
          <button type="button" class="app-button-secondary px-3" aria-label="پاک کردن فیلترها" @click="clearFilters"><RotateCcw class="size-4" /><span class="lg:hidden xl:inline">پاک‌کردن</span></button>
        </div>
      </form>
    </section>

    <section class="app-surface mt-5 overflow-hidden">
      <div class="flex flex-col justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
        <div>
          <h2 class="text-sm font-bold text-slate-800">فهرست اعضا</h2>
          <p class="mt-1 text-[11px] text-slate-400">اطلاعات حساب و وضعیت دسترسی</p>
        </div>
        <div class="inline-flex w-fit items-center gap-2 rounded-full bg-slate-100 px-3 py-1.5 text-[11px] font-semibold text-slate-600">
          <span class="size-1.5 rounded-full bg-emerald-500" /> {{ users.data.length.toLocaleString('fa-IR') }} نتیجه در این صفحه
        </div>
      </div>

      <div class="hidden overflow-x-auto md:block">
        <table class="w-full min-w-[780px] text-right text-sm">
          <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-400">
            <tr><th class="px-5 py-4">کاربر</th><th class="px-4 py-4">کد پرسنلی</th><th class="px-4 py-4">نوع حساب</th><th class="px-4 py-4">مدیر مستقیم</th><th class="px-5 py-4">وضعیت</th></tr>
          </thead>
          <tbody class="divide-y divide-slate-100/80">
            <tr v-for="user in users.data" :key="user.id" class="group transition hover:bg-amber-50/30">
              <td class="px-5 py-4">
                <div class="flex items-center gap-3">
                  <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-slate-100 to-amber-50 text-sm font-bold text-slate-700 ring-1 ring-slate-200/70 transition group-hover:scale-105">{{ initial(user) }}</div>
                  <div class="min-w-0"><p class="font-bold text-slate-800">{{ fullName(user) }}</p><p class="mt-1 truncate text-xs text-slate-400" dir="ltr">{{ user.email }}</p></div>
                </div>
              </td>
              <td class="px-4 py-4"><span class="rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs text-slate-600">{{ user.employee_code || '—' }}</span></td>
              <td class="px-4 py-4 text-xs font-medium text-slate-600">{{ userTypeLabels[user.user_type] || user.user_type }}</td>
              <td class="px-4 py-4 text-xs text-slate-500">{{ user.manager ? (user.manager.name + ' ' + (user.manager.last_name || '')) : '—' }}</td>
              <td class="px-5 py-4"><span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-[11px] font-bold" :class="user.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"><span class="size-1.5 rounded-full" :class="user.status === 'active' ? 'bg-emerald-500' : 'bg-slate-400'" />{{ user.status === 'active' ? 'فعال' : 'غیرفعال' }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="space-y-3 p-3 md:hidden">
        <article v-for="user in users.data" :key="user.id" class="rounded-2xl border border-slate-100 bg-white p-3.5 shadow-sm">
          <div class="flex items-start gap-3">
            <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-slate-100 to-amber-50 font-bold text-slate-700">{{ initial(user) }}</div>
            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0"><p class="truncate text-sm font-bold text-slate-800">{{ fullName(user) }}</p><p class="mt-1 break-all text-[11px] text-slate-400" dir="ltr">{{ user.email }}</p></div>
                <span class="shrink-0 rounded-full px-2 py-1 text-[10px] font-bold" :class="user.status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'">{{ user.status === 'active' ? 'فعال' : 'غیرفعال' }}</span>
              </div>
              <div class="mt-3 grid grid-cols-2 gap-2 border-t border-slate-100 pt-3">
                <div><p class="text-[10px] text-slate-400">نوع حساب</p><p class="mt-1 text-xs font-medium text-slate-700">{{ userTypeLabels[user.user_type] || user.user_type }}</p></div>
                <div><p class="text-[10px] text-slate-400">کد پرسنلی</p><p class="mt-1 text-xs font-medium text-slate-700">{{ user.employee_code || '—' }}</p></div>
                <div class="col-span-2"><p class="text-[10px] text-slate-400">مدیر مستقیم</p><p class="mt-1 text-xs font-medium text-slate-700">{{ user.manager ? (user.manager.name + ' ' + (user.manager.last_name || '')) : '—' }}</p></div>
              </div>
            </div>
          </div>
        </article>
      </div>

      <div v-if="users.data.length === 0" class="px-5 py-14 text-center">
        <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400"><UserRound class="size-6" /></div>
        <p class="mt-4 font-bold text-slate-700">کاربری پیدا نشد</p>
        <p class="mt-2 text-xs text-slate-400">عبارت جست‌وجو یا فیلتر وضعیت را تغییر دهید.</p>
      </div>

      <div class="flex flex-col justify-between gap-3 border-t border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
        <p class="text-[11px] text-slate-500">صفحه {{ users.current_page.toLocaleString('fa-IR') }} از {{ users.last_page.toLocaleString('fa-IR') }}</p>
        <nav class="flex flex-wrap items-center gap-1" aria-label="صفحه‌بندی کاربران">
          <template v-for="link in users.links" :key="link.label">
            <span v-if="!link.url" class="cursor-not-allowed rounded-xl px-3 py-2 text-xs text-slate-300">{{ pageLabel(link.label) }}</span>
            <Link v-else :href="link.url" preserve-scroll class="rounded-xl px-3 py-2 text-xs font-semibold transition"
              :class="link.active ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100'" >{{ pageLabel(link.label) }}</Link>
          </template>
        </nav>
      </div>
    </section>
  </AppLayout>
</template>
