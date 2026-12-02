<?php

namespace App\Http\Controllers\Agencies;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AgencyContract;
use App\Models\AgencyFinancialEntry;
use App\Models\AgencyReferral;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgencyBusinessController extends Controller
{
    public function storeContract(Request $request, Agency $agency)
    {
        $actor = $request->user();
        $this->authorizeCompanyAgency($actor, $agency, 'agencies.settings');

        $data = $request->validate([
            'contract_number' => ['required', 'string', 'max:80'],
            'cooperation_model' => ['required', Rule::in(['commission_percent', 'fixed_fee', 'reseller', 'hybrid'])],
            'status' => ['required', Rule::in(['draft', 'pending', 'active'])],
            'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'signed_at' => ['nullable', 'date'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fixed_fee' => ['nullable', 'numeric', 'min:0'], 'reseller_margin_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'settlement_period_days' => ['required', 'integer', 'min:1', 'max:365'],
            'credit_unlimited' => ['required', 'boolean'], 'credit_limit' => ['nullable', 'numeric', 'min:0'],
            'order_limit_unlimited' => ['required', 'boolean'], 'order_limit_amount' => ['nullable', 'numeric', 'min:0'],
            'order_limit_quantity' => ['nullable', 'integer', 'min:0'], 'discount_limit_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'territory_exclusive' => ['required', 'boolean'], 'territory' => ['nullable', 'array'],
            'territory.*' => ['string', 'max:160'], 'activity_domains' => ['nullable', 'array'],
            'activity_domains.*' => ['string', 'max:120'],
            'terms' => ['nullable', 'string', 'max:20000'], 'notes' => ['nullable', 'string', 'max:10000'],
            'contract_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:20480'],
        ]);

        $contractFile = $data['contract_file'] ?? null;
        unset($data['contract_file']);
        if ($data['status'] === 'active') {
            if ($data['cooperation_model'] === 'commission_percent' && ($data['commission_rate'] ?? null) === null) {
                throw ValidationException::withMessages(['commission_rate' => 'برای مدل پورسانت درصدی، نرخ پورسانت الزامی است.']);
            }
            if ($data['cooperation_model'] === 'fixed_fee' && ($data['fixed_fee'] ?? null) === null) {
                throw ValidationException::withMessages(['fixed_fee' => 'برای مدل مبلغ ثابت، مبلغ قرارداد الزامی است.']);
            }
            if ($data['cooperation_model'] === 'reseller' && ($data['reseller_margin_rate'] ?? null) === null) {
                throw ValidationException::withMessages(['reseller_margin_rate' => 'برای مدل فروش مجدد، حاشیه سود نمایندگی الزامی است.']);
            }
            if ($data['cooperation_model'] === 'hybrid' && ($data['commission_rate'] ?? null) === null && ($data['fixed_fee'] ?? null) === null && ($data['reseller_margin_rate'] ?? null) === null) {
                throw ValidationException::withMessages(['commission_rate' => 'برای مدل ترکیبی حداقل یک جزء درآمدی را مشخص کنید.']);
            }
            if (! $data['credit_unlimited'] && ($data['credit_limit'] ?? null) === null) {
                throw ValidationException::withMessages(['credit_limit' => 'سقف اعتبار را وارد کنید یا اعتبار نامحدود را انتخاب کنید.']);
            }
            if (! $data['order_limit_unlimited'] && ($data['order_limit_amount'] ?? null) === null && ($data['order_limit_quantity'] ?? null) === null) {
                throw ValidationException::withMessages(['order_limit_amount' => 'حداقل یکی از سقف مبلغ یا تعداد سفارش را مشخص کنید یا سقف نامحدود را انتخاب کنید.']);
            }
            if (empty($data['starts_at']) || empty($data['signed_at']) || empty($data['terms'])) {
                throw ValidationException::withMessages(['terms' => 'برای قرارداد فعال، تاریخ شروع، تاریخ امضا و متن شرایط قرارداد الزامی است.']);
            }
        }

        $contract = DB::transaction(function () use ($agency, $data, $actor, $contractFile) {
            if ($data['status'] === 'active') $agency->contracts()->where('status', 'active')->update(['status' => 'superseded']);
            $version = ((int) $agency->contracts()->withTrashed()->max('version')) + 1;
            $contract = $agency->contracts()->create($data + ['version' => $version, 'created_by' => $actor->id]);
            if ($contractFile) $contract->update(['contract_file_path' => Storage::disk('local')->putFile('agency-contracts/'.$agency->id, $contractFile)]);
            if ($data['status'] === 'active') {
                $oldScope = ['territory' => $agency->territory ?? [], 'activity_domains' => $agency->activity_domains ?? []];
                $scopeUpdates = [];
                if (! empty($contract->territory)) $scopeUpdates['territory'] = $contract->territory;
                if (! empty($contract->activity_domains)) $scopeUpdates['activity_domains'] = $contract->activity_domains;
                if ($scopeUpdates) {
                    $agency->update($scopeUpdates);
                    AuditLogger::record($actor, 'agency.scope.updated', 'agency', $agency->id, 'قلمرو و دامنه عملیاتی بر اساس قرارداد فعال همگام شد.', $oldScope, $scopeUpdates);
                }
            }
            if ($contract->status === 'active') {
                $agency->entitlements()->where('is_entitled', true)->update(['contract_id' => $contract->id, 'starts_at' => $contract->starts_at, 'ends_at' => $contract->ends_at]);
            }
            return $contract;
        });

        AuditLogger::record($actor, 'agency.contract.created', 'agency_contract', $contract->id, 'قرارداد نمایندگی ثبت شد.', null, ['agency_id' => $agency->id, 'contract_number' => $contract->contract_number, 'version' => $contract->version, 'cooperation_model' => $contract->cooperation_model, 'status' => $contract->status]);
        return back()->with('success', 'نسخه جدید قرارداد نمایندگی ثبت شد.');
    }

    public function downloadContract(Request $request, Agency $agency, AgencyContract $contract)
    {
        $actor = $request->user();
        abort_unless((string) $contract->agency_id === (string) $agency->id, Response::HTTP_NOT_FOUND);
        if ($actor->user_type !== 'admin') {
            $scope = $actor->permissionScope('agencies.view');
            $allowed = $actor->agency_id !== null
                ? (string) $actor->agency_id === (string) $agency->id && $scope === 'agency'
                : $scope === 'company' && (string) $actor->companyId() === (string) $agency->company_id;
            abort_unless($allowed, Response::HTTP_FORBIDDEN);
        }
        abort_unless($contract->contract_file_path && Storage::disk('local')->exists($contract->contract_file_path), Response::HTTP_NOT_FOUND, 'فایل قرارداد موجود نیست.');
        return Storage::disk('local')->download($contract->contract_file_path);
    }

    public function storeFinancialEntry(Request $request, Agency $agency)
    {
        $actor = $request->user();
        $this->authorizeCompanyAgency($actor, $agency, 'finance.agency_ledger.manage');

        $data = $request->validate([
            'entry_type' => ['required', Rule::in(['sales_revenue', 'customer_receipt', 'commission_due', 'agency_payout', 'agency_expense', 'adjustment'])],
            'direction' => ['required', Rule::in(['credit', 'debit'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'currency' => ['required', 'string', 'size:3'],
            'occurred_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:500'],
            'contract_id' => ['nullable', 'uuid', Rule::exists('agency_contracts', 'id')->where('agency_id', $agency->id)],
            'status' => ['required', Rule::in(['posted', 'pending'])],
            'related_type' => ['nullable', Rule::in(['order', 'invoice', 'quotation', 'receipt', 'other'])],
            'related_id' => ['nullable', 'string', 'max:100'],
        ]);

        if (empty($data['contract_id'])) {
            $activeContract = $agency->contracts()->where('status', 'active')->latest('version')->first();
            if ($activeContract) $data['contract_id'] = $activeContract->id;
        }
        if ($data['entry_type'] === 'commission_due' && ! empty($data['contract_id'])) {
            $contractForEntry = $agency->contracts()->whereKey($data['contract_id'])->first();
            if ($contractForEntry && in_array($contractForEntry->cooperation_model, ['commission_percent', 'hybrid'], true) && (float) ($contractForEntry->commission_rate ?? 0) > 0) {
                throw ValidationException::withMessages(['entry_type' => 'پورسانت درصدی/ترکیبی از وصول مشتری خودکار محاسبه می‌شود؛ برای اصلاح از سند اصلاح استفاده کنید.']);
            }
        }

        $expectedDirection = match ($data['entry_type']) {
            'sales_revenue', 'customer_receipt', 'commission_due' => 'credit',
            'agency_payout', 'agency_expense' => 'debit',
            default => null,
        };
        if ($expectedDirection !== null && $data['direction'] !== $expectedDirection) {
            throw ValidationException::withMessages(['direction' => 'جهت این نوع گردش مالی باید '.$expectedDirection.' باشد.']);
        }

        $commissionEntry = null;
        $entry = DB::transaction(function () use ($agency, $data, $actor, &$commissionEntry) {
            $entry = $agency->financialEntries()->create($data + ['recorded_by' => $actor->id]);
            if ($entry->entry_type === 'customer_receipt' && $entry->status === 'posted' && $entry->contract_id) {
                $contract = $agency->contracts()->whereKey($entry->contract_id)->whereIn('status', ['active', 'superseded'])->first();
                $rate = (float) ($contract?->commission_rate ?? 0);
                if ($contract && in_array($contract->cooperation_model, ['commission_percent', 'hybrid'], true) && $rate > 0) {
                    $commissionAmount = round(((float) $entry->amount * $rate) / 100, 2);
                    if ($commissionAmount > 0) {
                        $commissionEntry = $agency->financialEntries()->create([
                            'contract_id' => $contract->id, 'recorded_by' => $actor->id,
                            'entry_type' => 'commission_due', 'direction' => 'credit', 'amount' => $commissionAmount,
                            'currency' => $entry->currency, 'occurred_at' => $entry->occurred_at,
                            'reference' => $entry->reference, 'description' => 'پورسانت خودکار بر اساس وصول ثبت‌شده '.$entry->reference,
                            'status' => 'posted', 'related_type' => 'receipt', 'related_id' => $entry->id,
                        ]);
                    }
                }
            }
            return $entry;
        });
        AuditLogger::record($actor, 'agency.finance.entry.created', 'agency_financial_entry', $entry->id, 'گردش مالی نمایندگی ثبت شد.', null, ['agency_id' => $agency->id, 'entry_type' => $entry->entry_type, 'direction' => $entry->direction, 'amount' => $entry->amount, 'currency' => $entry->currency]);
        if ($commissionEntry) AuditLogger::record($actor, 'agency.finance.commission.auto_created', 'agency_financial_entry', $commissionEntry->id, 'پورسانت نمایندگی از وصول ثبت‌شده به‌صورت خودکار محاسبه شد.', null, ['agency_id' => $agency->id, 'receipt_entry_id' => $entry->id, 'commission_amount' => $commissionEntry->amount]);
        return back()->with('success', $commissionEntry ? 'وصول ثبت شد و پورسانت قراردادی به‌صورت خودکار محاسبه شد.' : 'گردش مالی نمایندگی ثبت شد.');
    }

    public function reverseFinancialEntry(Request $request, Agency $agency, AgencyFinancialEntry $entry)
    {
        $actor = $request->user();
        $this->authorizeCompanyAgency($actor, $agency, 'finance.agency_ledger.manage');
        abort_unless((string) $entry->agency_id === (string) $agency->id, Response::HTTP_NOT_FOUND);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $result = DB::transaction(function () use ($agency, $entry, $actor, $data) {
            $lockedEntry = AgencyFinancialEntry::query()->lockForUpdate()->findOrFail($entry->id);
            abort_unless((string) $lockedEntry->agency_id === (string) $agency->id, Response::HTTP_NOT_FOUND);
            abort_unless($lockedEntry->status === 'posted', Response::HTTP_UNPROCESSABLE_ENTITY, 'فقط گردش ثبت‌شده قابل اصلاح است.');
            abort_if($agency->financialEntries()->where('reversal_of_id', $lockedEntry->id)->exists(), Response::HTTP_UNPROCESSABLE_ENTITY, 'برای این گردش قبلاً سند اصلاحی ثبت شده است.');

            $lockedEntry->update(['status' => 'reversed']);
            $reversal = $agency->financialEntries()->create([
                'contract_id' => $lockedEntry->contract_id, 'recorded_by' => $actor->id,
                'entry_type' => $lockedEntry->entry_type, 'direction' => $lockedEntry->direction === 'credit' ? 'debit' : 'credit',
                'amount' => $lockedEntry->amount, 'currency' => $lockedEntry->currency, 'occurred_at' => now()->toDateString(),
                'reference' => 'REV-'.$lockedEntry->id, 'description' => 'اصلاح گردش '.$lockedEntry->reference.'؛ '.$data['reason'],
                'status' => 'posted', 'reversal_of_id' => $lockedEntry->id,
            ]);

            $commissionReversals = [];
            if ($lockedEntry->entry_type === 'customer_receipt') {
                $commissionEntries = $agency->financialEntries()->where('entry_type', 'commission_due')
                    ->where('related_type', 'receipt')->where('related_id', $lockedEntry->id)
                    ->where('status', 'posted')->lockForUpdate()->get();
                foreach ($commissionEntries as $commission) {
                    abort_if($agency->financialEntries()->where('reversal_of_id', $commission->id)->exists(), Response::HTTP_UNPROCESSABLE_ENTITY, 'برای پورسانت این وصول قبلاً اصلاح ثبت شده است.');
                    $commission->update(['status' => 'reversed']);
                    $commissionReversals[] = $agency->financialEntries()->create([
                        'contract_id' => $commission->contract_id, 'recorded_by' => $actor->id,
                        'entry_type' => 'commission_due', 'direction' => 'debit', 'amount' => $commission->amount,
                        'currency' => $commission->currency, 'occurred_at' => now()->toDateString(),
                        'reference' => 'REV-COM-'.$commission->id, 'description' => 'اصلاح پورسانت وصول '.$lockedEntry->reference.'؛ '.$data['reason'],
                        'status' => 'posted', 'reversal_of_id' => $commission->id,
                        'related_type' => 'receipt', 'related_id' => $lockedEntry->id,
                    ]);
                }
            }

            return ['reversal' => $reversal, 'commission_reversals' => $commissionReversals];
        });
        $reversal = $result['reversal'];
        AuditLogger::record($actor, 'agency.finance.entry.reversed', 'agency_financial_entry', $reversal->id, 'گردش مالی با سند اصلاحی معکوس شد.', ['original_entry_id' => $entry->id], ['reversal_entry_id' => $reversal->id, 'reason' => $data['reason']]);
        foreach ($result['commission_reversals'] as $commissionReversal) {
            AuditLogger::record($actor, 'agency.finance.commission.reversed', 'agency_financial_entry', $commissionReversal->id, 'پورسانت مربوط به وصول معکوس شد.', null, ['reversal_entry_id' => $commissionReversal->id, 'original_receipt_id' => $entry->id]);
        }
        return back()->with('success', 'سند اصلاحی معکوس ثبت شد؛ گردش اصلی حذف نشده است.');
    }

    public function storeActivity(Request $request, Agency $agency)
    {
        $actor = $request->user();
        if ($actor->user_type === 'admin') {
            // System owner may record activity for the agency.
        } elseif ($actor->agency_id !== null) {
            abort_unless((string) $actor->agency_id === (string) $agency->id && $actor->permissionScope('activities.create') === 'agency', Response::HTTP_FORBIDDEN);
        } else {
            abort_unless($actor->permissionScope('activities.create') === 'company' && (string) $actor->companyId() === (string) $agency->company_id, Response::HTTP_FORBIDDEN);
        }

        $data = $request->validate([
            'activity_type' => ['required', Rule::in(['call', 'visit', 'meeting', 'lead', 'sale', 'service', 'follow_up', 'other'])],
            'title' => ['required', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:10000'],
            'occurred_at' => ['required', 'date'],
            'status' => ['required', Rule::in(['planned', 'completed', 'cancelled'])],
            'reference' => ['nullable', 'string', 'max:120'],
            'related_type' => ['nullable', Rule::in(['customer', 'opportunity', 'order', 'quotation', 'invoice', 'other'])],
            'related_id' => ['nullable', 'string', 'max:100'],
        ]);

        $activity = $agency->activities()->create($data + ['recorded_by' => $actor->id]);
        AuditLogger::record($actor, 'agency.activity.created', 'agency_activity_record', $activity->id, 'فعالیت نمایندگی ثبت شد.', null, ['agency_id' => $agency->id, 'activity_type' => $activity->activity_type, 'title' => $activity->title]);
        return back()->with('success', 'فعالیت نمایندگی ثبت شد.');
    }

    public function updateActivity(Request $request, Agency $agency, \App\Models\AgencyActivityRecord $activity)
    {
        $actor = $request->user();
        abort_unless((string) $activity->agency_id === (string) $agency->id, Response::HTTP_NOT_FOUND);
        if ($actor->user_type === 'admin') {
            // System owner may update an agency activity.
        } elseif ($actor->agency_id !== null) {
            abort_unless((string) $actor->agency_id === (string) $agency->id && $actor->permissionScope('activities.edit') === 'agency', Response::HTTP_FORBIDDEN);
        } else {
            abort_unless($actor->permissionScope('activities.edit') === 'company' && (string) $actor->companyId() === (string) $agency->company_id, Response::HTTP_FORBIDDEN);
        }

        $data = $request->validate([
            'activity_type' => ['required', Rule::in(['call', 'visit', 'meeting', 'lead', 'sale', 'service', 'follow_up', 'other'])],
            'title' => ['required', 'string', 'max:190'], 'description' => ['nullable', 'string', 'max:10000'],
            'occurred_at' => ['required', 'date'], 'status' => ['required', Rule::in(['planned', 'completed', 'cancelled'])],
            'reference' => ['nullable', 'string', 'max:120'], 'related_type' => ['nullable', Rule::in(['customer', 'opportunity', 'order', 'quotation', 'invoice', 'other'])],
            'related_id' => ['nullable', 'string', 'max:100'],
        ]);
        $old = $activity->only(['activity_type', 'title', 'description', 'occurred_at', 'status', 'reference']);
        $activity->update($data);
        AuditLogger::record($actor, 'agency.activity.updated', 'agency_activity_record', $activity->id, 'فعالیت نمایندگی به‌روزرسانی شد.', $old, $activity->only(['activity_type', 'title', 'description', 'occurred_at', 'status', 'reference']));
        return back()->with('success', 'فعالیت نمایندگی به‌روزرسانی شد.');
    }

    public function storeReferral(Request $request, Agency $agency)
    {
        $actor = $request->user();
        if ($actor->user_type === 'admin') {
            // System owner may refer on behalf of the company.
        } elseif ($actor->agency_id !== null) {
            abort_unless((string) $actor->agency_id === (string) $agency->id && ($actor->permissionScope('agencies.referrals.create') === 'agency' || $actor->permissionScope('tasks.create') === 'agency'), Response::HTTP_FORBIDDEN);
        } else {
            $this->authorizeCompanyAgency($actor, $agency, 'agencies.manage');
        }

        $data = $request->validate([
            'referral_type' => ['required', Rule::in(['general', 'marketing', 'sales', 'production', 'finance', 'documents', 'data_request'])],
            'title' => ['required', 'string', 'max:190'], 'description' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::in(['low', 'normal', 'high', 'urgent'])],
            'due_at' => ['nullable', 'date', 'after_or_equal:now'],
            'shared_data' => ['nullable', 'array'],
        ]);

        $direction = $actor->agency_id !== null ? 'agency_to_company' : 'company_to_agency';
        $referral = $agency->referrals()->create($data + ['direction' => $direction, 'submitted_by' => $actor->id, 'status' => 'submitted']);
        AuditLogger::record($actor, 'agency.referral.created', 'agency_referral', $referral->id, 'ارجاع بین شرکت و نمایندگی ثبت شد.', null, ['agency_id' => $agency->id, 'type' => $referral->referral_type, 'title' => $referral->title]);
        return back()->with('success', $direction === 'agency_to_company' ? 'درخواست برای شرکت مادر ارسال شد.' : 'درخواست برای نمایندگی ارسال شد.');
    }

    public function updateReferral(Request $request, Agency $agency, AgencyReferral $referral)
    {
        $actor = $request->user();
        abort_unless((string) $referral->agency_id === (string) $agency->id, Response::HTTP_NOT_FOUND);

        if ($actor->agency_id !== null) {
            abort_unless((string) $actor->agency_id === (string) $agency->id
                && ($actor->permissionScope('agencies.referrals.create') === 'agency' || $actor->permissionScope('tasks.create') === 'agency'), Response::HTTP_FORBIDDEN);
            abort_unless($referral->direction === 'company_to_agency' || ($referral->direction === 'agency_to_company' && $referral->status === 'needs_information'), Response::HTTP_FORBIDDEN, 'نمایندگی فقط به ارجاع دریافتی یا درخواست اطلاعات تکمیلی پاسخ می‌دهد.');
            $data = $request->validate([
                'status' => ['required', Rule::in(['submitted', 'received', 'in_review', 'needs_information', 'completed'])],
                'agency_response' => ['nullable', 'string', 'max:10000'],
            ]);
            if (in_array($data['status'], ['completed', 'needs_information'], true) && empty($data['agency_response'])) throw ValidationException::withMessages(['agency_response' => 'برای تکمیل یا درخواست اطلاعات، پاسخ نمایندگی الزامی است.']);
            $data['responded_by'] = $actor->id;
            $data['responded_at'] = now();
        } else {
            $this->authorizeCompanyAgency($actor, $agency, 'agencies.manage');
            $data = $request->validate([
                'status' => ['required', Rule::in(['received', 'in_review', 'needs_information', 'accepted', 'rejected', 'completed'])],
                'company_response' => ['nullable', 'string', 'max:10000'],
                'assigned_to' => ['nullable', 'uuid', Rule::exists('users', 'id')->whereNull('agency_id')->where('status', 'active')],
                'due_at' => ['nullable', 'date'],
            ]);
            if (in_array($data['status'], ['completed', 'rejected', 'needs_information'], true) && empty($data['company_response'])) throw ValidationException::withMessages(['company_response' => 'برای تکمیل، رد یا درخواست اطلاعات، توضیح شرکت الزامی است.']);
            if (isset($data['assigned_to'])) {
                $assigned = User::query()->findOrFail($data['assigned_to']);
                abort_unless($assigned->hasVerifiedEmail() && (string) $assigned->companyId() === (string) $actor->companyId(), Response::HTTP_UNPROCESSABLE_ENTITY, 'مسئول انتخاب‌شده متعلق به شرکت مادر نیست.');
            }
            $data['responded_by'] = $actor->id;
            $data['responded_at'] = now();
        }

        if (in_array($data['status'], ['completed', 'rejected'], true)) $data['closed_at'] = now();
        else $data['closed_at'] = null;

        $old = $referral->only(['status', 'company_response', 'agency_response', 'assigned_to', 'due_at']);
        $referral->update($data);
        AuditLogger::record($actor, 'agency.referral.updated', 'agency_referral', $referral->id, 'وضعیت و پاسخ ارجاع نمایندگی به‌روزرسانی شد.', $old, $referral->only(['status', 'company_response', 'agency_response', 'assigned_to', 'due_at']));
        return back()->with('success', 'وضعیت و پاسخ ارجاع به‌روزرسانی شد.');
    }

    private function authorizeCompanyAgency(User $actor, Agency $agency, string $permission): void
    {
        abort_unless($actor->user_type === 'admin' || ($actor->agency_id === null
            && $actor->permissionScope($permission) === 'company'
            && (string) $actor->companyId() === (string) $agency->company_id), Response::HTTP_FORBIDDEN);
    }
}
