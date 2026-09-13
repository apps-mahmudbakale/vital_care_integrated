<?php

namespace App\Http\Controllers\Api;

use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PatientController extends Controller
{
    /**
     * Search patients by name, hospital number, or phone
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function search(Request $request)
    {
        $query = $request->get('query', '');
        $page = $request->get('page', 1);
        $perPage = 10;

        if (strlen($query) < 3) {
            return response()->json([
                'results' => [],
                'pagination' => ['more' => false]
            ]);
        }

        // Search patients by name, hospital number, or phone
        $patients = Patient::where(function ($q) use ($query) {
            $q->where('firstname', 'like', "%{$query}%")
              ->orWhere('lastname', 'like', "%{$query}%")
              ->orWhere('hospital_no', 'like', "%{$query}%")
              ->orWhere('phone', 'like', "%{$query}%");
        })
        ->orderBy('firstname')
        ->paginate($perPage, ['*'], 'page', $page);

        $results = $patients->map(function ($patient) {
            return [
                'id' => $patient->id,
                'text' => "{$patient->firstname} {$patient->lastname} ({$patient->hospital_no})",
                'hospital_no' => $patient->hospital_no,
                'phone' => $patient->phone,
            ];
        });

        return response()->json([
            'results' => $results->toArray(),
            'pagination' => [
                'more' => $patients->hasMorePages()
            ]
        ]);
    }
}
