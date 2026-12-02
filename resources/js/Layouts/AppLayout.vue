<script setup lang="ts">
import { computed, ref, type Component } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import {
  LayoutDashboard, Users, ShieldCheck, ListTodo, Building2, BarChart3,
  Menu, X, LogOut, Bell, ChevronLeft, CheckCircle2, ClipboardList, Clock3, KeyRound, UserRound,
} from 'lucide-vue-next'
import logoMark from '../../images/branding/logo-mark.png'

const mobileMenuOpen = ref(false)
const page = usePage()
const authUser = page.props.auth?.user as { name?: string; last_name?: string; email?: string } | undefined
const flashSuccess = computed(() => (page.props.flash as { success?: string } | undefined)?.success)
const flashMailNotice = computed(() => (page.props.flash as { mail_notice?: string } | undefined)?.mail_notice)
const displayName = computed(() => [authUser?.name, authUser?.last_name].filter(Boolean).join(' ') || 'کاربر سامانه')
const userInitial = computed(() => displayName.value.trim().charAt(0) || 'هـ')
const navigation = computed(() => { const items: { label: string; href: string; icon: Component }[] = [
  { label: 'داشبورد', href: '/dashboard', icon: LayoutDashboard },
  { label: 'پروفایل من', href: '/profile', icon: UserRound },
  { label: 'کاربران', href: '/users', icon: Users },
  { label: 'تسک‌ها', href: '/tasks', icon: ListTodo },
  { label: 'گزارش‌ها', href: '/reports', icon: BarChart3 },
];
if ((page.props.auth as any)?.canViewRoles) items.push({ label: 'نقش‌ها و دسترسی‌ها', href: '/roles', icon: ShieldCheck });
if ((page.props.auth as any)?.canViewPermissionPool) items.push({ label: 'استخر مجوزها', href: '/permissions', icon: KeyRound });
if ((page.props.auth as any)?.canViewAgencies) items.push({ label: 'نمایندگی‌ها', href: '/agencies', icon: Building2 });
if ((page.props.auth as any)?.canViewAudit) items.push({ label: 'گزارش رویدادها', href: '/audit-logs', icon: ClipboardList });
if ((page.props.auth as any)?.canViewLoginHistory) items.push({ label: 'تاریخچه ورود', href: '/login-history', icon: Clock3 });
return items
})
const primaryMobileNav = computed(() => navigation.value.slice(0, 4))
const isActive = (href: string) => page.url.split('?')[0] === href
const closeMenu = () => { mobileMenuOpen.value = false }
</script>

