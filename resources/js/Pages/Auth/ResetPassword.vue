<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const props = defineProps<{ email: string; token: string }>()
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' })
const showPassword = ref(false)
const showPasswordConfirmation = ref(false)
const submit = () => form.post('/reset-password')
</script>

<template>
  <Head title="تنظیم رمز عبور جدید" />
  <main class="flex min-h-screen items-center justify-center bg-[#f7f5fa] px-4 py-8">
    <section class="w-full max-w-md rounded-3xl bg-white p-7 shadow-xl shadow-purple-950/5 sm:p-10">
      <a href="/login" class="text-sm font-semibold text-purple-700">← بازگشت به ورود</a>
      <h1 class="mt-7 text-2xl font-extrabold text-slate-900">تنظیم رمز عبور جدید</h1>
      <p class="mt-2 text-sm leading-7 text-slate-500">برای حسابی که لینک بازیابی آن را دریافت کرده‌اید، رمز جدید تعیین کنید.</p>
      <form class="mt-6 space-y-4" novalidate @submit.prevent="submit">
        <div>
          <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">ایمیل حساب</label>
          <input id="email" v-model="form.email" type="email" dir="ltr" autocomplete="email" readonly class="h-12 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 px-4 text-left text-slate-500 outline-none focus:border-purple-500" />
          <p class="mt-1 text-xs text-slate-500">این ایمیل به لینک بازیابی شما متصل است و قابل تغییر نیست.</p>
          <p v-if="form.errors.email" class="mt-2 text-xs text-red-600">{{ form.errors.email }}</p>
        </div>
        <div>
          <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">رمز عبور جدید</label>
          <div class="relative">
            <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 pl-12 outline-none focus:border-purple-500" />
            <button type="button" :aria-label="showPassword ? 'پنهان کردن رمز عبور' : 'نمایش رمز عبور'" :aria-pressed="showPassword" @click="showPassword = !showPassword" class="absolute inset-y-0 left-0 flex w-12 items-center justify-center rounded-l-xl text-slate-400 transition hover:text-purple-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-purple-500">
              <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.3 0 9.5 6 9.5 6a15 15 0 0 1-3 3.6M6.2 6.2C3.8 7.7 2.5 12 2.5 12s3.2 6 9.5 6c1 0 1.9-.2 2.7-.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
          </div>
          <p v-if="form.errors.password" class="mt-2 text-xs text-red-600">{{ form.errors.password }}</p>
        </div>
        <div>
          <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">تکرار رمز عبور</label>
          <div class="relative">
            <input id="password_confirmation" v-model="form.password_confirmation" :type="showPasswordConfirmation ? 'text' : 'password'" autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 pl-12 outline-none focus:border-purple-500" />
            <button type="button" :aria-label="showPasswordConfirmation ? 'پنهان کردن رمز عبور' : 'نمایش رمز عبور'" :aria-pressed="showPasswordConfirmation" @click="showPasswordConfirmation = !showPasswordConfirmation" class="absolute inset-y-0 left-0 flex w-12 items-center justify-center rounded-l-xl text-slate-400 transition hover:text-purple-700 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-purple-500">
              <svg v-if="!showPasswordConfirmation" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.2-6 9.5-6 9.5 6 9.5 6-3.2 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
              <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.7 10.7 0 0 1 12 6c6.3 0 9.5 6 9.5 6a15 15 0 0 1-3 3.6M6.2 6.2C3.8 7.7 2.5 12 2.5 12s3.2 6 9.5 6c1 0 1.9-.2 2.7-.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
          </div>
          <p v-if="form.errors.password_confirmation" class="mt-2 text-xs text-red-600">{{ form.errors.password_confirmation }}</p>
        </div>
        <button :disabled="form.processing" class="h-12 w-full rounded-xl bg-purple-800 font-bold text-white disabled:opacity-60">{{ form.processing ? 'در حال ذخیره...' : 'ذخیره رمز عبور جدید' }}</button>
      </form>
    </section>
  </main>
</template>
