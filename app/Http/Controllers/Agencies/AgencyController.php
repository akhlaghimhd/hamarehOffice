<?php

namespace App\Http\Controllers\Agencies;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AgencyController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        abort_unless($request->user()->user_type === 'admin', Response::HTTP_FORBIDDEN);
        return Inertia::render('Agencies/Index', [
            'agencies' => Agency::query()->withCount(['roles'])->orderBy('name')->get()
                ->map(fn (Agency $agency) => [
                    'id' => $agency->id, 'name' => $agency->name, 'code' => $agency->code,
                    'status' => $agency->status, 'roles_count' => $agency->roles_count,
                    'users_count' => \App\Models\User::query()->where('agency_id', $agency->id)->count(),
                ]),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->user_type === 'admin', Response::HTTP_FORBIDDEN);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('agencies', 'code')],
        ], ['name.required' => 'نام نمایندگی را وارد کنید.', 'code.unique' => 'این کد نمایندگی قبلاً ثبت شده است.']);
        $agency = Agency::create($data + ['status' => 'active']);
        AuditLogger::record($request->user(), 'agency.created', 'agency', $agency->id, 'نمایندگی جدید ایجاد شد.', null, ['name' => $agency->name, 'code' => $agency->code]);
        return back()->with('success', 'نمایندگی با موفقیت ایجاد شد.');
    }

    public function update(Request $request, Agency $agency)
    {
        abort_unless($request->user()->user_type === 'admin', Response::HTTP_FORBIDDEN);
        $old = $agency->only('name', 'code', 'status');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('agencies', 'code')->ignore($agency->id)],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
        $agency->fill($data)->save();
        AuditLogger::record($request->user(), 'agency.updated', 'agency', $agency->id, 'اطلاعات نمایندگی ویرایش شد.', $old, $agency->only('name', 'code', 'status'));
        return back()->with('success', 'تغییرات نمایندگی ذخیره شد.');
    }
}
