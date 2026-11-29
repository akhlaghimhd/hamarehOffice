<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'

const form = useForm({ email: '', password: '', remember: false })
const submit = () => form.post('/login')
</script>

<template>
  <Head title="ورود به هماره‌یار" />
  <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
    <section class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-7 shadow-sm">
      <header class="mb-8 text-center">
        <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-primary text-xl font-bold text-primary-foreground">هـ</div>
        <h1 class="text-2xl font-bold text-slate-900">هماره‌یار</h1>
        <p class="mt-2 text-sm text-slate-500">سامانه یکپارچه مدیریت و عملیات سازمانی</p>
        <p class="mt-2 text-sm text-slate-500">برای ورود به فضای کاری، اطلاعات حساب خود را وارد کنید.</p>
      </header>
      <form class="space-y-5" @submit.prevent="submit">
        <div>
          <label for="email" class="mb-2 block text-sm font-medium">ایمیل</label>
          <input id="email" v-model="form.email" type="email" autocomplete="username" required autofocus dir="ltr"
            class="h-11 w-full rounded-lg border border-slate-300 px-3 text-left outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
          <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">{{ form.errors.email }}</p>
        </div>
        <div>
          <label for="password" class="mb-2 block text-sm font-medium">رمز عبور</label>
          <input id="password" v-model="form.password" type="password" autocomplete="current-password" required
            class="h-11 w-full rounded-lg border border-slate-300 px-3 outline-none focus:border-primary focus:ring-2 focus:ring-primary/15">
          <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">{{ form.errors.password }}</p>
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600">
          <input v-model="form.remember" type="checkbox" class="rounded border-slate-300 text-primary focus:ring-primary">
          مرا به خاطر بسپار
        </label>
        <button type="submit" :disabled="form.processing"
          class="h-11 w-full rounded-lg bg-primary px-4 font-semibold text-primary-foreground hover:opacity-90 disabled:opacity-60">
          {{ form.processing ? 'در حال ورود...' : 'ورود به سامانه' }}
        </button>
      </form>
      <p class="mt-8 text-center text-xs text-slate-400">هماره‌یار · محصولی از شرکت هماره</p>
    </section>
  </main>
</template>
