<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import UserAvatar from '@/Components/UserAvatar.vue'
import { ImagePlus, Save, UserRound } from 'lucide-vue-next'

const props = defineProps<{
  user: { name: string; last_name: string | null; email: string; avatar_path: string | null }
}>()

const presets = [
  { id: 'orbit', label: 'فضایی', emoji: '🪐' }, { id: 'fox', label: 'روباه', emoji: '🦊' },
  { id: 'spark', label: 'درخشان', emoji: '✨' }, { id: 'bot', label: 'ربات', emoji: '🤖' },
  { id: 'cat', label: 'گربه', emoji: '🐱' }, { id: 'plant', label: 'سبز', emoji: '🌱' },
  { id: 'rocket', label: 'موشک', emoji: '🚀' }, { id: 'wave', label: 'موج', emoji: '🌊' },
  { id: 'moon', label: 'ماه', emoji: '🌙' }, { id: 'rainbow', label: 'رنگین‌کمان', emoji: '🌈' },
  { id: 'heart', label: 'قلب', emoji: '💖' }, { id: 'mushroom', label: 'قارچ', emoji: '🍄' },
]
const initialPreset = props.user.avatar_path?.startsWith('preset:') ? props.user.avatar_path.slice(7) : ''
const form = useForm({ avatar: null as File | null, avatar_preset: initialPreset })
const chooseFile = (event: Event) => {
  const file = (event.target as HTMLInputElement).files?.[0]
  if (file) { form.avatar = file; form.avatar_preset = '' }
}
const choosePreset = (id: string) => { form.avatar_preset = id; form.avatar = null }
const submit = () => form.put('/profile/avatar', { preserveScroll: true })
</script>

<template>
  <Head title="پروفایل من" />
  <AppLayout>
    <div class="mb-5">
      <h1 class="text-2xl font-extrabold text-slate-950">پروفایل من</h1>
      <p class="mt-1 text-sm text-slate-500">اطلاعات حساب و تصویر شخصی خود را مدیریت کنید.</p>
    </div>

    <section class="app-surface max-w-3xl overflow-hidden">
      <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4">
        <UserRound class="size-5 text-violet-600" />
        <div><h2 class="text-sm font-bold text-slate-800">اطلاعات حساب</h2><p class="mt-1 text-xs text-slate-500">اطلاعات هویتی توسط مدیریت سامانه کنترل می‌شود.</p></div>
      </div>
      <div class="grid gap-4 p-5 sm:grid-cols-2">
        <div><label class="mb-1.5 block text-xs font-semibold text-slate-500">نام و نام خانوادگی</label><p class="text-sm font-medium text-slate-800">{{ [props.user.name, props.user.last_name].filter(Boolean).join(' ') }}</p></div>
        <div><label class="mb-1.5 block text-xs font-semibold text-slate-500">ایمیل</label><p dir="ltr" class="text-left text-sm font-medium text-slate-800">{{ props.user.email }}</p></div>
      </div>

      <form class="border-t border-slate-100 p-5" @submit.prevent="submit">
        <div class="flex items-center gap-4">
          <UserAvatar :avatar-path="form.avatar_preset ? 'preset:' + form.avatar_preset : props.user.avatar_path" :name="[props.user.name, props.user.last_name].filter(Boolean).join(' ')" size="lg" />
          <div class="min-w-0 flex-1">
            <h3 class="text-sm font-bold text-slate-800">آواتار من</h3>
            <p class="mt-1 text-xs leading-6 text-slate-500">یک تصویر بارگذاری کنید یا از آواتارهای داخلی استفاده کنید.</p>
            <p v-if="form.avatar" class="mt-1 truncate text-[11px] text-violet-700">{{ form.avatar.name }}</p>
            <label class="app-button-secondary mt-2 inline-flex h-9 cursor-pointer px-3 text-xs">
              <ImagePlus class="size-3.5" /> بارگذاری تصویر
              <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="chooseFile" />
            </label>
            <p v-if="form.errors.avatar" class="mt-1 text-xs text-rose-600">{{ form.errors.avatar }}</p>
          </div>
        </div>

        <div class="mt-5 grid grid-cols-4 gap-2 sm:grid-cols-6">
          <button v-for="avatar in presets" :key="avatar.id" type="button" :title="avatar.label" class="flex flex-col items-center gap-1 rounded-xl border p-2 transition hover:border-violet-300 hover:bg-violet-50" :class="form.avatar_preset === avatar.id ? 'border-violet-400 bg-violet-50 ring-2 ring-violet-200' : 'border-slate-100 bg-white'" @click="choosePreset(avatar.id)">
            <span class="text-xl">{{ avatar.emoji }}</span><span class="text-[10px] text-slate-500">{{ avatar.label }}</span>
          </button>
          <button type="button" class="flex flex-col items-center gap-1 rounded-xl border p-2" :class="form.avatar_preset === 'none' ? 'border-violet-400 bg-violet-50 ring-2 ring-violet-200' : 'border-slate-100 bg-white'" @click="choosePreset('none')">
            <span class="text-xl">👤</span><span class="text-[10px] text-slate-500">بدون آواتار</span>
          </button>
        </div>
        <p v-if="form.errors.avatar_preset" class="mt-2 text-xs text-rose-600">{{ form.errors.avatar_preset }}</p>
        <div class="mt-5 flex justify-end">
          <button type="submit" class="app-button-primary" :disabled="form.processing"><Save class="size-4" /> {{ form.processing ? 'در حال ذخیره…' : 'ذخیره آواتار' }}</button>
        </div>
      </form>
    </section>
  </AppLayout>
</template>
