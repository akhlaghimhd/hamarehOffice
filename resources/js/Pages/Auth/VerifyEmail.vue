<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
const props = defineProps<{ status?: string | null }>()
const form = useForm({})
const resend = () => form.post('/email/verification-notification')
</script>

<template>
  <Head title="فعال‌سازی حساب" />
  <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-8">
    <section class="app-surface w-full max-w-md p-6 sm:p-8">
      <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-violet-100 text-2xl">✉️</div>
      <h1 class="mt-5 text-center text-xl font-extrabold text-slate-900">ایمیل خود را تأیید کنید</h1>
      <p class="mt-3 text-center text-sm leading-7 text-slate-600">برای فعال‌سازی حساب هماره‌یار، لینک ارسال‌شده به ایمیل خود را باز کنید. پس از تأیید، می‌توانید وارد سامانه شوید.</p>
      <p v-if="props.status" class="mt-4 rounded-xl bg-emerald-50 p-3 text-center text-xs text-emerald-700">{{ props.status }}</p>
      <form class="mt-6" @submit.prevent="resend">
        <button class="app-button-primary w-full" type="submit" :disabled="form.processing">{{ form.processing ? 'در حال ارسال…' : 'ارسال دوباره لینک فعال‌سازی' }}</button>
      </form>
      <form method="post" action="/logout" class="mt-3">
        <input type="hidden" name="_token" :value="(document.querySelector('meta[name=csrf-token]') as HTMLMetaElement)?.content" />
        <button class="app-button-secondary w-full" type="submit">خروج از حساب</button>
      </form>
    </section>
  </main>
</template>
