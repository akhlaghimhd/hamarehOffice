<?php

namespace App\Http\Middleware;

use App\Models\Agency;
use App\Models\PlatformModule;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformModuleEnabled
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $actor = $request->user();
        abort_unless($actor, Response::HTTP_UNAUTHORIZED);

        // Platform administrators and company members have the full company module set.
        if ($actor->user_type === 'admin' || $actor->agency_id === null) {
            return $next($request);
        }

        $platformModule = PlatformModule::query()
            ->where('slug', $module)
            ->where('is_active', true)
            ->first();

        abort_unless($platformModule, Response::HTTP_FORBIDDEN, 'این ماژول در پلتفرم فعال نیست.');
        if ($platformModule->is_core) return $next($request);

        $enabled = Agency::query()->whereKey($actor->agency_id)
            ->where('status', 'active')
            ->whereHas('modules', fn ($query) => $query
                ->where('platform_modules.id', $platformModule->id)
                ->where('agency_modules.is_enabled', true))
            ->exists();

        abort_unless($enabled, Response::HTTP_FORBIDDEN, 'شرکت مالک، دسترسی این ماژول را برای نمایندگی شما فعال نکرده است.');

        return $next($request);
    }
}
