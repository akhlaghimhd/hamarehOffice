<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import { Eye, EyeOff, ShieldCheck } from 'lucide-vue-next'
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
  onSuccess: () => { resendStatus.value = 'در صورت وجود حساب تأییدنشده، لینک تازه‌ای ارسال می‌شود. صندوق ایمیل را بررسی کنید.' },
})
</script>

<template>
  <Head title="فعال‌سازی حساب هماره‌یار" />
  <main dir="rtl" class="flex min-h-screen items-center justify-center bg-[#f7f4fb] px-4 py-5">
    <section class="w-full max-w-md overflow-hidden rounded-3xl border border-purple-100 bg-white shadow-[0_24px_70px_-38px_rgba(55,20,90,0.38)]">
      <header class="bg-gradient-to-l from-[#351052] via-[#521477] to-[#74169f] px-6 py-5 text-right text-white">
        <div class="flex items-center gap-3">
          <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/15"><ShieldCheck class="size-6" /></div>
          <div>
            <p class="text-xl font-extrabold tracking-tight">هماره‌یار</p>
            <p class="mt-1 text-[11px] text-purple-100">سامانه یکپارچه مدیریت و عملیات سازمانی</p>
          </div>
        </div>
      </header>

      <div class="px-6 py-6 sm:px-8">
        <h1 class="text-lg font-extrabold text-slate-900">
          {{ props.linkValid ? 'فعال‌سازی حساب و تعیین رمز' : 'لینک فعال‌سازی' }}
        </h1>
        <p class="mt-2 text-xs leading-6 text-slate-500">
          {{ props.linkValid ? 'به هماره‌یار خوش آمدید. رمز عبور شخصی خود را تعیین کنید تا حساب فعال شود.' : (props.message || 'لینک فعال‌سازی معتبر نیست.') }}
        </p>

        <form v-if="props.linkValid" class="mt-5 space-y-3.5" @submit.prevent="submit">
          <div>
            <label for="activation-email" class="mb-1.5 block text-xs font-semibold text-slate-600">ایمیل حساب</label>
            <input id="activation-email" :value="props.email || ''" type="email" readonly dir="ltr" class="app-field bg-slate-100 text-left" />
          </div>
          <div>
            <div class="mb-1.5 flex items-center justify-between">
              <label for="password" class="text-xs font-semibold text-slate-600">رمز عبور جدید</label>
              <button type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-violet-700" :aria-pressed="showPassword" @click="showPassword = !showPassword">
                <component :is="showPassword ? EyeOff : Eye" class="size-3.5" />
                {{ showPassword ? 'پنهان کردن' : 'نمایش رمز' }}
              </button>
            </div>
            <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'" dir="ltr" autocomplete="new-password" class="app-field text-left" required />
            <p v-if="form.errors.password" class="mt-1 text-xs text-rose-600">{{ form.errors.password }}</p>
          </div>
          <div>
            <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-slate-600">تکرار رمز عبور</label>
            <input id="password_confirmation" v-model="form.password_confirmation" :type="showPassword ? 'text' : 'password'" dir="ltr" autocomplete="new-password" class="app-field text-left" required />
            <p v-if="form.errors.password_confirmation" class="mt-1 text-xs text-rose-600">{{ form.errors.password_confirmation }}</p>
          </div>
          <button type="submit" class="app-button-primary mt-1 w-full" :disabled="form.processing">
            {{ form.processing ? 'در حال فعال‌سازی…' : 'فعال‌سازی حساب و ورود' }}
          </button>
        </form>

        <form v-else class="mt-5 space-y-3" @submit.prevent="resend">
          <label for="resend-email" class="mb-1.5 block text-xs font-semibold text-slate-600">ایمیل حساب</label>
          <input id="resend-email" v-model="resendForm.email" type="email" dir="ltr" autocomplete="email" class="app-field text-left" required />
          <p v-if="resendForm.errors.email" class="text-xs text-rose-600">{{ resendForm.errors.email }}</p>
          <button type="submit" class="app-button-primary w-full" :disabled="resendForm.processing">
            {{ resendForm.processing ? 'در حال ارسال…' : 'ارسال لینک تازه' }}
          </button>
          <p v-if="resendStatus" role="status" class="rounded-xl bg-emerald-50 p-2.5 text-center text-xs leading-5 text-emerald-700">{{ resendStatus }}</p>
        </form>

        <a href="/login" class="app-button-secondary mt-3 w-full">بازگشت به ورود</a>
        <p class="mt-4 text-center text-[10px] text-slate-400">هماره‌یار · محصولی از هوشمند آرمان هماره</p>
      </div>
    </section>
  </main>
</template>
