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
        $scope = $actor->permissionScopeForAny(['users.view_all', 'users.view']);

        abort_unless($isSystemAdmin || $scope !== null, Response::HTTP_FORBIDDEN);

        $query = User::query()
            ->select(['id', 'public_id', 'agency_id', 'avatar_path', 'name', 'last_name', 'employee_code', 'email', 'phone', 'user_type', 'status', 'created_at'])
            ->with('roles:id,name,slug');

        if (! $isSystemAdmin) {
            $actor->applyUserScope($query, $scope);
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
        if ($sort === 'name') $query->orderBy('last_name', $direction);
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
            'canCreate' => $isSystemAdmin || in_array($actor->permissionScope('users.create'), ['agency', 'company'], true),
            'canEdit' => $isSystemAdmin || $actor->permissionScopeForAny(['users.edit', 'users.manage_roles']) !== null,
            'canDelete' => $isSystemAdmin || $actor->permissionScope('users.delete') !== null,
            'canManageRoles' => $isSystemAdmin || $actor->permissionScope('users.manage_roles') !== null,
            'canFilterScope' => $isSystemAdmin,
        ]);
    }
}
