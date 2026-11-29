<script setup lang="ts">
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const mobileMenuOpen = ref(false)
const page = usePage()
const authUser = page.props.auth?.user as { name?: string; last_name?: string; email?: string } | undefined
const navigation = [
  { label: 'داشبورد', href: '/dashboard', icon: '▦' },
  { label: 'کاربران', href: '/users', icon: '♙' },
  { label: 'نقش‌ها و دسترسی‌ها', href: '/roles', icon: '◇' },
  { label: 'تسک‌ها', href: '/tasks', icon: '☷' },
  { label: 'نمایندگی‌ها', href: '/agencies', icon: '⌂' },
  { label: 'گزارش‌ها', href: '/reports', icon: '▤' },
]
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-800">
    <div v-if="mobileMenuOpen" class="fixed inset-0 z-40 bg-slate-950/40 lg:hidden" @click="mobileMenuOpen = false" />
    <aside :class="mobileMenuOpen ? 'translate-x-0' : 'translate-x-full'"
      class="fixed inset-y-0 right-0 z-50 flex w-72 flex-col border-l border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0">
      <div class="flex h-20 items-center gap-3 border-b border-slate-100 px-6">
        <div class="flex size-11 items-center justify-center rounded-xl bg-primary text-lg font-bold text-primary-foreground">هـ</div>
        <div><p class="font-bold text-slate-900">هماره‌یار</p><p class="text-xs text-slate-400">سامانه یکپارچه سازمانی</p></div>
      </div>
      <div class="px-4 pt-7">
        <p class="mb-3 px-3 text-xs font-semibold text-slate-400">فضای کاری</p>
        <nav class="space-y-1">
          <Link v-for="item in navigation" :key="item.href" :href="item.href"
            class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
            :class="$page.url === item.href ? 'bg-primary/10 text-primary hover:bg-primary/10' : ''"
            @click="mobileMenuOpen = false"><span class="flex size-6 items-center justify-center text-lg">{{ item.icon }}</span>{{ item.label }}</Link>
        </nav>
      </div>
      <div class="mt-auto border-t border-slate-100 p-4">
        <div class="rounded-xl bg-slate-50 p-3">
          <p class="truncate text-sm font-semibold">{{ authUser?.name || 'کاربر سامانه' }} {{ authUser?.last_name || '' }}</p>
          <p class="mt-1 truncate text-xs text-slate-500" dir="ltr">{{ authUser?.email }}</p>
        </div>
        <Link href="/logout" method="post" as="button" class="mt-3 w-full rounded-lg px-3 py-2 text-right text-sm text-slate-500 hover:bg-red-50 hover:text-red-600">خروج از حساب</Link>
      </div>
    </aside>
    <div class="min-h-screen lg:pr-72">
      <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6 lg:px-8">
        <div class="flex items-center gap-3">
          <button class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="باز کردن منو" @click="mobileMenuOpen = true">☰</button>
          <div><p class="text-sm font-semibold">فضای مدیریت هماره‌یار</p><p class="hidden text-xs text-slate-400 sm:block">به هماره‌یار خوش آمدید</p></div>
        </div>
        <span class="text-xs text-slate-500">محصولی از شرکت هماره</span>
      </header>
      <main class="p-4 sm:p-6 lg:p-8"><slot /></main>
    </div>
  </div>
</template>
