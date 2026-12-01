<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

const props = defineProps<{
  email: string | null
  activationUrl: string | null
  linkValid: boolean
  message?: string | null
}>()

const form = useForm({ password: '', password_confirmation: '' })
const resendForm = useForm({ email: props.email ?? '' })
const showPassword = ref(false)
const resendStatus = ref('')
const submit = () => {
  if (props.activationUrl && props.linkValid) form.post(props.activationUrl, { preserveScroll: true })
}
const resend = () => resendForm.post('/email/verification-notification', {
  preserveScroll: true,
  onSuccess: () => { resendStatus.value = 'اگر ایمیل حساب تأییدنشده‌ای داشته باشد، لینک جدید ارسال می‌شود. صندوق ایمیل را بررسی کنید.' },
})
</script>

<template>
  <Head title="فعال‌سازی و تعیین رمز" />
  <main class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-8">
    <section class="app-surface w-full max-w-md p-6 sm:p-8">
      <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-violet-100 text-2xl text-violet-700">🔐</div>
      <h1 class="mt-5 text-center text-xl font-extrabold text-slate-900">
        {{ props.linkValid ? 'حساب خود را فعال کنید' : 'لینک فعال‌سازی' }}
      </h1>
      <p class="mt-3 text-center text-sm leading-7 text-slate-600">
        {{ props.linkValid ? 'ایمیل تأیید شده است. رمز عبور شخصی خود را تعیین کنید تا حساب فعال شود.' : (props.message || 'لینک فعال‌سازی معتبر نیست.') }}
      </p>

      <form v-if="props.linkValid" class="mt-6 space-y-4" @submit.prevent="submit">
        <div>
          <label for="activation-email" class="mb-1.5 block text-xs font-semibold text-slate-600">ایمیل حساب</label>
          <input id="activation-email" :value="props.email || ''" type="email" readonly dir="ltr" class="app-field bg-slate-100 text-left" />
        </div>
        <div>
          <label for="password" class="mb-1.5 block text-xs font-semibold text-slate-600">رمز عبور جدید</label>
          <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" dir="ltr" autocomplete="new-password" class="app-field text-left" required />
          <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
        </div>
        <div>
          <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-600">تکرار رمز عبور</label>
          <input id="password_confirmation" v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" dir="ltr" autocomplete="new-password" class="app-field text-left" required />
        </div>
        <label class="flex items-center gap-2 text-xs text-slate-500">
          <input v-model="showPassword" type="checkbox" class="accent-violet-700" /> نمایش رمز عبور
        </label>
        <button type="submit" class="app-button-primary w-full" :disabled="form.processing">
          {{ form.processing ? 'در حال فعال‌سازی…' : 'فعال‌سازی حساب و ورود' }}
        </button>
      </form>

      <form v-else class="mt-6 space-y-3" @submit.prevent="resend">
        <label for="resend-email" class="mb-1.5 block text-xs font-semibold text-slate-600">ایمیل حساب</label>
        <input id="resend-email" v-model="resendForm.email" type="email" dir="ltr" autocomplete="email" class="app-field text-left" required />
        <p v-if="resendForm.errors.email" class="text-xs text-rose-600">{{ resendForm.errors.email }}</p>
        <button type="submit" class="app-button-primary w-full" :disabled="resendForm.processing">
          {{ resendForm.processing ? 'در حال ارسال…' : 'ارسال لینک تازه' }}
        </button>
        <p v-if="resendStatus" role="status" class="rounded-xl bg-emerald-50 p-3 text-center text-xs leading-6 text-emerald-700">{{ resendStatus }}</p>
      </form>

      <a href="/login" class="app-button-secondary mt-3 flex w-full items-center justify-center">بازگشت به ورود</a>
    </section>
  </main>
</template>
