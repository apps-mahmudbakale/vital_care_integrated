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
    private const PER_PAGE = 25;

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
        $selectedPlan = $request->filled('plan_id')
            ? HmoPlan::findOrFail($request->integer('plan_id'))
            : HmoPlan::where('is_insurance', false)->orderBy('id')->first()
              ?? HmoPlan::orderBy('id')->first();

        // One paginator per category — each reads its own {category}_page from the URL
        // so a page refresh restores every table to exactly where it was.
        $tables = collect($this->categories)->map(
            fn ($label, $category) => $this->categoryItems(
                $selectedPlan,
                $category,
                trim((string) $request->query('q', ''))
            )
        );

        return view('config.plan-services', compact('selectedPlan', 'tables'))
            ->with('categories', $this->categories);
    }

    /**
     * A single category table — returns partial HTML for AJAX, or the full
     * index page when accessed directly (so the table URL is bookmarkable).
     */
    public function table(Request $request, string $category)
    {
        abort_unless(array_key_exists($category, $this->categories), 404);

        $selectedPlan = HmoPlan::findOrFail($request->integer('plan_id'));
        $search       = trim((string) $request->query('q', ''));
        $items        = $this->categoryItems($selectedPlan, $category, $search);

        // AJAX request — return only the table partial
        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return view('settings.plans.category-table', compact('selectedPlan', 'category', 'items'))
                ->with('categories', $this->categories);
        }

        // Direct browser request — render the full page with this category's
        // pane already on the correct page so the URL is fully shareable.
        $tables = collect($this->categories)->map(
            fn ($label, $cat) => $this->categoryItems(
                $selectedPlan,
                $cat,
                $cat === $category ? $search : ''
            )
        );

        return view('config.plan-services', compact('selectedPlan', 'tables'))
            ->with('categories', $this->categories);
    }

    /** Modal: add service form */
    public function createModal(Request $request)
    {
        $plans        = HmoPlan::orderBy('name')->get();
        $selectedPlan = $request->filled('plan_id')
            ? HmoPlan::findOrFail($request->integer('plan_id'))
            : HmoPlan::where('is_default', true)->first() ?? $plans->first();

        return view('config.plan-services.add-modal', [
            'categories'   => $this->categories,
            'selectedPlan' => $selectedPlan,
            'plans'        => $plans,
            'storeUrl'     => route('app.config.plan-services.store'),
            'ajaxUrl'      => route('app.config.plan-services.serviceables'),
        ]);
    }

    private function categoryItems(HmoPlan $plan, string $category, string $search = '')
    {
        $pageParam = "{$category}_page";

        return ServiceItem::with([
            'serviceable',
            'costs' => fn ($q) => $q->where('plan_id', $plan->id),
        ])
            ->where('category', $category)
            // Only services actually priced on this plan are listed
            ->whereHas('costs', fn ($q) => $q->where('plan_id', $plan->id))
            ->when($search !== '', fn ($q) => $q->where('description', 'like', '%' . addcslashes($search, '%_\\') . '%'))
            ->orderBy('description')
            ->paginate(self::PER_PAGE, ['*'], $pageParam)
            ->withPath(route('app.config.plan-services.table', $category))
            ->appends(array_filter(['plan_id' => $plan->id, 'q' => $search], fn ($v) => $v !== ''));
    }

    public function importExportView(Request $request)
    {
    }

    public function importExport(Request $request)
    {
    }

    public function planForm(){
        $groups = \App\Models\HmoGroup::orderBy('name')->get();
        return view('settings.plans.hmo-new', [
            'groups' => $groups,
            'storeUrl' => route('app.settings.plans.store'),
        ]);
    }

    /**
     * Plans table — replaces the HMO group/plan manager in settings.
     */
    public function plans()
    {
        $plans      = HmoPlan::with('hmoGroup')->withCount('serviceItemCosts')->orderBy('name')->get();
        $groups     = \App\Models\HmoGroup::orderBy('name')->get();
        $categories = $this->categories;
        return view('settings.plans', compact('plans', 'groups', 'categories'));
    }

    /** Modal: new plan form */
    public function createPlan()
    {
        $groups = \App\Models\HmoGroup::orderBy('name')->get();
        return view('settings.plans.hmo-new', [
            'groups'     => $groups,
            'storeUrl'   => route('app.settings.plans.store'),
        ]);
    }

    /** Modal: edit plan form */
    public function editPlan(HmoPlan $plan)
    {
        $groups = \App\Models\HmoGroup::orderBy('name')->get();
        return view('settings.plans.hmo-edit', [
            'plan'      => $plan,
            'groups'    => $groups,
            'updateUrl' => route('app.settings.plans.update', $plan->id),
        ]);
    }

    /**
     * Create a new billing plan.
     */
    public function storePlan(Request $request)
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:255|unique:hmo_plans,name',
            'code'              => 'nullable|string|max:50|unique:hmo_plans,code',
            'hmo_id'            => 'nullable|integer|exists:hmo_groups,id',
            'phone'             => 'nullable|string|max:50',
            'email'             => 'nullable|email|max:255',
            'address'           => 'nullable|string|max:500',
            'is_insurance'      => 'boolean',
            'is_default'        => 'boolean',
            'coverage_limit'    => 'nullable|numeric|min:0',
            'enrollment_amount' => 'nullable|numeric|min:0',
            'max_no'            => 'nullable|integer|min:1',
        ]);

        DB::transaction(function () use ($request, $validated) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault) {
                HmoPlan::where('is_default', true)->update(['is_default' => false]);
            }
            HmoPlan::create([
                'name'              => $validated['name'],
                'code'              => $validated['code'] ?? null,
                'hmo_id'            => $validated['hmo_id'] ?? null,
                'phone'             => $validated['phone'] ?? null,
                'email'             => $validated['email'] ?? null,
                'address'           => $validated['address'] ?? null,
                'is_insurance'      => $isDefault ? false : $request->boolean('is_insurance'),
                'is_default'        => $isDefault,
                'coverage_limit'    => $validated['coverage_limit'] ?? null,
                'enrollment_amount' => $validated['enrollment_amount'] ?? null,
                'max_no'            => $validated['max_no'] ?? null,
            ]);
        });

        $message = "Plan \"{$validated['name']}\" created.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Copy ServiceItemCost rows from one plan to another existing plan.
     * Service items are shared catalogue entries, so only the per-plan cost
     * rows are copied. Copied rows OVERRIDE any prices already on the target
     * plan. Optionally filter by category and override the co-pay.
     */
    public function copyPlan(Request $request, HmoPlan $plan)
    {
        $validated = $request->validate([
            'target_plan_id' => 'required|integer|exists:hmo_plans,id',
            'categories'     => 'nullable|array',
            'categories.*'   => 'in:' . implode(',', array_keys($this->categories)),
            'co_pay'         => 'nullable|integer|min:0|max:100',
        ]);

        $target = HmoPlan::findOrFail($validated['target_plan_id']);

        if ($target->id === $plan->id) {
            return redirect()->back()->with('error', 'Choose a different plan to copy into.');
        }

        $categories = $validated['categories'] ?? [];
        $coPay      = $validated['co_pay'] ?? null;

        $copied = 0;

        DB::transaction(function () use ($plan, $target, $categories, $coPay, &$copied) {
            $plan->serviceItemCosts()
                ->whereHas('serviceItem', fn ($q) => $q->when(
                    $categories,
                    fn ($qq) => $qq->whereIn('category', $categories)
                ))
                ->orderBy('id')
                ->chunk(200, function ($costs) use ($target, $coPay, &$copied) {
                    foreach ($costs as $cost) {
                        $attributes = [
                            'price'           => $cost->price,
                            'follow_up'       => $cost->follow_up,
                            'theatre'         => $cost->theatre,
                            'anaesthesia'     => $cost->anaesthesia,
                            'surgeon'         => $cost->surgeon,
                            'other'           => $cost->other,
                            'capitated'       => $cost->capitated,
                            'is_covered'      => $cost->is_covered,
                            'co_pay'          => $coPay ?? $cost->co_pay,
                        ];

                        ServiceItemCost::updateOrCreate(
                            [
                                'service_item_id' => $cost->service_item_id,
                                'plan_id'         => $target->id,
                            ],
                            $attributes
                        );
                        $copied++;
                    }
                });
        });

        $scope = $categories
            ? implode(', ', array_map(fn ($c) => $this->categories[$c] ?? $c, $categories))
            : 'all categories';

        $message = "Copied {$copied} services ({$scope}) from \"{$plan->name}\" to \"{$target->name}\", overriding existing prices."
            . ($coPay !== null ? " Co-pay set to {$coPay}%." : '');

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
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
            'name'              => 'required|string|max:255',
            'code'              => 'nullable|string|max:50|unique:hmo_plans,code,' . $plan->id,
            'hmo_id'            => 'nullable|integer|exists:hmo_groups,id',
            'phone'             => 'nullable|string|max:50',
            'email'             => 'nullable|email|max:255',
            'address'           => 'nullable|string|max:500',
            'is_insurance'      => 'boolean',
            'is_default'        => 'boolean',
            'coverage_limit'    => 'nullable|numeric|min:0',
            'enrollment_amount' => 'nullable|numeric|min:0',
            'max_no'            => 'nullable|integer|min:1',
        ]);

        DB::transaction(function () use ($request, $plan, $validated) {
            $isDefault = $request->boolean('is_default');
            if ($isDefault) {
                HmoPlan::where('is_default', true)->where('id', '!=', $plan->id)->update(['is_default' => false]);
            }
            $plan->update([
                'name'              => $validated['name'],
                'code'              => $validated['code'] ?? null,
                'hmo_id'            => $validated['hmo_id'] ?? null,
                'phone'             => $validated['phone'] ?? null,
                'email'             => $validated['email'] ?? null,
                'address'           => $validated['address'] ?? null,
                'is_insurance'      => $isDefault ? false : $request->boolean('is_insurance'),
                'is_default'        => $isDefault,
                'coverage_limit'    => $validated['coverage_limit'] ?? null,
                'enrollment_amount' => $validated['enrollment_amount'] ?? null,
                'max_no'            => $validated['max_no'] ?? null,
            ]);
        });

        $message = 'Plan updated.';

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Return services for a given category that are NOT already on the given plan.
     * Used by the Add Service modal search.
     */
    public function serviceablesByCategory(Request $request)
    {
        $params = $request->validate([
            'category' => 'required|in:' . implode(',', array_keys($this->categories)),
            'plan_id'  => 'nullable|integer|exists:hmo_plans,id',
            'q'        => 'nullable|string|max:100',
        ]);

        $category = $params['category'];
        $planId   = $params['plan_id'] ?? null;
        $q        = trim((string) ($params['q'] ?? ''));

        // IDs already on this plan
        $alreadyOnPlan = $planId
            ? ServiceItemCost::where('plan_id', $planId)->pluck('service_item_id')->flip()
            : collect();

        // Default (self-pay) plan prices keyed by service_item_id
        $defaultPlan = $this->defaultPlan();
        $defaultPrices = $defaultPlan
            ? ServiceItemCost::where('plan_id', $defaultPlan->id)
                ->pluck('price', 'service_item_id')
            : collect();

        // All service items in this category
        $query = ServiceItem::with('serviceable')
            ->where('category', $category)
            ->orderBy('description');

        if ($q !== '') {
            $query->where('description', 'like', '%' . addcslashes($q, '%_\\') . '%');
        }

        $items = $query->get()->map(function ($item) use ($alreadyOnPlan, $defaultPrices) {
            // Price resolution: default plan tariff → serviceable's own price → 0
            $price = $defaultPrices->get($item->id)
                ?? (float) ($item->serviceable?->price ?? 0);

            return [
                'id'          => $item->id,
                'name'        => $item->description,
                'on_plan'     => $alreadyOnPlan->has($item->id),
                'default_price' => round((float) $price, 2),
            ];
        });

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
            'is_primary'     => 'nullable|boolean',
            'plan_id'        => 'nullable|integer|exists:hmo_plans,id',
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

        // The modal always submits is_primary (hidden 0 + checkbox 1); other
        // callers that omit it keep the item's current/default value.
        if ($request->exists('is_primary')) {
            $item->is_primary = $request->boolean('is_primary');
            $item->save();
        }

        // Always seed a self-pay cost record
        $selfPay = HmoPlan::where('is_insurance', false)->orderBy('id')->first();
        if ($selfPay) {
            ServiceItemCost::firstOrCreate(
                ['service_item_id' => $item->id, 'plan_id' => $selfPay->id],
                ['price' => $validated['price'] ?? 0, 'co_pay' => 100, 'capitated' => false]
            );
        }

        // When added from the plan-services page, also price it onto that plan
        $planId = $validated['plan_id'] ?? null;
        if ($planId && (!$selfPay || (int) $planId !== (int) $selfPay->id)) {
            ServiceItemCost::firstOrCreate(
                ['service_item_id' => $item->id, 'plan_id' => $planId],
                [
                    'price'      => $validated['price'] ?? (float) ($item->serviceable?->price ?? 0),
                    'co_pay'     => 100,
                    'capitated'  => false,
                    'is_covered' => true,
                ]
            );
        }

        $message = "Service item \"{$item->description}\" added successfully.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Remove a service from a plan: deletes that plan's ServiceItemCost row.
     * If the item ends up with no cost rows on any plan, the catalogue entry
     * is deleted too so it stops appearing in the tables.
     */
    public function detach(Request $request, ServiceItem $item)
    {
        $validated = $request->validate([
            'plan_id' => 'required|integer|exists:hmo_plans,id',
        ]);

        $plan = HmoPlan::findOrFail($validated['plan_id']);
        $deleted = ServiceItemCost::where('service_item_id', $item->id)
            ->where('plan_id', $plan->id)
            ->delete();

        $description = $item->description;

        if (!$item->costs()->exists()) {
            $item->delete();
            $message = "Service \"{$description}\" removed.";
        } else {
            $message = $deleted
                ? "Service removed from \"{$plan->name}\"."
                : "Service was not on \"{$plan->name}\".";
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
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
     * Bulk-increment (or decrement) prices for all items in a category by a given percentage.
     * Positive values increase prices, negative values decrease them.
     * Prices are clamped to a minimum of 0 — they can never go negative.
     */
    public function bulkIncrement(Request $request)
    {
        $validated = $request->validate([
            'plan_id'  => 'required|integer|exists:hmo_plans,id',
            'category' => 'required|in:' . implode(',', array_keys($this->categories)),
            'percent'  => 'required|numeric|min:-100|max:100|not_in:0',
        ]);

        ServiceItemCost::whereHas(
            'serviceItem',
            fn ($q) => $q->where('category', $validated['category'])
        )
            ->where('plan_id', $validated['plan_id'])
            ->each(fn (ServiceItemCost $c) => $c->update([
                'price' => max(0, round($c->price * (1 + $validated['percent'] / 100), 2)),
            ]));

        $direction = $validated['percent'] > 0 ? 'incremented' : 'decremented';
        $abs       = abs($validated['percent']);

        return redirect()->back()->with('success', "Prices {$direction} by {$abs}% successfully.");
    }

    /**
     * Bulk-set co-pay for all items in a category to a fixed percentage (0–100).
     */
    public function bulkCopay(Request $request)
    {
        $validated = $request->validate([
            'plan_id'  => 'required|integer|exists:hmo_plans,id',
            'category' => 'required|in:' . implode(',', array_keys($this->categories)),
            'co_pay'   => 'required|integer|min:0|max:100',
        ]);

        ServiceItemCost::whereHas(
            'serviceItem',
            fn ($q) => $q->where('category', $validated['category'])
        )
            ->where('plan_id', $validated['plan_id'])
            ->update(['co_pay' => $validated['co_pay']]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => "Co-pay set to {$validated['co_pay']}% for all {$validated['category']} services."]);
        }

        return redirect()->back()->with('success', "Co-pay set to {$validated['co_pay']}% for all {$validated['category']} services.");
    }

    /**
     * Load every catalog service onto a plan: ensures each serviceable model has
     * a ServiceItem, then creates the missing ServiceItemCost rows priced at each
     * service's default price (serviceable->price, falling back to the self-pay
     * plan tariff, then 0).
     */
    public function loadAllServices(Request $request)
    {
        $validated = $request->validate([
            'plan_id' => 'required|integer|exists:hmo_plans,id',
        ]);

        $plan = HmoPlan::findOrFail($validated['plan_id']);

        $created = DB::transaction(function () use ($plan) {
            // 1. Ensure every catalog service has a ServiceItem entry
            foreach ($this->modelMap as $category => $modelClass) {
                $modelClass::query()
                    ->select('id', 'name', 'price')
                    ->chunkById(200, function ($records) use ($modelClass, $category) {
                        foreach ($records as $record) {
                            ServiceItem::firstOrCreate(
                                [
                                    'serviceable_type' => $modelClass,
                                    'serviceable_id'   => $record->id,
                                ],
                                [
                                    'description' => $record->name ?? 'Unknown',
                                    'category'    => $category,
                                ]
                            );
                        }
                    });
            }

            // 2. Create cost rows for items missing one on this plan
            $onPlan = ServiceItemCost::where('plan_id', $plan->id)
                ->pluck('service_item_id')
                ->flip();

            $defaultPlan = $this->defaultPlan();
            $defaultPrices = $defaultPlan
                ? ServiceItemCost::where('plan_id', $defaultPlan->id)
                    ->pluck('price', 'service_item_id')
                : collect();

            $created = 0;

            ServiceItem::with('serviceable')
                ->whereNotIn('id', $onPlan->keys())
                ->chunkById(200, function ($items) use (&$created, $plan, $defaultPrices) {
                    $rows = $items->map(fn (ServiceItem $item) => [
                        'service_item_id' => $item->id,
                        'plan_id'         => $plan->id,
                        'price'           => (float) ($item->serviceable?->price
                            ?? $defaultPrices->get($item->id)
                            ?? 0),
                        'follow_up'       => 0,
                        'theatre'         => 0,
                        'anaesthesia'     => 0,
                        'surgeon'         => 0,
                        'other'           => 0,
                        'co_pay'          => 100,
                        'capitated'       => 0,
                        'is_covered'      => 1,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ])->all();

                    if ($rows) {
                        ServiceItemCost::insert($rows);
                        $created += count($rows);
                    }
                });

            return $created;
        });

        $message = "Loaded {$created} service" . ($created === 1 ? '' : 's') . " onto \"{$plan->name}\" using default prices.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'created' => $created]);
        }

        return redirect()->back()->with('success', $message);
    }

    private function defaultPlan(): ?HmoPlan
    {
        return HmoPlan::where('is_default', true)->first()
            ?? HmoPlan::where('is_insurance', false)->orderBy('id')->first();
    }

    // -------------------------------------------------------------------------
    // HMO Group CRUD
    // -------------------------------------------------------------------------

    /** Modal: new group form */
    public function createGroup()
    {
        return view('settings.plans.hmo-group-new', [
            'storeUrl' => route('app.settings.hmo-groups.store'),
        ]);
    }

    /** Modal: edit group form */
    public function editGroup(\App\Models\HmoGroup $group)
    {
        return view('settings.plans.hmo-group-edit', [
            'group'     => $group,
            'updateUrl' => route('app.settings.hmo-groups.update', $group->id),
        ]);
    }

    public function storeGroup(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:hmo_groups,name',
        ]);

        \App\Models\HmoGroup::create($validated);

        $message = "Group \"{$validated['name']}\" created.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('app.settings.plans.index')->with('success', $message);
    }

    public function updateGroup(Request $request, \App\Models\HmoGroup $group)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:hmo_groups,name,' . $group->id,
        ]);

        $group->update($validated);

        $message = "Group \"{$validated['name']}\" updated.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message]);
        }

        return redirect()->route('app.settings.plans.index')->with('success', $message);
    }

    public function destroyGroup(\App\Models\HmoGroup $group)
    {
        // Detach plans from the group first (set hmo_id to null) so plans are not deleted
        HmoPlan::where('hmo_id', $group->id)->update(['hmo_id' => null]);
        $name = $group->name;
        $group->delete();

        return redirect()->route('app.settings.plans.index')->with('success', "Group \"{$name}\" deleted.");
    }
}
