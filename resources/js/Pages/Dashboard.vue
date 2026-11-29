<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue'

defineProps<{
  stats: { users: number; roles: number; permissions: number }
  authUser: { id: string; name: string; last_name: string | null; email: string; user_type: string }
}>()

const cards = [
  { key: 'users', label: 'کاربران ثبت‌شده', hint: 'مدیریت اعضای سازمان', icon: '♙' },
  { key: 'roles', label: 'نقش‌های تعریف‌شده', hint: 'سطوح دسترسی', icon: '◇' },
  { key: 'permissions', label: 'مجوزهای سیستم', hint: 'کنترل دسترسی ماژول‌ها', icon: '⌑' },
] as const
</script>

<template>
  <AppLayout>
    <div class="mb-8 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
      <div><p class="mb-2 text-sm text-slate-500">نمای کلی هماره‌یار</p><h1 class="text-2xl font-bold text-slate-900 sm:text-3xl">داشبورد</h1>
        <p class="mt-2 text-sm text-slate-500">سلام {{ authUser.name }}، به فضای کاری هماره‌یار خوش آمدید.</p></div>
      <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-500">مدیریت یکپارچه عملیات سازمان</div>
    </div>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
      <article v-for="card in cards" :key="card.key" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex items-start justify-between"><div><p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
          <p class="mt-3 text-3xl font-bold text-slate-900">{{ stats[card.key].toLocaleString('fa-IR') }}</p><p class="mt-2 text-xs text-slate-400">{{ card.hint }}</p></div>
          <div class="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-xl text-primary">{{ card.icon }}</div></div>
      </article>
    </section>
    <section class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center">
      <div class="mx-auto flex size-12 items-center justify-center rounded-xl bg-slate-100 text-xl">✦</div>
      <h2 class="mt-4 font-semibold text-slate-800">زیرساخت پنل مدیریت آماده توسعه است</h2>
      <p class="mx-auto mt-2 max-w-xl text-sm leading-7 text-slate-500">در گام بعد، فهرست کاربران، ایجاد و ویرایش حساب‌ها، تخصیص نقش‌ها و مدیریت مجوزها در همین فضای کاری پیاده‌سازی می‌شوند.</p>
    </section>
  </AppLayout>
</template>
