<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const props = defineProps<{ email: string; token: string }>()
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' })
const emailLocked = Boolean(props.email)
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
          <input id="email" v-model="form.email" type="email" dir="ltr" autocomplete="email" :readonly="emailLocked" :class="['h-12 w-full rounded-xl border px-4 text-left outline-none focus:border-purple-500', emailLocked ? 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-500' : 'border-slate-200 bg-slate-50']" />
          <p v-if="emailLocked" class="mt-1 text-xs text-slate-500">این ایمیل به لینک بازیابی شما متصل است و قابل تغییر نیست.</p>
          <p v-if="form.errors.email" class="mt-2 text-xs text-red-600">{{ form.errors.email }}</p>
        </div>
        <div>
          <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">رمز عبور جدید</label>
          <div class="relative">
            <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 pl-20 outline-none focus:border-purple-500" />
            <button type="button" class="absolute inset-y-0 left-3 my-auto text-xs font-semibold text-purple-700" :aria-pressed="showPassword" @click="showPassword = !showPassword">{{ showPassword ? 'پنهان' : 'نمایش' }}</button>
          </div>
          <p v-if="form.errors.password" class="mt-2 text-xs text-red-600">{{ form.errors.password }}</p>
        </div>
        <div>
          <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">تکرار رمز عبور</label>
          <div class="relative">
            <input id="password_confirmation" v-model="form.password_confirmation" :type="showPasswordConfirmation ? 'text' : 'password'" autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 pl-20 outline-none focus:border-purple-500" />
            <button type="button" class="absolute inset-y-0 left-3 my-auto text-xs font-semibold text-purple-700" :aria-pressed="showPasswordConfirmation" @click="showPasswordConfirmation = !showPasswordConfirmation">{{ showPasswordConfirmation ? 'پنهان' : 'نمایش' }}</button>
          </div>
          <p v-if="form.errors.password_confirmation" class="mt-2 text-xs text-red-600">{{ form.errors.password_confirmation }}</p>
        </div>
        <button :disabled="form.processing" class="h-12 w-full rounded-xl bg-purple-800 font-bold text-white disabled:opacity-60">{{ form.processing ? 'در حال ذخیره...' : 'ذخیره رمز عبور جدید' }}</button>
      </form>
    </section>
  </main>
</template>
