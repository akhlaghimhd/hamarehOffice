<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { ShieldCheck, ChevronLeft, Clock3 } from 'lucide-vue-next'

type Entry = { id: string; email: string; status: 'success' | 'failed'; ip_address: string | null; user_agent: string | null; attempted_at: string; logged_out_at: string | null; user: { name: string; last_name: string | null; email: string } | null }
type PageLink = { url: string | null; label: string; active: boolean }
const props = defineProps<{ history: { data: Entry[]; current_page: number; last_page: number; total: number; links: PageLink[] } }>()
const dateLabel = (value: string | null) => value ? new Date(value).toLocaleString('fa-IR') : '—'
const pageLabel = (label: string) => label.replace(/<[^>]*>/g, '').replace(/&laquo;|&raquo;/g, '').replace(/Previous|Next/gi, match => match.toLowerCase() === 'previous' ? 'قبلی' : 'بعدی')
</script>

<template>
  <Head title="تاریخچه ورود کاربران" />
  <AppLayout>
    <div class="mb-5 flex items-center justify-between gap-3"><div><div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-500"><Clock3 class="size-4 text-violet-600" /> امنیت حساب‌ها</div><h1 class="text-2xl font-extrabold text-slate-950">تاریخچه ورود</h1><p class="mt-1 text-sm text-slate-500">ورودهای موفق و تلاش‌های ناموفق، همراه با اطلاعات نشست.</p></div><Link href="/audit-logs" class="app-button-secondary shrink-0">گزارش رویدادها <ChevronLeft class="size-4" /></Link></div>
    <section class="app-surface overflow-hidden">
      <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5"><h2 class="text-sm font-bold text-slate-800">تلاش‌های ورود</h2><span class="text-xs text-slate-500">{{ history.total.toLocaleString('fa-IR') }} مورد</span></div>
      <div v-if="history.data.length" class="divide-y divide-slate-100">
        <article v-for="entry in history.data" :key="entry.id" class="flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
          <div class="flex size-9 shrink-0 items-center justify-center rounded-xl" :class="entry.status === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"><ShieldCheck class="size-4" /></div>
          <div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><h3 class="text-sm font-bold text-slate-800" dir="ltr">{{ entry.email }}</h3><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="entry.status === 'success' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'">{{ entry.status === 'success' ? 'موفق' : 'ناموفق' }}</span></div><p class="mt-1 text-xs text-slate-500">{{ dateLabel(entry.attempted_at) }} <span v-if="entry.ip_address" dir="ltr">· {{ entry.ip_address }}</span></p><p v-if="entry.logged_out_at" class="mt-1 text-[11px] text-slate-400">خروج: {{ dateLabel(entry.logged_out_at) }}</p><p v-if="entry.user_agent" class="mt-1 break-all text-[10px] text-slate-400" dir="ltr">{{ entry.user_agent }}</p></div>
        </article>
      </div>
      <div v-else class="px-5 py-12 text-center text-sm text-slate-500">هنوز تلاش ورودی ثبت نشده است.</div>
      <div v-if="history.last_page > 1" class="flex flex-wrap items-center justify-center gap-1 border-t border-slate-100 p-3"><Link v-for="link in history.links" :key="link.label" :href="link.url || '#'" :class="['min-w-8 rounded-lg px-2.5 py-2 text-xs', link.active ? 'bg-violet-700 text-white' : 'text-slate-500 hover:bg-slate-100', !link.url ? 'pointer-events-none opacity-40' : '']">{{ pageLabel(link.label) }}</Link></div>
    </section>
  </AppLayout>
</template>
