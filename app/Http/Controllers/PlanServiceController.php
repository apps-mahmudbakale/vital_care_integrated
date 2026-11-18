<?php

namespace App\Http\Controllers;

use App\Exports\ServiceItemCostExport;
use App\Imports\ServiceItemCostImport;
use App\Models\HmoPlan;
use App\Models\ServiceItem;
use App\Models\ServiceItemCost;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class PlanServiceController extends Controller
{
    private array $categories = [
        'lab'           => 'Lab',
        'pharmacy'      => 'Pharmacy',
        'radiology'     => 'Radiology',
        'procedures'    => 'Procedures',
        'consumables'   => 'Consumables',
        'bed'           => 'Bed',
        'consultation'  => 'Consultation',
        'antenatal'     => 'Antenatal',
        'dialysis'      => 'Dialysis',
        'vaccination'   => 'Vaccination',
        'dental'        => 'Dental',
        'ophthalmology' => 'Ophthalmology',
        'packages'      => 'Packages',
    ];

    private array $modelMap = [
        'lab'           => \App\Models\LabTest::class,
        'pharmacy'      => \App\Models\Drug::class,
        'radiology'     => \App\Models\RadiologyTest::class,
        'procedures'    => \App\Models\Procedure::class,
        'consumables'   => \App\Models\Consumable::class,
        'bed'           => \App\Models\Bed::class,
        'consultation'  => \App\Models\Specialty::class,
        'dialysis'      => \App\Models\Dialysis::class,
        'dental'        => \App\Models\DentalProcedure::class,
        'ophthalmology' => \App\Models\OphthalmologyProcedure::class,
    ];

    public function index(Request $request)
    {
        $plans = HmoPlan::orderBy('name')->get();

        $selectedPlan = $request->filled('plan_id')
            ? HmoPlan::findOrFail($request->integer('plan_id'))
            : HmoPlan::where('is_insurance', false)->orderBy('id')->first()
              ?? HmoPlan::orderBy('id')->first();

        $items = ServiceItem::with([
            'serviceable',
            'costs' => fn ($q) => $q->where('plan_id', $selectedPlan->id),
        ])->get();

        $itemsByCategory = $items->groupBy('category');

        return view('config.plan-services', compact('plans', 'selectedPlan', 'itemsByCategory'))
            ->with('categories', $this->categories);
    }

    /**
     * Plans table — replaces the HMO group/plan manager in settings.
     */
    public function plans()
    {
        $plans = HmoPlan::withCount('serviceItemCosts')->orderBy('name')->get();
        return view('settings.plans', compact('plans'));
    }

    /**
     * Create a new billing plan.
     */
    public function storePlan(Request $request)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255|unique:hmo_plans,name',
            'code'           => 'nullable|string|max:50|unique:hmo_plans,code',
            'is_insurance'   => 'boolean',
            'is_default'     => 'boolean',
            'coverage_limit' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $validated) {
            $isDefault = $request->boolean('is_default');

            if ($isDefault) {
                HmoPlan::where('is_default', true)->update(['is_default' => false]);
            }

            HmoPlan::create([
                'name'           => $validated['name'],
                'code'           => $validated['code'] ?? null,
                'is_insurance'   => $request->boolean('is_insurance'),
                'is_default'     => $isDefault,
                'coverage_limit' => $validated['coverage_limit'] ?? null,
            ]);
        });

        return redirect()->back()->with('success', "Plan \"{$validated['name']}\" created.");
    }

    /**
     * Copy all ServiceItemCost rows from one plan to another (new plan).
     */
    public function copyPlan(Request $request, HmoPlan $plan)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:hmo_plans,name',
            'code' => 'nullable|string|max:50|unique:hmo_plans,code',
        ]);

        $newPlan = HmoPlan::create([
            'name'              => $validated['name'],
            'hmo_id'            => $plan->hmo_id,
            'enrollment_amount' => $plan->enrollment_amount,
            'signup_amount'     => $plan->signup_amount,
            'max_no'            => $plan->max_no,
            'is_insurance'      => $plan->is_insurance,
            'coverage_limit'    => $plan->coverage_limit,
        ]);

        // Copy all service item costs
        $plan->serviceItemCosts->each(function ($cost) use ($newPlan) {
            ServiceItemCost::create([
                'service_item_id' => $cost->service_item_id,
                'plan_id'         => $newPlan->id,
                'price'           => $cost->price,
                'follow_up'       => $cost->follow_up,
                'theatre'         => $cost->theatre,
                'anaesthesia'     => $cost->anaesthesia,
                'surgeon'         => $cost->surgeon,
                'other'           => $cost->other,
                'co_pay'          => $cost->co_pay,
                'capitated'       => $cost->capitated,
            ]);
        });

        return redirect()->back()->with('success', "Plan \"{$newPlan->name}\" created with {$plan->serviceItemCosts->count()} services copied.");
    }

    /**
     * Delete a plan and all its service item costs (cascade).
     */
    public function destroyPlan(HmoPlan $plan)
    {
        $name = $plan->name;
        $plan->delete();
        return redirect()->back()->with('success', "Plan \"{$name}\" deleted.");
    }

    /**
     * Update plan name/type inline.
     */
    public function updatePlan(Request $request, HmoPlan $plan)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'code'           => 'nullable|string|max:50|unique:hmo_plans,code,' . $plan->id,
            'is_insurance'   => 'boolean',
            'is_default'     => 'boolean',
            'coverage_limit' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $plan, $validated) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault) {
                HmoPlan::where('is_default', true)->where('id', '!=', $plan->id)->update(['is_default' => false]);
            }

            $plan->update([
                'name'           => $validated['name'],
                'code'           => $validated['code'] ?? null,
                'is_insurance'   => $request->boolean('is_insurance'),
                'is_default'     => $isDefault,
                'coverage_limit' => $validated['coverage_limit'] ?? null,
            ]);
        });

        return redirect()->back()->with('success', 'Plan updated.');
    }    /**
     * Return unregistered serviceables for a given category (AJAX, for Add Service modal).
     */
    public function serviceablesByCategory(Request $request)
    {
        $category = $request->validate([
            'category' => 'required|in:' . implode(',', array_keys($this->categories)),
        ])['category'];

        if (!isset($this->modelMap[$category])) {
            return response()->json([]);
        }

        $modelClass = $this->modelMap[$category];

        $usedIds = ServiceItem::where('category', $category)
            ->whereNotNull('serviceable_id')
            ->where('serviceable_type', $modelClass)
            ->pluck('serviceable_id');

        $items = $modelClass::whereNotIn('id', $usedIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json($items);
    }

    /**
     * Store a new ServiceItem — either linked to an existing model or standalone.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'category'       => 'required|in:' . implode(',', array_keys($this->categories)),
            'serviceable_id' => 'nullable|integer',
            'description'    => 'required_without:serviceable_id|nullable|string|max:255',
            'price'          => 'nullable|numeric|min:0',
        ]);

        $category      = $validated['category'];
        $serviceableId = $validated['serviceable_id'] ?? null;
        $modelClass    = $this->modelMap[$category] ?? null;

        if ($modelClass && $serviceableId) {
            // Link to existing model record
            $parent = $modelClass::findOrFail($serviceableId);
            $item = ServiceItem::firstOrCreate(
                ['serviceable_type' => $modelClass, 'serviceable_id' => $serviceableId],
                ['description' => $parent->name, 'category' => $category]
            );
        } else {
            // Standalone service item
            $item = ServiceItem::create([
                'description'      => $validated['description'],
                'category'         => $category,
                'serviceable_type' => null,
                'serviceable_id'   => null,
            ]);
        }

        // Always seed a self-pay cost record
        $selfPay = HmoPlan::where('is_insurance', false)->orderBy('id')->first();
        if ($selfPay) {
            ServiceItemCost::firstOrCreate(
                ['service_item_id' => $item->id, 'plan_id' => $selfPay->id],
                ['price' => $validated['price'] ?? 0, 'co_pay' => 100, 'capitated' => false]
            );
        }

        return redirect()->back()->with('success', "Service item \"{$item->description}\" added successfully.");
    }

    /**
     * Update (or create) a ServiceItemCost record.
     */
    public function update(Request $request, int $cost)
    {
        $validated = $request->validate([
            'service_item_id' => 'required|integer|exists:service_items,id',
            'plan_id'         => 'required|integer|exists:hmo_plans,id',
            'price'           => 'nullable|numeric|min:0',
            'follow_up'       => 'nullable|numeric|min:0',
            'theatre'         => 'nullable|numeric|min:0',
            'anaesthesia'     => 'nullable|numeric|min:0',
            'surgeon'         => 'nullable|numeric|min:0',
            'other'           => 'nullable|numeric|min:0',
            'co_pay'          => 'nullable|integer|min:0|max:100',
            'is_covered'      => 'nullable|boolean',
            'capitated'       => 'nullable|boolean',
        ]);

        $record = ServiceItemCost::firstOrCreate([
            'service_item_id' => $validated['service_item_id'],
            'plan_id'         => $validated['plan_id'],
        ]);

        $record->is_covered = $request->boolean('is_covered');
        $record->capitated  = $request->boolean('capitated');
        $record->fill(Arr::except($validated, ['service_item_id', 'plan_id', 'is_covered', 'capitated']));
        $record->save();

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('success', 'Price updated successfully.');
    }

    /**
     * Export ServiceItemCost rows for a plan to XLSX or CSV.
     */
    public function export(Request $request, HmoPlan $plan)
    {
        $category = $request->get('category');
        $format   = in_array($request->get('format'), ['csv', 'xlsx']) ? $request->get('format') : 'xlsx';
        $filename = "plan-{$plan->id}-services.{$format}";

        return Excel::download(new ServiceItemCostExport($plan->id, $category), $filename);
    }

    /**
     * Import ServiceItemCost rows for a plan from an uploaded XLSX/CSV.
     */
    public function import(Request $request, HmoPlan $plan)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,csv,xls']);

        $import = new ServiceItemCostImport($plan->id);
        Excel::import($import, $request->file('file'));

        return response()->json([
            'status'   => 'success',
            'imported' => $import->getImported(),
            'failures' => $import->getFailures(),
        ]);
    }

    /**
     * Bulk-increment prices for all items in a category by a given percentage.
     */
    public function bulkIncrement(Request $request)
    {
        $validated = $request->validate([
            'plan_id'  => 'required|integer|exists:hmo_plans,id',
            'category' => 'required|in:' . implode(',', array_keys($this->categories)),
            'percent'  => 'required|numeric|min:0',
        ]);

        ServiceItemCost::whereHas(
            'serviceItem',
            fn ($q) => $q->where('category', $validated['category'])
        )
            ->where('plan_id', $validated['plan_id'])
            ->each(fn (ServiceItemCost $c) => $c->update([
                'price' => round($c->price * (1 + $validated['percent'] / 100), 2),
            ]));

        return redirect()->back()->with('success', "Prices incremented by {$validated['percent']}% successfully.");
    }
}
