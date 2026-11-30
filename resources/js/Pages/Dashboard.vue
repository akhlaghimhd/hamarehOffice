<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import WorkspaceCelebration from '@/Components/Illustrations/WorkspaceCelebration.vue'
import { UsersRound, ShieldCheck, KeyRound, ArrowUpLeft, Activity } from 'lucide-vue-next'

const props = defineProps<{
  stats: { users: number; roles: number; permissions: number }
  authUser: { id: string; name: string; last_name: string | null; email: string; user_type: string }
}>()

const cards = [
  { key: 'users', label: 'کاربران ثبت‌شده', hint: 'اعضای سازمان', icon: UsersRound, tone: 'purple' },
  { key: 'roles', label: 'نقش‌های تعریف‌شده', hint: 'سطوح دسترسی', icon: ShieldCheck, tone: 'purple' },
  { key: 'permissions', label: 'مجوزهای سیستم', hint: 'کنترل دسترسی ماژول‌ها', icon: KeyRound, tone: 'slate' },
] as const
</script>

<template>
  <AppLayout>
    <div class="mb-6 flex items-center gap-2 text-xs font-semibold text-slate-500">
      <Activity class="size-4 text-violet-700" /> نمای کلی فضای کاری
    </div>

    <section class="dashboard-welcome mb-6 flex flex-row items-center gap-2 rounded-2xl border border-white/80 bg-white/85 px-4 py-4 shadow-[0_12px_36px_-28px_rgba(27,36,49,.28)] sm:justify-between sm:gap-4 sm:px-7 sm:py-5">
      <div class="min-w-0">
        <p class="text-xs font-semibold text-violet-700">فضای کاری هماره‌یار</p>
        <h1 class="mt-1.5 text-base font-extrabold leading-7 tracking-tight text-slate-950 sm:mt-2 sm:text-2xl sm:leading-9">سلام {{ authUser.name }}، خوش آمدی.</h1>
        <p class="mt-1 max-w-xl text-[11px] leading-5 text-slate-500 sm:text-sm sm:leading-6">نمای کلی کاربران و ساختار دسترسی سازمان؛ اطلاعات واقعی سامانه در یک نگاه.</p>
        <Link href="/users" class="mt-3 inline-flex h-9 items-center gap-1.5 rounded-xl bg-violet-700 px-3 text-[11px] font-bold text-white shadow-[0_8px_18px_-8px_rgba(109,40,217,.35)] transition hover:-translate-y-0.5 hover:bg-violet-800 sm:mt-4 sm:h-10 sm:gap-2 sm:px-4 sm:text-xs">
          مشاهده کاربران <ArrowUpLeft class="size-4" />
        </Link>
      </div>
      <WorkspaceCelebration class="shrink-0" />
   </section>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      <article v-for="card in cards" :key="card.key" class="dashboard-stat-card app-surface group p-5 transition hover:-translate-y-1 hover:shadow-[0_18px_45px_-28px_rgba(27,36,49,.35)] sm:p-6">
        <div class="flex items-start justify-between gap-4">
          <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-500">{{ card.label }}</p>
            <p class="mt-4 text-3xl font-extrabold tabular-nums tracking-tight text-slate-950">{{ stats[card.key].toLocaleString('fa-IR') }}</p>
            <p class="mt-2 text-xs text-slate-400">{{ card.hint }}</p>
          </div>
          <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl transition group-hover:rotate-3 group-hover:scale-105"
            :class="card.tone === 'purple' ? 'bg-violet-50 text-violet-700' : 'bg-slate-100 text-slate-700'">
            <component :is="card.icon" class="size-5" :stroke-width="1.8" />
          </div>
        </div>

      </article>
    </section>

    <section class="app-surface mt-5 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
      <div class="flex items-start gap-3">
        <div class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-slate-100 text-slate-700"><ShieldCheck class="size-5" /></div>
        <div>
          <h2 class="text-sm font-bold text-slate-800">زیرساخت مدیریت دسترسی آماده است</h2>
          <p class="mt-1.5 max-w-2xl text-xs leading-6 text-slate-500">در گام‌های بعدی، ایجاد و ویرایش حساب‌ها، تخصیص نقش‌ها و گردش‌کارهای سازمانی به این فضای یکپارچه اضافه می‌شوند.</p>
        </div>
      </div>
      <Link href="/users" class="app-button-secondary shrink-0">رفتن به کاربران <ArrowUpLeft class="size-4" /></Link>
    </section>
  </AppLayout>
</template>
