<?php

namespace App\Http\Controllers;

use App\Models\RadiologistProfile;
use App\Models\RadiologistWallet;
use App\Models\User;
use Illuminate\Http\Request;

class RadiologistController extends Controller
{
    public function index()
    {
        $radiologists = RadiologistProfile::with(['user', 'wallet'])
            ->latest()
            ->paginate(20);

        return view('radiologists.index', compact('radiologists'));
    }

    public function create()
    {
        $categories = \App\Models\RadiologyCategory::all();

        return view('radiologists.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'license_number' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'rate_per_report' => 'nullable|numeric|min:0',
            'category_rates' => 'required|array|min:1',
            'category_rates.*' => 'nullable|numeric|min:0',
        ]);

        \DB::transaction(function () use ($request) {
            // Create the user account
            $user = User::create([
                'firstname' => $request->firstname,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => \Hash::make($request->password),
            ]);

            // Auto-assign radiologist role
            $user->assignRole('radiologist');

            // Create radiologist profile
            $radiologist = RadiologistProfile::create([
                'user_id' => $user->id,
                'license_number' => $request->license_number,
                'specialization' => $request->specialization,
                'rate_per_report' => $request->rate_per_report,
            ]);

            // Create wallet
            RadiologistWallet::create([
                'radiologist_profile_id' => $radiologist->id,
                'balance' => 0,
            ]);

            // Save modality rates
            foreach ($request->category_rates as $categoryId => $rate) {
                if ($rate !== null && $rate !== '') {
                    \App\Models\RadiologistCategoryRate::create([
                        'radiologist_profile_id' => $radiologist->id,
                        'radiology_category_id' => $categoryId,
                        'rate_per_report' => $rate,
                    ]);
                }
            }
        });

        return redirect()->route('app.radiologists.index')
            ->with('success', 'Radiologist created successfully.');
    }

    public function edit(RadiologistProfile $radiologist)
    {
        $radiologist->load('categoryRates.category');
        $categories = \App\Models\RadiologyCategory::all();

        return view('radiologists.edit', compact('radiologist', 'categories'));
    }

    public function update(Request $request, RadiologistProfile $radiologist)
    {
        $request->validate([
            'license_number' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'rate_per_report' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'category_rates' => 'nullable|array',
            'category_rates.*' => 'nullable|numeric|min:0',
        ]);

        $radiologist->update([
            'license_number' => $request->license_number,
            'specialization' => $request->specialization,
            'rate_per_report' => $request->rate_per_report,
            'is_active' => $request->boolean('is_active'),
        ]);

        // Update category-specific rates
        if ($request->has('category_rates')) {
            foreach ($request->category_rates as $categoryId => $rate) {
                if ($rate !== null && $rate !== '') {
                    \App\Models\RadiologistCategoryRate::updateOrCreate(
                        [
                            'radiologist_profile_id' => $radiologist->id,
                            'radiology_category_id' => $categoryId,
                        ],
                        ['rate_per_report' => $rate]
                    );
                } else {
                    // Delete if rate is empty
                    \App\Models\RadiologistCategoryRate::where('radiologist_profile_id', $radiologist->id)
                        ->where('radiology_category_id', $categoryId)
                        ->delete();
                }
            }
        }

        return redirect()->route('app.radiologists.index')
            ->with('success', 'Radiologist updated successfully.');
    }

    public function show(RadiologistProfile $radiologist)
    {
        $radiologist->load([
            'user',
            'wallet',
            'results',
            'risReports',
            'categoryRates.category',
            'earnings' => function ($query) {
                $query->orderBy('created_at', 'desc');
            },
            'earnings.radiologyResult.request.test',
            'earnings.radiologyResult.request.patient.user',
            'earnings.risReport.order.test',
        ]);

        return view('radiologists.show', compact('radiologist'));
    }

    public function payEarnings(Request $request, RadiologistProfile $radiologist)
    {
        $request->validate([
            'earning_ids' => 'required|array',
            'earning_ids.*' => 'exists:radiologist_earnings,id',
        ]);

        $earnings = \App\Models\RadiologistEarning::whereIn('id', $request->earning_ids)
            ->where('radiologist_profile_id', $radiologist->id)
            ->where('status', 'pending')
            ->get();

        if ($earnings->isEmpty()) {
            return back()->with('error', 'No pending earnings found to pay.');
        }

        $totalAmount = 0;
        foreach ($earnings as $earning) {
            $earning->markAsPaid();
            $totalAmount += $earning->amount;
        }

        return back()->with('success', 'Successfully paid ₦'.number_format($totalAmount, 2)." to {$radiologist->user->firstname} {$radiologist->user->lastname}.");
    }
}
