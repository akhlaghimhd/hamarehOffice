<?php

namespace App\Http\Controllers\Permissions;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PermissionPoolController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('permissions.view'), Response::HTTP_FORBIDDEN);

        return Inertia::render('Permissions/Index', [
            'permissions' => Permission::query()->orderBy('module')->orderBy('slug')->get(['id', 'name', 'slug', 'module', 'description', 'admin_description']),
            'canEditNotes' => $actor->user_type === 'admin',
        ]);
    }

    public function updateNote(Request $request, Permission $permission)
    {
        abort_unless($request->user()->user_type === 'admin', Response::HTTP_FORBIDDEN);
        $data = $request->validate(['admin_description' => ['nullable', 'string', 'max:2000']], ['admin_description.max' => 'توضیح مدیریتی حداکثر ۲۰۰۰ نویسه باشد.']);
        $old = ['admin_description' => $permission->admin_description];
        $permission->admin_description = $data['admin_description'] ?? null;
        $permission->save();
        AuditLogger::record($request->user(), 'permission.note_updated', 'permission', $permission->id, 'یادداشت مدیریتی مجوز ویرایش شد.', $old, ['admin_description' => $permission->admin_description]);
        return back()->with('success', 'توضیح مدیریتی مجوز ذخیره شد.');
    }
}
