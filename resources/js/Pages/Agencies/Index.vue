<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import { computed, reactive, ref, watch } from 'vue'
import { Building2, Plus, Pencil, Save, X, FileText, Wallet, Send, ChevronDown, Search, MapPin, Layers3, RotateCcw } from 'lucide-vue-next'

type Module = { id: string; slug: string; name: string; description: string | null; dependencies: string[] | null }
type ModulePermission = { slug: string; name: string; module: string; platform_module_slug: string }
type ManagerOption = { id: string; agency_id: string; name: string; email: string }
type Contract = {
  id: string; contract_number: string; version: number; cooperation_model: string; status: string;
  starts_at: string | null; ends_at: string | null; signed_at: string | null; commission_rate: string | null; fixed_fee: string | null;
  reseller_margin_rate: string | null; settlement_period_days: number; credit_unlimited: boolean; credit_limit: string | null;
  order_limit_unlimited: boolean; order_limit_amount: string | null; order_limit_quantity: number | null;
  discount_limit_percent: string | null; territory_exclusive: boolean; territory: string[]; activity_domains: string[];
  terms: string | null; notes: string | null; contract_file_url: string | null
}
type ContractHistory = { id: string; contract_number: string; version: number; cooperation_model: string; status: string; starts_at: string | null; ends_at: string | null; signed_at: string | null; commission_rate: string | null; fixed_fee: string | null; reseller_margin_rate: string | null; settlement_period_days: number; credit_unlimited: boolean; credit_limit: string | null; order_limit_unlimited: boolean; order_limit_amount: string | null; order_limit_quantity: number | null; discount_limit_percent: string | null; territory_exclusive: boolean; territory: string[]; activity_domains: string[]; terms: string | null; notes: string | null; contract_file_url: string | null }
type FinancialEntry = { id: string; entry_type: string; direction: string; amount: string; currency: string; occurred_at: string; reference: string | null; description: string; status: string; related_type: string | null; related_id: string | null }
type Activity = { id: string; activity_type: string; title: string; description: string | null; occurred_at: string | null; status: string; reference: string | null; related_type: string | null; related_id: string | null; recorded_by: string | null }
type Referral = { id: string; title: string; direction: string; referral_type: string; status: string; priority: string; due_at: string | null; description: string; company_response: string | null; agency_response: string | null; assigned_to: string | null; assigned_name: string | null; shared_data: Record<string, unknown> | null }
type Agency = {
  id: string; name: string; code: string; status: string; legal_name: string | null; contact_name: string | null;
  phone: string | null; email: string | null; address: string | null; region: string | null;
  territory: string[]; activity_domains: string[]; manager: { id: string; name: string; email: string } | null;
  roles_count: number; users_count: number; open_referrals_count: number; activities_count: number; module_ids: string[];
  entitlements: { module_id: string; is_entitled: boolean; capabilities: string[] | null; limits: Record<string, unknown>; starts_at: string | null; ends_at: string | null }[];
  contract: Contract | null; contract_history: ContractHistory[]; financial_summary: { credits: number; debits: number; balance: number; sales_revenue: number; customer_receipts: number; receivable: number; commission_due: number; agency_payouts: number; commission_payable: number; agency_expenses: number; net_adjustments: number } | null;
  financial_entries: FinancialEntry[]; activities: Activity[]; referrals: Referral[]
}
const props = defineProps<{
  agencies: Agency[]; modules: Module[]; modulePermissions: ModulePermission[]; managerOptions: ManagerOption[]; companyUserOptions: { id: string; name: string; email: string }[];
  financePeriod: { from: string | null; to: string | null }; canManage: boolean; canRecordFinance: boolean; canManageReferrals: boolean; canCreateReferral: boolean; canCreateActivity: boolean; canEditActivities: boolean; canRespondToReferrals: boolean; isAgencyUser: boolean
}>()
const query = ref('')
const periodFrom = ref(props.financePeriod.from ?? '')
const periodTo = ref(props.financePeriod.to ?? '')
const statusFilter = ref('all')
const page = ref(1)
const pageSize = ref(10)
const expandedId = ref<string | null>(null)
const agencyTabs = reactive<Record<string, string>>({})
const activeAgencyTab = (id: string) => agencyTabs[id] ?? 'overview'
const setAgencyTab = (id: string, tab: string) => { agencyTabs[id] = tab }
const editingId = ref<string | null>(null)
const showCreate = ref(false)
const filteredAgencies = computed(() => props.agencies.filter(a => {
  const match = !query.value || [a.name, a.code, a.legal_name, a.manager?.name, a.region].some(v => (v ?? '').toLowerCase().includes(query.value.toLowerCase()))
  return match && (statusFilter.value === 'all' || a.status === statusFilter.value)
}))
const pageCount = computed(() => Math.max(1, Math.ceil(filteredAgencies.value.length / pageSize.value)))
const paginatedAgencies = computed(() => filteredAgencies.value.slice((page.value - 1) * pageSize.value, page.value * pageSize.value))
watch([query, statusFilter, pageSize], () => { page.value = 1 })
const lines = (value: string) => value.split(/[\n،,;]/).map(v => v.trim()).filter(Boolean)
const localDate = () => { const date = new Date(); date.setMinutes(date.getMinutes() - date.getTimezoneOffset()); return date.toISOString().slice(0, 10) }
const localDateTime = () => { const date = new Date(); date.setMinutes(date.getMinutes() - date.getTimezoneOffset()); return date.toISOString().slice(0, 16) }
const createForm = useForm({
  name: '', code: '', legal_name: '', contact_name: '', phone: '', email: '', address: '', region: '',
  territory_text: '', activity_domains_text: '', module_ids: [] as string[],
  contract: {
    contract_number: '', cooperation_model: 'commission_percent', status: 'active', starts_at: '', ends_at: '', signed_at: '',
    commission_rate: '', fixed_fee: '', reseller_margin_rate: '', settlement_period_days: 30,
    credit_unlimited: true, credit_limit: '', order_limit_unlimited: true, order_limit_amount: '',
    order_limit_quantity: '', discount_limit_percent: '', territory_exclusive: false,
    territory_text: '', activity_domains_text: '', terms: '', notes: '', contract_file: null as File | null
  }
})
const editForm = useForm({
  name: '', code: '', status: 'draft', legal_name: '', contact_name: '', phone: '', email: '', address: '', region: '',
  manager_user_id: '' as string, territory: [] as string[], activity_domains: [] as string[],
  module_ids: [] as string[], module_capabilities: {} as Record<string, string[] | null>,
  module_limits: {} as Record<string, Record<string, unknown>>
})
const limitDrafts = reactive<Record<string, string>>({})
const contractForms = reactive<Record<string, any>>({})
const financeForms = reactive<Record<string, any>>({})
const activityForms = reactive<Record<string, any>>({})
const referralForms = reactive<Record<string, any>>({})
const referralResponses = reactive<Record<string, string>>({})
const referralAssignments = reactive<Record<string, string>>({})
const contractForm = (id: string) => contractForms[id] ??= useForm({
  contract_number: '', cooperation_model: 'commission_percent', status: 'active', starts_at: '', ends_at: '', signed_at: '',
  commission_rate: '', fixed_fee: '', reseller_margin_rate: '', settlement_period_days: 30,
  credit_unlimited: true, credit_limit: '', order_limit_unlimited: true, order_limit_amount: '', order_limit_quantity: '',
  discount_limit_percent: '', territory_exclusive: false, territory: [] as string[], activity_domains: [] as string[],
  territory_text: '', activity_domains_text: '', contract_file: null as File | null, terms: '', notes: ''
})
const financeForm = (id: string) => financeForms[id] ??= useForm({
  entry_type: 'sales_revenue', direction: 'credit', amount: '', currency: 'IRR',
  occurred_at: localDate(), reference: '', description: '', status: 'posted', contract_id: '', related_type: '', related_id: ''
})
const activityForm = (id: string) => activityForms[id] ??= useForm({
  activity_type: 'call', title: '', description: '', occurred_at: localDateTime(), status: 'completed', reference: '', related_type: '', related_id: ''
})
const referralForm = (id: string) => referralForms[id] ??= useForm({
  referral_type: 'general', title: '', description: '', priority: 'normal', due_at: '', shared_data_text: ''
})
const create = () => {
  const payload = {
    ...createForm.data(),
    territory: lines(createForm.territory_text),
    activity_domains: lines(createForm.activity_domains_text),
    module_capabilities: {}, module_limits: {},
    contract: {
      ...createForm.contract,
      territory: lines(createForm.contract.territory_text),
      activity_domains: lines(createForm.contract.activity_domains_text),
      commission_rate: createForm.contract.commission_rate || null,
      fixed_fee: createForm.contract.fixed_fee || null,
      reseller_margin_rate: createForm.contract.reseller_margin_rate || null,
      credit_limit: createForm.contract.credit_limit || null,
      order_limit_amount: createForm.contract.order_limit_amount || null,
      order_limit_quantity: createForm.contract.order_limit_quantity || null,
      discount_limit_percent: createForm.contract.discount_limit_percent || null,
      starts_at: createForm.contract.starts_at || null, ends_at: createForm.contract.ends_at || null
    }
  }
  createForm.transform(() => payload).post('/agencies', { preserveScroll: true, onSuccess: () => { createForm.reset(); showCreate.value = false } })
}
const setListField = (field: 'territory' | 'activity_domains', event: Event) => {
  const value = lines((event.target as HTMLTextAreaElement).value)
  if (field === 'territory') editForm.territory = value
  else editForm.activity_domains = value
}
const startEdit = (agency: Agency) => {
  expandedId.value = agency.id; editingId.value = agency.id; agencyTabs[agency.id] = 'overview'
  Object.assign(editForm, {
    name: agency.name, code: agency.code, status: agency.status, legal_name: agency.legal_name ?? '',
    contact_name: agency.contact_name ?? '', phone: agency.phone ?? '', email: agency.email ?? '',
    address: agency.address ?? '', region: agency.region ?? '', manager_user_id: agency.manager?.id ?? '',
    territory: [...(agency.territory ?? [])], activity_domains: [...(agency.activity_domains ?? [])],
    module_ids: [...agency.module_ids], module_capabilities: {}, module_limits: {}
  })
  for (const id of Object.keys(limitDrafts)) delete limitDrafts[id]
  for (const entitlement of agency.entitlements ?? []) {
    editForm.module_capabilities[entitlement.module_id] = entitlement.capabilities === null ? null : [...(entitlement.capabilities ?? [])]
    limitDrafts[entitlement.module_id] = JSON.stringify(entitlement.limits ?? {}, null, 2)
  }
  editForm.clearErrors()
}
const capabilityRestrictionEnabled = (moduleId: string) => editForm.module_capabilities[moduleId] !== null && editForm.module_capabilities[moduleId] !== undefined
const toggleCapabilityRestriction = (moduleId: string, event: Event) => {
  const enabled = (event.target as HTMLInputElement).checked
  editForm.module_capabilities[moduleId] = enabled ? [] : null
}
const saveEdit = (agency: Agency) => {
  try {
    const capabilities: Record<string, string[] | null> = {}
    const limits: Record<string, Record<string, unknown>> = {}
    for (const id of editForm.module_ids) {
      capabilities[id] = editForm.module_capabilities[id] === undefined ? null : editForm.module_capabilities[id]
      const parsedLimits = JSON.parse(limitDrafts[id] || '{}')
      if (!parsedLimits || Array.isArray(parsedLimits) || typeof parsedLimits !== 'object') throw new Error('محدودیت‌ها باید یک شیء JSON باشند.')
      limits[id] = parsedLimits
    }
    editForm.transform(data => ({ ...data, manager_user_id: data.manager_user_id || null, module_capabilities: capabilities, module_limits: limits }))
      .put('/agencies/' + agency.id, { preserveScroll: true, onSuccess: () => { editingId.value = null } })
  } catch (error) {
    editForm.setError('module_ids', error instanceof Error ? error.message : 'JSON محدودیت معتبر نیست.')
  }
}
const setCreateContractFile = (event: Event) => { createForm.contract.contract_file = (event.target as HTMLInputElement).files?.[0] ?? null }
const setContractFile = (agencyId: string, event: Event) => { contractForm(agencyId).contract_file = (event.target as HTMLInputElement).files?.[0] ?? null }
const saveContract = (agency: Agency) => {
  const form = contractForm(agency.id)
  form.transform(data => ({
    ...data, territory: lines(data.territory_text), activity_domains: lines(data.activity_domains_text),
    commission_rate: data.commission_rate || null, fixed_fee: data.fixed_fee || null,
    reseller_margin_rate: data.reseller_margin_rate || null, credit_limit: data.credit_limit || null,
    order_limit_amount: data.order_limit_amount || null, order_limit_quantity: data.order_limit_quantity || null,
    discount_limit_percent: data.discount_limit_percent || null,
    starts_at: data.starts_at || null, ends_at: data.ends_at || null, signed_at: data.signed_at || null
  })).post('/agencies/' + agency.id + '/contracts', { preserveScroll: true, onSuccess: () => form.reset() })
}
const applyFinancePeriod = () => router.get('/agencies', { from: periodFrom.value || undefined, to: periodTo.value || undefined }, { preserveState: true, preserveScroll: true, replace: true })
const clearFinancePeriod = () => { periodFrom.value = ''; periodTo.value = ''; applyFinancePeriod() }
const setFinanceDirection = (agencyId: string) => { const form = financeForm(agencyId); if (['agency_payout', 'agency_expense'].includes(form.entry_type)) form.direction = 'debit'; else if (form.entry_type !== 'adjustment') form.direction = 'credit' }
const saveFinance = (agency: Agency) => {
  const form = financeForm(agency.id)
  form.post('/agencies/' + agency.id + '/financial-entries', { preserveScroll: true, onSuccess: () => form.reset('amount', 'reference', 'description') })
}
const updateActivity = (agency: Agency, activity: Activity, status: string) => router.put('/agencies/' + agency.id + '/activities/' + activity.id, {
  activity_type: activity.activity_type, title: activity.title, description: activity.description ?? '', occurred_at: activity.occurred_at,
  status, reference: activity.reference ?? '', related_type: activity.related_type ?? null, related_id: activity.related_id ?? null
}, { preserveScroll: true })
const saveActivity = (agency: Agency) => {
  const form = activityForm(agency.id)
  form.post('/agencies/' + agency.id + '/activities', { preserveScroll: true, onSuccess: () => form.reset('title', 'description', 'reference', 'related_type', 'related_id') })
}
const saveReferral = (agency: Agency) => {
  const form = referralForm(agency.id)
  try {
    const sharedData = form.shared_data_text.trim() ? JSON.parse(form.shared_data_text) : {}
    if (!sharedData || Array.isArray(sharedData) || typeof sharedData !== 'object') throw new Error('داده‌های قابل اشتراک باید یک شیء JSON باشند.')
    form.transform(data => ({ ...data, shared_data: sharedData })).post('/agencies/' + agency.id + '/referrals', { preserveScroll: true, onSuccess: () => form.reset() })
  } catch (error) {
    form.setError('shared_data_text', error instanceof Error ? error.message : 'JSON داده‌های قابل اشتراک معتبر نیست.')
  }
}
const formatJson = (value: Record<string, unknown>) => JSON.stringify(value, null, 2)
const referralResponse = (referral: Referral) => referralResponses[referral.id] ??= (props.isAgencyUser ? referral.agency_response : referral.company_response) ?? ''
const referralAssignedTo = (referral: Referral) => referralAssignments[referral.id] ??= referral.assigned_to ?? ''
const setReferralResponse = (referral: Referral, event: Event) => { referralResponses[referral.id] = (event.target as HTMLTextAreaElement).value }
const setReferralAssignment = (referral: Referral, event: Event) => { referralAssignments[referral.id] = (event.target as HTMLSelectElement).value }
const updateReferral = (agency: Agency, referral: Referral, status: string) => {
  const response = referralResponse(referral)
  if (['completed', 'rejected', 'needs_information'].includes(status) && !response.trim()) { window.alert('برای تکمیل، رد یا درخواست اطلاعات، پاسخ/توضیح را وارد کنید.'); return }
  return router.put('/agencies/' + agency.id + '/referrals/' + referral.id, props.isAgencyUser
    ? { status, agency_response: response }
    : { status, company_response: response, assigned_to: referralAssignedTo(referral) || null, due_at: referral.due_at ?? null }, { preserveScroll: true })
}
const reverseEntry = (agency: Agency, entry: FinancialEntry) => {
  const reason = window.prompt('علت ثبت سند اصلاحی را وارد کنید:')
  if (reason?.trim()) router.post('/agencies/' + agency.id + '/financial-entries/' + entry.id + '/reverse', { reason }, { preserveScroll: true })
}
const formatMoney = (value: string | number | null | undefined) => value === null || value === undefined || value === '' ? '—' : Number(value).toLocaleString('fa-IR')
const modelLabel = (model: string) => (({ commission_percent: 'پورسانت درصدی', fixed_fee: 'مبلغ ثابت', reseller: 'خرید و فروش مجدد', hybrid: 'ترکیبی' }) as Record<string, string>)[model] ?? model
const activityLabel = (type: string) => (({ call: 'تماس', visit: 'بازدید', meeting: 'جلسه', lead: 'سرنخ', sale: 'فروش', service: 'خدمات', follow_up: 'پیگیری', other: 'سایر' }) as Record<string, string>)[type] ?? type
const entryLabel = (type: string) => (({ sales_revenue: 'درآمد فروش', customer_receipt: 'وصول مشتری', commission_due: 'پورسانت نمایندگی', agency_payout: 'پرداخت به نمایندگی', agency_expense: 'هزینه نمایندگی', adjustment: 'اصلاح مالی' }) as Record<string, string>)[type] ?? type
const referralDirectionLabel = (direction: string) => direction === 'company_to_agency' ? 'درخواست شرکت به نمایندگی' : 'ارجاع نمایندگی به شرکت'
const statusLabel = (status: string) => (({ draft: 'پیش‌نویس', active: 'فعال', inactive: 'غیرفعال', suspended: 'تعلیق', pending: 'در انتظار', submitted: 'ارسال‌شده', received: 'دریافت‌شده', in_review: 'در بررسی', needs_information: 'نیازمند اطلاعات', accepted: 'پذیرفته‌شده', rejected: 'ردشده', completed: 'تکمیل‌شده', superseded: 'جایگزین‌شده', expired: 'منقضی', scheduled: 'شروع آتی' }) as Record<string, string>)[status] ?? status

