<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveBranch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return $next($request);
        }

        // Patients use the patient portal — no branch assignment needed
        if ($user->hasRole('patient')) {
            return $next($request);
        }

        $branches = $user->branches()->active()->get();

        // 0 branches — deny access
        if ($branches->isEmpty()) {
            abort(403, 'You are not assigned to any branch. Please contact your administrator.');
        }

        // 1 branch — auto-set session
        if ($branches->count() === 1) {
            session(['active_branch_id' => $branches->first()->id]);
            return $next($request);
        }

        // Multiple branches — check session
        $activeBranchId = session('active_branch_id');

        if ($activeBranchId && $branches->contains('id', $activeBranchId)) {
            return $next($request);
        }

        // No valid active branch in session — redirect to selector
        return redirect()->route('app.select-branch');
    }
}
