<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'
import logo from '../../../images/branding/logo-horizontal.png'
const page = usePage()
const flashStatus = computed(() => (page.props.flash as { status?: string } | undefined)?.status)
const form = useForm({ email: '', password: '', remember: false })
const resendForm = useForm({ email: '' })
const resendActivation = () => {
  resendForm.email = form.email
  resendForm.post('/email/verification-notification')
}
const showPassword = ref(false)
const submit = () => form.post('/login')
</script>
<template>
  <Head title="ورود به هماره‌یار" />
  <main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#f7f5fa] px-4 py-6 sm:px-6">
    <div class="pointer-events-none absolute -right-32 -top-32 size-80 rounded-full bg-purple-200/40 blur-3xl" />
    <section class="relative grid w-full max-w-4xl overflow-hidden rounded-3xl bg-white shadow-[0_24px_70px_-38px_rgba(55,20,90,0.35)] md:min-h-[480px] md:grid-cols-[0.92fr_1.08fr]">
      <aside class="relative flex min-h-0 items-center justify-between gap-3 overflow-hidden bg-gradient-to-br from-[#351052] via-[#521477] to-[#74169f] px-5 py-3 text-white sm:px-8 md:flex-col md:items-stretch md:px-10 md:py-9">
        <img :src="logo" alt="نشان شرکت هماره" class="relative z-10 h-auto w-32 object-contain object-right sm:w-40 md:w-52" />
        <div class="relative z-10 hidden md:block">
          <div class="mb-5 h-px w-12 bg-fuchsia-300/80" />
          <p class="text-xl font-bold leading-relaxed">مدیریت یکپارچه،<br />تصمیم‌گیری روشن‌تر.</p>
          <p class="mt-3 text-sm leading-7 text-purple-100">همه فرایندهای سازمان، در یک فضای کاری منسجم.</p>
        </div>
        <p class="relative z-10 hidden text-xs text-purple-200/80 md:block">هوشمند آرمان هماره</p>
        <span class="relative z-10 whitespace-nowrap text-xs font-semibold text-purple-100 md:hidden">هماره‌یار</span>
      </aside>
      <div class="flex items-center justify-center px-6 py-7 sm:px-10 md:px-12">
        <div class="w-full max-w-sm">
          <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">ورود به هماره‌یار</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">برای ادامه، اطلاعات حساب کاربری خود را وارد کنید.</p>
            <p v-if="flashStatus" role="status" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-xs leading-6 text-emerald-800">{{ flashStatus }}</p>
          </div>
          <form class="space-y-4" novalidate @submit.prevent="submit">
            <div>
              <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">ایمیل</label>
              <input id="email" v-model="form.email" type="email" autocomplete="username" autofocus dir="ltr" placeholder="name@example.com" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 text-left text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-purple-500 focus:bg-white focus:ring-4 focus:ring-purple-500/10" />
              <p v-if="form.errors.email" class="mt-2 text-xs font-medium text-red-600">{{ form.errors.email }}</p>
            </div>
            <div>
              <div class="mb-2 flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-semibold text-slate-700">رمز عبور</label>
                <a href="/forgot-password" class="text-xs font-semibold text-purple-700 hover:text-purple-900">رمز عبور را فراموش کرده‌اید؟</a>
              </div>
              <div class="relative">
                <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="رمز عبور خود را وارد کنید" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50/70 px-4 pl-12 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-purple-500 focus:bg-white focus:ring-4 focus:ring-purple-500/10" />
                <button type="button" :aria-label="showPassword ? 'پنهان کردن رمز عبور' : 'نمایش رمز عبور'" :aria-pressed="showPassword" @click="showPassword = !showPassword" class="absolute inset-y-0 left-0 flex w-12 items-center justify-center rounded-l-xl text-slate-400 transition hover:text-purple-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-purple-500">
                  <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                  <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.3 0 9.5 6 9.5 6a15 15 0 0 1-3 3.6M6.2 6.2C3.8 7.7 2.5 12 2.5 12s3.2 6 9.5 6c1 0 1.9-.2 2.7-.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
              </div>
              <p v-if="form.errors.password" class="mt-2 text-xs font-medium text-red-600">{{ form.errors.password }}</p>
            </div>
            <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600"><input v-model="form.remember" type="checkbox" class="size-4 rounded border-slate-300 accent-purple-700" />مرا به خاطر بسپار</label>
            <button type="submit" :disabled="form.processing" class="flex h-12 w-full items-center justify-center rounded-xl bg-gradient-to-l from-[#64118f] to-[#8b20c2] px-4 text-sm font-bold text-white shadow-lg shadow-purple-900/15 transition hover:-translate-y-0.5 disabled:cursor-not-allowed disabled:opacity-60">{{ form.processing ? 'در حال ورود...' : 'ورود به سامانه' }}</button>
          </form>
          <div class="mt-4 border-t border-slate-100 pt-4">
            <form class="text-center" @submit.prevent="resendActivation">
              <button type="submit" class="text-xs font-semibold text-purple-700 hover:text-purple-900" :disabled="resendForm.processing || !form.email.trim()">
                {{ resendForm.processing ? 'در حال ارسال…' : 'لینک فعال‌سازی منقضی شده؟ ارسال دوباره' }}
              </button>
              <p v-if="resendForm.errors.email" class="mt-2 text-xs text-red-600">{{ resendForm.errors.email }}</p>
            </form>
          </div>
          <p class="mt-7 border-t border-slate-100 pt-4 text-center text-xs text-slate-400">هماره‌یار <span class="mx-1">·</span> محصولی از هوشمند آرمان هماره</p>
        </div>
      </div>
    </section>
  </main>
</template>