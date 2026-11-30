<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { ChevronLeft, ClipboardList, UserRound } from 'lucide-vue-next'

type Log = { id: string; action: string; subject_type: string; subject_id: string | null; description: string; old_values: Record<string, unknown> | null; new_values: Record<string, unknown> | null; ip_address: string | null; created_at: string; actor: { name: string; last_name: string | null; email: string } | null }
type PageLink = { url: string | null; label: string; active: boolean }
const props = defineProps<{ logs: { data: Log[]; current_page: number; last_page: number; total: number; links: PageLink[] } }>()
const actorName = (log: Log) => log.actor ? [log.actor.name, log.actor.last_name].filter(Boolean).join(' ') : 'کاربر حذف‌شده'
const dateLabel = (value: string) => new Date(value).toLocaleString('fa-IR')
const pageLabel = (label: string) => label.replace(/<[^>]*>/g, '').replace(/&laquo;|&raquo;/g, '').replace(/Previous|Next/gi, match => match.toLowerCase() === 'previous' ? 'قبلی' : 'بعدی')
</script>

<template>
  <Head title="گزارش رویدادهای سیستم" />
  <AppLayout>
    <div class="mb-5 flex items-center justify-between gap-3">
      <div><div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-500"><ClipboardList class="size-4 text-violet-600" /> امنیت و پیگیری</div><h1 class="text-2xl font-extrabold text-slate-950">گزارش رویدادها</h1><p class="mt-1 text-sm text-slate-500">ردیابی تغییرات حساب‌ها، نقش‌ها و ورود/خروج‌های مهم.</p></div>
      <Link href="/login-history" class="app-button-secondary shrink-0">تاریخچه ورود <ChevronLeft class="size-4" /></Link>
    </div>
    <section class="app-surface overflow-hidden">
      <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3.5"><h2 class="text-sm font-bold text-slate-800">آخرین رویدادها</h2><span class="text-xs text-slate-500">{{ logs.total.toLocaleString('fa-IR') }} مورد</span></div>
      <div v-if="logs.data.length" class="divide-y divide-slate-100">
        <article v-for="log in logs.data" :key="log.id" class="flex flex-col gap-3 px-4 py-4 sm:px-5">
          <div class="flex items-start gap-3"><div class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><UserRound class="size-4" /></div><div class="min-w-0 flex-1"><div class="flex flex-wrap items-center gap-2"><h3 class="text-sm font-bold text-slate-800">{{ log.description }}</h3><span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] text-slate-500" dir="ltr">{{ log.action }}</span></div><p class="mt-1 text-xs text-slate-500">{{ actorName(log) }} <span dir="ltr">· {{ log.actor?.email || '—' }}</span></p><p class="mt-1 text-[11px] text-slate-400">{{ dateLabel(log.created_at) }} <span v-if="log.ip_address" dir="ltr">· {{ log.ip_address }}</span></p></div></div>
          <details v-if="log.old_values || log.new_values" class="mr-12 rounded-lg bg-slate-50 px-3 py-2"><summary class="cursor-pointer text-xs font-semibold text-violet-700">جزئیات تغییر</summary><div class="mt-2 grid gap-2 sm:grid-cols-2"><div v-if="log.old_values"><p class="mb-1 text-[10px] font-bold text-slate-500">قبل</p><pre class="overflow-auto whitespace-pre-wrap break-all text-[10px] leading-5 text-slate-600">{{ JSON.stringify(log.old_values, null, 2) }}</pre></div><div v-if="log.new_values"><p class="mb-1 text-[10px] font-bold text-slate-500">بعد</p><pre class="overflow-auto whitespace-pre-wrap break-all text-[10px] leading-5 text-slate-600">{{ JSON.stringify(log.new_values, null, 2) }}</pre></div></div></details>
        </article>
      </div>
      <div v-else class="px-5 py-12 text-center text-sm text-slate-500">هنوز رویدادی ثبت نشده است.</div>
      <div v-if="logs.last_page > 1" class="flex flex-wrap items-center justify-center gap-1 border-t border-slate-100 p-3"><Link v-for="link in logs.links" :key="link.label" :href="link.url || '#'" :class="['min-w-8 rounded-lg px-2.5 py-2 text-xs', link.active ? 'bg-violet-700 text-white' : 'text-slate-500 hover:bg-slate-100', !link.url ? 'pointer-events-none opacity-40' : '']">{{ pageLabel(link.label) }}</Link></div>
    </section>
  </AppLayout>
</template>
