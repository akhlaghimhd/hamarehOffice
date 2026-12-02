<?php

namespace App\Http\Controllers\Agencies;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AgencyContract;
use App\Models\AgencyFinancialEntry;
use App\Models\AgencyModuleEntitlement;
use App\Models\Company;
use App\Models\PlatformModule;
use App\Models\Permission;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AgencyController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $actor = $request->user();
        $scope = $actor->permissionScope('agencies.view');
        abort_unless($actor->user_type === 'admin' || in_array($scope, ['company', 'agency'], true), Response::HTTP_FORBIDDEN);

        $modules = PlatformModule::query()->where('is_active', true)->orderBy('sort_order')
            ->get(['id', 'slug', 'name', 'description', 'dependencies']);
        $permissionModuleMap = ['customers' => 'sales', 'quotations' => 'sales', 'orders' => 'sales', 'invoices' => 'sales', 'sales' => 'sales', 'opportunities' => 'marketing', 'activities' => 'marketing', 'marketing' => 'marketing', 'warehouses' => 'inventory', 'inventory' => 'inventory', 'production' => 'production', 'procurement' => 'procurement', 'quality' => 'quality', 'finance' => 'finance', 'products' => 'products', 'documents' => 'documents', 'tasks' => 'tasks'];
        $modulePermissions = Permission::query()->whereIn('module', array_keys($permissionModuleMap))->orderBy('module')->orderBy('name')->get(['slug', 'name', 'module'])
            ->map(fn (Permission $permission) => ['slug' => $permission->slug, 'name' => $permission->name, 'module' => $permission->module, 'platform_module_slug' => $permissionModuleMap[$permission->module]])->values();
        $query = Agency::query()->with([
            'manager:id,name,last_name,email',
            'modules:id,slug,name',
            'contracts',
            'entitlements',
        ])->withCount(['roles', 'users', 'activities', 'referrals' => fn (Builder $referrals) => $referrals->whereNotIn('status', ['completed', 'rejected'])])->orderBy('name');

        if ($actor->user_type !== 'admin') {
            $query->where('company_id', $actor->companyId());
            if ($scope === 'agency' || $actor->agency_id !== null) $query->whereKey($actor->agency_id);
        }

        $period = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $agencies = $query->get();
        $ids = $agencies->pluck('id');
        $entriesQuery = AgencyFinancialEntry::query()->whereIn('agency_id', $ids)->whereIn('status', ['posted', 'reversed']);
        if (! empty($period['from'])) $entriesQuery->whereDate('occurred_at', '>=', $period['from']);
        if (! empty($period['to'])) $entriesQuery->whereDate('occurred_at', '<=', $period['to']);
        $entries = (clone $entriesQuery)->select('agency_id', 'entry_type', 'direction', DB::raw('SUM(amount) as total'))->groupBy('agency_id', 'entry_type', 'direction')->get()
            ->groupBy('agency_id');
        $recentEntries = $entriesQuery->latest('occurred_at')->get()
            ->groupBy('agency_id')->map(fn ($items) => $items->take(8)->values());

        $agencies = $agencies->map(function (Agency $agency) use ($entries, $recentEntries, $actor) {
            $financial = $entries->get($agency->id, collect());
            $credits = (float) $financial->where('direction', 'credit')->sum('total');
            $debits = (float) $financial->where('direction', 'debit')->sum('total');
            $revenue = (float) $financial->where('entry_type', 'sales_revenue')->where('direction', 'credit')->sum('total') - (float) $financial->where('entry_type', 'sales_revenue')->where('direction', 'debit')->sum('total');
            $receipts = (float) $financial->where('entry_type', 'customer_receipt')->where('direction', 'credit')->sum('total') - (float) $financial->where('entry_type', 'customer_receipt')->where('direction', 'debit')->sum('total');
            $commission = (float) $financial->where('entry_type', 'commission_due')->where('direction', 'credit')->sum('total') - (float) $financial->where('entry_type', 'commission_due')->where('direction', 'debit')->sum('total');
            $payouts = (float) $financial->where('entry_type', 'agency_payout')->where('direction', 'debit')->sum('total') - (float) $financial->where('entry_type', 'agency_payout')->where('direction', 'credit')->sum('total');
            $agencyExpenses = (float) $financial->where('entry_type', 'agency_expense')->where('direction', 'debit')->sum('total') - (float) $financial->where('entry_type', 'agency_expense')->where('direction', 'credit')->sum('total');
            $adjustments = (float) $financial->where('entry_type', 'adjustment')->where('direction', 'credit')->sum('total') - (float) $financial->where('entry_type', 'adjustment')->where('direction', 'debit')->sum('total');
            $settlementBalance = $commission - $payouts - $agencyExpenses + $adjustments;
            $financeVisible = $this->canViewAgencyFinance(request()->user(), $agency);
            $activeContract = $agency->contracts->firstWhere('status', 'active');
            $latestContract = $activeContract ?? $agency->contracts->first();
            $effectiveContractStatus = $latestContract?->status;
            if ($latestContract?->status === 'active') {
                if ($latestContract->starts_at && $latestContract->starts_at->isFuture()) $effectiveContractStatus = 'scheduled';
                elseif ($latestContract->ends_at && $latestContract->ends_at->copy()->endOfDay()->isPast()) $effectiveContractStatus = 'expired';
            }

            return [
                'id' => $agency->id, 'name' => $agency->name, 'code' => $agency->code, 'status' => $agency->status,
                'legal_name' => $agency->legal_name, 'contact_name' => $agency->contact_name, 'phone' => $agency->phone,
                'email' => $agency->email, 'address' => $agency->address, 'region' => $agency->region,
                'territory' => $agency->territory ?? [], 'activity_domains' => $agency->activity_domains ?? [],
                'manager' => $agency->manager ? ['id' => $agency->manager->id, 'name' => trim($agency->manager->name.' '.$agency->manager->last_name), 'email' => $agency->manager->email] : null,
                'roles_count' => $agency->roles_count, 'users_count' => $agency->users_count,
                'open_referrals_count' => $agency->referrals_count, 'activities_count' => $agency->activities_count,
                'module_ids' => $agency->modules->where('pivot.is_enabled', true)->pluck('id')->values()->all(),
                'entitlements' => $agency->entitlements->map(fn ($entitlement) => [
                    'module_id' => $entitlement->module_id, 'is_entitled' => $entitlement->is_entitled,
                    'capabilities' => $entitlement->capabilities ?? [], 'limits' => $entitlement->limits ?? [],
                    'starts_at' => $entitlement->starts_at?->toDateString(), 'ends_at' => $entitlement->ends_at?->toDateString(),
                ])->values(),
                'contract' => $latestContract ? [
                    'id' => $latestContract->id, 'contract_number' => $latestContract->contract_number,
                    'version' => $latestContract->version, 'cooperation_model' => $latestContract->cooperation_model,
                    'status' => $effectiveContractStatus, 'starts_at' => $latestContract->starts_at?->toDateString(),
                    'ends_at' => $latestContract->ends_at?->toDateString(), 'signed_at' => $latestContract->signed_at?->toDateString(), 'commission_rate' => $latestContract->commission_rate,
                    'fixed_fee' => $latestContract->fixed_fee, 'reseller_margin_rate' => $latestContract->reseller_margin_rate,
                    'settlement_period_days' => $latestContract->settlement_period_days, 'credit_unlimited' => $latestContract->credit_unlimited,
                    'credit_limit' => $latestContract->credit_limit, 'order_limit_unlimited' => $latestContract->order_limit_unlimited,
                    'order_limit_amount' => $latestContract->order_limit_amount, 'order_limit_quantity' => $latestContract->order_limit_quantity,
                    'discount_limit_percent' => $latestContract->discount_limit_percent, 'territory_exclusive' => $latestContract->territory_exclusive,
                    'territory' => $latestContract->territory ?? [], 'activity_domains' => $latestContract->activity_domains ?? [],
                    'terms' => $latestContract->terms, 'notes' => ($actor->user_type === 'admin' || $actor->agency_id === null) ? $latestContract->notes : null,
                    'contract_file_url' => $latestContract->contract_file_path ? route('agencies.contracts.download', ['agency' => $agency->id, 'contract' => $latestContract->id]) : null,
                ] : null,
                'contract_history' => $agency->contracts->map(function (AgencyContract $contract) use ($agency, $actor) {
                    $status = $contract->status;
                    if ($status === 'active') {
                        if ($contract->starts_at && $contract->starts_at->isFuture()) $status = 'scheduled';
                        elseif ($contract->ends_at && $contract->ends_at->copy()->endOfDay()->isPast()) $status = 'expired';
                    }
                    return ['id' => $contract->id, 'contract_number' => $contract->contract_number, 'version' => $contract->version,
                        'cooperation_model' => $contract->cooperation_model, 'status' => $status,
                        'starts_at' => $contract->starts_at?->toDateString(), 'ends_at' => $contract->ends_at?->toDateString(),
                        'signed_at' => $contract->signed_at?->toDateString(), 'commission_rate' => $contract->commission_rate,
                        'fixed_fee' => $contract->fixed_fee, 'reseller_margin_rate' => $contract->reseller_margin_rate,
                        'settlement_period_days' => $contract->settlement_period_days, 'credit_unlimited' => $contract->credit_unlimited, 'credit_limit' => $contract->credit_limit,
                        'order_limit_unlimited' => $contract->order_limit_unlimited, 'order_limit_amount' => $contract->order_limit_amount, 'order_limit_quantity' => $contract->order_limit_quantity,
                        'discount_limit_percent' => $contract->discount_limit_percent, 'territory_exclusive' => $contract->territory_exclusive,
                        'territory' => $contract->territory ?? [], 'activity_domains' => $contract->activity_domains ?? [],
                        'terms' => $contract->terms, 'notes' => ($actor->user_type === 'admin' || $actor->agency_id === null) ? $contract->notes : null,
                        'contract_file_url' => $contract->contract_file_path ? route('agencies.contracts.download', ['agency' => $agency->id, 'contract' => $contract->id]) : null];
                })->values(),
                'financial_summary' => $financeVisible ? ['credits' => round($credits, 2), 'debits' => round($debits, 2), 'balance' => round($settlementBalance, 2), 'sales_revenue' => round($revenue, 2), 'customer_receipts' => round($receipts, 2), 'receivable' => round($revenue - $receipts, 2), 'commission_due' => round($commission, 2), 'agency_payouts' => round($payouts, 2), 'commission_payable' => round($settlementBalance, 2), 'agency_expenses' => round($agencyExpenses, 2), 'net_adjustments' => round($adjustments, 2)] : null,
                'financial_entries' => ($financeVisible ? $recentEntries->get($agency->id, collect()) : collect())->map(fn ($entry) => [
                    'id' => $entry->id, 'entry_type' => $entry->entry_type, 'direction' => $entry->direction,
                    'amount' => $entry->amount, 'currency' => $entry->currency, 'occurred_at' => $entry->occurred_at?->toDateString(),
                    'reference' => $entry->reference, 'description' => $entry->description, 'status' => $entry->status, 'related_type' => $entry->related_type, 'related_id' => $entry->related_id,
                ])->values(),
                'activities' => $agency->activities()->with('recorder:id,name,last_name')->latest('occurred_at')->limit(10)->get()->map(fn ($activity) => [
                    'id' => $activity->id, 'activity_type' => $activity->activity_type, 'title' => $activity->title,
                    'description' => $activity->description, 'occurred_at' => $activity->occurred_at?->toDateTimeString(),
                    'status' => $activity->status, 'reference' => $activity->reference, 'related_type' => $activity->related_type, 'related_id' => $activity->related_id,
                    'recorded_by' => $activity->recorder ? trim($activity->recorder->name.' '.$activity->recorder->last_name) : null,
                ])->values(),
                'referrals' => $agency->referrals()->with('assignee:id,name,last_name')->latest()->limit(8)->get()->map(fn ($referral) => [
                    'id' => $referral->id, 'title' => $referral->title, 'direction' => $referral->direction, 'referral_type' => $referral->referral_type,
                    'status' => $referral->status, 'priority' => $referral->priority, 'due_at' => $referral->due_at?->toDateTimeString(),
                    'description' => $referral->description, 'company_response' => $referral->company_response, 'agency_response' => $referral->agency_response, 'shared_data' => $referral->shared_data,
                    'assigned_to' => $referral->assigned_to, 'assigned_name' => $referral->assignee ? trim($referral->assignee->name.' '.$referral->assignee->last_name) : null,
                ])->values(),
            ];
        });

        $canManageReferrals = $actor->user_type === 'admin' || $actor->permissionScope('agencies.manage') === 'company';
        $companyUserOptions = $canManageReferrals ? User::query()->whereNull('agency_id')->where('status', 'active')->whereNotNull('email_verified_at')->whereNull('deleted_at')->orderBy('name')
            ->get(['id', 'name', 'last_name', 'email'])->filter(fn (User $user) => $user->user_type === 'admin' || $user->permissionScope('agencies.manage') === 'company')
            ->map(fn (User $user) => ['id' => $user->id, 'name' => trim($user->name.' '.$user->last_name), 'email' => $user->email])->values() : collect();

        $managerOptions = User::query()->whereIn('agency_id', $ids)->where('status', 'active')->whereNotNull('email_verified_at')->whereNull('deleted_at')->whereHas('roles', fn (Builder $roles) => $roles->where('scope', 'agency')->where('slug', 'agency.manager'))->orderBy('name')
            ->get(['id', 'agency_id', 'name', 'last_name', 'email'])->map(fn (User $user) => [
                'id' => $user->id, 'agency_id' => $user->agency_id, 'name' => trim($user->name.' '.$user->last_name), 'email' => $user->email,
            ]);

        return Inertia::render('Agencies/Index', [
            'agencies' => $agencies, 'modules' => $modules, 'modulePermissions' => $modulePermissions, 'managerOptions' => $managerOptions, 'companyUserOptions' => $companyUserOptions,
            'financePeriod' => ['from' => $period['from'] ?? null, 'to' => $period['to'] ?? null],
            'canManage' => $actor->user_type === 'admin' || $actor->permissionScope('agencies.settings') === 'company',
            'canRecordFinance' => $actor->user_type === 'admin' || $actor->permissionScope('finance.agency_ledger.manage') === 'company',
            'canManageReferrals' => $canManageReferrals,
            'canRespondToReferrals' => $actor->agency_id !== null && ($actor->permissionScope('agencies.referrals.create') === 'agency' || $actor->permissionScope('tasks.create') === 'agency'),
            'isAgencyUser' => $actor->agency_id !== null,
            'canCreateActivity' => $actor->user_type === 'admin' || ($actor->agency_id !== null ? $actor->permissionScope('activities.create') === 'agency' : $actor->permissionScope('activities.create') === 'company'),
            'canEditActivities' => $actor->user_type === 'admin' || ($actor->agency_id !== null ? $actor->permissionScope('activities.edit') === 'agency' : $actor->permissionScope('activities.edit') === 'company'),
            'canCreateReferral' => $actor->user_type === 'admin' || $actor->permissionScope('agencies.manage') === 'company' || ($actor->agency_id !== null && ($actor->permissionScope('agencies.referrals.create') === 'agency' || $actor->permissionScope('tasks.create') === 'agency')),
        ]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $this->hasCompanyPermission($actor, 'agencies.create'), Response::HTTP_FORBIDDEN);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('agencies', 'code')],
            'legal_name' => ['nullable', 'string', 'max:190'], 'contact_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:4000'], 'region' => ['nullable', 'string', 'max:160'],
            'territory' => ['nullable', 'array'], 'territory.*' => ['string', 'max:160'],
            'activity_domains' => ['nullable', 'array'], 'activity_domains.*' => ['string', 'max:120'],
            'module_ids' => ['sometimes', 'array'], 'module_ids.*' => ['uuid', 'distinct', Rule::exists('platform_modules', 'id')->where('is_active', true)],
            'module_capabilities' => ['nullable', 'array'], 'module_capabilities.*' => ['nullable', 'array'], 'module_capabilities.*.*' => ['string', 'max:120'],
            'module_limits' => ['nullable', 'array'], 'module_limits.*' => ['array'],
            'contract' => ['nullable', 'array'],
            'contract.contract_number' => ['required_with:contract', 'string', 'max:80'],
            'contract.cooperation_model' => ['required_with:contract', Rule::in(['commission_percent', 'fixed_fee', 'reseller', 'hybrid'])],
            'contract.status' => ['required_with:contract', Rule::in(['draft', 'pending', 'active'])],
            'contract.starts_at' => ['nullable', 'date'], 'contract.ends_at' => ['nullable', 'date', 'after_or_equal:contract.starts_at'], 'contract.signed_at' => ['nullable', 'date'],
            'contract.commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'contract.fixed_fee' => ['nullable', 'numeric', 'min:0'], 'contract.reseller_margin_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'contract.settlement_period_days' => ['required_with:contract', 'integer', 'min:1', 'max:365'],
            'contract.credit_unlimited' => ['required_with:contract', 'boolean'], 'contract.credit_limit' => ['nullable', 'numeric', 'min:0'],
            'contract.order_limit_unlimited' => ['required_with:contract', 'boolean'], 'contract.order_limit_amount' => ['nullable', 'numeric', 'min:0'],
            'contract.order_limit_quantity' => ['nullable', 'integer', 'min:0'], 'contract.discount_limit_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'contract.territory_exclusive' => ['nullable', 'boolean'], 'contract.territory' => ['nullable', 'array'],
            'contract.territory.*' => ['string', 'max:160'], 'contract.activity_domains' => ['nullable', 'array'],
            'contract.activity_domains.*' => ['string', 'max:120'], 'contract.terms' => ['nullable', 'string', 'max:20000'],
            'contract.notes' => ['nullable', 'string', 'max:10000'],
            'contract.contract_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:20480'],
        ], ['name.required' => 'نام نمایندگی را وارد کنید.', 'code.unique' => 'این کد نمایندگی قبلاً ثبت شده است.']);

        $companyId = $isAdmin ? Company::query()->where('code', 'HAMAREH')->value('id') : $actor->companyId();
        abort_unless($companyId, Response::HTTP_UNPROCESSABLE_ENTITY, 'شرکت مالک نمایندگی مشخص نیست.');

        $moduleIds = $data['module_ids'] ?? [];
        $moduleCapabilities = $data['module_capabilities'] ?? [];
        $moduleLimits = $data['module_limits'] ?? [];
        if ($moduleIds && empty($data['contract'])) throw ValidationException::withMessages(['module_ids' => 'برای اعطای مجوز ماژول، ابتدا قرارداد نمایندگی را ثبت کنید.']);
        if ($moduleIds && (($data['contract']['status'] ?? null) !== 'active')) throw ValidationException::withMessages(['module_ids' => 'ماژول‌ها فقط با قرارداد فعال قابل اعطا هستند.']);
        $this->validateModuleDependencies($moduleIds);
        $this->validateModuleCapabilities($moduleIds, $moduleCapabilities);
        $contractData = $data['contract'] ?? null;
        $contractFile = $contractData['contract_file'] ?? null;
        if (($contractData['status'] ?? null) === 'active') {
            if (empty($data['territory']) && ! empty($contractData['territory'])) $data['territory'] = $contractData['territory'];
            if (empty($data['activity_domains']) && ! empty($contractData['activity_domains'])) $data['activity_domains'] = $contractData['activity_domains'];
            $this->validateProfileScope($data['territory'] ?? [], $data['activity_domains'] ?? [], $contractData['territory'] ?? [], $contractData['activity_domains'] ?? []);
        }
        if ($contractData) unset($contractData['contract_file']);
        if ($contractData && ($contractData['status'] ?? 'draft') === 'active') {
            if ($contractData['cooperation_model'] === 'commission_percent' && ($contractData['commission_rate'] ?? null) === null) throw ValidationException::withMessages(['contract.commission_rate' => 'نرخ پورسانت درصدی الزامی است.']);
            if ($contractData['cooperation_model'] === 'fixed_fee' && ($contractData['fixed_fee'] ?? null) === null) throw ValidationException::withMessages(['contract.fixed_fee' => 'مبلغ ثابت الزامی است.']);
            if ($contractData['cooperation_model'] === 'reseller' && ($contractData['reseller_margin_rate'] ?? null) === null) throw ValidationException::withMessages(['contract.reseller_margin_rate' => 'حاشیه سود فروش مجدد الزامی است.']);
            if ($contractData['cooperation_model'] === 'hybrid' && ($contractData['commission_rate'] ?? null) === null && ($contractData['fixed_fee'] ?? null) === null && ($contractData['reseller_margin_rate'] ?? null) === null) throw ValidationException::withMessages(['contract.commission_rate' => 'برای مدل ترکیبی حداقل یک جزء درآمدی را مشخص کنید.']);
            if (($contractData['status'] ?? 'draft') === 'active' && (empty($contractData['starts_at']) || empty($contractData['signed_at']) || empty($contractData['terms']))) {
                throw ValidationException::withMessages(['contract.terms' => 'برای قرارداد فعال، تاریخ شروع، تاریخ امضا و متن شرایط قرارداد الزامی است.']);
            }
            if (!($contractData['credit_unlimited'] ?? false) && ($contractData['credit_limit'] ?? null) === null) throw ValidationException::withMessages(['contract.credit_limit' => 'سقف اعتبار را مشخص کنید یا اعتبار نامحدود را انتخاب کنید.']);
            if (!($contractData['order_limit_unlimited'] ?? false) && ($contractData['order_limit_amount'] ?? null) === null && ($contractData['order_limit_quantity'] ?? null) === null) throw ValidationException::withMessages(['contract.order_limit_amount' => 'سقف سفارش را مشخص کنید یا سفارش نامحدود را انتخاب کنید.']);
            if ($moduleIds && ($contractData['status'] ?? 'draft') !== 'active') throw ValidationException::withMessages(['module_ids' => 'برای اعطای مجوز ماژول، قرارداد باید فعال باشد.']);
        }
        unset($data['module_ids'], $data['module_capabilities'], $data['module_limits'], $data['contract']);

        $agency = DB::transaction(function () use ($data, $companyId, $moduleIds, $moduleCapabilities, $moduleLimits, $contractData, $contractFile, $actor) {
            $agency = Agency::create($data + ['company_id' => $companyId, 'status' => 'draft']);
            $contract = null;
            if ($contractData) {
                $contract = $this->createContractVersion($agency, $contractData, $actor);
                if ($contractFile) $contract->update(['contract_file_path' => Storage::disk('local')->putFile('agency-contracts/'.$agency->id, $contractFile)]);
            }
            $this->syncModulesAndEntitlements($agency, $moduleIds, $contract, $moduleCapabilities, $moduleLimits);
            return $agency;
        });

        AuditLogger::record($actor, 'agency.created', 'agency', $agency->id, 'نمایندگی با پروفایل کسب‌وکار ایجاد شد.', null, ['name' => $agency->name, 'code' => $agency->code, 'module_ids' => $moduleIds, 'contract_id' => $contractData ? $agency->contracts()->latest('version')->value('id') : null]);
        return back()->with('success', 'نمایندگی ایجاد شد؛ پس از تعیین مدیر و فعال‌سازی قرارداد، وضعیت آن را فعال کنید.');
    }

    public function update(Request $request, Agency $agency)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || ($this->hasCompanyPermission($actor, 'agencies.edit') || $this->hasCompanyPermission($actor, 'agencies.manage'))
            && (string) $actor->companyId() === (string) $agency->company_id, Response::HTTP_FORBIDDEN);

        $old = $agency->only(['name', 'code', 'status', 'legal_name', 'contact_name', 'phone', 'email', 'address', 'region', 'manager_user_id', 'territory', 'activity_domains']);
        $old['module_ids'] = $agency->modules()->wherePivot('is_enabled', true)->pluck('platform_modules.id')->all();
        $old['module_entitlements'] = $agency->entitlements()->get(['module_id', 'is_entitled', 'capabilities', 'limits', 'starts_at', 'ends_at'])->toArray();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('agencies', 'code')->ignore($agency->id)],
            'status' => ['required', Rule::in(['draft', 'active', 'inactive', 'suspended'])],
            'legal_name' => ['nullable', 'string', 'max:190'], 'contact_name' => ['nullable', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'], 'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:4000'], 'region' => ['nullable', 'string', 'max:160'],
            'territory' => ['nullable', 'array'], 'territory.*' => ['string', 'max:160'],
            'activity_domains' => ['nullable', 'array'], 'activity_domains.*' => ['string', 'max:120'],
            'manager_user_id' => ['nullable', 'uuid', Rule::exists('users', 'id')->where('agency_id', $agency->id)->where('status', 'active')],
            'module_ids' => ['required', 'array'], 'module_ids.*' => ['uuid', 'distinct', Rule::exists('platform_modules', 'id')->where('is_active', true)],
            'module_capabilities' => ['nullable', 'array'], 'module_capabilities.*' => ['nullable', 'array'], 'module_capabilities.*.*' => ['string', 'max:120'],
            'module_limits' => ['nullable', 'array'], 'module_limits.*' => ['array'],
        ]);

        $moduleIds = $data['module_ids'];
        $moduleCapabilities = $data['module_capabilities'] ?? [];
        $moduleLimits = $data['module_limits'] ?? [];
        abort_unless($isAdmin || $this->hasCompanyPermission($actor, 'agencies.settings') || $this->hasCompanyPermission($actor, 'agencies.manage'), Response::HTTP_FORBIDDEN, 'برای تغییر ماژول‌های نمایندگی مجوز تنظیمات لازم است.');
        $this->validateModuleDependencies($moduleIds);
        $this->validateModuleCapabilities($moduleIds, $moduleCapabilities);
        $contract = $agency->contracts()->where('status', 'active')->latest('version')->first();
        if ($moduleIds && (! $contract || ($contract->starts_at && $contract->starts_at->isFuture()) || ($contract->ends_at && $contract->ends_at->copy()->endOfDay()->isPast()))) throw ValidationException::withMessages(['module_ids' => 'برای فعال‌سازی ماژول‌ها باید قرارداد فعال و در بازه اعتبار داشته باشید.']);
        if (! empty($data['manager_user_id'])) {
            $manager = User::query()->findOrFail($data['manager_user_id']);
            abort_unless($manager->hasVerifiedEmail() && $manager->permissionScope('agencies.manage_own_users') === 'agency' && $manager->permissionScope('agencies.view') === 'agency', Response::HTTP_UNPROCESSABLE_ENTITY, 'مدیر باید حساب تأییدشده و نقش مدیر نمایندگی در همین نمایندگی داشته باشد.');
        }
        if ($data['status'] === 'active' && (! $contract || ! $contract->starts_at || ! $contract->signed_at || ! $contract->terms || empty($data['manager_user_id']) || ($contract->starts_at && $contract->starts_at->isFuture()) || ($contract->ends_at && $contract->ends_at->copy()->endOfDay()->isPast()))) {
            throw ValidationException::withMessages(['status' => 'برای فعال‌سازی نمایندگی، قرارداد فعال و مدیر نمایندگی تعیین‌شده لازم است.']);
        }
        unset($data['module_ids'], $data['module_capabilities'], $data['module_limits']);

        DB::transaction(function () use ($agency, $data, $moduleIds, $moduleCapabilities, $moduleLimits, $contract) {
            $agency->fill($data)->save();
            $this->syncModulesAndEntitlements($agency, $moduleIds, $contract, $moduleCapabilities, $moduleLimits);
        });

        $new = $agency->fresh()->only(['name', 'code', 'status', 'legal_name', 'contact_name', 'phone', 'email', 'address', 'region', 'manager_user_id', 'territory', 'activity_domains']);
        $new['module_ids'] = $moduleIds;
        $new['module_entitlements'] = $agency->entitlements()->get(['module_id', 'is_entitled', 'capabilities', 'limits', 'starts_at', 'ends_at'])->toArray();
        AuditLogger::record($actor, 'agency.updated', 'agency', $agency->id, 'پروفایل، دامنه، مدیر و ماژول‌های نمایندگی ویرایش شد.', $old, $new);
        return back()->with('success', 'تغییرات نمایندگی ذخیره شد.');
    }

    private function createContractVersion(Agency $agency, array $data, User $actor): AgencyContract
    {
        $version = ((int) $agency->contracts()->withTrashed()->max('version')) + 1;
        if (($data['status'] ?? 'draft') === 'active') $agency->contracts()->where('status', 'active')->update(['status' => 'superseded']);
        return $agency->contracts()->create($data + ['version' => $version, 'created_by' => $actor->id, 'status' => $data['status'] ?? 'draft']);
    }

    private function syncModulesAndEntitlements(Agency $agency, array $moduleIds, ?AgencyContract $contract, array $capabilities = [], array $limits = []): void
    {
        $agency->modules()->sync(array_fill_keys($moduleIds, ['is_enabled' => true]));
        foreach ($agency->entitlements as $entitlement) {
            if (! in_array($entitlement->module_id, $moduleIds, true)) $entitlement->update(['is_entitled' => false]);
        }
        foreach ($moduleIds as $moduleId) {
            AgencyModuleEntitlement::query()->updateOrCreate(
                ['agency_id' => $agency->id, 'module_id' => $moduleId],
                ['contract_id' => $contract?->id, 'is_entitled' => true, 'starts_at' => $contract?->starts_at, 'ends_at' => $contract?->ends_at, 'capabilities' => $capabilities[$moduleId] ?? null, 'limits' => $limits[$moduleId] ?? []]
            );
        }
    }

    private function validateProfileScope(array $territory, array $activityDomains, array $contractTerritory, array $contractActivityDomains): void
    {
        if ($contractTerritory) {
            $outside = array_values(array_diff($territory, $contractTerritory));
            if ($outside) throw ValidationException::withMessages(['territory' => 'محدوده عملیاتی نمایندگی از قلمرو قرارداد خارج است؛ برای گسترش قلمرو، نسخه قرارداد را به‌روزرسانی کنید.']);
        }
        if ($contractActivityDomains) {
            $outside = array_values(array_diff($activityDomains, $contractActivityDomains));
            if ($outside) throw ValidationException::withMessages(['activity_domains' => 'دامنه فعالیت نمایندگی از فعالیت‌های مجاز قرارداد خارج است؛ ابتدا قرارداد را اصلاح کنید.']);
        }
    }

    private function validateModuleCapabilities(array $moduleIds, array $capabilitiesByModule): void
    {
        $modules = PlatformModule::query()->whereIn('id', $moduleIds)->get(['id', 'slug'])->keyBy('id');
        foreach ($moduleIds as $moduleId) {
            $module = $modules->get($moduleId);
            if (! $module) continue;
            foreach (($capabilitiesByModule[$moduleId] ?? []) as $permissionSlug) {
                $permission = Permission::query()->where('slug', $permissionSlug)->first(['slug', 'module']);
                if (! $permission) {
                    throw ValidationException::withMessages(['module_capabilities' => 'قابلیت نامعتبر است: '.$permissionSlug]);
                }
                $permissionModule = match ($permission->module) {
                    'customers', 'quotations', 'orders', 'invoices', 'sales' => 'sales',
                    'opportunities', 'activities', 'marketing' => 'marketing',
                    'warehouses', 'inventory' => 'inventory',
                    'production' => 'production', 'procurement' => 'procurement', 'quality' => 'quality',
                    'finance' => 'finance', 'products' => 'products', 'documents' => 'documents', 'tasks' => 'tasks',
                    default => null,
                };
                if ($permissionModule !== $module->slug) {
                    throw ValidationException::withMessages(['module_capabilities' => 'قابلیت '.$permissionSlug.' به ماژول '.$module->name.' تعلق ندارد.']);
                }
            }
        }
    }

    private function canViewAgencyFinance(User $actor, Agency $agency): bool
    {
        if ($actor->user_type === 'admin') return true;
        if ($actor->agency_id !== null) {
            return (string) $actor->agency_id === (string) $agency->id && $actor->permissionScope('finance.reports.view') === 'agency';
        }
        return $actor->permissionScope('finance.reports.view') === 'company'
            && (string) $actor->companyId() === (string) $agency->company_id;
    }

    private function hasCompanyPermission(User $actor, string $permission): bool
    {
        return $actor->agency_id === null && $actor->permissionScope($permission) === 'company';
    }

    private function validateModuleDependencies(array $moduleIds): void
    {
        if (! $moduleIds) return;
        $selected = PlatformModule::query()->whereIn('id', $moduleIds)->get(['id', 'slug', 'dependencies']);
        $selectedSlugs = $selected->pluck('slug')->all();
        $missing = $selected->flatMap(fn (PlatformModule $module) => collect($module->dependencies ?? [])
            ->reject(fn (string $dependency) => in_array($dependency, $selectedSlugs, true))
            ->map(fn (string $dependency) => $module->name.' ← '.$dependency))->values()->all();
        if ($missing) throw ValidationException::withMessages(['module_ids' => 'برای فعال‌سازی این ماژول‌ها ابتدا وابستگی‌های زیر را انتخاب کنید: '.implode('، ', $missing)]);

        $catalog = PlatformModule::query()->where('is_active', true)->get(['slug', 'dependencies'])->keyBy('slug');
        $visiting = [];
        $visited = [];
        $visit = function (string $slug) use (&$visit, &$visiting, &$visited, $catalog): void {
            if (isset($visiting[$slug])) {
                throw ValidationException::withMessages(['module_ids' => 'در کاتالوگ ماژول‌ها وابستگی چرخه‌ای شناسایی شد: '.$slug]);
            }
            if (isset($visited[$slug]) || ! $catalog->has($slug)) return;
            $visiting[$slug] = true;
            foreach (($catalog->get($slug)->dependencies ?? []) as $dependency) $visit($dependency);
            unset($visiting[$slug]);
            $visited[$slug] = true;
        };
        foreach ($selectedSlugs as $slug) $visit($slug);
    }
}
