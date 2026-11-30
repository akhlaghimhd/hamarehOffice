<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Models\LoginHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class LoginHistoryController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('login_history.view'), Response::HTTP_FORBIDDEN);

        $query = LoginHistory::query()->with('user:id,name,last_name,email');
        if ($actor->user_type !== 'admin') {
            $query->whereHas('user', fn ($users) => $users->where('agency_id', $actor->agency_id)->where('user_type', '!=', 'admin'));
        }
        $history = $query->orderByDesc('attempted_at')->paginate(30)->withQueryString();

        return Inertia::render('LoginHistory/Index', ['history' => $history]);
    }
}
