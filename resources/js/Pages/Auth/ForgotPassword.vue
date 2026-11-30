<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3'

const page = usePage()
const form = useForm({ email: '' })
const submit = () => form.post('/forgot-password', {
  onSuccess: () => form.reset('email'),
})
</script>

<template>
  <Head title="بازیابی رمز عبور" />
  <main class="flex min-h-screen items-center justify-center bg-[#f7f5fa] px-4 py-8">
    <section class="w-full max-w-md rounded-3xl bg-white p-7 shadow-xl shadow-purple-950/5 sm:p-10">
      <a href="/login" class="text-sm font-semibold text-purple-700">← بازگشت به ورود</a>
      <h1 class="mt-7 text-2xl font-extrabold text-slate-900">بازیابی رمز عبور</h1>
      <p class="mt-2 text-sm leading-7 text-slate-500">ایمیل حساب خود را وارد کنید تا لینک تنظیم رمز عبور برایتان ارسال شود.</p>
      <div v-if="page.props.flash?.status" role="status" class="mt-5 space-y-3 rounded-xl bg-emerald-50 p-4 text-sm leading-7 text-emerald-800">
        <p class="font-semibold">{{ page.props.flash.status }}</p>
        <p>درخواست شما ثبت شد. اگر ایمیل واقعی تنظیم نشده و مقدار <span dir="ltr" class="font-mono">MAIL_MAILER=log</span> فعال است، لینک بازیابی در لاگ برنامه ثبت می‌شود. لینک را از لاگ باز کنید؛ نیازی به ارسال دوباره درخواست نیست.</p>
      </div>
      <form v-else class="mt-6 space-y-4" novalidate @submit.prevent="submit">
        <div>
          <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">ایمیل</label>
          <input id="email" v-model="form.email" type="email" dir="ltr" autocomplete="email" class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-left outline-none focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10" />
          <p v-if="form.errors.email" role="alert" class="mt-2 text-xs text-red-600">{{ form.errors.email }}</p>
        </div>
        <button type="submit" :disabled="form.processing" class="h-12 w-full rounded-xl bg-purple-800 font-bold text-white disabled:opacity-60">{{ form.processing ? 'در حال ارسال...' : 'ارسال لینک بازیابی' }}</button>
      </form>
    </section>
  </main>
</template>
