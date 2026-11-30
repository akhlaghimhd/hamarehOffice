<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, ref } from 'vue'
import { ShieldCheck, Search, Save, SlidersHorizontal } from 'lucide-vue-next'
type Permission = { id: string; name: string; slug: string; module: string; description: string | null; admin_description: string | null }
const props = defineProps<{ permissions: Permission[]; canEditNotes: boolean }>()
const search = ref('')
const moduleFilter = ref('all')
const moduleNames: Record<string, string> = { users: 'کاربران', roles: 'نقش‌ها', permissions: 'استخر مجوزها', audit: 'ممیزی', login_history: 'تاریخچه ورود', agencies: 'نمایندگی‌ها', units: 'واحدها', hierarchy: 'سلسله‌مراتب', tasks: 'تسک‌ها', products: 'محصولات', customers: 'مشتریان', quotations: 'پیش‌فاکتورها', orders: 'سفارشات', invoices: 'فاکتورها', inventory: 'موجودی', warehouses: 'انبارها', finance: 'مالی', marketing: 'بازاریابی', opportunities: 'فرصت‌ها', activities: 'فعالیت‌ها', documents: 'اسناد', dashboard: 'داشبورد', profile: 'پروفایل', notifications: 'اعلان‌ها' }
const modules = computed(() => [...new Set(props.permissions.map(p => p.module))].sort())
const filtered = computed(() => props.permissions.filter(p => (moduleFilter.value === 'all' || p.module === moduleFilter.value) && (!search.value.trim() || [p.name, p.slug, p.description, p.admin_description].some(v => (v ?? '').toLowerCase().includes(search.value.trim().toLowerCase())))))
const grouped = computed(() => filtered.value.reduce<Record<string, Permission[]>>((acc, p) => { (acc[p.module] ??= []).push(p); return acc }, {}))
const forms = ref<Record<string, any>>({})
const formFor = (p: Permission) => forms.value[p.id] ??= useForm({ admin_description: p.admin_description ?? '' })
const save = (p: Permission) => formFor(p).put('/permissions/' + p.id + '/note', { preserveScroll: true })
</script>
<template>
  <Head title="استخر مجوزها" />
  <AppLayout>
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
      <div><div class="mb-2 flex items-center gap-2 text-xs font-semibold text-slate-500"><span class="flex size-7 items-center justify-center rounded-lg bg-violet-100 text-violet-700"><ShieldCheck class="size-4" /></span>کاتالوگ ثابت توسعه‌دهنده</div><h1 class="text-2xl font-extrabold text-slate-950">استخر مجوزها</h1><p class="mt-1 text-sm text-slate-500">مجوزهای پایه توسط توسعه‌دهنده تعریف می‌شوند؛ مدیر سیستم فقط یادداشت مدیریتی اضافه می‌کند.</p></div>
      <span class="rounded-xl bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm">{{ filtered.length.toLocaleString('fa-IR') }} از {{ permissions.length.toLocaleString('fa-IR') }} مجوز</span>
    </div>
    <section class="app-surface mb-4 p-3 sm:p-4"><div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_220px]">
      <div class="relative"><Search class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" /><input v-model="search" class="app-field w-full pr-10" placeholder="جست‌وجوی عنوان، توضیح یا کلید مجوز…" /></div>
      <div class="relative"><SlidersHorizontal class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" /><select v-model="moduleFilter" class="app-field w-full pr-10"><option value="all">همه ماژول‌ها</option><option v-for="module in modules" :key="module" :value="module">{{ moduleNames[module] || module }}</option></select></div>
    </div></section>
    <div class="space-y-4">
      <section v-for="(items, module) in grouped" :key="module" class="app-surface overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50/70 px-4 py-3"><h2 class="text-sm font-bold text-slate-800">{{ moduleNames[module] || module }}</h2><span class="text-xs text-slate-400">{{ items.length.toLocaleString('fa-IR') }} مجوز</span></div>
        <div class="divide-y divide-slate-100">
          <article v-for="permission in items" :key="permission.id" class="grid gap-3 px-4 py-4 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.8fr)] lg:items-start">
            <div class="min-w-0"><h3 class="text-sm font-bold text-slate-800">{{ permission.name }}</h3><p class="mt-1 text-xs leading-6 text-slate-500">{{ permission.description || 'توضیح پایه برای این مجوز ثبت نشده است.' }}</p><code class="mt-1 inline-block break-all rounded-md bg-slate-100 px-2 py-1 text-[10px] text-slate-500" dir="ltr">{{ permission.slug }}</code></div>
            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3"><label :for="'note-'+permission.id" class="mb-1.5 block text-[11px] font-semibold text-slate-600">یادداشت مدیریتی</label><textarea v-if="canEditNotes" :id="'note-'+permission.id" v-model="formFor(permission).admin_description" rows="2" class="app-field h-auto min-h-16 w-full bg-white py-2 text-xs" placeholder="توضیح داخلی برای مدیران…" /><p v-else class="text-xs leading-5 text-slate-500">{{ permission.admin_description || 'یادداشت مدیریتی ثبت نشده است.' }}</p><div v-if="canEditNotes" class="mt-2 flex items-center justify-between gap-2"><p v-if="formFor(permission).errors.admin_description" class="text-[10px] text-rose-600">{{ formFor(permission).errors.admin_description }}</p><button class="app-button-secondary mr-auto h-8 px-2.5 text-xs" :disabled="formFor(permission).processing" @click="save(permission)"><Save class="size-3.5" /> ذخیره</button></div></div>
          </article>
        </div>
      </section>
      <div v-if="!filtered.length" class="app-surface px-5 py-10 text-center text-sm text-slate-500">مجوزی با این جست‌وجو پیدا نشد.</div>
    </div>
  </AppLayout>
</template>
