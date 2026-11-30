<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserStoreRequest;
use App\Http\Requests\Users\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class UserCrudController extends Controller
{
    public function create(): InertiaResponse
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.create'), Response::HTTP_FORBIDDEN);

        return Inertia::render('Users/Form', [
            'mode' => 'create', 'user' => null,
            'managers' => $this->managerOptions($actor),
            'canActivate' => $this->canActivate($actor),
            'canManageType' => $actor->user_type === 'admin',
            'canResetPassword' => $this->canResetPassword($actor),
        ]);
    }

    public function store(UserStoreRequest $request)
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.create'), Response::HTTP_FORBIDDEN);

        $data = $request->validated();
        $this->validateManagerScope($actor, $data['manager_id'] ?? null);
        $data['agency_id'] = $actor->user_type === 'admin' ? null : $actor->agency_id;
        if ($actor->user_type !== 'admin') {
            $data['user_type'] = 'employee';
        }
        $data['password'] = Hash::make($data['password']);
        $data['status'] = $this->canActivate($actor) ? $data['status'] : 'active';

        User::create($data);

        return redirect()->route('users.index')->with('success', 'کاربر جدید با موفقیت ایجاد شد.');
    }

    public function edit(User $user): InertiaResponse
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.edit'), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);

        return Inertia::render('Users/Form', [
            'mode' => 'edit',
            'user' => $user->only('id', 'name', 'last_name', 'email', 'employee_code', 'phone', 'user_type', 'status', 'manager_id'),
            'managers' => $this->managerOptions($actor, $user->id),
            'canActivate' => $this->canActivate($actor),
            'canManageType' => $actor->user_type === 'admin',
        ]);
    }

    public function update(UserUpdateRequest $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.edit'), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);

        $data = $request->validated();
        $this->validateManagerScope($actor, $data['manager_id'] ?? null, $user->id);
        if (! $this->canActivate($actor)) unset($data['status']);
        if ($actor->user_type !== 'admin') unset($data['user_type']);
        if (! $this->canResetPassword($actor) || empty($data['password'])) unset($data['password']);
        else $data['password'] = Hash::make($data['password']);

        $user->fill($data)->save();

        return redirect()->route('users.index')->with('success', 'اطلاعات کاربر به‌روزرسانی شد.');
    }

    public function destroy(User $user)
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.delete'), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);
        abort_if($actor->id === $user->id, Response::HTTP_FORBIDDEN, 'حساب خودتان قابل حذف نیست.');
        abort_if($user->user_type === 'admin', Response::HTTP_FORBIDDEN, 'حساب مدیر ارشد قابل حذف نیست.');

        $user->delete();

        return redirect()->route('users.index')->with('success', 'کاربر حذف نرم شد.');
    }

    private function canActivate(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->hasPermission('users.activate');
    }

    private function canResetPassword(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->hasPermission('users.reset_password');
    }

    private function managerOptions(User $actor, ?string $excludeId = null)
    {
        $query = User::query()->where('status', 'active')->select('id', 'name', 'last_name', 'agency_id');
        if ($actor->user_type !== 'admin') {
            if ($actor->agency_id !== null) $query->where('agency_id', $actor->agency_id);
            else $query->where(fn ($scope) => $scope->whereKey($actor->id)->orWhere('manager_id', $actor->id));
        }
        if ($excludeId) $query->where('id', '!=', $excludeId);

        return $query->orderBy('name')->get()->map(fn (User $manager) => [
            'id' => $manager->id, 'name' => trim($manager->name.' '.$manager->last_name),
        ]);
    }

    private function validateManagerScope(User $actor, ?string $managerId, ?string $userId = null): void
    {
        if (! $managerId) return;
        abort_if($managerId === $userId, Response::HTTP_UNPROCESSABLE_ENTITY, 'کاربر نمی‌تواند مدیر مستقیم خودش باشد.');
        $manager = User::query()->where('status', 'active')->findOrFail($managerId);
        $this->assertInScope($actor, $manager);
        if ($userId !== null) {
            $cursor = $manager;
            $visited = [];
            while ($cursor && $cursor->manager_id && ! in_array($cursor->id, $visited, true)) {
                if ($cursor->manager_id === $userId) {
                    abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'انتخاب این مدیر باعث ایجاد چرخه در ساختار سازمانی می‌شود.');
                }
                $visited[] = $cursor->id;
                $cursor = User::query()->find($cursor->manager_id);
            }
        }
    }

    private function assertInScope(User $actor, User $target): void
    {
        if ($actor->user_type === 'admin') return;
        if ($actor->agency_id !== null) {
            abort_unless($target->agency_id === $actor->agency_id, Response::HTTP_NOT_FOUND);
            return;
        }
        abort_unless($target->id === $actor->id || $target->manager_id === $actor->id, Response::HTTP_NOT_FOUND);
    }
}