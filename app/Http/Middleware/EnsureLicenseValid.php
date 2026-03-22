<?php

namespace App\Http\Middleware;

use App\Services\LicenseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLicenseValid
{
    // Routes allowed even when license is expired
    private const ALLOWED_ROUTES = [
        'app.license.index',
        'app.license.activate',
        'app.license.unlock',
        'app.license.unlock-license-panel',
        'app.license.lock',
        'app.backup.download',
        'login',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (LicenseService::isLicenseValid()) {
            return $next($request);
        }

        // Allow whitelisted routes through
        $currentRoute = $request->route()?->getName();
        if ($currentRoute && in_array($currentRoute, self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        // Return expired page — not a redirect so URL stays intact
        return response()->view('errors.license-expired', [
            'daysRemaining' => LicenseService::daysRemaining(),
        ], 402);
    }
}
