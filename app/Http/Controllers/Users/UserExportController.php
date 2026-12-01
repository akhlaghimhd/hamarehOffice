<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserIndexRequest;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UserExportController extends Controller
{
    private function users(UserIndexRequest $request)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $actor->hasPermission('users.view_all') || $actor->hasPermission('users.view'), Response::HTTP_FORBIDDEN);

        $query = User::query()->with('roles:id,name')->select([
            'id', 'agency_id', 'name', 'last_name', 'email', 'phone', 'employee_code', 'status', 'created_at',
        ]);

        if (! $isAdmin) {
            if ($actor->agency_id !== null) {
                $query->where('agency_id', $actor->agency_id);
            } elseif (! $actor->hasPermission('users.view_all')) {
                $roleIds = $actor->roles()->pluck('roles.id');
                $query->where(fn ($scope) => $scope->whereKey($actor->id)->orWhereHas('roles', fn ($roles) => $roles->whereIn('roles.id', $roleIds)));
            }
        }

        if ($isAdmin && $request->validated('scope') === 'company') $query->whereNull('agency_id');
        elseif ($isAdmin && $request->validated('scope') === 'agency') $query->whereNotNull('agency_id');

        if ($request->filled('status')) $query->where('status', $request->validated('status'));

        $search = trim((string) $request->validated('search', ''));
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('employee_code', 'like', "%{$search}%"));
        }

        $sort = $request->validated('sort', 'name');
        $direction = $request->validated('direction', 'asc');
        $query->orderBy($sort, $direction);
        if ($sort === 'name') $query->orderBy('last_name', $direction);

        return $query->get();
    }

    public function excel(UserIndexRequest $request): Response
    {
        $users = $this->users($request);
        $rows = '';
        foreach ($users as $user) {
            $name = trim($user->name.' '.($user->last_name ?? ''));
            $scope = $user->agency_id ? 'نمایندگی' : 'شرکت';
            $status = $user->status === 'active' ? 'فعال' : 'غیرفعال';
            $roles = $user->roles->pluck('name')->implode('، ');
            $rows .= '<tr><td>'.e($name).'</td><td>'.e($user->email).'</td><td>'.e($user->employee_code).'</td><td>'.e($user->phone).'</td><td>'.e($scope).'</td><td>'.e($roles).'</td><td>'.e($status).'</td></tr>';
        }

        $html = '<html><head><meta charset="UTF-8"></head><body dir="rtl"><table border="1"><thead><tr><th>نام و نام خانوادگی</th><th>ایمیل</th><th>کد پرسنلی</th><th>موبایل</th><th>محدوده</th><th>نقش‌ها</th><th>وضعیت</th></tr></thead><tbody>'.$rows.'</tbody></table></body></html>';

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="hamareh-users-'.now()->format('Ymd-His').'.xls"',
        ]);
    }

    public function pdf(UserIndexRequest $request)
    {
        return view('users.export', [
            'users' => $this->users($request),
            'printedAt' => now()->format('Y/m/d H:i'),
        ]);
    }
}
