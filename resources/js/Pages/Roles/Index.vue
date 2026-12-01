<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, ref } from 'vue'
import { Plus, Search, Pencil, Trash2, ShieldCheck, Users, KeyRound, GitBranch } from 'lucide-vue-next'

type Role = {
  id: string; name: string; slug: string; description: string | null; is_system: boolean
  scope: string; scope_key: string; agency_id: string | null; parent_id: string | null
  parent: { id: string; name: string } | null; users_count: number
  direct_permission_ids: string[]; denied_permission_ids: string[]; effective_permission_ids: string[]
}
type Agency = { id: string; name: string; code: string }
const props = defineProps<{
  roles: Role[]; agencies: Agency[]; canCreate: boolean; canEdit: boolean; canDelete: boolean
  canManagePermissions: boolean; canEditSystemRoles: boolean; isSystemAdmin: boolean
  actorAgencyId: string | null; savedRoleId?: string | null
}>()
const search = ref('')
const filteredRoles = computed(() => {
  const q = search.value.trim().toLocaleLowerCase()
  return props.roles.filter(role => !q || [
    role.name, role.slug, role.parent?.name ?? '', scopeLabel(role),
  ].some(value => value.toLocaleLowerCase().includes(q)))
    .sort((a, b) => a.name.localeCompare(b.name, 'fa'))
})
const scopeLabel = (role: Role) => role.scope === 'company' ? 'شرکت' : role.scope === 'agency_template' ? 'قالب نمایندگی' : (props.agencies.find(a => a.id === role.agency_id)?.name || 'نمایندگی')
const removeRole = (role: Role) => {
  if (role.is_system || role.scope === 'agency_template') return
  if (window.confirm('نقش «' + role.name + '» حذف شود؟')) router.delete('/roles/' + role.id, { preserveScroll: true })
}
</script>

<template>
  <Head title="مدیریت نقش‌ها" />
  <AppLayout>
    <div dir="rtl" class="space-y-5">
      <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div class="mb-1 flex items-center gap-2 text-sm font-medium text-violet-700"><ShieldCheck class="size-4" /> مدیریت دسترسی‌ها</div>
          <h1 class="text-2xl font-extrabold text-slate-950">نقش‌ها</h1>
          <p class="mt-1 text-sm text-slate-500">نقش‌های سازمان و دسترسی‌های آن‌ها را مدیریت کنید.</p>
        </div>
        <Link v-if="canCreate" href="/roles/create" class="app-button-primary"><Plus class="size-4" /> ایجاد نقش</Link>
      </header>

      <section class="app-surface overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
          <div>
            <h2 class="text-base font-bold text-slate-900">فهرست نقش‌ها</h2>
            <p class="mt-1 text-xs text-slate-500">{{ filteredRoles.length.toLocaleString('fa-IR') }} نقش</p>
          </div>
          <div class="relative w-full sm:max-w-xs">
            <Search class="absolute right-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" />
            <input v-model="search" class="app-field w-full pr-9" placeholder="جست‌وجوی نام، شناسه یا والد…" />
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full min-w-[700px] text-right">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-500">
              <tr>
                <th class="px-4 py-3">نام نقش</th>
                <th class="px-4 py-3">محدوده</th>
                <th class="px-4 py-3">نقش والد</th>
                <th class="px-4 py-3">کاربران</th>
                <th class="px-4 py-3">مجوزهای مؤثر</th>
                <th class="px-4 py-3 text-left">عملیات</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="role in filteredRoles" :key="role.id"
                class="transition-colors hover:bg-slate-50"
                :class="savedRoleId === role.id ? 'bg-violet-50/70' : ''">
                <td class="px-4 py-3.5">
                  <div class="flex items-center gap-2">
                    <span class="font-semibold text-sm text-slate-800">{{ role.name }}</span>
                    <span v-if="role.is_system" class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">سیستمی</span>
                  </div>
                  <div class="mt-1 text-xs text-slate-400" dir="ltr">{{ role.slug }}</div>
                </td>
                <td class="px-4 py-3.5 text-sm text-slate-600">{{ scopeLabel(role) }}</td>
                <td class="px-4 py-3.5 text-sm text-slate-600">{{ role.parent?.name ?? 'بدون والد' }}</td>
                <td class="px-4 py-3.5"><span class="inline-flex items-center gap-1 text-sm text-slate-600"><Users class="size-3.5 text-slate-400" />{{ role.users_count.toLocaleString('fa-IR') }}</span></td>
                <td class="px-4 py-3.5"><span class="inline-flex items-center gap-1 text-sm text-slate-600"><KeyRound class="size-3.5 text-slate-400" />{{ role.effective_permission_ids.length.toLocaleString('fa-IR') }}</span></td>
                <td class="px-4 py-3.5">
                  <div class="flex items-center justify-end gap-1.5">
                    <Link v-if="(canEdit && (!role.is_system || canEditSystemRoles)) || canManagePermissions" :href="'/roles/' + role.id + '/edit'" class="app-button-secondary h-8 px-3 text-xs"><Pencil class="size-3.5" /> {{ canEdit ? 'ویرایش' : 'مجوزها' }}</Link>
                    <button v-if="canDelete && !role.is_system && role.scope !== 'agency_template'" type="button" class="flex size-8 items-center justify-center rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="حذف نقش" @click="removeRole(role)"><Trash2 class="size-4" /></button>
                  </div>
                </td>
              </tr>
              <tr v-if="!filteredRoles.length">
                <td colspan="6" class="px-4 py-14 text-center">
                  <GitBranch class="mx-auto size-8 text-slate-300" />
                  <p class="mt-3 text-sm font-semibold text-slate-700">نقشی پیدا نشد</p>
                  <p class="mt-1 text-xs text-slate-500">{{ search ? 'عبارت جست‌وجو را تغییر دهید.' : 'برای شروع، یک نقش جدید ایجاد کنید.' }}</p>
                  <Link v-if="!search && canCreate" href="/roles/create" class="app-button-primary mt-4"><Plus class="size-4" /> ایجاد اولین نقش</Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </AppLayout>
</template>
