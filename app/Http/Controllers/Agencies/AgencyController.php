<?php

namespace App\Http\Controllers\Agencies;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Company;
use App\Models\PlatformModule;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AgencyController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $this->hasCompanyPermission($actor, 'agencies.view'), Response::HTTP_FORBIDDEN);

        $modules = PlatformModule::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'slug', 'name', 'description', 'dependencies']);
        $query = Agency::query()->withCount(['roles'])->with('modules:id,slug')->orderBy('name');
        if (! $isAdmin) $query->where('company_id', $actor->companyId());

        $agencies = $query->get()->map(fn (Agency $agency) => [
            'id' => $agency->id,
            'name' => $agency->name,
            'code' => $agency->code,
            'status' => $agency->status,
            'roles_count' => $agency->roles_count,
            'users_count' => User::query()->where('agency_id', $agency->id)->count(),
            'module_ids' => $agency->modules->where('pivot.is_enabled', true)->pluck('id')->values()->all(),
        ]);

        return Inertia::render('Agencies/Index', ['agencies' => $agencies, 'modules' => $modules]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $this->hasCompanyPermission($actor, 'agencies.create'), Response::HTTP_FORBIDDEN);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('agencies', 'code')],
            'module_ids' => ['sometimes', 'array'],
            'module_ids.*' => ['uuid', 'distinct', Rule::exists('platform_modules', 'id')->where('is_active', true)],
        ], ['name.required' => 'نام نمایندگی را وارد کنید.', 'code.unique' => 'این کد نمایندگی قبلاً ثبت شده است.']);

        $companyId = $isAdmin
            ? Company::query()->where('code', 'HAMAREH')->value('id')
            : $actor->companyId();
        abort_unless($companyId, Response::HTTP_UNPROCESSABLE_ENTITY, 'شرکت مالک نمایندگی مشخص نیست.');

        $moduleIds = $data['module_ids'] ?? [];
        $this->validateModuleDependencies($moduleIds);

        $agency = DB::transaction(function () use ($data, $companyId, $moduleIds) {
            $agency = Agency::create(['company_id' => $companyId, 'name' => $data['name'], 'code' => $data['code'], 'status' => 'active']);
            $agency->modules()->sync(array_fill_keys($moduleIds, ['is_enabled' => true]));
            return $agency;
        });

        AuditLogger::record($actor, 'agency.created', 'agency', $agency->id, 'نمایندگی جدید ایجاد شد.', null, ['name' => $agency->name, 'code' => $agency->code, 'module_ids' => $moduleIds]);
        return back()->with('success', 'نمایندگی با موفقیت ایجاد شد.');
    }

    public function update(Request $request, Agency $agency)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || ($this->hasCompanyPermission($actor, 'agencies.edit') || $this->hasCompanyPermission($actor, 'agencies.manage'))
            && (string) $actor->companyId() === (string) $agency->company_id, Response::HTTP_FORBIDDEN);

        $old = $agency->only('name', 'code', 'status');
        $old['module_ids'] = $agency->modules()->wherePivot('is_enabled', true)->pluck('platform_modules.id')->all();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('agencies', 'code')->ignore($agency->id)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'module_ids' => ['required', 'array'],
            'module_ids.*' => ['uuid', 'distinct', Rule::exists('platform_modules', 'id')->where('is_active', true)],
        ]);

        $moduleIds = $data['module_ids'];
        abort_unless($isAdmin || $this->hasCompanyPermission($actor, 'agencies.settings') || $this->hasCompanyPermission($actor, 'agencies.manage'), Response::HTTP_FORBIDDEN, 'برای تغییر ماژول‌های نمایندگی مجوز تنظیمات لازم است.');
        $this->validateModuleDependencies($moduleIds);
        unset($data['module_ids']);

        DB::transaction(function () use ($agency, $data, $moduleIds) {
            $agency->fill($data)->save();
            $agency->modules()->sync(array_fill_keys($moduleIds, ['is_enabled' => true]));
        });

        $new = $agency->fresh()->only('name', 'code', 'status');
        $new['module_ids'] = $moduleIds;
        AuditLogger::record($actor, 'agency.updated', 'agency', $agency->id, 'اطلاعات و ماژول‌های نمایندگی ویرایش شد.', $old, $new);
        return back()->with('success', 'تغییرات نمایندگی ذخیره شد.');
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

        if ($missing) {
            throw ValidationException::withMessages(['module_ids' => 'برای فعال‌سازی این ماژول‌ها ابتدا وابستگی‌های زیر را انتخاب کنید: '.implode('، ', $missing)]);
        }
    }
}
