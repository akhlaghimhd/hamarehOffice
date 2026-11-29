<script setup lang="ts">
import { Head } from '@inertiajs/vue3'

defineProps<{ retryAfter: number }>()

</script>

<template>
  <Head title="درخواست‌های بیش از حد مجاز" />
  <main dir="rtl" class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#f7f5fa] px-4 py-8">
    <div class="pointer-events-none absolute -left-24 -top-24 size-72 rounded-full bg-purple-200/50 blur-3xl" />
    <section class="relative w-full max-w-lg rounded-3xl border border-slate-100 bg-white px-6 py-10 text-center shadow-[0_24px_70px_-38px_rgba(55,20,90,0.28)] sm:px-10">
      <div class="mx-auto flex size-16 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-8"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/></svg>
      </div>
      <p class="mt-6 text-xs font-bold tracking-wide text-purple-700">هماره‌یار</p>
      <h1 class="mt-2 text-2xl font-extrabold text-slate-900">کمی مکث کنیم!</h1>
      <p class="mx-auto mt-4 max-w-sm text-sm leading-8 text-slate-600">
        تعداد درخواست‌های شما در مدت کوتاه از حد مجاز بیشتر شده است. برای حفظ امنیت حساب، دسترسی موقتاً محدود شده؛ لطفاً کمی بعد دوباره تلاش کنید.
      </p>
      <p class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm leading-7 text-amber-800">
        این محدودیت موقتی است. حدود {{ Math.ceil(retryAfter / 60) }} دقیقه دیگر دوباره تلاش کنید.
      </p>
      <a href="/login" class="mt-7 inline-flex h-12 w-full items-center justify-center rounded-xl bg-gradient-to-l from-[#64118f] to-[#8b20c2] px-5 text-sm font-bold text-white shadow-lg shadow-purple-900/15 transition hover:-translate-y-0.5 sm:w-auto sm:min-w-52">
        بازگشت به صفحه ورود
      </a>
      <p class="mt-6 text-xs text-slate-400">اگر این پیام مرتب تکرار می‌شود، با مدیر سامانه تماس بگیرید.</p>
    </section>
  </main>
</template>
