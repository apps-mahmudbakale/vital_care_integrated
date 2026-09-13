<?php

namespace App\Http\Controllers\Api;

use App\Models\LabTest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class LabTestController extends Controller
{
    /**
     * Search lab tests by name or category
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        $query = $request->get('query', '');
        $page = $request->get('page', 1);
        $perPage = 10;

        if (strlen($query) < 2) {
            return response()->json([
                'results' => [],
                'pagination' => ['more' => false]
            ]);
        }

        // Get branch ID from session or request
        $branchId = session('active_branch_id');

        // Check if this branch has any service availability configured
        $hasAvailabilityConfig = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
            ->where('service_type', 'lab_test')
            ->exists();

        // Build base query
        $baseQuery = LabTest::where(function ($q) use ($query) {
            $q->where('name', 'like', "%{$query}%")
              ->orWhere('description', 'like', "%{$query}%");
        });

        // Apply branch availability filter if configured
        if ($hasAvailabilityConfig) {
            $availableIds = \App\Models\BranchServiceAvailability::where('branch_id', $branchId)
                ->where('service_type', 'lab_test')
                ->where('is_available', true)
                ->pluck('service_id');

            $baseQuery->whereIn('id', $availableIds);
        }

        $tests = $baseQuery->orderBy('name')
            ->paginate($perPage, ['*'], 'page', $page);

        $results = $tests->map(function ($test) {
            return [
                'id' => $test->id,
                'text' => "{$test->name} (₦" . number_format($test->price, 2) . ")",
                'name' => $test->name,
                'price' => $test->price,
                'description' => $test->description,
            ];
        });

        return response()->json([
            'results' => $results->toArray(),
            'pagination' => [
                'more' => $tests->hasMorePages()
            ]
        ]);
    }
}
