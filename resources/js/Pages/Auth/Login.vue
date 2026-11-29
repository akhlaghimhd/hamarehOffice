<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import logo from '../../../images/branding/logo-horizontal.png'

const form = useForm({ email: '', password: '', remember: false })
const submit = () => form.post('/login')
</script>

<template>
  <Head title="ورود به هماره‌یار" />

  <main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#f7f5fa] px-4 py-5 sm:px-6">
    <div class="pointer-events-none absolute -right-32 -top-32 size-80 rounded-full bg-purple-200/40 blur-3xl" />
    <div class="pointer-events-none absolute -bottom-40 -left-24 size-96 rounded-full bg-fuchsia-100/60 blur-3xl" />

    <section class="relative grid w-full max-w-4xl overflow-hidden rounded-3xl bg-white shadow-[0_24px_70px_-38px_rgba(55,20,90,0.35)] md:min-h-[510px] md:grid-cols-2">
      <aside class="relative flex min-h-0 flex-row items-center justify-between gap-4 overflow-hidden bg-gradient-to-br from-[#351052] via-[#521477] to-[#74169f] px-5 py-4 text-white sm:px-8 md:flex-col md:items-stretch md:justify-between md:px-10 md:py-10">
        <div class="pointer-events-none absolute -left-20 top-24 hidden size-64 rounded-full border border-white/10 md:block" />
        <div class="pointer-events-none absolute -left-8 top-36 hidden size-44 rounded-full border border-white/10 md:block" />
        <div class="pointer-events-none absolute -bottom-24 right-10 hidden size-64 rounded-full bg-fuchsia-500/15 blur-2xl md:block" />

        <div class="relative z-10 flex min-w-0 items-center gap-3 md:block">
          <img :src="logo" alt="هماره" class="h-auto w-36 max-w-full object-contain object-right sm:w-44 md:w-56" />
          <span class="whitespace-nowrap text-xs font-semibold text-purple-100 md:hidden">هماره‌یار</span>
          <div class="mt-7 hidden h-px w-12 bg-fuchsia-300/80 md:block" />
          <p class="mt-4 hidden text-sm font-medium text-purple-100 md:block">سامانه یکپارچه مدیریت و عملیات سازمانی</p>
        </div>

        <div class="relative z-10 hidden md:block">
          <p class="text-2xl font-bold leading-relaxed">کارها، تیم‌ها و فرایندها؛<br />در یک فضای یکپارچه.</p>
          <p class="mt-3 max-w-xs text-sm leading-7 text-purple-100/85">
            هماره‌یار، فضای کاری متمرکز برای مدیریت منظم‌تر فعالیت‌های سازمان.
          </p>
        </div>

        <p class="relative z-10 hidden text-xs text-purple-200/70 md:block">محصولی از شرکت هماره</p>
      </aside>

      <div class="flex items-center justify-center px-6 py-8 sm:px-10 md:px-12 lg:px-14">
        <div class="w-full max-w-sm">
          <div class="mb-7">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">خوش آمدید</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">برای ورود به فضای کاری، اطلاعات حساب خود را وارد کنید.</p>
          </div>

          <form class="space-y-5" @submit.prevent="submit">
            <div>
              <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">ایمیل</label>
              <input
                id="email"
                v-model="form.email"
                type="email"
                autocomplete="username"
                required
                autofocus
                dir="ltr"
                placeholder="name@example.com"
                class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 text-left text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-purple-500 focus:bg-white focus:ring-4 focus:ring-purple-500/10"
              />
              <p v-if="form.errors.email" class="mt-2 text-xs font-medium text-red-600">{{ form.errors.email }}</p>
            </div>

            <div>
              <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">رمز عبور</label>
              <input
                id="password"
                v-model="form.password"
                type="password"
                autocomplete="current-password"
                required
                placeholder="رمز عبور خود را وارد کنید"
                class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 hover:border-slate-300 focus:border-purple-500 focus:bg-white focus:ring-4 focus:ring-purple-500/10"
              />
              <p v-if="form.errors.password" class="mt-2 text-xs font-medium text-red-600">{{ form.errors.password }}</p>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
              <input v-model="form.remember" type="checkbox" class="size-4 rounded border-slate-300 accent-purple-700 focus:ring-purple-500" />
              مرا به خاطر بسپار
            </label>

            <button
              type="submit"
              :disabled="form.processing"
              class="flex h-12 w-full items-center justify-center rounded-xl bg-gradient-to-l from-[#64118f] to-[#8b20c2] px-4 text-sm font-bold text-white shadow-lg shadow-purple-900/15 transition hover:-translate-y-0.5 hover:shadow-xl hover:shadow-purple-900/20 focus:outline-none focus:ring-4 focus:ring-purple-500/20 disabled:cursor-not-allowed disabled:opacity-60"
            >
              {{ form.processing ? 'در حال ورود...' : 'ورود به سامانه' }}
            </button>
          </form>

          <p class="mt-8 border-t border-slate-100 pt-4 text-center text-xs text-slate-400">هماره‌یار <span class="mx-1">·</span> محصولی از شرکت هماره</p>
        </div>
      </div>
    </section>
  </main>
</template>