const totalAgencies = computed(() => props.agencies.length)
const activeAgencies = computed(() => props.agencies.filter(a => a.status === 'active').length)
const draftAgencies = computed(() => props.agencies.filter(a => a.status === 'draft').length)
const pendingReferrals = computed(() => props.agencies.reduce((sum, a) => sum + a.open_referrals_count, 0))
</script>

<template>
  <Head title="مدیریت نمایندگی‌ها" />
  <AppLayout>
    <div class="agency-management space-y-6">
      <section class="agency-hero relative overflow-hidden rounded-[28px] p-5 text-white sm:p-7">
        <div class="agency-hero-orb" aria-hidden="true"></div>
        <div class="relative z-10 flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
          <div class="max-w-2xl">
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold text-violet-100 backdrop-blur"><Building2 class="size-4" /> مرکز عملیات شبکه نمایندگی‌ها</div>
            <h1 class="text-2xl font-black tracking-tight sm:text-3xl">نمایندگی‌ها <span class="text-violet-200">.</span></h1>
            <p class="mt-2 max-w-xl text-sm leading-6 text-violet-100/85">قراردادها، قلمرو، دسترسی ماژول‌ها و گردش کسب‌وکار را از یک نمای مدیریتی دنبال کنید.</p>
          </div>
          <button v-if="canManage" class="agency-create-cta inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-bold text-violet-950 shadow-lg shadow-black/10 transition hover:-translate-y-0.5 hover:shadow-xl" @click="showCreate = !showCreate"><Plus class="size-4" /> {{ showCreate ? 'بستن فرم ایجاد' : 'افزودن نمایندگی' }}</button>
        </div>
        <div class="relative z-10 mt-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
          <div class="agency-stat"><span class="agency-stat-label">کل نمایندگی‌ها</span><strong>{{ totalAgencies.toLocaleString('fa-IR') }}</strong><span class="agency-stat-foot">در شبکه هماره‌یار</span></div>
          <div class="agency-stat"><span class="agency-stat-label">فعال</span><strong>{{ activeAgencies.toLocaleString('fa-IR') }}</strong><span class="agency-stat-foot">دارای وضعیت فعال</span></div>
          <div class="agency-stat"><span class="agency-stat-label">پیش‌نویس</span><strong>{{ draftAgencies.toLocaleString('fa-IR') }}</strong><span class="agency-stat-foot">در انتظار تکمیل</span></div>
          <div class="agency-stat"><span class="agency-stat-label">ارجاع باز</span><strong>{{ pendingReferrals.toLocaleString('fa-IR') }}</strong><span class="agency-stat-foot">نیازمند پیگیری</span></div>
        </div>
      </section>

    <section v-if="showCreate && canManage" class="app-surface mb-5 p-4 sm:p-5">
      <div class="mb-4 flex items-center justify-between"><h2 class="font-bold text-slate-900">ایجاد نمایندگی و ثبت قرارداد پایه</h2><button class="text-slate-500" @click="showCreate = false"><X class="size-4" /></button></div>
      <form class="space-y-5" @submit.prevent="create">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
          <div><label class="app-label">نام نمایندگی *</label><input v-model="createForm.name" class="app-field w-full" /><p v-if="createForm.errors.name" class="app-error">{{ createForm.errors.name }}</p></div>
          <div><label class="app-label">کد نمایندگی *</label><input v-model="createForm.code" dir="ltr" class="app-field w-full text-left" /><p v-if="createForm.errors.code" class="app-error">{{ createForm.errors.code }}</p></div>
          <div><label class="app-label">نام حقوقی</label><input v-model="createForm.legal_name" class="app-field w-full" /></div>
          <div><label class="app-label">مسئول تماس</label><input v-model="createForm.contact_name" class="app-field w-full" /></div>
          <div><label class="app-label">تلفن</label><input v-model="createForm.phone" dir="ltr" class="app-field w-full text-left" /></div>
          <div><label class="app-label">ایمیل</label><input v-model="createForm.email" dir="ltr" type="email" class="app-field w-full text-left" /></div>
          <div><label class="app-label">منطقه/استان</label><input v-model="createForm.region" class="app-field w-full" /></div>
          <div><label class="app-label">نشانی</label><input v-model="createForm.address" class="app-field w-full" /></div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2"><div><label class="app-label">محدوده جغرافیایی (هر مورد در یک خط)</label><textarea v-model="createForm.territory_text" class="app-field w-full" rows="3" placeholder="استان، شهر، منطقه یا محدوده قراردادی"></textarea></div><div><label class="app-label">دامنه فعالیت (قابل تعریف و تغییر)</label><textarea v-model="createForm.activity_domains_text" class="app-field w-full" rows="3" placeholder="فروش، بازاریابی، خدمات پس از فروش..."></textarea></div></div>
        <div class="rounded-xl border border-slate-200 p-4">
          <h3 class="mb-3 flex items-center gap-2 font-bold"><FileText class="size-4 text-violet-600" /> قرارداد پایه *</h3>
          <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div><label class="app-label">شماره قرارداد *</label><input v-model="createForm.contract.contract_number" class="app-field w-full" /></div>
            <div><label class="app-label">مدل همکاری *</label><select v-model="createForm.contract.cooperation_model" class="app-field w-full"><option value="commission_percent">پورسانت درصدی</option><option value="fixed_fee">مبلغ ثابت</option><option value="reseller">خرید و فروش مجدد</option><option value="hybrid">ترکیبی</option></select></div>
            <div><label class="app-label">شروع قرارداد *</label><input v-model="createForm.contract.starts_at" type="date" required class="app-field w-full" /></div>
            <div><label class="app-label">پایان قرارداد</label><input v-model="createForm.contract.ends_at" type="date" class="app-field w-full" /></div><div><label class="app-label">تاریخ امضا *</label><input v-model="createForm.contract.signed_at" type="date" required class="app-field w-full" /></div>
            <div><label class="app-label">پورسانت (%)</label><input v-model="createForm.contract.commission_rate" type="number" min="0" max="100" step="0.01" class="app-field w-full" /></div>
            <div><label class="app-label">مبلغ ثابت</label><input v-model="createForm.contract.fixed_fee" type="number" min="0" class="app-field w-full" /></div>
            <div><label class="app-label">حاشیه سود فروش مجدد (%)</label><input v-model="createForm.contract.reseller_margin_rate" type="number" min="0" max="100" step="0.01" class="app-field w-full" /></div>
            <div><label class="app-label">دوره تسویه (روز) *</label><input v-model="createForm.contract.settlement_period_days" type="number" min="1" class="app-field w-full" /></div>
          </div>
          <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <label class="flex items-center gap-2 text-sm"><input v-model="createForm.contract.credit_unlimited" type="checkbox" class="rounded border-slate-300 text-violet-600" /> اعتبار نامحدود</label>
            <div v-if="!createForm.contract.credit_unlimited"><label class="app-label">سقف اعتبار</label><input v-model="createForm.contract.credit_limit" type="number" min="0" class="app-field w-full" /></div>
            <label class="flex items-center gap-2 text-sm"><input v-model="createForm.contract.order_limit_unlimited" type="checkbox" class="rounded border-slate-300 text-violet-600" /> سقف سفارش نامحدود</label>
            <div v-if="!createForm.contract.order_limit_unlimited"><label class="app-label">سقف مبلغ سفارش</label><input v-model="createForm.contract.order_limit_amount" type="number" min="0" class="app-field w-full" /></div>
            <div v-if="!createForm.contract.order_limit_unlimited"><label class="app-label">سقف تعداد سفارش</label><input v-model="createForm.contract.order_limit_quantity" type="number" min="0" class="app-field w-full" /></div>
            <div><label class="app-label">حداکثر تخفیف (%)</label><input v-model="createForm.contract.discount_limit_percent" type="number" min="0" max="100" class="app-field w-full" /></div>
          </div>
          <label class="mt-3 flex items-center gap-2 text-sm"><input v-model="createForm.contract.territory_exclusive" type="checkbox" class="rounded border-slate-300 text-violet-600" /> قلمرو قراردادی انحصاری است</label><div class="mt-3 grid gap-3 sm:grid-cols-2"><div><label class="app-label">قلمرو قرارداد (هر مورد یک خط)</label><textarea v-model="createForm.contract.territory_text" class="app-field w-full" rows="2"></textarea></div><div><label class="app-label">فعالیت‌های قراردادی (هر مورد یک خط)</label><textarea v-model="createForm.contract.activity_domains_text" class="app-field w-full" rows="2"></textarea></div></div>
          <div class="mt-3"><label class="app-label">شرایط و تعهدات قرارداد *</label><textarea v-model="createForm.contract.terms" required class="app-field w-full" rows="3"></textarea></div><div class="mt-3"><label class="app-label">فایل قرارداد (PDF، Word یا تصویر)</label><input type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="app-field w-full" @change="setCreateContractFile" /></div>
        </div>
        <div><h3 class="mb-2 font-bold">ماژول‌های مجاز (نیازمند قرارداد)</h3><div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3"><label v-for="module in modules" :key="module.id" class="flex items-start gap-2 rounded-lg border border-slate-200 p-3 text-sm"><input v-model="createForm.module_ids" type="checkbox" :value="module.id" class="mt-1 rounded border-slate-300 text-violet-600" /><span><b>{{ module.name }}</b><span v-if="module.dependencies?.length" class="mt-1 block text-xs text-slate-500">وابستگی: {{ module.dependencies.join('، ') }}</span></span></label></div><p v-if="createForm.errors.module_ids" class="app-error mt-2">{{ createForm.errors.module_ids }}</p></div>
        <p v-if="Object.keys(createForm.errors).length" class="app-error">{{ Object.values(createForm.errors)[0] }}</p><div class="flex justify-end gap-2"><button type="button" class="app-button-secondary" @click="showCreate = false">انصراف</button><button class="app-button-primary" :disabled="createForm.processing"><Save class="size-4" /> ایجاد نمایندگی و قرارداد</button></div>
      </form>
    </section>

    <div v-if="canRecordFinance" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl border border-slate-200 bg-white p-3"><div><label class="app-label">از تاریخ</label><input v-model="periodFrom" type="date" class="app-field h-9" /></div><div><label class="app-label">تا تاریخ</label><input v-model="periodTo" type="date" class="app-field h-9" /></div><button class="app-button-primary h-9 px-3 text-xs" @click="applyFinancePeriod">اعمال بازه مالی</button><button class="app-button-secondary h-9 px-3 text-xs" @click="clearFinancePeriod">همه تاریخ‌ها</button><span class="text-xs text-slate-500">شاخص‌های دفتر مالی و گردش‌های اخیر بر اساس این بازه محاسبه می‌شوند.</span></div>
    <section class="agency-filter-panel rounded-3xl border border-slate-200/80 bg-white p-3.5 shadow-sm sm:p-4">
      <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><div><p class="text-sm font-extrabold text-slate-900">پیدا کردن نمایندگی</p><p class="mt-1 text-xs text-slate-500">نام، کد، مدیر یا منطقه را جست‌وجو کن</p></div><span class="rounded-full bg-violet-50 px-3 py-1.5 text-xs font-bold text-violet-700">{{ filteredAgencies.length.toLocaleString('fa-IR') }} نتیجه</span></div>
      <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_190px]">
        <div class="agency-search relative"><Search class="absolute right-3.5 top-3.5 size-4 text-slate-400" /><input v-model="query" class="app-field w-full rounded-2xl border-slate-200 bg-slate-50/80 py-3 pr-10 focus:bg-white" placeholder="جست‌وجو نام، کد، مدیر یا منطقه..." /></div>
        <select v-model="statusFilter" class="app-field rounded-2xl border-slate-200 bg-slate-50/80 py-3"><option value="all">همه وضعیت‌ها</option><option value="draft">پیش‌نویس</option><option value="active">فعال</option><option value="inactive">غیرفعال</option><option value="suspended">تعلیق</option></select>
      </div>
    </section>
    <div class="agency-list-heading mb-3 flex items-center justify-between"><h2 class="font-extrabold tracking-tight text-slate-900">فهرست شبکه</h2><div class="flex items-center gap-2"><span class="text-xs text-slate-500">{{ filteredAgencies.length.toLocaleString('fa-IR') }} نمایندگی</span><select v-model.number="pageSize" class="app-field h-8 w-20 text-xs"><option :value="10">۱۰</option><option :value="25">۲۵</option><option :value="50">۵۰</option><option :value="100">۱۰۰</option></select></div></div>

    <div v-if="filteredAgencies.length" class="space-y-3">
      <article v-for="agency in paginatedAgencies" :key="agency.id" class="agency-card app-surface overflow-hidden">
        <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center">
          <div class="flex min-w-0 flex-1 items-start gap-3"><div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><Building2 class="size-5" /></div><div class="min-w-0"><h3 class="font-extrabold text-slate-900">{{ agency.name }}</h3><p class="mt-1 text-xs text-slate-500" dir="ltr">{{ agency.code }} <span v-if="agency.region">· {{ agency.region }}</span></p><p class="mt-1 text-xs text-slate-500">{{ agency.manager?.name ?? 'مدیر تعیین نشده' }} <span v-if="agency.contract">· قرارداد {{ agency.contract.contract_number }} / نسخه {{ agency.contract.version }} ({{ statusLabel(agency.contract.status) }})</span></p><div class="mt-1 flex flex-wrap gap-1"><span v-for="moduleId in agency.module_ids" :key="moduleId" class="rounded bg-violet-50 px-1.5 py-0.5 text-[10px] text-violet-700">{{ modules.find(module => module.id === moduleId)?.name ?? 'ماژول' }}</span><span v-if="!agency.module_ids.length" class="text-[10px] text-slate-400">بدون ماژول فعال</span></div></div></div>
          <div class="flex flex-wrap items-center gap-2 text-xs"><span class="rounded-full bg-slate-100 px-2.5 py-1">{{ statusLabel(agency.status) }}</span><span class="rounded-full bg-violet-50 px-2.5 py-1 text-violet-700">{{ agency.users_count.toLocaleString('fa-IR') }} کاربر</span><span class="rounded-full bg-amber-50 px-2.5 py-1 text-amber-700">{{ agency.open_referrals_count.toLocaleString('fa-IR') }} ارجاع باز</span><button class="app-button-secondary h-8 px-3" @click="expandedId = expandedId === agency.id ? null : agency.id"><ChevronDown class="size-4" /> جزئیات</button></div>
        </div>
        <div v-if="expandedId === agency.id" class="agency-detail border-t border-slate-100 bg-slate-50/70 p-4 sm:p-5">
          <nav class="agency-detail-tabs mb-4 flex gap-1.5 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-1.5" aria-label="بخش‌های نمایندگی">
            <button v-for="tab in [{id:'overview',label:'نمای کلی'},{id:'contract',label:'قرارداد'},{id:'finance',label:'مالی'},{id:'activities',label:'فعالیت‌ها'},{id:'referrals',label:'ارجاع‌ها'}]" :key="tab.id" type="button" class="agency-tab shrink-0 rounded-xl px-3.5 py-2 text-xs font-bold transition" :class="activeAgencyTab(agency.id) === tab.id ? 'agency-tab-active' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900'" :aria-current="activeAgencyTab(agency.id) === tab.id ? 'page' : undefined" @click="setAgencyTab(agency.id, tab.id)">{{ tab.label }}</button>
          </nav>
          <div v-show="activeAgencyTab(agency.id) === 'overview'">
          <div class="mb-4 rounded-xl bg-white p-3"><div class="grid gap-3 sm:grid-cols-2"><div><p class="mb-1 flex items-center gap-1 text-xs font-semibold text-slate-500"><MapPin class="size-3.5" /> محدوده فعالیت</p><div class="flex flex-wrap gap-1"><span v-for="item in agency.territory" :key="item" class="rounded-full bg-slate-100 px-2 py-1 text-xs">{{ item }}</span><span v-if="!agency.territory.length" class="text-xs text-slate-400">تعریف نشده</span></div></div><div><p class="mb-1 flex items-center gap-1 text-xs font-semibold text-slate-500"><Layers3 class="size-3.5" /> دامنه فعالیت</p><div class="flex flex-wrap gap-1"><span v-for="item in agency.activity_domains" :key="item" class="rounded-full bg-violet-50 px-2 py-1 text-xs text-violet-700">{{ item }}</span><span v-if="!agency.activity_domains.length" class="text-xs text-slate-400">تعریف نشده</span></div></div></div><p v-if="agency.address || agency.phone || agency.email" class="mt-2 text-xs text-slate-500">{{ agency.address }} <span v-if="agency.phone">· {{ agency.phone }}</span> <span v-if="agency.email">· {{ agency.email }}</span></p></div>
          <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl bg-white p-3"><p class="text-xs text-slate-500">درآمد فروش ثبت‌شده</p><p class="mt-1 font-bold">{{ agency.financial_summary?.sales_revenue?.toLocaleString('fa-IR') ?? '—' }} <small>ریال</small></p></div>
            <div class="rounded-xl bg-white p-3"><p class="text-xs text-slate-500">وصول از مشتری</p><p class="mt-1 font-bold">{{ agency.financial_summary?.customer_receipts?.toLocaleString('fa-IR') ?? '—' }} <small>ریال</small></p></div>
            <div class="rounded-xl bg-white p-3"><p class="text-xs text-slate-500">مطالبات از مشتری</p><p class="mt-1 font-bold">{{ agency.financial_summary?.receivable?.toLocaleString('fa-IR') ?? '—' }} <small>ریال</small></p></div>
            <div class="rounded-xl bg-white p-3"><p class="text-xs text-slate-500">پورسانت تسویه‌نشده</p><p class="mt-1 font-bold">{{ agency.financial_summary?.commission_payable?.toLocaleString('fa-IR') ?? '—' }} <small>ریال</small></p></div>
          </div>
          <div v-if="editingId === agency.id && canManage">
            <form class="space-y-4 rounded-xl bg-white p-4" @submit.prevent="saveEdit(agency)">
              <h4 class="font-bold">مشخصات، مدیر، محدوده و مجوز ماژول‌ها</h4>
              <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div><label class="app-label">نام</label><input v-model="editForm.name" class="app-field w-full" /></div><div><label class="app-label">کد</label><input v-model="editForm.code" dir="ltr" class="app-field w-full text-left" /></div>
                <div><label class="app-label">نام حقوقی</label><input v-model="editForm.legal_name" class="app-field w-full" /></div><div><label class="app-label">مسئول تماس</label><input v-model="editForm.contact_name" class="app-field w-full" /></div>
                <div><label class="app-label">تلفن</label><input v-model="editForm.phone" dir="ltr" class="app-field w-full text-left" /></div><div><label class="app-label">ایمیل</label><input v-model="editForm.email" type="email" dir="ltr" class="app-field w-full text-left" /></div>
                <div><label class="app-label">منطقه</label><input v-model="editForm.region" class="app-field w-full" /></div><div><label class="app-label">وضعیت</label><select v-model="editForm.status" class="app-field w-full"><option value="draft">پیش‌نویس</option><option value="active">فعال</option><option value="inactive">غیرفعال</option><option value="suspended">تعلیق</option></select></div>
                <div class="sm:col-span-2"><label class="app-label">نشانی</label><input v-model="editForm.address" class="app-field w-full" /></div>
                <div><label class="app-label">مدیر نمایندگی (حساب کاربری فعال)</label><select v-model="editForm.manager_user_id" class="app-field w-full"><option value="">انتخاب مدیر</option><option v-for="user in managerOptions.filter(u => u.agency_id === agency.id)" :key="user.id" :value="user.id">{{ user.name }} — {{ user.email }}</option></select><p class="mt-1 text-xs text-slate-500"><Link href="/users/create" class="text-violet-700 underline">ایجاد حساب کاربر و اختصاص نقش مدیر</Link>؛ سپس مدیر را اینجا انتخاب کنید.</p></div>
                <div><label class="app-label">محدوده جغرافیایی (هر خط یک مورد)</label><textarea :value="editForm.territory.join('\n')" @input="setListField('territory', $event)" class="app-field w-full" rows="3"></textarea></div>
                <div><label class="app-label">دامنه فعالیت (هر خط یک مورد)</label><textarea :value="editForm.activity_domains.join('\n')" @input="setListField('activity_domains', $event)" class="app-field w-full" rows="3"></textarea></div>
              </div>
              <div class="rounded-xl border border-slate-200 p-3"><h5 class="mb-2 font-semibold">ماژول‌های مجاز و قابلیت‌های اختصاصی</h5><p class="mb-3 text-xs text-slate-500">وابستگی‌ها از کاتالوگ مرکزی می‌آیند. اگر محدودسازی خاموش باشد، نقش و Permission کاربر کنترل می‌کند؛ اگر روشن باشد، فقط Permissionهای انتخاب‌شده مجازند. روشن کردن محدودسازی بدون انتخاب هیچ مورد، همه قابلیت‌های ماژول را می‌بندد.</p><div class="space-y-3"><div v-for="module in modules" :key="module.id" class="rounded-lg border border-slate-100 p-3"><label class="flex items-center gap-2 text-sm font-semibold"><input v-model="editForm.module_ids" type="checkbox" :value="module.id" class="rounded border-slate-300 text-violet-600" />{{ module.name }}<span v-if="module.dependencies?.length" class="text-xs font-normal text-slate-500">وابسته به {{ module.dependencies.join('، ') }}</span></label><div v-if="editForm.module_ids.includes(module.id)" class="mt-2 space-y-2"><label class="flex items-center gap-2 text-xs font-semibold"><input type="checkbox" :checked="capabilityRestrictionEnabled(module.id)" @change="toggleCapabilityRestriction(module.id, $event)" /> محدود کردن قابلیت‌های این ماژول</label><div v-if="capabilityRestrictionEnabled(module.id)" class="grid gap-2 sm:grid-cols-2"> <label v-for="permission in modulePermissions.filter(p => p.platform_module_slug === module.slug)" :key="permission.slug" class="flex items-start gap-2 rounded bg-slate-50 p-2 text-xs"><input v-model="editForm.module_capabilities[module.id]" type="checkbox" :value="permission.slug" class="mt-0.5 rounded border-slate-300 text-violet-600" /><span>{{ permission.name }}<small class="block font-mono text-[10px] text-slate-500" dir="ltr">{{ permission.slug }}</small></span></label><p v-if="!modulePermissions.some(p => p.platform_module_slug === module.slug)" class="text-xs text-slate-500">برای این ماژول Permission قابل تخصیص در کاتالوگ پیدا نشد.</p></div><p v-else class="text-xs text-slate-500">قابلیت‌ها بر اساس نقش و مجوز کاربران کنترل می‌شوند.</p><div><label class="app-label">محدودیت‌های ماژول (JSON شیء)</label><p class="mb-1 text-[11px] text-slate-500">مقادیر ذخیره می‌شوند؛ اجرای هر محدودیت باید به عملیات همان ماژول متصل باشد.</p><textarea v-model="limitDrafts[module.id]" class="app-field w-full font-mono text-xs" rows="2" placeholder='{"monthly_order_limit":20}'></textarea></div></div></div></div></div><p v-if="Object.keys(editForm.errors).length" class="app-error mt-2">{{ Object.values(editForm.errors)[0] }}</p>
              <div class="flex justify-end gap-2"><button type="button" class="app-button-secondary" @click="editingId = null">انصراف</button><button class="app-button-primary" :disabled="editForm.processing"><Save class="size-4" /> ذخیره تغییرات</button></div>
            </form>
          </div>
          <div v-else-if="canManage" class="mb-4 flex justify-end"><button class="app-button-secondary" @click="startEdit(agency)"><Pencil class="size-4" /> ویرایش پروفایل و تنظیمات</button></div>

          </div>
          <div class="grid gap-4 xl:grid-cols-2">
            <section v-show="activeAgencyTab(agency.id) === 'contract'" class="rounded-xl bg-white p-4">
              <h4 class="mb-3 flex items-center gap-2 font-bold"><FileText class="size-4 text-violet-600" /> قرارداد و شرایط همکاری</h4>
              <div v-if="agency.contract" class="mb-3 rounded-lg bg-slate-50 p-3 text-sm"><div class="flex flex-wrap justify-between gap-2"><b>{{ agency.contract.contract_number }} · نسخه {{ agency.contract.version }}</b><span>{{ statusLabel(agency.contract.status) }}</span></div><p class="mt-1 text-slate-600">{{ modelLabel(agency.contract.cooperation_model) }} · تسویه هر {{ agency.contract.settlement_period_days }} روز <span v-if="agency.contract.signed_at">· امضا: {{ agency.contract.signed_at }}</span></p><p class="mt-1 text-xs text-slate-600">پورسانت: {{ agency.contract.commission_rate ?? '—' }}٪ · مبلغ ثابت: {{ formatMoney(agency.contract.fixed_fee) }} · حاشیه فروش مجدد: {{ agency.contract.reseller_margin_rate ?? '—' }}٪</p><p class="mt-1 text-xs text-slate-600">اعتبار: {{ agency.contract.credit_unlimited ? 'نامحدود' : formatMoney(agency.contract.credit_limit) }} · سقف سفارش: {{ agency.contract.order_limit_unlimited ? 'نامحدود' : [agency.contract.order_limit_amount ? formatMoney(agency.contract.order_limit_amount) : null, agency.contract.order_limit_quantity].filter(Boolean).join(' / ') || 'تعریف نشده' }} · سقف تخفیف: {{ agency.contract.discount_limit_percent ?? 'بدون اختیار تخفیف' }}٪</p><p v-if="agency.contract.starts_at || agency.contract.ends_at" class="mt-1 text-xs text-slate-500">{{ agency.contract.starts_at ?? '—' }} تا {{ agency.contract.ends_at ?? '—' }}</p><p v-if="agency.contract.territory?.length" class="mt-2 text-xs text-slate-600">قلمرو قراردادی: {{ agency.contract.territory.join('، ') }} <span v-if="agency.contract.territory_exclusive" class="font-semibold text-amber-700">(انحصاری)</span></p><p v-if="agency.contract.activity_domains?.length" class="mt-1 text-xs text-slate-600">فعالیت‌های مجاز قراردادی: {{ agency.contract.activity_domains.join('، ') }}</p><p class="mt-1 text-[11px] text-slate-500">سقف‌های اعتبار، سفارش و تخفیف در قرارداد ثبت می‌شوند؛ اعمال آن‌ها بر سفارش و تخفیف نیازمند اتصال کنترلرهای ماژول فروش است.</p><p v-if="agency.contract.terms" class="mt-2 whitespace-pre-wrap text-xs text-slate-600">{{ agency.contract.terms }}</p><p v-if="canManage && agency.contract.notes" class="mt-2 whitespace-pre-wrap text-xs text-slate-500">یادداشت داخلی: {{ agency.contract.notes }}</p><a v-if="agency.contract.contract_file_url" :href="agency.contract.contract_file_url" target="_blank" rel="noopener" class="mt-2 inline-flex text-xs font-semibold text-violet-700 underline">مشاهده/دریافت فایل قرارداد</a></div>
              <p v-else class="mb-3 text-sm text-amber-700">قرارداد ثبت نشده؛ تا ثبت قرارداد مجوز ماژول‌ها اعطا نمی‌شود.</p>
              <details v-if="agency.contract_history.length > 1" class="mb-3 rounded-lg border border-slate-200 bg-white p-3"><summary class="cursor-pointer text-sm font-semibold">سوابق قرارداد ({{ agency.contract_history.length.toLocaleString('fa-IR') }} نسخه)</summary><div class="mt-3 space-y-2"><div v-for="version in agency.contract_history" :key="version.id" class="rounded-lg bg-slate-50 p-3 text-xs"><div class="flex flex-wrap justify-between gap-2"><b>{{ version.contract_number }} · نسخه {{ version.version }}</b><span>{{ statusLabel(version.status) }}</span></div><p class="mt-1 text-slate-500">{{ modelLabel(version.cooperation_model) }} · امضا: {{ version.signed_at ?? '—' }} · اعتبار: {{ version.starts_at ?? '—' }} تا {{ version.ends_at ?? '—' }} · تسویه: {{ version.settlement_period_days }} روز</p><p class="mt-1 text-slate-600">پورسانت {{ version.commission_rate ?? '—' }}٪ · ثابت {{ formatMoney(version.fixed_fee) }} · حاشیه فروش مجدد {{ version.reseller_margin_rate ?? '—' }}٪ · اعتبار {{ version.credit_unlimited ? 'نامحدود' : formatMoney(version.credit_limit) }} · سفارش {{ version.order_limit_unlimited ? 'نامحدود' : (version.order_limit_amount ? formatMoney(version.order_limit_amount) : version.order_limit_quantity) ?? '—' }} · تخفیف {{ version.discount_limit_percent ?? 'بدون اختیار' }}٪</p><p v-if="version.territory.length" class="mt-1">قلمرو: {{ version.territory.join('، ') }} <span v-if="version.territory_exclusive">(انحصاری)</span></p><p v-if="version.activity_domains.length" class="mt-1">فعالیت: {{ version.activity_domains.join('، ') }}</p><p v-if="version.terms" class="mt-2 whitespace-pre-wrap">{{ version.terms }}</p><a v-if="version.contract_file_url" :href="version.contract_file_url" target="_blank" rel="noopener" class="mt-2 inline-flex text-violet-700 underline">فایل نسخه {{ version.version }}</a></div></div></details>
              <details v-if="canManage" class="rounded-lg border border-slate-200 p-3"><summary class="cursor-pointer text-sm font-semibold">ثبت نسخه جدید قرارداد</summary><form class="mt-3 space-y-3" @submit.prevent="saveContract(agency)"><div class="grid gap-2 sm:grid-cols-2"><div><label class="app-label">شماره قرارداد *</label><input v-model="contractForm(agency.id).contract_number" class="app-field w-full" /></div><div><label class="app-label">مدل *</label><select v-model="contractForm(agency.id).cooperation_model" class="app-field w-full"><option value="commission_percent">پورسانت درصدی</option><option value="fixed_fee">مبلغ ثابت</option><option value="reseller">فروش مجدد</option><option value="hybrid">ترکیبی</option></select></div><div><label class="app-label">وضعیت</label><select v-model="contractForm(agency.id).status" class="app-field w-full"><option value="draft">پیش‌نویس</option><option value="pending">در انتظار امضا</option><option value="active">فعال</option></select></div><div><label class="app-label">شروع</label><input v-model="contractForm(agency.id).starts_at" type="date" class="app-field w-full" /></div><div><label class="app-label">پایان</label><input v-model="contractForm(agency.id).ends_at" type="date" class="app-field w-full" /></div><div><label class="app-label">تاریخ امضا</label><input v-model="contractForm(agency.id).signed_at" type="date" class="app-field w-full" /></div><div><label class="app-label">پورسانت (%)</label><input v-model="contractForm(agency.id).commission_rate" type="number" min="0" max="100" class="app-field w-full" /></div><div><label class="app-label">مبلغ ثابت</label><input v-model="contractForm(agency.id).fixed_fee" type="number" min="0" class="app-field w-full" /></div><div><label class="app-label">حاشیه فروش مجدد (%)</label><input v-model="contractForm(agency.id).reseller_margin_rate" type="number" min="0" max="100" class="app-field w-full" /></div><div><label class="app-label">روز تسویه *</label><input v-model="contractForm(agency.id).settlement_period_days" type="number" min="1" class="app-field w-full" /></div></div><div class="grid gap-2 sm:grid-cols-2"><label class="flex items-center gap-2 text-xs"><input v-model="contractForm(agency.id).credit_unlimited" type="checkbox" /> اعتبار نامحدود</label><div v-if="!contractForm(agency.id).credit_unlimited"><label class="app-label">سقف اعتبار</label><input v-model="contractForm(agency.id).credit_limit" type="number" class="app-field w-full" /></div><label class="flex items-center gap-2 text-xs"><input v-model="contractForm(agency.id).order_limit_unlimited" type="checkbox" /> سفارش نامحدود</label><div v-if="!contractForm(agency.id).order_limit_unlimited"><label class="app-label">سقف مبلغ سفارش</label><input v-model="contractForm(agency.id).order_limit_amount" type="number" class="app-field w-full" /></div><div v-if="!contractForm(agency.id).order_limit_unlimited"><label class="app-label">سقف تعداد</label><input v-model="contractForm(agency.id).order_limit_quantity" type="number" class="app-field w-full" /></div><div><label class="app-label">حد تخفیف (%)</label><input v-model="contractForm(agency.id).discount_limit_percent" type="number" class="app-field w-full" /></div></div><label class="flex items-center gap-2 text-xs"><input v-model="contractForm(agency.id).territory_exclusive" type="checkbox" /> قلمرو انحصاری</label><div class="grid gap-2 sm:grid-cols-2"><div><label class="app-label">قلمرو (هر خط)</label><textarea v-model="contractForm(agency.id).territory_text" class="app-field w-full" rows="2"></textarea></div><div><label class="app-label">دامنه فعالیت (هر خط)</label><textarea v-model="contractForm(agency.id).activity_domains_text" class="app-field w-full" rows="2"></textarea></div></div><div><label class="app-label">شرایط قرارداد *</label><textarea v-model="contractForm(agency.id).terms" class="app-field w-full" rows="3"></textarea></div><div><label class="app-label">پیوست قرارداد (PDF، Word یا تصویر)</label><input type="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" class="app-field w-full" @change="setContractFile(agency.id, $event)" /></div><div><label class="app-label">یادداشت داخلی</label><textarea v-model="contractForm(agency.id).notes" class="app-field w-full" rows="2"></textarea></div><p v-if="Object.keys(contractForm(agency.id).errors).length" class="app-error">{{ Object.values(contractForm(agency.id).errors)[0] }}</p><button class="app-button-primary w-full justify-center" :disabled="contractForm(agency.id).processing"><Save class="size-4" /> ثبت نسخه قرارداد</button></form></details>
            </section>

            <section v-show="activeAgencyTab(agency.id) === 'finance'" class="rounded-xl bg-white p-4">
              <h4 class="mb-3 flex items-center gap-2 font-bold"><Wallet class="size-4 text-violet-600" /> دفتر مالی نمایندگی</h4>
              <div v-if="agency.financial_summary" class="mb-3 grid grid-cols-2 gap-2 text-xs"><div class="rounded-lg bg-slate-50 p-2">جمع گردش بستانکار: <b>{{ agency.financial_summary.credits.toLocaleString('fa-IR') }}</b></div><div class="rounded-lg bg-slate-50 p-2">جمع گردش بدهکار: <b>{{ agency.financial_summary.debits.toLocaleString('fa-IR') }}</b></div><div class="col-span-2 rounded-lg bg-violet-50 p-2 text-violet-800">مانده قابل تسویه با نمایندگی: <b>{{ agency.financial_summary.balance.toLocaleString('fa-IR') }} ریال</b></div></div><p class="mb-3 text-[11px] text-slate-500">این دفتر معین عملیاتی است؛ جمع گردش‌ها و مانده تسویه را نشان می‌دهد و جایگزین حسابداری دوطرفه یا ثبت پرداخت در حساب بانکی شرکت نیست.</p>
              <div v-if="canRecordFinance"><details class="mb-3 rounded-lg border border-slate-200 p-3"><summary class="cursor-pointer text-sm font-semibold">ثبت گردش مالی</summary><form class="mt-3 space-y-2" @submit.prevent="saveFinance(agency)"><div class="grid gap-2 sm:grid-cols-2"><div><label class="app-label">نوع گردش</label><select v-model="financeForm(agency.id).entry_type" @change="setFinanceDirection(agency.id)" class="app-field w-full"><option value="sales_revenue">درآمد فروش</option><option value="customer_receipt">وصول مشتری</option><option value="commission_due">پورسانت نمایندگی</option><option value="agency_payout">پرداخت به نمایندگی</option><option value="agency_expense">هزینه نمایندگی</option><option value="adjustment">اصلاح مالی</option></select></div><div><label class="app-label">جهت</label><select v-model="financeForm(agency.id).direction" class="app-field w-full"><option value="credit">بستانکار (+)</option><option value="debit">بدهکار (-)</option></select></div><div><label class="app-label">مبلغ *</label><input v-model="financeForm(agency.id).amount" type="number" min="0.01" step="0.01" class="app-field w-full" /></div><div><label class="app-label">تاریخ *</label><input v-model="financeForm(agency.id).occurred_at" type="date" class="app-field w-full" /></div><div><label class="app-label">ارز</label><input v-model="financeForm(agency.id).currency" dir="ltr" maxlength="3" class="app-field w-full text-left" /></div><div><label class="app-label">نسخه قرارداد</label><select v-model="financeForm(agency.id).contract_id" class="app-field w-full"><option value="">قرارداد فعال (پیش‌فرض)</option><option v-for="version in agency.contract_history" :key="version.id" :value="version.id">{{ version.contract_number }} · نسخه {{ version.version }} · {{ statusLabel(version.status) }}</option></select></div><div><label class="app-label">شماره مرجع</label><input v-model="financeForm(agency.id).reference" class="app-field w-full" /></div><div><label class="app-label">نوع رکورد مرتبط</label><select v-model="financeForm(agency.id).related_type" class="app-field w-full"><option value="">بدون ارتباط</option><option value="order">سفارش</option><option value="invoice">فاکتور</option><option value="quotation">پیش‌فاکتور</option><option value="receipt">رسید</option><option value="other">سایر</option></select></div><div><label class="app-label">شناسه رکورد مرتبط</label><input v-model="financeForm(agency.id).related_id" class="app-field w-full" /></div></div><div><label class="app-label">شرح *</label><input v-model="financeForm(agency.id).description" class="app-field w-full" /></div><p v-if="Object.keys(financeForm(agency.id).errors).length" class="app-error">{{ Object.values(financeForm(agency.id).errors)[0] }}</p><button class="app-button-primary w-full justify-center" :disabled="financeForm(agency.id).processing"><Save class="size-4" /> ثبت در دفتر</button></form></details></div>
              <p v-else-if="!agency.financial_summary" class="text-xs text-slate-500">برای مشاهده دفتر مالی، مجوز گزارش مالی در محدوده نمایندگی لازم است.</p>
              <div v-if="agency.financial_entries.length" class="space-y-2"><div v-for="entry in agency.financial_entries" :key="entry.id" class="flex items-start justify-between gap-2 border-b border-slate-100 pb-2 text-xs"><div><p class="font-semibold">{{ entryLabel(entry.entry_type) }} · {{ entry.description }}</p><p class="mt-1 text-slate-500">{{ entry.occurred_at }} <span v-if="entry.reference">· {{ entry.reference }}</span><span v-if="entry.related_type && entry.related_id">· مرتبط با {{ entry.related_type }} / {{ entry.related_id }}</span></p></div><div class="flex items-center gap-2 whitespace-nowrap"><b :class="entry.direction === 'credit' ? 'text-emerald-700' : 'text-rose-700'">{{ entry.direction === 'credit' ? '+' : '−' }}{{ Number(entry.amount).toLocaleString('fa-IR') }}</b><button v-if="canRecordFinance" class="text-slate-400" title="ثبت سند معکوس" @click="reverseEntry(agency, entry)"><RotateCcw class="size-3.5" /></button></div></div></div><p v-else class="text-xs text-slate-500">گردش مالی ثبت نشده است.</p>
            </section>

            <section v-show="activeAgencyTab(agency.id) === 'activities'" class="rounded-xl bg-white p-4 xl:col-span-2">
              <h4 class="mb-3 flex items-center gap-2 font-bold"><Layers3 class="size-4 text-violet-600" /> فعالیت‌های عملیاتی نمایندگی <span class="text-xs font-normal text-slate-500">({{ agency.activities_count.toLocaleString('fa-IR') }} ثبت‌شده)</span></h4>
              <details v-if="canCreateActivity" class="mb-3 rounded-lg border border-slate-200 p-3"><summary class="cursor-pointer text-sm font-semibold">ثبت فعالیت جدید</summary><form class="mt-3 space-y-2" @submit.prevent="saveActivity(agency)"><div class="grid gap-2 sm:grid-cols-3"><div><label class="app-label">نوع فعالیت</label><select v-model="activityForm(agency.id).activity_type" class="app-field w-full"><option value="call">تماس</option><option value="visit">بازدید</option><option value="meeting">جلسه</option><option value="lead">سرنخ</option><option value="sale">فروش</option><option value="service">خدمات</option><option value="follow_up">پیگیری</option><option value="other">سایر</option></select></div><div><label class="app-label">زمان فعالیت</label><input v-model="activityForm(agency.id).occurred_at" type="datetime-local" required class="app-field w-full" /></div><div><label class="app-label">وضعیت</label><select v-model="activityForm(agency.id).status" class="app-field w-full"><option value="planned">برنامه‌ریزی‌شده</option><option value="completed">انجام‌شده</option><option value="cancelled">لغوشده</option></select></div></div><div><label class="app-label">عنوان *</label><input v-model="activityForm(agency.id).title" required class="app-field w-full" /></div><div><label class="app-label">شرح</label><textarea v-model="activityForm(agency.id).description" class="app-field w-full" rows="2"></textarea></div><div class="grid gap-2 sm:grid-cols-2"><div><label class="app-label">نوع رکورد مرتبط</label><select v-model="activityForm(agency.id).related_type" class="app-field w-full"><option value="">بدون ارتباط</option><option value="customer">مشتری</option><option value="opportunity">فرصت</option><option value="order">سفارش</option><option value="quotation">پیش‌فاکتور</option><option value="invoice">فاکتور</option><option value="other">سایر</option></select></div><div><label class="app-label">شناسه رکورد مرتبط</label><input v-model="activityForm(agency.id).related_id" class="app-field w-full" /></div><div><label class="app-label">شماره مرجع</label><input v-model="activityForm(agency.id).reference" class="app-field w-full" /></div></div><p v-if="Object.keys(activityForm(agency.id).errors).length" class="app-error">{{ Object.values(activityForm(agency.id).errors)[0] }}</p><button class="app-button-primary" :disabled="activityForm(agency.id).processing"><Save class="size-4" /> ثبت فعالیت</button></form></details>
              <div v-if="agency.activities.length" class="space-y-2"><div v-for="activity in agency.activities" :key="activity.id" class="border-b border-slate-100 pb-2"><div class="flex flex-wrap items-center justify-between gap-2"><b class="text-sm">{{ activity.title }}</b><span class="rounded-full bg-slate-100 px-2 py-1 text-xs">{{ activityLabel(activity.activity_type) }} · {{ activity.status === 'completed' ? 'انجام‌شده' : activity.status === 'planned' ? 'برنامه‌ریزی‌شده' : 'لغوشده' }}</span></div><p v-if="activity.description" class="mt-1 whitespace-pre-wrap text-xs text-slate-600">{{ activity.description }}</p><p class="mt-1 text-xs text-slate-400">{{ activity.occurred_at }} <span v-if="activity.reference">· {{ activity.reference }}</span><span v-if="activity.related_type && activity.related_id">· {{ activity.related_type }} / {{ activity.related_id }}</span><span v-if="activity.recorded_by">· ثبت‌کننده: {{ activity.recorded_by }}</span></p><button v-if="canEditActivities && activity.status === 'planned'" class="mt-2 app-button-secondary h-7 px-2 text-xs" @click="updateActivity(agency, activity, 'completed')">علامت‌گذاری انجام‌شده</button></div></div><p v-else class="text-sm text-slate-500">فعالیتی ثبت نشده است.</p>
            </section>
            <section v-show="activeAgencyTab(agency.id) === 'referrals'" class="rounded-xl bg-white p-4 xl:col-span-2">
              <h4 class="mb-3 flex items-center gap-2 font-bold"><Send class="size-4 text-violet-600" /> ارجاع و پیگیری با {{ isAgencyUser ? 'شرکت مادر' : 'نمایندگی' }}</h4>
              <details v-if="canCreateReferral" class="mb-3 rounded-lg border border-slate-200 p-3"><summary class="cursor-pointer text-sm font-semibold">ارسال درخواست / ارجاع</summary><form class="mt-3 space-y-2" @submit.prevent="saveReferral(agency)"><div class="grid gap-2 sm:grid-cols-3"><div><label class="app-label">نوع درخواست</label><select v-model="referralForm(agency.id).referral_type" class="app-field w-full"><option value="general">عمومی</option><option value="marketing">بازاریابی</option><option value="sales">فروش</option><option value="production">تولید</option><option value="finance">مالی</option><option value="documents">اسناد</option><option value="data_request">درخواست داده</option></select></div><div><label class="app-label">اولویت</label><select v-model="referralForm(agency.id).priority" class="app-field w-full"><option value="low">کم</option><option value="normal">عادی</option><option value="high">زیاد</option><option value="urgent">فوری</option></select></div><div><label class="app-label">مهلت پیگیری</label><input v-model="referralForm(agency.id).due_at" type="datetime-local" class="app-field w-full" /></div></div><div><label class="app-label">عنوان *</label><input v-model="referralForm(agency.id).title" class="app-field w-full" /></div><div><label class="app-label">شرح و اطلاعات مورد ارجاع *</label><textarea v-model="referralForm(agency.id).description" class="app-field w-full" rows="3"></textarea></div><div><label class="app-label">داده‌های قابل اشتراک با شرکت (JSON اختیاری)</label><textarea v-model="referralForm(agency.id).shared_data_text" class="app-field w-full font-mono text-xs" rows="3" placeholder='{"customer_code":"C-102","requested_fields":["status","amount"]}'></textarea><p class="mt-1 text-xs text-slate-500">فقط اطلاعاتی را وارد کنید که مجاز به اشتراک آن هستید.</p></div><p v-if="Object.keys(referralForm(agency.id).errors).length" class="app-error">{{ Object.values(referralForm(agency.id).errors)[0] }}</p><button class="app-button-primary" :disabled="referralForm(agency.id).processing"><Send class="size-4" /> {{ isAgencyUser ? 'ارسال به شرکت مادر' : 'ارسال به نمایندگی' }}</button></form></details>
              <div v-if="agency.referrals.length" class="space-y-3"><div v-for="referral in agency.referrals" :key="referral.id" class="rounded-lg border border-slate-200 p-3"><div class="flex flex-wrap items-center justify-between gap-2"><div><b class="text-sm">{{ referral.title }}</b><p class="mt-1 text-[10px] text-slate-500">{{ referralDirectionLabel(referral.direction) }}</p></div><span class="rounded-full bg-slate-100 px-2 py-1 text-xs">{{ statusLabel(referral.status) }}</span></div><p class="mt-2 whitespace-pre-wrap text-sm text-slate-600">{{ referral.description }}</p><pre v-if="referral.shared_data && Object.keys(referral.shared_data).length" class="mt-2 overflow-auto rounded-lg bg-slate-50 p-2 text-xs" dir="ltr">{{ formatJson(referral.shared_data) }}</pre><p v-if="referral.company_response" class="mt-2 rounded-lg bg-violet-50 p-2 text-sm text-violet-800">پاسخ شرکت: {{ referral.company_response }}</p><p v-if="referral.agency_response" class="mt-2 rounded-lg bg-emerald-50 p-2 text-sm text-emerald-800">پاسخ نمایندگی: {{ referral.agency_response }}</p><p v-if="referral.assigned_name" class="mt-1 text-xs text-slate-500">مسئول پیگیری: {{ referral.assigned_name }}</p><div v-if="(canManageReferrals || (canRespondToReferrals && (referral.direction === 'company_to_agency' || referral.status === 'needs_information'))) && !['completed','rejected'].includes(referral.status)" class="mt-3 space-y-2"><textarea :value="referralResponse(referral)" @input="setReferralResponse(referral, $event)" class="app-field w-full" rows="2" :placeholder="isAgencyUser ? 'پاسخ نمایندگی به شرکت مادر' : 'پاسخ یا توضیح شرکت مادر'"></textarea><select v-if="canManageReferrals" :value="referralAssignedTo(referral)" @change="setReferralAssignment(referral, $event)" class="app-field w-full"><option value="">بدون مسئول مشخص</option><option v-for="person in companyUserOptions" :key="person.id" :value="person.id">{{ person.name }} — {{ person.email }}</option></select><div v-if="canManageReferrals" class="flex flex-wrap gap-2"><button class="app-button-secondary h-8 px-2 text-xs" @click="updateReferral(agency, referral, 'in_review')">در حال بررسی</button><button class="app-button-secondary h-8 px-2 text-xs" @click="updateReferral(agency, referral, 'needs_information')">درخواست اطلاعات</button><button class="app-button-primary h-8 px-2 text-xs" @click="updateReferral(agency, referral, 'completed')">تکمیل</button></div><div v-else class="flex flex-wrap gap-2"><button v-if="referral.direction === 'company_to_agency'" class="app-button-secondary h-8 px-2 text-xs" @click="updateReferral(agency, referral, 'received')">دریافت شد</button><button class="app-button-secondary h-8 px-2 text-xs" @click="updateReferral(agency, referral, referral.direction === 'agency_to_company' ? 'submitted' : 'in_review')">{{ referral.direction === 'agency_to_company' ? 'ارسال اطلاعات تکمیلی' : 'در حال انجام' }}</button><button class="app-button-primary h-8 px-2 text-xs" @click="updateReferral(agency, referral, 'completed')">تکمیل و ارسال پاسخ</button></div></div></div></div><p v-else class="text-sm text-slate-500">ارجاعی ثبت نشده است.</p>
            </section>
          </div>
        </div>
      </article>
    </div>
    <div v-if="filteredAgencies.length" class="mt-4 flex items-center justify-between"><span class="text-xs text-slate-500">صفحه {{ page.toLocaleString('fa-IR') }} از {{ pageCount.toLocaleString('fa-IR') }}</span><div class="flex gap-2"><button class="app-button-secondary h-8 px-3 text-xs" :disabled="page <= 1" @click="page--">قبلی</button><button class="app-button-secondary h-8 px-3 text-xs" :disabled="page >= pageCount" @click="page++">بعدی</button></div></div>
    <div v-else class="app-surface px-5 py-12 text-center text-sm text-slate-500">نمایندگی مطابق جست‌وجو یا فیلتر انتخاب‌شده پیدا نشد.</div>
    </div>
  </AppLayout>
