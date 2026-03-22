<?php

namespace App\Http\Middleware;

use App\Models\BranchSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRisEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        $branchId = session('active_branch_id');
        $settings = BranchSettings::where('branch_id', $branchId)->first();

        if (!$settings?->ris_mode_enabled) {
            abort(403, 'Standalone RIS is not enabled for this branch.');
        }

        return $next($request);
    }
}
