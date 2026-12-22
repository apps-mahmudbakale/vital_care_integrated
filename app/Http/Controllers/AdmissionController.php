<?php

namespace App\Http\Controllers;

use App\Models\Admission;
use App\Models\AdmissionTransfer;
use App\Models\Billing;
use App\Models\Patient;
use App\Models\Ward;
use App\Models\Bed;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'admitted');

        $data = $this->admissionViewData($request, $status);
        $data['initialTab'] = $this->resolveInitialTab($request);

        return view('admissions.index', $data);
    }

    public function loadTab(Request $request, string $tab)
    {
        // Public tab keys are mapped to the partials that actually exist.
        // "home"/"requests" remain aliases for the inbound queue.
        $tabs = [
            'home' => 'inbound',
            'inbound' => 'inbound',
            'requests' => 'inbound',
            'active' => 'active',
            'discharged' => 'discharged',
            'beds' => 'beds',
        ];

        abort_unless(isset($tabs[$tab]), 404);

        $view = $tabs[$tab];
        $status = $view === 'discharged'
            ? Admission::STATUS_DISCHARGED
            : Admission::STATUS_ADMITTED;

        return view('admissions.tabs.' . $view, $this->admissionViewData($request, $status));
    }

    private function resolveInitialTab(Request $request): string
    {
        $tabs = [
            'home' => 'inbound',
            'inbound' => 'inbound',
            'requests' => 'inbound',
            'active' => 'active',
            'discharged' => 'discharged',
            'beds' => 'beds',
        ];

        $tab = $request->get('tab');

        if (is_string($tab) && isset($tabs[$tab])) {
            return $tabs[$tab];
        }

        if ($request->get('status') === Admission::STATUS_DISCHARGED) {
            return 'discharged';
        }

        return 'inbound';
    }

    private function admissionViewData(Request $request, string $status): array
    {
        $search = $request->get('search', '');
        $ward_id = $request->get('ward_id', '');
        $patientId = $request->get('patient_id', '');
        $dischargedFrom = $request->get('discharged_from', '');
        $dischargedTo = $request->get('discharged_to', '');
        $from = $this->parseDateFilter($dischargedFrom);
        $to = $this->parseDateFilter($dischargedTo, true);

        $query = Admission::with(['patient.user', 'ward', 'bed']);

        if ($status === Admission::STATUS_DISCHARGED) {
            $query->where('status', Admission::STATUS_DISCHARGED);
        } else {
            $query->where('status', Admission::STATUS_ADMITTED);
        }

        // Patient options come from the full status queue so they do not
        // disappear when a filter is applied.
        $admissionPatients = (clone $query)
            ->get()
            ->pluck('patient')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($patient) => $patient->user?->FullName() ?? '')
            ->values();

        // Bed status only needs patients who currently occupy a bed.
        $bedPatients = (clone $query)
            ->whereNotNull('bed_id')
            ->get()
            ->pluck('patient')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($patient) => $patient->user?->FullName() ?? '')
            ->values();

        if ($patientId) {
            $query->where('patient_id', $patientId);
        }

        if ($search) {
            $query->whereHas('patient', function ($q) use ($search) {
                $q->whereHas('user', function ($sub) use ($search) {
                    $sub->where('firstname', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%");
                })->orWhere('hospital_no', 'like', "%{$search}%");
            });
        }

        if ($ward_id) {
            $query->where('ward_id', $ward_id);
        }

        if ($status === Admission::STATUS_DISCHARGED) {
            if ($from) {
                $query->where('discharged_at', '>=', $from);
            }

            if ($to) {
                $query->where('discharged_at', '<=', $to);
            }
        }

        $admissions = $query
            ->latest('admitted_at')
            ->paginate(20)
            ->withQueryString();

        $wards = Ward::orderBy('name')->get();

        $requestsQuery = Admission::with(['patient.user', 'ward', 'bed'])
            ->where('status', Admission::STATUS_ADMITTED)
            ->whereNull('bed_id');

        // Filter options are built from the full inbound queue so they do not
        // shrink when a filter is applied.
        $requestPatients = (clone $requestsQuery)
            ->get()
            ->pluck('patient')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($patient) => $patient->user?->FullName() ?? '')
            ->values();

        if ($patientId) {
            $requestsQuery->where('patient_id', $patientId);
        }

        if ($ward_id) {
            $requestsQuery->where('ward_id', $ward_id);
        }

        $requests = $requestsQuery
            ->latest('admitted_at')
            ->get();

        $bedsWardId = is_numeric($ward_id) ? (int) $ward_id : null;
        $bedsPatientId = is_numeric($patientId) ? (int) $patientId : null;

        $bedRows = $this->bedStatusRows($bedsWardId, $bedsPatientId);

        $dischargedFromDisplay = $from?->format('d M Y') ?? '';
        $dischargedToDisplay = $to?->format('d M Y') ?? '';

        return compact(
            'admissions',
            'wards',
            'status',
            'search',
            'ward_id',
            'patientId',
            'dischargedFrom',
            'dischargedTo',
            'dischargedFromDisplay',
            'dischargedToDisplay',
            'admissionPatients',
            'bedPatients',
            'requests',
            'requestPatients',
            'bedRows'
        );
    }

    private function parseDateFilter(string $value, bool $endOfDay = false): ?Carbon
    {
        if ($value === '') {
            return null;
        }

        try {
            $date = Carbon::parse($value);

            return $endOfDay ? $date->endOfDay() : $date->startOfDay();
        } catch (\Exception $exception) {
            return null;
        }
    }


    public function create(Patient $patient)
    {
        $wards = Ward::with(['beds' => function ($query) {
            $query->where('status', 'available');
        }])->get();

        return view('admissions.create', compact('patient', 'wards'));
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'ward_id' => 'required|exists:wards,id',
            'bed_id' => 'nullable|exists:beds,id',
            'reason' => 'nullable|string',
        ]);

        $bedId = $validated['bed_id'] ?? null;

        $admission = DB::transaction(function () use ($validated, $bedId) {

            $bed = $bedId
                ? Bed::lockForUpdate()->findOrFail($bedId)
                : null;

            if ($bed && ($bed->status !== 'available' || $this->bedIsOccupied($bed))) {
                throw ValidationException::withMessages([
                    'bed_id' => 'That bed is already occupied.'
                ]);
            }

            $admission = Admission::create([
                'patient_id' => $validated['patient_id'],
                'ward_id' => $validated['ward_id'],
                'bed_id' => $bedId,
                'reason' => $validated['reason'] ?? null,
                'status' => Admission::STATUS_ADMITTED,
                'admitted_at' => now(),
            ]);

            if ($bed) {
                $bed->update(['status' => 'occupied']);
            }

            return $admission;
        });

        // Bed charges are skipped until a bed is assigned.
        $this->bedCharges()->chargeThrough($admission);

        return redirect()
            ->route('app.admissions.show', $admission->id)
            ->with(
                'success',
                $bedId
                    ? 'Patient admitted successfully.'
                    : 'Patient added to inbound requests. Assign a bed when one is available.'
            );
    }


    public function show(Admission $admission)
    {
        $admission->load([
            'patient.user',
            'patient.religion',
            'patient.hmo',
            'ward',
            'bed',
            'consultant',
            'nursingTasks',
            'nursingNotes.user',
            'progressReports.user'
        ]);

        $patient = $admission->patient;

        $outstanding_balance = $patient->payableBalance();

        $wallet_balance = $patient->wallet
            ? $patient->wallet->balance
            : 0;

        $bills = app(\App\Services\Billing\BillQueryService::class)->profileData(
            \App\Services\Billing\BillQueryService::MODE_ADMISSION_PROFILE,
            request()->only([
                'type',
                'payer',
                'plan_id',
                'category',
                'status',
                'start',
                'stop',
                'search'
            ]) + [
                'patient_id' => $patient->id,
                'admission_id' => $admission->id,
            ],
            fn () => [
                'action' => route('app.admissions.show', $admission),
                'patient_id' => $patient->id,
                'admission_id' => $admission->id,
            ]
        );

        $history = Admission::with(['ward', 'bed', 'consultant'])
            ->where('patient_id', $admission->patient_id)
            ->where('id', '!=', $admission->id)
            ->latest('admitted_at')
            ->limit(10)
            ->get();

        return view('admissions.show', compact(
            'admission',
            'patient',
            'outstanding_balance',
            'wallet_balance',
            'bills',
            'history'
        ));
    }

    /**
     * AJAX fragment for the admission profile's request tabs. Kept as a
     * separate endpoint so the patient chart does not query every request
     * type on initial page load.
     */
    public function requestTab(Admission $admission, string $type)
    {
        $views = [
            'lab'       => 'admissions.partials.lab-requests',
            'radiology' => 'admissions.partials.radiology-requests',
            'pharmacy'  => 'admissions.partials.pharmacy-requests',
        ];

        abort_unless(isset($views[$type]), 404);

        return view($views[$type], [
            'admission' => $admission,
            'patient'   => $admission->patient,
        ]);
    }


    public function destroy(Admission $admission)
    {
        if ($admission->status !== Admission::STATUS_DISCHARGED) {

            $this->bedCharges()->chargeThrough($admission->load('bed'));

            $admission->update([
                'status' => Admission::STATUS_DISCHARGED,
                'discharged_at' => now(),
                'discharged_by' => auth()->id(),
            ]);

            if ($admission->bed) {
                $admission->bed->update(['status' => 'available']);
            }
        }

        return redirect()
            ->route('app.admissions.index')
            ->with(
                'success',
                'Patient discharged successfully. All bed fees have been billed.'
            );
    }


    /**
     * Discharge with outcome, optional waiver and cause of death.
     */
    public function dischargeForm(Admission $admission)
    {
        return view('admissions.modals.discharge', [
            'admission' => $admission->load([
                'patient.user',
                'ward',
                'bed'
            ]),
        ]);
    }


    public function discharge(Request $request, Admission $admission)
    {
        $data = $request->validate([
            'discharged_at' => 'nullable|date',
            'outcome' => 'required|in:' . implode(',', array_keys(Admission::OUTCOMES)),
            'cause_of_death' => 'nullable|string|max:1000|required_if:outcome,died',
            'settlement' => 'required|in:bill,waive',
            'settlement_waiver_reason' => 'nullable|string|max:500|required_if:settlement,waive',
        ]);

        if ($admission->status === Admission::STATUS_DISCHARGED) {
            return $this->respond(
                $request,
                false,
                'This patient has already been discharged.'
            );
        }

        if ($data['settlement'] === 'waive' && !auth()->user()->hasRole('admin')) {
            $status = 403;

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Only administrators can waive an outstanding balance.'
                ], $status);
            }

            abort($status);
        }

        DB::transaction(function () use ($admission, $data) {

            $this->bedCharges()->chargeThrough($admission->load('bed'));

            $dischargedAt = !empty($data['discharged_at'])
                ? \Carbon\Carbon::parse($data['discharged_at'])
                : now();

            $admission->update([
                'status' => Admission::STATUS_DISCHARGED,
                'discharged_at' => $dischargedAt,
                'discharged_by' => auth()->id(),
                'outcome' => $data['outcome'],
                'cause_of_death' => $data['outcome'] === 'died'
                    ? ($data['cause_of_death'] ?? null)
                    : null,
                'settlement_waiver_reason' => $data['settlement'] === 'waive'
                    ? $data['settlement_waiver_reason']
                    : null,
            ]);

            if ($admission->settlement_waiver_reason) {
                $this->waiveOutstanding($admission);
            }

            if ($admission->bed) {
                $admission->bed->update(['status' => 'available']);
            }
        });

        return $this->respond(
            $request,
            true,
            'Patient discharged' .
                ($admission->outcome
                    ? ' (' . Admission::OUTCOMES[$admission->outcome] . ')'
                    : '') . '.',
            route('app.admissions.show', $admission)
        );
    }


    public function assignBedForm(Admission $admission)
    {
        return view('admissions.modals.assign-bed', [
            'admission' => $admission->load([
                'patient.user',
                'ward',
                'bed'
            ]),
            'wards' => Ward::orderBy('name')->get(),
            'beds' => $this->freeBeds($admission->ward_id),
        ]);
    }


    public function nursingTaskForm(Admission $admission)
    {
        return view('admissions.modals.nursing-task', [
            'admission' => $admission->load([
                'patient.user'
            ])
        ]);
    }

    /**
     * Save one or more nursing tasks submitted from the global modal.
     */
    public function storeNursingTasks(Request $request, Admission $admission)
    {
        $tasks = $request->input('tasks', []);

        // datetime-local inputs submit an empty string when left blank; the
        // database expects NULL for a nullable timestamp.
        foreach ($tasks as $key => $task) {
            if (array_key_exists('due_at', $task) && $task['due_at'] === '') {
                $tasks[$key]['due_at'] = null;
            }
        }

        $request->merge(['tasks' => $tasks]);

        $validated = $request->validate([
            'tasks' => 'required|array|min:1',
            'tasks.*.task_description' => 'nullable|string|max:2000',
            'tasks.*.due_at' => 'nullable|date',
        ]);

        $rows = collect($validated['tasks'])
            ->map(fn (array $task) => [
                'task_description' => trim((string) ($task['task_description'] ?? '')),
                'due_at' => $task['due_at'] ?? null,
            ])
            ->filter(fn (array $task) => $task['task_description'] !== '')
            ->values();

        if ($rows->isEmpty()) {
            throw ValidationException::withMessages([
                'tasks.0.task_description' => 'Enter at least one task description.',
            ]);
        }

        $timestamp = now();

        DB::table('nursing_tasks')->insert(
            $rows->map(fn (array $task) => [
                'admission_id' => $admission->id,
                'task_description' => $task['task_description'],
                'due_at' => $task['due_at']
                    ? Carbon::parse($task['due_at'])->format('Y-m-d H:i:s')
                    : null,
                'status' => 'pending',
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all()
        );

        $count = $rows->count();

        return response()->json([
            'notify' => [
                'type' => 'success',
                'message' => $count === 1
                    ? '1 nursing task added successfully.'
                    : "{$count} nursing tasks added successfully.",
            ],
        ]);
    }

    /**
     * Summernote emits an empty paragraph for a blank editor. Treat HTML with
     * no visible text (and no image) as an empty entry.
     */
    private function hasMeaningfulContent(?string $html): bool
    {
        $html = (string) $html;

        return trim(strip_tags($html)) !== '' || preg_match('/<img\b/i', $html) === 1;
    }

    /**
     * Keep the formatting Summernote produces while dropping scripts and
     * inline event handlers before the HTML is stored and rendered.
     */
    private function sanitizeRichText(string $html): string
    {
        $allowed = '<p><br><strong><b><u><i><em><ul><ol><li><a>'
            . '<table><thead><tbody><tr><td><th><div><span>'
            . '<blockquote><h1><h2><h3><h4><h5><h6>';

        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html);
        $html = strip_tags((string) $html, $allowed);
        $html = preg_replace('/\son[a-z]+\s*=\s*(["\']).*?\1/is', '', $html);
        $html = preg_replace('/\shref\s*=\s*(["\'])\s*javascript:/is', ' href="#"', $html);

        return trim((string) $html);
    }

    public function nursingNoteForm(Admission $admission)
    {
        return view('admissions.modals.nursing-note', [
            'admission' => $admission->load(['patient.user']),
        ]);
    }

    /**
     * Save one or more nursing notes submitted from the global modal.
     */
    public function storeNursingNotes(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'notes' => 'required|array|min:1',
            'notes.*.note' => 'nullable|string|max:20000',
        ]);

        $notes = collect($validated['notes'])
            ->map(fn (array $row) => $this->sanitizeRichText((string) ($row['note'] ?? '')))
            ->filter(fn (string $note) => $this->hasMeaningfulContent($note))
            ->values();

        if ($notes->isEmpty()) {
            throw ValidationException::withMessages([
                'notes.0.note' => 'Enter at least one nursing note.',
            ]);
        }

        $timestamp = now();

        DB::table('nursing_notes')->insert(
            $notes->map(fn (string $note) => [
                'admission_id' => $admission->id,
                'user_id' => auth()->id(),
                'note' => $note,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all()
        );

        $count = $notes->count();

        return response()->json([
            'notify' => [
                'type' => 'success',
                'message' => $count === 1
                    ? '1 nursing note added successfully.'
                    : "{$count} nursing notes added successfully.",
            ],
        ]);
    }

    public function progressReportForm(Admission $admission)
    {
        return view('admissions.modals.progress-report', [
            'admission' => $admission->load(['patient.user']),
        ]);
    }

    /**
     * Save one or more progress reports submitted from the global modal.
     */
    public function storeProgressReports(Request $request, Admission $admission)
    {
        $validated = $request->validate([
            'reports' => 'required|array|min:1',
            'reports.*.report' => 'nullable|string|max:20000',
        ]);

        $reports = collect($validated['reports'])
            ->map(fn (array $row) => $this->sanitizeRichText((string) ($row['report'] ?? '')))
            ->filter(fn (string $report) => $this->hasMeaningfulContent($report))
            ->values();

        if ($reports->isEmpty()) {
            throw ValidationException::withMessages([
                'reports.0.report' => 'Enter at least one progress report.',
            ]);
        }

        $timestamp = now();

        DB::table('progress_reports')->insert(
            $reports->map(fn (string $report) => [
                'admission_id' => $admission->id,
                'user_id' => auth()->id(),
                'report' => $report,
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->all()
        );

        $count = $reports->count();

        return response()->json([
            'notify' => [
                'type' => 'success',
                'message' => $count === 1
                    ? '1 progress report saved successfully.'
                    : "{$count} progress reports saved successfully.",
            ],
        ]);
    }


    public function assignBed(Request $request, Admission $admission)
    {
        $data = $request->validate([
            'ward_id' => 'required|exists:wards,id',
            'bed_id' => 'required|exists:beds,id',
            'reason' => 'nullable|string|max:500',
        ]);

        if ($admission->status !== Admission::STATUS_ADMITTED) {
            throw ValidationException::withMessages([
                'bed_id' => 'Only active admissions can be placed in a bed.'
            ]);
        }

        DB::transaction(function () use ($admission, $data) {

            $bed = Bed::lockForUpdate()->findOrFail($data['bed_id']);

            if ($bed->ward_id !== (int) $data['ward_id']) {
                throw ValidationException::withMessages([
                    'bed_id' => 'That bed does not belong to the selected ward.'
                ]);
            }

            if ($bed->status !== 'available' || $this->bedIsOccupied($bed, $admission->id)) {
                throw ValidationException::withMessages([
                    'bed_id' => 'That bed is already occupied.'
                ]);
            }

            $previousBed = $admission->bed_id
                ? Bed::find($admission->bed_id)
                : null;

            if ($previousBed && $previousBed->id !== $bed->id) {
                $previousBed->update(['status' => 'available']);
            }

            if ($previousBed || !$admission->ward_id) {

                AdmissionTransfer::create([
                    'admission_id' => $admission->id,
                    'from_ward_id' => $admission->ward_id,
                    'from_bed_id' => $admission->bed_id,
                    'to_ward_id' => $data['ward_id'],
                    'to_bed_id' => $bed->id,
                    'transferred_at' => now(),
                    'reason' => $data['reason'] ?? null,
                    'transferred_by' => auth()->id(),
                ]);
            }

            $admission->update([
                'ward_id' => $data['ward_id'],
                'bed_id' => $bed->id,
            ]);

            $bed->update(['status' => 'occupied']);
        });

        return $this->respond(
            $request,
            true,
            'Bed assigned to ' . $admission->patient->user->FullName() . '.',
            route('app.admissions.show', $admission)
        );
    }


    /**
     * JSON list of free beds, optionally scoped to one ward.
     */
    public function beds(Request $request)
    {
        return response()->json(
            $this->freeBeds(
                $request->get('ward_id')
                    ? (int) $request->get('ward_id')
                    : null
            )
                ->map(fn (Bed $bed) => [
                    'id' => $bed->id,
                    'text' => $bed->name . ' (₦' . number_format((float) $bed->price, 2) . ')',
                    'ward_id' => $bed->ward_id,
                ])
                ->values()
        );
    }


    public function setCritical(Request $request, Admission $admission)
    {
        $admission->update([
            'is_critical' => !$admission->is_critical
        ]);

        return $this->respond(
            $request,
            true,
            $admission->is_critical
                ? 'Admission flagged as critical.'
                : 'Critical flag cleared.',
            route('app.admissions.show', $admission)
        );
    }


    public function history(Admission $admission)
    {
        $rows = Admission::with(['ward', 'bed', 'consultant'])
            ->where('patient_id', $admission->patient_id)
            ->latest('admitted_at')
            ->get();

        return view('admissions.partials.history', [
            'admission' => $admission->load('patient.user'),
            'rows' => $rows,
        ]);
    }


    /**
     * Printable discharge summary.
     * Refuses while money is still owed.
     */
    public function certificate(Admission $admission)
    {
        if ($admission->status !== Admission::STATUS_DISCHARGED) {
            return $this->refuseCertificate(
                $admission,
                'This patient has not been discharged yet.'
            );
        }

        $outstanding = $admission->outstandingBalance();

        if ($outstanding > 0.001 && !$admission->settlement_waiver_reason) {
            return $this->refuseCertificate(
                $admission,
                'Certificate blocked: ₦' . number_format($outstanding, 2) . ' is still outstanding.'
            );
        }

        $admission->load([
            'patient.user',
            'patient.diagnoses',
            'ward',
            'bed',
            'consultant',
            'discharger',
        ]);

        return view('admissions.certificate', [
            'admission' => $admission,
            'settings' => app(\App\Settings\SystemSettings::class),
        ]);
    }


    private function refuseCertificate(Admission $admission, string $message)
    {
        return response()
            ->view('admissions.certificate-blocked', [
                'admission' => $admission->load([
                    'patient.user',
                    'ward',
                    'bed'
                ]),
                'message' => $message,
            ], 409);
    }


    /**
     * Bed Status rows filtered by ward and occupying patient.
     *
     * The Ward -> Beds -> Admissions structure is preserved so the
     * availability tiles keep their original layout.
     */
    private function bedStatusRows(
        ?int $wardId = null,
        ?int $patientId = null
    ): array {

        return Ward::query()

            ->when($wardId, function ($q) use ($wardId) {
                $q->where('id', $wardId);
            })

            // Only include wards containing a matching occupied bed.
            ->when($patientId, function ($wardQuery) use ($patientId) {
                $wardQuery->whereHas('beds.admissions', function ($admissionQuery) use ($patientId) {
                    $admissionQuery
                        ->where('status', Admission::STATUS_ADMITTED)
                        ->where('patient_id', $patientId);
                });
            })

            ->with([
                'beds' => function ($bedQuery) use ($patientId) {
                    $bedQuery
                        ->with([
                            'admissions' => function ($admissionQuery) use ($patientId) {
                                $admissionQuery
                                    ->where('status', Admission::STATUS_ADMITTED)
                                    ->when($patientId, function ($q) use ($patientId) {
                                        $q->where('patient_id', $patientId);
                                    })
                                    ->with('patient.user');
                            }
                        ])
                        ->orderBy('name');
                }
            ])

            ->orderBy('name')
            ->get()
            ->all();
    }


    /**
     * Get free beds.
     */
    private function freeBeds(?int $wardId)
    {
        return Bed::query()
            ->where('status', 'available')
            ->whereDoesntHave('admissions', function ($q) {
                $q->where('status', Admission::STATUS_ADMITTED);
            })
            ->when($wardId, fn ($q) => $q->where('ward_id', $wardId))
            ->orderBy('name')
            ->get();
    }


    /**
     * Check whether a bed already has an active admission.
     */
    private function bedIsOccupied(
        Bed $bed,
        ?int $exceptAdmissionId = null
    ): bool {

        return Admission::where('bed_id', $bed->id)
            ->where('status', Admission::STATUS_ADMITTED)
            ->when(
                $exceptAdmissionId,
                fn ($q) => $q->where('id', '!=', $exceptAdmissionId)
            )
            ->exists();
    }


    private function bedCharges(): \App\Services\Billing\BedChargeService
    {
        return app(\App\Services\Billing\BedChargeService::class);
    }


    /**
     * Write off whatever the patient still owes on this admission's bills.
     */
    private function waiveOutstanding(Admission $admission): void
    {
        $admission->billings()->unsettled()->get()->each(function (Billing $bill) {

            if ($bill->status === Billing::STATUS_VOID) {
                return;
            }

            $bill->update([
                'written_off_amount' => round(
                    (float) $bill->written_off_amount + $bill->outstanding(),
                    2
                ),
                'cancelled_reason' => 'Waived on discharge',
                'status' => Billing::STATUS_VOID,
            ]);
        });
    }


    private function respond(
        Request $request,
        bool $ok,
        string $message,
        ?string $redirect = null
    ) {

        if ($request->expectsJson()) {

            return response()->json(
                array_filter([
                    'notify' => [
                        'type' => $ok ? 'success' : 'error',
                        'message' => $message
                    ],
                    'redirect' => $redirect,
                ]),
                $ok ? 200 : 422
            );
        }

        return redirect(
            $redirect ?? back()->getTargetUrl()
        )->with(
            $ok ? 'success' : 'error',
            $message
        );
    }
}
