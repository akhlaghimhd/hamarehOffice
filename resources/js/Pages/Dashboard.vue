<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { UsersRound, ShieldCheck, KeyRound, ArrowUpLeft, Sparkles, Activity } from 'lucide-vue-next'

const props = defineProps<{
  stats: { users: number; roles: number; permissions: number }
  authUser: { id: string; name: string; last_name: string | null; email: string; user_type: string }
}>()

const cards = [
  { key: 'users', label: 'کاربران ثبت‌شده', hint: 'اعضای سازمان', icon: UsersRound, tone: 'amber' },
  { key: 'roles', label: 'نقش‌های تعریف‌شده', hint: 'سطوح دسترسی', icon: ShieldCheck, tone: 'teal' },
  { key: 'permissions', label: 'مجوزهای سیستم', hint: 'کنترل دسترسی ماژول‌ها', icon: KeyRound, tone: 'slate' },
] as const
</script>

<template>
  <AppLayout>
    <div class="mb-6 flex items-center gap-2 text-xs font-semibold text-slate-500">
      <Activity class="size-4 text-amber-600" /> نمای کلی فضای کاری
    </div>

    <section class="brand-hero relative isolate mb-6 overflow-hidden rounded-[26px] px-5 py-7 text-white shadow-[0_22px_55px_-30px_rgba(15,23,42,.65)] sm:px-8 sm:py-9">
      <div class="hero-orbit hero-orbit-one" />
      <div class="hero-orbit hero-orbit-two" />
      <div class="hero-orbit hero-orbit-three" />
      <div class="hero-glass-tile hero-tile-main hidden sm:block"><div class="absolute inset-3 rounded-[18px] border border-white/20 bg-white/5" /></div>
      <div class="hero-glass-tile hero-tile-small hidden sm:block" />
      <div class="hero-glass-tile hero-tile-low hidden sm:block" />
      <div class="hero-orb hidden sm:block" />
      <div class="relative z-10 max-w-2xl">
        <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-[11px] font-medium text-amber-100 backdrop-blur"><Sparkles class="size-3.5" /> داشبورد هماره‌یار</div>
        <h1 class="text-2xl font-extrabold leading-10 sm:text-3xl">سلام {{ authUser.name }}،<br class="sm:hidden" /> به فضای کاری خودت خوش آمدی.</h1>
        <p class="mt-3 max-w-xl text-xs leading-6 text-slate-300 sm:text-sm sm:leading-7">نمایی روشن از کاربران و ساختار دسترسی سازمان؛ همه چیز برای شروع روز کاری در یک نقطه.</p>
        <Link href="/users" class="mt-5 inline-flex h-11 items-center gap-2 rounded-xl bg-white px-4 text-sm font-bold text-slate-900 shadow-lg transition hover:-translate-y-0.5 hover:bg-amber-50">
          مشاهده کاربران <ArrowUpLeft class="size-4" />
        </Link>
      </div>
    </section>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
      <article v-for="card in cards" :key="card.key" class="app-surface group p-5 transition hover:-translate-y-1 hover:shadow-[0_18px_45px_-28px_rgba(27,36,49,.35)] sm:p-6">
        <div class="flex items-start justify-between gap-4">
          <div class="min-w-0">
            <p class="text-sm font-semibold text-slate-500">{{ card.label }}</p>
            <p class="mt-4 text-3xl font-extrabold tabular-nums tracking-tight text-slate-950">{{ stats[card.key].toLocaleString('fa-IR') }}</p>
            <p class="mt-2 text-xs text-slate-400">{{ card.hint }}</p>
          </div>
          <div class="flex size-12 shrink-0 items-center justify-center rounded-2xl transition group-hover:rotate-3 group-hover:scale-105"
            :class="card.tone === 'amber' ? 'bg-amber-50 text-amber-700' : card.tone === 'teal' ? 'bg-teal-50 text-teal-700' : 'bg-slate-100 text-slate-700'">
            <component :is="card.icon" class="size-5" :stroke-width="1.8" />
          </div>
        </div>
        <div class="mt-5 h-1.5 overflow-hidden rounded-full bg-slate-100">
          <div class="h-full w-2/3 rounded-full" :class="card.tone === 'amber' ? 'bg-amber-400' : card.tone === 'teal' ? 'bg-teal-500' : 'bg-slate-400'" />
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