</template>

<style scoped>
.agency-management { color: #172033; }
.agency-hero {
  isolation: isolate;
  background: radial-gradient(ellipse at 12% 0%, rgba(167,139,250,.34), transparent 34%), linear-gradient(125deg,#211344 0%,#43217c 52%,#6d28a8 100%);
  box-shadow: 0 24px 70px -38px rgba(76,29,149,.75);
}
.agency-hero-orb { position:absolute; z-index:-1; width:19rem; height:19rem; left:-5rem; bottom:-12rem; border-radius:9999px; border:1px solid rgba(255,255,255,.15); box-shadow:0 0 0 28px rgba(255,255,255,.035),0 0 0 58px rgba(255,255,255,.025); }
.agency-stat { display:flex; min-height:112px; flex-direction:column; justify-content:space-between; border:1px solid rgba(255,255,255,.15); border-radius:20px; background:rgba(255,255,255,.09); padding:14px 16px; backdrop-filter:blur(12px); transition:transform .2s ease,background .2s ease; }
.agency-stat:hover { transform:translateY(-3px); background:rgba(255,255,255,.14); }
.agency-stat-label { font-size:11px; font-weight:700; color:rgba(237,233,254,.78); }
.agency-stat strong { font-size:30px; line-height:1.15; font-weight:900; letter-spacing:-.04em; font-variant-numeric:tabular-nums; }
.agency-stat-foot { font-size:10px; color:rgba(237,233,254,.65); }
.agency-create-cta:focus-visible { outline:3px solid #c4b5fd; outline-offset:3px; }
.agency-card { border:1px solid #e8e7f0; border-radius:24px; box-shadow:0 4px 20px -15px rgba(30,27,75,.22); transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease; }
.agency-card:hover { border-color:#d8ccf8; box-shadow:0 16px 36px -25px rgba(76,29,149,.42); }
.agency-card > div:first-child { padding:18px 20px; }
.agency-card .agency-detail { padding:18px 20px 22px; animation:agency-detail-in .24s ease both; }
.agency-detail > div > section { border:1px solid #e8e7f0; border-radius:20px; box-shadow:0 4px 18px -15px rgba(30,27,75,.2); }
.agency-detail h4 { letter-spacing:-.01em; }
.agency-detail-tabs { position:sticky; top:84px; z-index:8; }
.agency-tab-active { background:#31205f; color:white; box-shadow:0 4px 12px -5px rgba(49,32,95,.65); }
.agency-detail-tabs button:focus-visible { outline:2px solid #a78bfa; outline-offset:2px; }
.agency-filter-panel { box-shadow:0 8px 30px -24px rgba(30,27,75,.35); }
.agency-list-heading { padding-inline:2px; }
@keyframes agency-detail-in { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }
@media (prefers-reduced-motion: reduce) { .agency-stat,.agency-card,.agency-detail { animation:none!important; transition:none!important; } }
@media (max-width:640px) {
  .agency-hero { border-radius:24px; }
  .agency-stat { min-height:100px; padding:12px; }
  .agency-stat strong { font-size:26px; }
  .agency-card > div:first-child { padding:14px; }
  .agency-card .agency-detail { padding:12px; }
}
</style>
