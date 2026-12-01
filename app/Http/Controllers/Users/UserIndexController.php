<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserIndexRequest;
use App\Models\User;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class UserIndexController extends Controller
{
    public function __invoke(UserIndexRequest $request): InertiaResponse
    {
        $actor = $request->user();
        $isSystemAdmin = $actor->user_type === 'admin';
        $canViewAll = $actor->hasPermission('users.view_all');
        $canViewOwn = $actor->hasPermission('users.view');

        abort_unless($isSystemAdmin || $canViewAll || $canViewOwn, Response::HTTP_FORBIDDEN);

        $query = User::query()
            ->select(['id', 'public_id', 'agency_id', 'avatar_path', 'name', 'last_name', 'employee_code', 'email', 'phone', 'user_type', 'status', 'created_at'])
            ->with('roles:id,name,slug');

        if (! $isSystemAdmin) {
            if ($actor->agency_id !== null) {
                $query->where('agency_id', $actor->agency_id);
            } elseif (! $canViewAll) {
                $roleIds = $actor->roles()->pluck('roles.id');
                $query->where(fn ($scope) => $scope->whereKey($actor->id)->orWhereHas('roles', fn ($roles) => $roles->whereIn('roles.id', $roleIds)));
            }

        }

        if ($isSystemAdmin && $request->validated('scope') === 'company') {
            $query->whereNull('agency_id');
        } elseif ($isSystemAdmin && $request->validated('scope') === 'agency') {
            $query->whereNotNull('agency_id');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->validated('status'));
        }

        $search = trim((string) $request->validated('search', ''));
        if ($search !== '') {
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        $sort = $request->validated('sort', 'name');
        $direction = $request->validated('direction', 'asc');
        $query->orderBy($sort, $direction);
        if ($sort === 'name') {
            $query->orderBy('last_name', $direction);
        }
        $users = $query->paginate((int) $request->validated('per_page', 10))->withQueryString();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => [
                'search' => $search,
                'status' => $request->validated('status', ''),
                'scope' => $request->validated('scope', ''),
                'per_page' => (int) $request->validated('per_page', 10),
                'sort' => $sort,
                'direction' => $direction,
            ],
            'canCreate' => $isSystemAdmin || $actor->hasPermission('users.create'),
            'canEdit' => $isSystemAdmin || $actor->hasPermission('users.edit') || $actor->hasPermission('users.manage_roles') || $actor->hasPermission('users.manage_permissions'),
            'canDelete' => $isSystemAdmin || $actor->hasPermission('users.delete'),
            'canManageRoles' => $isSystemAdmin || $actor->hasPermission('users.manage_roles'),
            'canFilterScope' => $isSystemAdmin,
        ]);
    }
}