<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3'
import { ref } from 'vue'
const form = useForm({ password: '', password_confirmation: '' })
const show = ref(false)
const submit = () => form.post('/force-password')
</script>

<template>
  <Head title="تنظیم رمز عبور" />
  <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-8">
    <section class="app-surface w-full max-w-md p-6 sm:p-8">
      <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-violet-100 text-violet-700">🔐</div>
      <h1 class="mt-5 text-center text-xl font-extrabold text-slate-900">رمز عبور شخصی‌تان را بسازید</h1>
      <p class="mt-3 text-center text-sm leading-7 text-slate-600">برای امنیت حساب، پیش از ادامه باید رمز عبور جدیدی تعیین کنید. رمز را با دیگران به اشتراک نگذارید.</p>
      <form class="mt-6 space-y-4" novalidate @submit.prevent="submit">
        <div>
          <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-600">رمز عبور جدید</label>
          <input id="password" v-model="form.password" :type="show ? 'text' : 'password'" dir="ltr" autocomplete="new-password" class="app-field text-left" />
          <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
        </div>
        <div>
          <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-600">تکرار رمز عبور</label>
          <input id="password_confirmation" v-model="form.password_confirmation" :type="show ? 'text' : 'password'" dir="ltr" autocomplete="new-password" class="app-field text-left" />
        </div>
        <label class="flex items-center gap-2 text-xs text-slate-500"><input v-model="show" type="checkbox" class="accent-violet-700" /> نمایش رمز عبور</label>
        <button type="submit" class="app-button-primary w-full" :disabled="form.processing">{{ form.processing ? 'در حال ذخیره…' : 'ثبت رمز عبور و ادامه' }}</button>
      </form>
    </section>
  </main>
</template>
