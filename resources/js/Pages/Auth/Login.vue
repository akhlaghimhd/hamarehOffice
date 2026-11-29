<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import logo from '../../../images/branding/logo-horizontal.png'

const form = useForm({ email: '', password: '', remember: false })
const submit = () => form.post('/login')
</script>

<template>
  <Head title="ورود به هماره‌یار" />

  <main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#f5f2fa] px-4 py-6 sm:px-6 lg:py-10">
    <div class="pointer-events-none absolute -right-28 -top-32 size-80 rounded-full bg-purple-200/50 blur-3xl" />
    <div class="pointer-events-none absolute -bottom-40 -left-24 size-96 rounded-full bg-fuchsia-100/70 blur-3xl" />

    <section class="relative grid w-full max-w-5xl overflow-hidden rounded-[2rem] bg-white shadow-[0_28px_90px_-35px_rgba(55,20,90,0.28)] md:min-h-[590px] md:grid-cols-2">
      <aside class="relative flex min-h-48 flex-col justify-between overflow-hidden bg-gradient-to-br from-[#351052] via-[#521477] to-[#8116b5] px-7 py-8 text-white sm:px-10 md:min-h-full md:px-12 md:py-12">
        <div class="pointer-events-none absolute -left-20 top-24 size-64 rounded-full border border-white/10" />
        <div class="pointer-events-none absolute -left-8 top-36 size-44 rounded-full border border-white/10" />
        <div class="pointer-events-none absolute -bottom-24 right-10 size-64 rounded-full bg-fuchsia-500/20 blur-2xl" />

        <div class="relative z-10">
          <img :src="logo" alt="هماره" class="h-auto w-56 max-w-full object-contain object-right sm:w-64" />
          <div class="mt-8 hidden h-px w-14 bg-fuchsia-300/80 md:block" />
          <p class="mt-5 text-sm font-medium tracking-wide text-purple-100">سامانه یکپارچه مدیریت و عملیات سازمانی</p>
        </div>

        <div class="relative z-10 mt-8 md:mt-0">
          <p class="text-2xl font-bold leading-relaxed sm:text-3xl">همه‌چیز برای<br class="hidden sm:block" /> مدیریت هوشمندتر</p>
          <p class="mt-3 max-w-sm text-sm leading-7 text-purple-100/85">
            فضای کاری یکپارچه هماره‌یار؛ برای هماهنگی بهتر، تصمیم‌گیری سریع‌تر و مدیریت متمرکز سازمان.
          </p>
        </div>

        <p class="relative z-10 mt-8 text-xs text-purple-200/70">محصولی از شرکت هماره</p>
      </aside>

      <div class="flex items-center justify-center px-6 py-9 sm:px-10 md:px-12 lg:px-16">
        <div class="w-full max-w-sm">
          <div class="mb-8">
            <div class="mb-3 inline-flex size-11 items-center justify-center rounded-2xl bg-purple-50 text-xl font-black text-[#7416a6]">هـ</div>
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
              <input v-model="form.remember" type="checkbox" class="size-4 rounded border-slate-300 text-purple-700 accent-purple-700 focus:ring-purple-500" />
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

          <p class="mt-9 border-t border-slate-100 pt-5 text-center text-xs text-slate-400">هماره‌یار <span class="mx-1">·</span> محصولی از شرکت هماره</p>
        </div>
      </div>
    </section>
  </main>
</template>
