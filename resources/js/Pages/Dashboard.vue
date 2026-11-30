<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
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

    <section class="dashboard-welcome mb-6 flex flex-col gap-4 rounded-2xl border border-white/80 bg-white/85 px-5 py-5 shadow-[0_12px_36px_-28px_rgba(27,36,49,.28)] sm:flex-row sm:items-center sm:justify-between sm:px-7">
      <div class="min-w-0">
        <p class="text-xs font-semibold text-violet-700">فضای کاری هماره‌یار</p>
        <h1 class="mt-2 text-xl font-extrabold leading-9 tracking-tight text-slate-950 sm:text-2xl">سلام {{ authUser.name }}، خوش آمدی.</h1>
        <p class="mt-1 max-w-xl text-xs leading-6 text-slate-500 sm:text-sm">نمای کلی کاربران و ساختار دسترسی سازمان؛ اطلاعات واقعی سامانه در یک نگاه.</p>
        <Link href="/users" class="mt-4 inline-flex h-10 items-center gap-2 rounded-xl bg-violet-700 px-4 text-xs font-bold text-white shadow-[0_8px_18px_-8px_rgba(109,40,217,.35)] transition hover:-translate-y-0.5 hover:bg-violet-800">
          مشاهده کاربران <ArrowUpLeft class="size-4" />
        </Link>
      </div>
      <div class="dashboard-mini-visual hidden shrink-0 sm:block" aria-hidden="true">
        <svg viewBox="0 0 156 96" fill="none">
          <rect x="10" y="12" width="136" height="72" rx="13" fill="#F8F5FF" stroke="#E9D5FF"/>
          <rect x="20" y="22" width="34" height="7" rx="3.5" fill="#D8B4FE"/>
          <rect x="20" y="36" width="26" height="4" rx="2" fill="#E9D5FF"/>
          <rect x="20" y="48" width="48" height="27" rx="6" fill="white" stroke="#E9D5FF"/>
          <rect x="76" y="22" width="60" height="25" rx="6" fill="white" stroke="#E9D5FF"/>
          <rect x="76" y="53" width="60" height="22" rx="6" fill="white" stroke="#E9D5FF"/>
          <path class="dashboard-visual-line" d="M25 68 35 61 44 64 58 54" stroke="#A020F0" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
          <rect x="83" y="29" width="6" height="12" rx="2" fill="#D8B4FE"/>
          <rect x="93" y="33" width="6" height="8" rx="2" fill="#C084FC"/>
          <rect x="103" y="26" width="6" height="15" rx="2" fill="#A855F7"/>
          <rect x="113" y="30" width="6" height="11" rx="2" fill="#7C22BD"/>
          <circle class="dashboard-visual-dot" cx="128" cy="24" r="4" fill="#A020F0"/>
          <path d="M84 62h23M84 68h16" stroke="#E9D5FF" stroke-width="3" stroke-linecap="round"/>
          <circle cx="124" cy="65" r="6" fill="#F3E8FF"/>
          <path d="m121 65 2 2 4-4" stroke="#7C22BD" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
      </div>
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
