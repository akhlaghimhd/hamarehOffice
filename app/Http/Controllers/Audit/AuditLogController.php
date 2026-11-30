<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('audit.view'), Response::HTTP_FORBIDDEN);

        $query = AuditLog::query()->with('actor:id,name,last_name,email');
        if ($actor->user_type !== 'admin') $query->where('agency_id', $actor->agency_id);
        $logs = $query->orderByDesc('created_at')->paginate(30)->withQueryString();

        return Inertia::render('AuditLogs/Index', ['logs' => $logs]);
    }
}