<template>
  <div class="min-h-screen overflow-x-clip text-slate-800">
    <div v-if="mobileMenuOpen" class="fixed inset-0 z-40 bg-slate-950/45 backdrop-blur-[2px] lg:hidden" @click="closeMenu" />

    <aside :class="mobileMenuOpen ? 'translate-x-0' : 'translate-x-full'"
      class="fixed inset-y-0 right-0 z-50 flex w-[min(84vw,19rem)] flex-col overflow-hidden border-l border-white/70 bg-white/95 shadow-2xl shadow-slate-900/10 backdrop-blur-xl transition-transform duration-300 ease-out lg:w-72 lg:translate-x-0 lg:shadow-none">
      <div class="flex h-[92px] items-center justify-between border-b border-slate-100/90 px-5">
        <div class="flex items-center gap-3">
          <div class="flex size-11 items-center justify-center rounded-[15px] border border-violet-100 bg-white shadow-sm shadow-violet-900/5">
            <img :src="logoMark" alt="نشان هماره‌یار" class="size-8 object-contain" />
          </div>
          <div>
            <p class="text-base font-extrabold tracking-tight text-slate-950">هماره‌یار</p>
            <p class="mt-0.5 text-[11px] font-medium text-slate-400">سامانه یکپارچه سازمانی</p>
          </div>
        </div>
        <button class="rounded-xl p-2 text-slate-500 transition hover:bg-slate-100 lg:hidden" aria-label="بستن منو" @click="closeMenu">
          <X class="size-5" />
        </button>
      </div>

      <div class="min-h-0 flex-1 overflow-y-auto px-4 pb-4 pt-7">
        <div class="mb-3 flex items-center justify-between px-3">
          <p class="text-[11px] font-bold tracking-wide text-slate-400">فضای کاری</p>
          <span class="size-1.5 rounded-full bg-emerald-400 ring-4 ring-emerald-100" />
        </div>
        <nav class="space-y-1.5" aria-label="منوی اصلی">
          <Link v-for="item in navigation" :key="item.href" :href="item.href"
            class="nav-link" :class="isActive(item.href) ? 'nav-link-active' : ''" @click="closeMenu">
            <component :is="item.icon" class="size-[18px] shrink-0" :stroke-width="1.8" />
            <span class="flex-1">{{ item.label }}</span>
            <ChevronLeft v-if="isActive(item.href)" class="size-4 opacity-70" />
          </Link>
        </nav>
      </div>

      <div class="shrink-0 p-4">
        <div class="mt-3 flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/80 p-3">
          <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-violet-100 to-fuchsia-100 text-sm font-bold text-violet-900">{{ userInitial }}</div>
          <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-bold text-slate-800">{{ displayName }}</p>
            <p class="mt-1 truncate text-[10px] text-slate-500" dir="ltr">{{ authUser?.email }}</p>
          </div>
          <Link href="/logout" method="post" as="button" class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-slate-600 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600" aria-label="خروج از حساب" title="خروج از حساب">
            <LogOut class="size-4" />
            <span class="text-xs font-semibold">خروج</span>
          </Link>
        </div>
      </div>
    </aside>

    <div class="min-h-screen lg:pr-72">
      <header class="sticky top-0 z-30 flex h-[76px] items-center justify-between border-b border-white/80 bg-white/75 px-4 backdrop-blur-xl sm:px-7 lg:px-9">
        <div class="flex min-w-0 items-center gap-3">
          <button class="flex size-10 shrink-0 items-center justify-center rounded-xl border border-slate-200/80 bg-white text-slate-700 shadow-sm transition hover:bg-slate-50 lg:hidden"
            aria-label="باز کردن منوی موبایل" :aria-expanded="mobileMenuOpen" @click="mobileMenuOpen = true">
            <Menu class="size-5" />
          </button>
          <div class="min-w-0">
            <p class="truncate text-sm font-bold text-slate-900">فضای مدیریت هماره‌یار</p>
            <p class="mt-1 hidden text-[11px] text-slate-400 sm:block">به فضای کاری خود خوش آمدید</p>
          </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
          <div class="hidden items-center gap-2 rounded-full border border-slate-200/80 bg-white/80 px-3 py-2 text-[11px] text-slate-500 md:flex">
            <span class="size-1.5 rounded-full bg-emerald-400" />
            فضای کاری فعال
          </div>
          <div class="hidden size-10 items-center justify-center rounded-xl border border-slate-200/80 bg-white text-slate-500 sm:flex" aria-hidden="true">
            <Bell class="size-[18px]" />
          </div>
          <div class="flex size-10 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-white shadow-md shadow-slate-900/15">{{ userInitial }}</div>
        </div>
      </header>

      <main class="mx-auto max-w-[1600px] min-w-0 px-4 pb-28 pt-5 sm:px-7 sm:pb-28 sm:pt-7 lg:px-9 lg:pb-8 lg:pt-7">
        <div v-if="flashSuccess" role="status" aria-live="polite" class="mb-4 flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800"><CheckCircle2 class="size-4 shrink-0" />{{ flashSuccess }}</div>
        <div v-if="flashMailNotice" role="status" class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs leading-6 text-sky-800">{{ flashMailNotice }}</div>
        <div class="page-content-motion min-w-0"><slot /></div>
      </main>
    </div>

    <nav class="fixed inset-x-3 bottom-3 z-30 grid grid-cols-5 rounded-2xl border border-white/80 bg-white/95 p-2 shadow-[0_16px_50px_-18px_rgba(15,23,42,.35)] backdrop-blur-xl lg:hidden" aria-label="ناوبری موبایل">
      <Link v-for="item in primaryMobileNav" :key="item.href" :href="item.href"
        class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] font-medium transition"
        :class="isActive(item.href) ? 'bg-violet-700 text-white' : 'text-slate-500 hover:bg-slate-100'"
        @click="closeMenu">
        <component :is="item.icon" class="size-[18px]" :stroke-width="1.8" />
        <span>{{ item.label }}</span>
      </Link>
      <Link href="/logout" method="post" as="button" class="flex flex-col items-center justify-center gap-1 rounded-xl py-2 text-[10px] font-medium text-slate-500 transition hover:bg-red-50 hover:text-red-600" aria-label="خروج از حساب">
        <LogOut class="size-[18px]" />
        <span>خروج</span>
      </Link>
    </nav>
  </div>
</template>
