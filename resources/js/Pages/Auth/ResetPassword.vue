<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'

const props = defineProps<{ email: string; token: string }>()
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' })
const submit = () => form.post('/reset-password')
</script>

<template>
  <Head title="تنظیم رمز عبور جدید" />
  <main class="flex min-h-screen items-center justify-center bg-[#f7f5fa] px-4 py-8">
    <section class="w-full max-w-md rounded-3xl bg-white p-7 shadow-xl shadow-purple-950/5 sm:p-10">
      <a href="/login" class="text-sm font-semibold text-purple-700">← بازگشت به ورود</a>
      <h1 class="mt-7 text-2xl font-extrabold text-slate-900">تنظیم رمز عبور جدید</h1>
      <form class="mt-6 space-y-4" novalidate @submit.prevent="submit">
        <div>
          <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">ایمیل</label>
          <input id="email" v-model="form.email" type="email" dir="ltr" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-left outline-none focus:border-purple-500" />
          <p v-if="form.errors.email" class="mt-2 text-xs text-red-600">{{ form.errors.email }}</p>
        </div>
        <div>
          <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">رمز عبور جدید</label>
          <input id="password" v-model="form.password" type="password" autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 outline-none focus:border-purple-500" />
          <p v-if="form.errors.password" class="mt-2 text-xs text-red-600">{{ form.errors.password }}</p>
        </div>
        <div>
          <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-700">تکرار رمز عبور</label>
          <input id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 outline-none focus:border-purple-500" />
        </div>
        <button :disabled="form.processing" class="h-12 w-full rounded-xl bg-purple-800 font-bold text-white disabled:opacity-60">{{ form.processing ? 'در حال ذخیره...' : 'ذخیره رمز عبور جدید' }}</button>
      </form>
    </section>
  </main>
</template>
